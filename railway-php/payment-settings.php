<?php
declare(strict_types=1);

const BUN_QRIS_TYPES=['image/png','image/jpeg','image/webp'];

function bunPaymentGate(): bool {
    $host=strtolower((string)($_SERVER['HTTP_HOST']??''));
    $allowed=array_map('trim',explode(',',strtolower(setting('DONASI_HOSTS'))));
    return setting('DONASI_LIVE')==='1'&&in_array($host,$allowed,true)&&strlen(setting('DONASI_ADMIN_KEY'))>=32&&setting('DB_HOST')!=='';
}
function bunPaymentSettings(): array {
    return query('SELECT banks_json,transfer_enabled,qris_enabled,qris_mime,qris_revision FROM bun_payment_settings WHERE id=1')->fetch()?:[];
}
function bunCleanBanks(mixed $raw): array {
    if(!is_array($raw))return [];
    $banks=[];
    foreach(array_slice($raw,0,5) as $row){
       if(!is_array($row))continue;
       $val=fn($key)=>is_string($row[$key]??null)?trim($row[$key]):'';
       $bank=$val('bank');$account=$val('account');$holder=$val('holder');
       if(!preg_match('/^[^\x00-\x1f\x7f]{2,45}$/uD',$bank)||!preg_match('/^\d{6,30}$/D',$account)||!preg_match('/^[^\x00-\x1f\x7f]{2,120}$/uD',$holder))continue;
       $banks[]=compact('bank','account','holder');
    }
    return $banks;
}
function bunBanksForSettings(array $settings): array {
    return bunCleanBanks(json_decode($settings['banks_json']??setting('DONASI_BANKS_JSON'),true));
}
function bunLegacyQr(): ?string {
    $url=setting('DONASI_QRIS_URL');$parsed=parse_url($url);
    return filter_var($url,FILTER_VALIDATE_URL)&&($parsed['scheme']??'')==='https'&&!isset($parsed['user'])&&!isset($parsed['pass'])?$url:null;
}
function bunPublicPaymentConfig(): array {
    if(!bunPaymentGate())return ['mode'=>'unavailable'];
    $s=bunPaymentSettings();
    $banks=($s['transfer_enabled']??1)?bunBanksForSettings($s):[];
    $qris=null;
    if((int)($s['qris_enabled']??0)===1&&in_array($s['qris_mime']??null,BUN_QRIS_TYPES,true)&&(int)$s['qris_revision']>0)
       $qris='/api/donations?action=qris&v='.(int)$s['qris_revision'];
    elseif(!isset($s['qris_enabled']))$qris=bunLegacyQr();
    if(!$banks&&$qris===null)return ['mode'=>'unavailable'];
    return ['mode'=>'live','banks'=>$banks]+($qris!==null?['qris'=>$qris]:[]);
}
function bunQrisMedia(int $revision,bool $public): ?array {
    if($revision<=0||($public&&!bunPaymentGate()))return null;
    $condition=$public?' AND qris_enabled=1':'';
    $row=query('SELECT qris_mime,qris_image FROM bun_payment_settings WHERE id=1 AND qris_revision=?'.$condition,[$revision])->fetch();
    return $row&&in_array($row['qris_mime'],BUN_QRIS_TYPES,true)&&is_string($row['qris_image'])&&$row['qris_image']!==''?$row:null;
}
function bunStreamQris(?array $q): never {
    if(!$q){http_response_code(404);exit;}
    header('Content-Type: '.$q['qris_mime']);
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('Cross-Origin-Resource-Policy: same-origin');
    echo $q['qris_image'];exit;
}
function bunSavePayment(string $action,int $staffId,int $revision): never {
    $password=is_string($_POST['payment_password']??null)?$_POST['payment_password']:'';
    if(!throttle('payment-'.$staffId,6,900))flash('Terlalu banyak percobaan. Coba lagi nanti.','pengaturan');
    try {
        if($action==='payment-banks'){
           $r=$_POST['banks']??[];$banks=[];$seen=[];
           if(!is_array($r)||count($r)>5)throw new DomainException('Maksimal 5 rekening.');
           foreach($r as $i=>$row){
              if(!is_array($row))throw new DomainException('Format rekening tidak valid.');
              $v=fn($k)=>is_string($row[$k]??null)?trim($row[$k]):'';
              $bank=$v('bank');$account=$v('account');$holder=$v('holder');
              if($bank===''&&$account===''&&$holder==='')continue;
              $account=preg_replace('/[ .-]+/','',$account)??'';
              $clean=bunCleanBanks([compact('bank','account','holder')]);
              if(!$clean)throw new DomainException('Lengkapi nama bank, nomor rekening, dan nama pemilik untuk setiap rekening yang diisi.');
              $key=strtolower($bank).':'.$account;
              if(isset($seen[$key]))throw new DomainException('Ada rekening yang ditulis dua kali.');
              $seen[$key]=true;$banks[]=$clean[0];
           }
           $visible=field('transfer_enabled')==='yes';
           if($visible&&(!$banks||field('verified_target')!=='yes'))throw new DomainException('Isi minimal satu rekening dan konfirmasi bahwa rekening sudah dicocokkan.');
        }elseif($action==='payment-qris'){
           $file=$_FILES['qris_file']??null;$mime=null;$bytes=null;
           if(is_array($file)&&($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
               if(($file['error']??null)!==UPLOAD_ERR_OK||$file['size']<1||$file['size']>2*1024*1024||!is_uploaded_file($file['tmp_name']))throw new DomainException('Unggah gambar QRIS maksimal 2 MB.');
               $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$img=@getimagesize($file['tmp_name']);
               if(!in_array($mime,BUN_QRIS_TYPES,true)||!$img||$img['mime']!==$mime||$img[0]*$img[1]>16000000)throw new DomainException('Gunakan gambar QRIS PNG, JPG, atau WebP yang valid.');
               $bytes=file_get_contents($file['tmp_name']);if(!is_string($bytes)||$bytes==='')throw new DomainException('Gambar QRIS tidak dapat dibaca.');
           }
           $visible=field('qris_enabled')==='yes';
           if($visible&&field('verified_target')!=='yes')throw new DomainException('Konfirmasi bahwa QRIS resmi dan nama merchant sudah dicocokkan.');
        }else{http_response_code(400);exit('Pengaturan tidak tersedia.');}
        db()->beginTransaction();
        $owner=query('SELECT password_hash FROM bun_admin WHERE id=1 FOR UPDATE')->fetch();
        if($staffId>0){
           $access=query('SELECT role,enabled,password_hash,auth_revision FROM bun_staff WHERE id=? FOR UPDATE',[$staffId])->fetch();
           if(!$access||!(int)$access['enabled']||$access['role']!=='superadmin'||(int)$access['auth_revision']!==$revision)throw new DomainException('Akses Superadmin sudah berubah. Masuk ulang.');
        }else{
           $access=$owner;
           if((int)query('SELECT auth_revision FROM bun_admin_profile WHERE id=1')->fetchColumn()!==$revision)throw new DomainException('Sesi Superadmin sudah berubah. Masuk ulang.');
        }
        if(strlen($password)>72||!is_string($access['password_hash']??null)||!password_verify($password,$access['password_hash']))throw new DomainException('Sandi admin tidak cocok.');
        if($action==='payment-banks'){
           query('INSERT INTO bun_payment_settings (id,banks_json,transfer_enabled) VALUES (1,?,?) ON DUPLICATE KEY UPDATE banks_json=VALUES(banks_json),transfer_enabled=VALUES(transfer_enabled)',[json_encode($banks,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),(int)$visible]);
           bunAudit($staffId,'Ubah rekening donasi',null,count($banks).' rekening · transfer '.($visible?'ditandai tampil':'disembunyikan'));
        }else{
           $s=bunPaymentSettings();
           if($visible&&$bytes===null&&!in_array($s['qris_mime']??null,BUN_QRIS_TYPES,true))throw new DomainException('Unggah gambar QRIS sebelum memilih tampil.');
           if($bytes!==null){
              $stmt=db()->prepare('INSERT INTO bun_payment_settings (id,qris_enabled,qris_mime,qris_image,qris_revision) VALUES (1,?,?,?,1) ON DUPLICATE KEY UPDATE qris_enabled=VALUES(qris_enabled),qris_mime=VALUES(qris_mime),qris_image=VALUES(qris_image),qris_revision=qris_revision+1');
              $stmt->bindValue(1,(int)$visible,PDO::PARAM_INT);$stmt->bindValue(2,$mime);$stmt->bindValue(3,$bytes,PDO::PARAM_LOB);$stmt->execute();
           }else query('INSERT INTO bun_payment_settings (id,qris_enabled) VALUES (1,?) ON DUPLICATE KEY UPDATE qris_enabled=VALUES(qris_enabled)',[(int)$visible]);
           bunAudit($staffId,$bytes!==null?'Ganti gambar QRIS':'Ubah tampilan QRIS',null,$visible?'QRIS ditandai tampil':'QRIS disembunyikan');
        }
        db()->commit();
        flash('Pengaturan disimpan. '.(bunPaymentGate()?'Perubahan berlaku pada halaman pembayaran.':'Pembayaran publik tetap tertutup.'),'pengaturan');
    }catch(DomainException $e){if(db()->inTransaction())db()->rollBack();flash($e->getMessage(),'pengaturan');}
    catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
