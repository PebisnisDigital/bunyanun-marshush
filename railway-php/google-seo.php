<?php
declare(strict_types=1);

const BUN_GSC_SCOPE='https://www.googleapis.com/auth/webmasters.readonly';
const BUN_GOOGLE_TOKEN='https://oauth2.googleapis.com/token';
const BUN_GSC_SITES='https://www.googleapis.com/webmasters/v3/sites/';
const BUN_GSC_INSPECT='https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';
const BUN_PSI='https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

function bunSeoOrigin(): string { return 'https://'.setting('BUN_ADMIN_HOST'); }
function bunSeoCallback(): string { return bunSeoOrigin().'/admin/google-callback.php'; }
function bunSeoKey(): ?string {
    $value=setting('BUN_GOOGLE_SEO_KEY');return preg_match('/^[0-9a-f]{64}$/D',$value)?hex2bin($value):null;
}
function bunSeal(string $value,string $type): string {
    $key=bunSeoKey();if($key===null)throw new DomainException('Penyimpanan kredensial belum disiapkan.');
    $iv=random_bytes(12);$tag='';
    $cipher=openssl_encrypt($value,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$iv,$tag,'bun-google-v1:'.$type,16);
    if($cipher===false||strlen($tag)!==16)throw new RuntimeException('Credential write failed');
    return 'v1:'.base64_encode($iv.$tag.$cipher);
}
function bunUnseal(?string $value,string $type): ?string {
    $key=bunSeoKey();if($key===null||!$value||!str_starts_with($value,'v1:'))return null;
    $raw=base64_decode(substr($value,3),true);
    if(!is_string($raw)||strlen($raw)<29)return null;
    $plain=openssl_decrypt(substr($raw,28),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16),'bun-google-v1:'.$type);
    return is_string($plain)?$plain:null;
}
function bunGoogleConfig(): array {
    return query('SELECT * FROM bun_google_seo WHERE id=1')->fetch()?:[];
}
function bunGoogleWrite(array $changes,int $rev): void {
    $allowed=['psi_key','client_id','client_secret','property_url','refresh_token','gsc_checked_at','psi_checked_at'];
    if(!$changes||array_diff(array_keys($changes),$allowed))throw new LogicException('Unexpected setting');
    $set=implode(',',array_map(fn($key)=>$key.'=?',array_keys($changes)));
    if(!query('UPDATE bun_google_seo SET '.$set.',revision=revision+1 WHERE id=1 AND revision=?',[...array_values($changes),$rev])->rowCount())throw new DomainException('Konfigurasi sudah berubah. Muat ulang dan ulangi.');
}
function bunProperty(string $raw): ?string {
    $site=parse_url(bunSeoOrigin(),PHP_URL_HOST);
    if(!is_string($site)||$site==='')return null;
    if(preg_match('/^sc-domain:([a-z0-9](?:[a-z0-9.-]*[a-z0-9])?)$/iD',$raw,$m)){
        $domain=strtolower($m[1]);
        if(!filter_var($domain,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)||!str_contains($domain,'.'))return null;
        return $site===$domain||str_ends_with($site,'.'.$domain)?'sc-domain:'.$domain:null;
    }
    return rtrim($raw,'/')===bunSeoOrigin()?bunSeoOrigin().'/':null;
}
function bunGoogleHttp(string $url,string $method='GET',?array $payload=null,?string $bearer=null,bool $form=false,int $timeout=18): array {
    if(!($url===BUN_GOOGLE_TOKEN||$url===BUN_GSC_INSPECT||str_starts_with($url,BUN_GSC_SITES)||str_starts_with($url,BUN_PSI.'?')))throw new LogicException('Unexpected Google endpoint');
    $headers=['Accept: application/json'];
    if($bearer!==null){
        if(!preg_match('/^[A-Za-z0-9._~+\/-]{6,4096}=*$/D',$bearer))throw new DomainException('Token Google tidak valid. Hubungkan ulang.');
        $headers[]='Authorization: Bearer '.$bearer;
    }
    $options=['method'=>$method,'timeout'=>$timeout,'follow_location'=>0,'max_redirects'=>0,'ignore_errors'=>true];
    if($payload!==null){
        $headers[]='Content-Type: '.($form?'application/x-www-form-urlencoded':'application/json');
        $options['content']=$form?http_build_query($payload,'','&',PHP_QUERY_RFC3986):json_encode($payload,JSON_THROW_ON_ERROR);
    }
    $options['header']=implode("\r\n",$headers);
    $ctx=stream_context_create(['http'=>$options,'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
    $raw=@file_get_contents($url,false,$ctx,0,5000000);
    $code=0;
    foreach($http_response_header??[] as $line)if(preg_match('~^HTTP/\S+\s+(\d{3})~',$line,$m)){$code=(int)$m[1];break;}
    $data=is_string($raw)?json_decode($raw,true):null;
    if($code>=200&&$code<300&&is_array($data))return $data;
    if($code===401||($data['error']??null)==='invalid_grant')throw new DomainException('Izin Google kedaluwarsa atau dicabut. Hubungkan ulang.');
    if($code===400)throw new DomainException('Google menolak permintaan. Cek kredensial, properti, dan URL pengalihan.');
    if($code===403)throw new DomainException('Google menolak akses. Cek izin properti, aktivasi API, dan pembatasan API key.');
    if($code===404)throw new DomainException('Google tidak menemukan properti yang dipilih.');
    if($code===429)throw new DomainException('Kuota Google tercapai. Coba lagi nanti.');
    throw new DomainException('Google belum bisa dihubungi. Coba lagi nanti.');
}
function bunGoogleClient(array $cfg): array {
    $secret=bunUnseal($cfg['client_secret']??null,'oauth');
    if(empty($cfg['client_id'])||!$secret||bunProperty($cfg['property_url']??'')===null)throw new DomainException('Simpan konfigurasi Search Console untuk domain ini dahulu.');
    return ['client_id'=>$cfg['client_id'],'client_secret'=>$secret];
}
function bunGoogleAccess(array $cfg): string {
    $refresh=bunUnseal($cfg['refresh_token']??null,'refresh');
    if(!$refresh)throw new DomainException('Hubungkan akun Google terlebih dahulu.');
    $token=bunGoogleHttp(BUN_GOOGLE_TOKEN,'POST',bunGoogleClient($cfg)+['grant_type'=>'refresh_token','refresh_token'=>$refresh],null,true);
    if(!is_string($token['access_token']??null))throw new DomainException('Token untuk Search Console belum tersedia. Hubungkan ulang.');
    return $token['access_token'];
}
function bunGoogleCheckProperty(string $access,string $property): void {
    $data=bunGoogleHttp(BUN_GSC_SITES.rawurlencode($property),'GET',null,$access);
    if(!in_array($data['permissionLevel']??null,['siteOwner','siteFullUser','siteRestrictedUser'],true))throw new DomainException('Akun Google belum memiliki akses terverifikasi ke properti ini.');
}
function bunSeoDates(int $days): array {
    $end=(new DateTimeImmutable('today',new DateTimeZone('America/Los_Angeles')))->modify('-3 days');
    return ['startDate'=>$end->modify('-'.($days-1).' days')->format('Y-m-d'),'endDate'=>$end->format('Y-m-d')];
}
function bunSeoCache(array $cfg,string $kind,string $id): ?array {
    $key=$kind.':'.$id;$r=query('SELECT payload,updated_at FROM bun_seo_cache WHERE revision=? AND cache_id=?',[(int)($cfg['revision']??0),$key])->fetch();
    if(!$r)return null;
    $d=json_decode($r['payload'],true);return is_array($d)?['data'=>$d,'time'=>$r['updated_at']]:null;
}
function bunSaveSeoCache(array $cfg,string $kind,string $id,array $data): void {
    $rev=(int)$cfg['revision'];$key=$kind.':'.$id;
    query('DELETE FROM bun_seo_cache WHERE revision<>? OR updated_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 DAY)',[$rev]);
    query('INSERT INTO bun_seo_cache (revision,cache_id,payload,updated_at) VALUES (?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE payload=VALUES(payload),updated_at=UTC_TIMESTAMP()',[$rev,$key,json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE)]);
}
function bunGoogleLimit(string $bucket,int $max=2): void {
    $key='seo:'.$bucket.':'.intdiv(time(),60);
    query('DELETE FROM bun_auth_limits WHERE expires_at<UTC_TIMESTAMP()');
    query('INSERT INTO bun_auth_limits (bucket,tries,expires_at) VALUES (?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 2 MINUTE)) ON DUPLICATE KEY UPDATE tries=tries+1',[$key]);
    if((int)query('SELECT tries FROM bun_auth_limits WHERE bucket=?',[$key])->fetchColumn()>$max)throw new DomainException('Terlalu banyak permintaan dalam satu menit. Coba sebentar lagi.');
}
function bunMetrics(array $row): array {
    return ['clicks'=>(int)($row['clicks']??0),'impressions'=>(int)($row['impressions']??0),'ctr'=>round(100*(float)($row['ctr']??0),2),'position'=>isset($row['position'])?round((float)$row['position'],2):null];
}
function bunGscPerformance(array $cfg,int $days): array {
    $access=bunGoogleAccess($cfg);$url=BUN_GSC_SITES.rawurlencode($cfg['property_url']).'/searchAnalytics/query';
    $dates=bunSeoDates($days);$host=parse_url(bunSeoOrigin(),PHP_URL_HOST);
    $filter=[['filters'=>[['dimension'=>'page','operator'=>'includingRegex','expression'=>'^https://'.str_replace('.','\\.',$host).'(?:/|$)']]]];
    $base=$dates+['type'=>'web','dataState'=>'final','dimensionFilterGroups'=>$filter];
    $total=bunGoogleHttp($url,'POST',$base+['rowLimit'=>1],$access);
    $pages=bunGoogleHttp($url,'POST',$base+['dimensions'=>['page'],'rowLimit'=>1000],$access);
    $map=[];$prefix=bunSeoOrigin().'/artikel/';
    foreach($pages['rows']??[] as $row){$u=$row['keys'][0]??null;if(is_string($u)&&str_starts_with($u,$prefix))$map[$u]=bunMetrics($row);}
    return ['range'=>$dates,'total'=>bunMetrics($total['rows'][0]??[]),'pages'=>$map];
}
function bunGscInspect(array $cfg,string $url): array {
    $d=bunGoogleHttp(BUN_GSC_INSPECT,'POST',['inspectionUrl'=>$url,'siteUrl'=>$cfg['property_url'],'languageCode'=>'id-ID'],bunGoogleAccess($cfg));
    $r=$d['inspectionResult']['indexStatusResult']??null;
    if(!is_array($r))throw new DomainException('Google belum memberikan hasil inspeksi untuk URL ini.');
    $out=[];foreach(['verdict','coverageState','indexingState','lastCrawlTime','pageFetchState','googleCanonical','userCanonical'] as $k)$out[$k]=is_string($r[$k]??null)?substr($r[$k],0,600):null;
    return $out;
}
function bunPsi(array $cfg,string $url,string $mode): array {
    $key=bunUnseal($cfg['psi_key']??null,'psi');if(!$key)throw new DomainException('Simpan API key PageSpeed dahulu.');
    $q=http_build_query(['url'=>$url,'key'=>$key,'strategy'=>$mode,'locale'=>'id'],'','&',PHP_QUERY_RFC3986).'&category=PERFORMANCE&category=SEO';
    $d=bunGoogleHttp(BUN_PSI.'?'.$q,'GET',null,null,false,37);$l=$d['lighthouseResult']??[];
    if(!is_array($l)||!empty($l['runtimeError'])||!isset($l['categories']['performance']['score']))throw new DomainException('PageSpeed tidak bisa mengaudit halaman tersebut.');
    $out=['performance'=>(int)round(100*$l['categories']['performance']['score']),'seo'=>isset($l['categories']['seo']['score'])?(int)round(100*$l['categories']['seo']['score']):null,'target'=>$url,'mode'=>$mode];
    foreach(['largest-contentful-paint'=>'lcp','cumulative-layout-shift'=>'cls','total-blocking-time'=>'tbt'] as $id=>$label){$s=$l['audits'][$id]['displayValue']??null;$out[$label]=is_string($s)?substr($s,0,64):null;}
    return $out;
}
