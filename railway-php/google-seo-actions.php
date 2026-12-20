<?php
declare(strict_types=1);

function bunSeoCacheFresh(?array $r,int $seconds): bool {
    if(!$r)return false;
    return time()-(new DateTimeImmutable($r['time'],new DateTimeZone('UTC')))->getTimestamp()<$seconds;
}
function bunPublishedSeoArticle(int $id): ?array {
    return $id>0?(query('SELECT id,title,slug FROM bun_articles WHERE id=? AND published_at IS NOT NULL',[$id])->fetch()?:null):null;
}
function bunSeoAction(string $action): never {
    $area='analytics&view=integrasi';
    $cfg=bunGoogleConfig();$rev=(int)($cfg['revision']??0);
    try{
        if($action==='google-psi-save'){
            $key=field('psi_key');
            if(!preg_match('/^[A-Za-z0-9_-]{20,150}$/D',$key))throw new DomainException('Format API key PageSpeed tidak valid.');
            bunGoogleWrite(['psi_key'=>bunSeal($key,'psi'),'psi_checked_at'=>null],$rev);bunAudit((int)($_SESSION['staff_id']??0),'Simpan key PageSpeed');flash('API key PageSpeed tersimpan. Jalankan tes untuk memeriksa akses.',$area);
        }
        if($action==='google-psi-remove'){
            bunGoogleWrite(['psi_key'=>null,'psi_checked_at'=>null],$rev);bunAudit((int)($_SESSION['staff_id']??0),'Hapus key PageSpeed');flash('API key PageSpeed dihapus.',$area);
        }
        if($action==='google-gsc-save'){
            $property=bunProperty(field('property_url'));$id=field('client_id');$secret=field('client_secret');
            if($property===null)throw new DomainException('Pilih properti Search Console yang mencakup alamat situs Bunyanun ini.');
            if(!preg_match('/^[A-Za-z0-9_-]{10,190}\.apps\.googleusercontent\.com$/D',$id))throw new DomainException('Gunakan OAuth Client ID dari Google Cloud.');
            $saved=$secret===''&&($cfg['client_id']??'')===$id?($cfg['client_secret']??null):null;
            if(!$saved&&!preg_match('/^[A-Za-z0-9_-]{10,200}$/D',$secret))throw new DomainException('Masukkan Client Secret dari OAuth Client tersebut.');
            bunGoogleWrite(['property_url'=>$property,'client_id'=>$id,'client_secret'=>$saved?:bunSeal($secret,'oauth'),'refresh_token'=>null,'gsc_checked_at'=>null],$rev);
            unset($_SESSION['seo_google']);
            bunAudit((int)($_SESSION['staff_id']??0),'Ubah konfigurasi Search Console');flash('Konfigurasi tersimpan. Pilih Hubungkan Google untuk memberi izin baca.',$area);
        }
        if($action==='google-gsc-remove'||$action==='google-gsc-disconnect'){
            $changes=['refresh_token'=>null,'gsc_checked_at'=>null];
            if($action==='google-gsc-remove')$changes+=['property_url'=>null,'client_id'=>null,'client_secret'=>null];
            bunGoogleWrite($changes,$rev);unset($_SESSION['seo_google']);
            bunAudit((int)($_SESSION['staff_id']??0),'Putuskan atau hapus integrasi Search Console');flash($action==='google-gsc-remove'?'Konfigurasi Google dihapus.':'Koneksi lokal diputus. Izin aplikasi juga bisa dicabut di Akun Google.',$area);
        }
        if($action==='google-gsc-connect'){
            bunGoogleLimit('connect');
            bunGoogleClient($cfg);
            $state=bin2hex(random_bytes(32));
            $verifier=rtrim(strtr(base64_encode(random_bytes(48)),'+/','-_'),'=');
            $challenge=rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'=');
            $_SESSION['seo_google']=['state'=>$state,'verifier'=>$verifier,'until'=>time()+600,'revision'=>$rev];
            $args=['client_id'=>$cfg['client_id'],'redirect_uri'=>bunSeoCallback(),'response_type'=>'code','scope'=>BUN_GSC_SCOPE,'access_type'=>'offline','prompt'=>'consent','state'=>$state,'code_challenge'=>$challenge,'code_challenge_method'=>'S256'];
            header('Location: https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($args,'','&',PHP_QUERY_RFC3986),true,303);exit;
        }
        if($action==='google-oauth-finish'){
            $pending=$_SESSION['seo_google']??null;
            if(($_SERVER['HTTP_ORIGIN']??'')!==bunSeoOrigin()||!is_array($pending)||!hash_equals((string)$pending['state'],field('state'))||(int)$pending['until']<time()||(int)$pending['revision']!==$rev){
                http_response_code(403);exit('Sesi sambungan Google tidak valid. Mulai lagi dari Analitik.');
            }
            unset($_SESSION['seo_google']);
            if(field('oauth_error')!=='')throw new DomainException('Izin Google tidak diberikan.');
            $authCode=field('code');
            if(!preg_match('/^[\x21-\x7e]{1,1800}$/D',$authCode))throw new DomainException('Kode Google tidak tersedia. Mulai sambungan lagi.');
            $token=bunGoogleHttp(BUN_GOOGLE_TOKEN,'POST',bunGoogleClient($cfg)+['code'=>$authCode,'code_verifier'=>$pending['verifier'],'redirect_uri'=>bunSeoCallback(),'grant_type'=>'authorization_code'],null,true);
            if(!is_string($token['access_token']??null)||!is_string($token['refresh_token']??null)||!in_array(BUN_GSC_SCOPE,explode(' ',(string)($token['scope']??'')),true))throw new DomainException('Google tidak memberikan izin baca berkelanjutan. Ulangi pemberian izin.');
            bunGoogleCheckProperty($token['access_token'],$cfg['property_url']);
            bunGoogleWrite(['refresh_token'=>bunSeal($token['refresh_token'],'refresh'),'gsc_checked_at'=>gmdate('Y-m-d H:i:s')],$rev);bunAudit((int)($_SESSION['staff_id']??0),'Hubungkan Search Console');flash('Search Console terhubung dengan izin baca.',$area);
        }
        if($action==='google-gsc-test'){
            bunGoogleLimit('gsc-test');
            bunGoogleCheckProperty(bunGoogleAccess($cfg),$cfg['property_url']);
            query('UPDATE bun_google_seo SET gsc_checked_at=UTC_TIMESTAMP() WHERE id=1 AND revision=?',[$rev]);
            flash('Tes akses Search Console berhasil.',$area);
        }
        if($action==='google-gsc-refresh'){
            $days=(int)field('days');if(!in_array($days,[7,28,90],true))$days=28;
            $area='analytics&view=seo&days='.$days;
            $dates=bunSeoDates($days);$id=$days.':'.$dates['endDate'];
            if(bunSeoCacheFresh(bunSeoCache($cfg,'performance',$id),21600))flash('Data terbaru yang tersimpan ditampilkan.',$area);
            bunGoogleLimit('performance');
            bunSaveSeoCache($cfg,'performance',$id,bunGscPerformance($cfg,$days));flash('Performa pencarian diperbarui.',$area);
        }
        if($action==='google-gsc-inspect'){
            $id=(int)field('article_id');$article=bunPublishedSeoArticle($id);
            $area='analytics&view=seo'.($id>0?'#article-seo-'.$id:'');
            if(!$article)throw new DomainException('Inspeksi hanya tersedia untuk artikel yang sudah terbit.');
            if(bunSeoCacheFresh(bunSeoCache($cfg,'index',(string)$id),86400))flash('Hasil inspeksi terakhir ditampilkan.',$area);
            bunGoogleLimit('inspect',4);$url=bunSeoOrigin().'/artikel/'.$article['slug'];
            bunSaveSeoCache($cfg,'index',(string)$id,bunGscInspect($cfg,$url));flash('Status indeks dari Google diperbarui.',$area);
        }
        if($action==='google-psi-test'||$action==='google-psi-run'){
            $id=$action==='google-psi-test'?0:(int)field('article_id');
            $mode=field('strategy')==='desktop'?'desktop':'mobile';
            $area=$action==='google-psi-test'?'analytics&view=integrasi':'analytics&view=seo'.($id>0?'#article-seo-'.$id:'#uji-pagespeed');
            $url=bunSeoOrigin().'/';
            if($id!==0){$article=bunPublishedSeoArticle($id);if(!$article)throw new DomainException('Pilih artikel yang sudah terbit.');$url=bunSeoOrigin().'/artikel/'.$article['slug'];}
            $cacheId=$id.':'.$mode;
            if($action!=='google-psi-test'&&bunSeoCacheFresh(bunSeoCache($cfg,'psi',$cacheId),3600))flash('Hasil PageSpeed terakhir ditampilkan.',$area);
            bunGoogleLimit('pagespeed');
            bunSaveSeoCache($cfg,'psi',$cacheId,bunPsi($cfg,$url,$mode));
            query('UPDATE bun_google_seo SET psi_checked_at=UTC_TIMESTAMP() WHERE id=1 AND revision=?',[$rev]);
            flash('Tes PageSpeed berhasil. Hasil tersimpan di Dashboard SEO.',$area);
        }
        http_response_code(400);exit('Aksi Google tidak tersedia.');
    }catch(DomainException $e){flash($e->getMessage(),$area);}
}

function bunDashboardRows(): array {
    return query('SELECT a.id,a.slug,a.title,a.on_home,a.published_at,m.seo_score FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id ORDER BY a.updated_at DESC,a.id DESC LIMIT 50')->fetchAll();
}
function bunDashboardTotals(): array {
    return query('SELECT COUNT(*) AS total, COALESCE(SUM(a.published_at IS NOT NULL),0) AS published, COALESCE(SUM(a.published_at IS NOT NULL AND a.on_home=1),0) AS on_home, ROUND(AVG(m.seo_score)) AS average FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id')->fetch()?:[];
}
function bunDashboardCache(array $cfg): array {
    $all=[];
    foreach(query("SELECT cache_id,payload,updated_at FROM bun_seo_cache WHERE revision=? AND updated_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 30 DAY) AND (cache_id LIKE 'index:%' OR cache_id LIKE 'psi:%')",[(int)($cfg['revision']??0)])->fetchAll() as $r){
        $d=json_decode($r['payload'],true);if(is_array($d))$all[$r['cache_id']]=['data'=>$d,'time'=>$r['updated_at']];
    }
    return $all;
}
