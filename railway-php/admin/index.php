<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
require '/opt/bunyanun/article-editor.php';
require '/opt/bunyanun/google-seo.php';
require '/opt/bunyanun/google-seo-actions.php';
require '/opt/bunyanun/admin-team.php';
require '/opt/bunyanun/programs.php';
require '/opt/bunyanun/programs-admin.php';
require '/opt/bunyanun/home-settings.php';
require '/opt/bunyanun/home-settings-admin.php';
header('Cache-Control: no-store, private');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' https:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
$host=setting('BUN_ADMIN_HOST');
if ($host==='' || !hash_equals($host,(string)($_SERVER['HTTP_HOST']??''))) {http_response_code(404);exit('Tidak ditemukan.');}
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_name('__Secure-bunadmin');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
session_start();
if(!empty($_SESSION['started'])&&(time()-(int)$_SESSION['started']>8*3600||time()-(int)($_SESSION['seen']??0)>1800)) {$_SESSION=[];session_regenerate_id(true);}
if(!empty($_SESSION['admin'])) $_SESSION['seen']=time();
$_SESSION['csrf']??=bin2hex(random_bytes(32));
function field(string $key): string {return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';}
function pw(): string {return is_string($_POST['password']??null) ? $_POST['password'] : '';}
function flash(string $msg,string $tab='donasi'): never {$_SESSION['flash']=$msg;header('Location: /admin/?tab='.$tab,true,303);exit;}
function csrf(): void {echo '<input type="hidden" name="csrf" value="'.esc($_SESSION['csrf']).'">';}
function requireCsrf(): void {
    if (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN']!=='https://'.setting('BUN_ADMIN_HOST')) {http_response_code(403);exit('Permintaan ditolak.');}
    if (!hash_equals($_SESSION['csrf'],field('csrf'))) {http_response_code(403);exit('Formulir tidak berlaku. Muat ulang halaman.');}
}
function throttle(string $bucket='setup',int $limit=30,int $window=300): bool {
    $key='auth:'.$bucket.':'.intdiv(time(),$window);
    query('DELETE FROM bun_auth_limits WHERE expires_at<UTC_TIMESTAMP()');
    query('INSERT INTO bun_auth_limits (bucket,tries,expires_at) VALUES (?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 16 MINUTE)) ON DUPLICATE KEY UPDATE tries=tries+1',[$key]);
    return (int)query('SELECT tries FROM bun_auth_limits WHERE bucket=?',[$key])->fetchColumn()<=$limit;
}
function signedIn(int $revision=0,int $staffId=0): void {
   session_regenerate_id(true);
   $_SESSION=['admin'=>true,'staff_id'=>$staffId,'admin_rev'=>$revision,'started'=>time(),'seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];
}
function adminPasswordError(string $value,mixed $confirm): ?string {
    $length=chars($value);
    if($length<6||strlen($value)>72||preg_match('/[\x00-\x1f\x7f]/',$value)||trim($value)==='')return 'Sandi minimal 6 karakter dan maksimal 72 byte.';
    if($length<10&&(!preg_match('/\p{L}/u',$value)||!preg_match('/[\p{N}\p{P}\p{S}]/u',$value)||preg_match('/password|qwerty|1234|admin|bunyan/i',$value)))return 'Sandi 6–9 karakter harus berisi huruf dan angka atau simbol. Hindari pola umum.';
    if(!is_string($confirm)||$value!==$confirm)return 'Ulangi sandi dengan tepat.';
    return null;
}
function slugify(string $value): string {
  $plain=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value);
  return trim(substr(preg_replace('/[^a-z0-9]+/','-',strtolower(is_string($plain)?$plain:'')),0,115),'-')?:'artikel';
}
function money(int|string $v):string {return 'Rp '.number_format((int)$v,0,',','.');}
function donationDate(string $utc): string {
    $date=(new DateTimeImmutable($utc,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Jakarta'));
    $days=[1=>'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
    $months=[1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $days[(int)$date->format('N')].', '.$date->format('j').' '.$months[(int)$date->format('n')].' '.$date->format('Y');
}
function chars(string $str): int {return preg_match_all('/./us',$str)?:0;}
$authorized=!empty($_SESSION['admin']);
$staffId=$authorized?(int)($_SESSION['staff_id']??0):0;
$staff=null;$role='';$allowedTabs=[];$firstLogin=false;
$inviteMode=($_GET['invite']??null)==='1'||($_POST['action']??null)==='staff-activate';
$err='';$blocked=false;
$tab=is_string($_GET['tab']??null)&&in_array($_GET['tab'],['donasi','artikel','analytics','akun','admin','pengaturan','program','tutorial'],true)?$_GET['tab']:'donasi';
$teamSettings=$tab==='admin'||($tab==='pengaturan'&&($_GET['area']??null)==='tim');
$homeSettings=$tab==='pengaturan'&&($_GET['area']??null)==='beranda';
if($tab==='admin')$tab='pengaturan';
$flash=$_SESSION['flash']??'';if(!isset($_GET['guide_image'])&&!($homeSettings&&(($_GET['asset']??null)==='photo'||($_POST['action']??null)==='home-upload')))unset($_SESSION['flash']);
$setupReady=false;
try {
 if($authorized){
    $staff=$staffId>0?bunStaffById($staffId):null;
    $activeRevision=$staffId>0?(int)($staff['auth_revision']??-1):(int)query('SELECT auth_revision FROM bun_admin_profile WHERE id=1')->fetchColumn();
    if((int)($_SESSION['admin_rev']??0)!==$activeRevision||($staffId>0&&(!$staff||!(int)$staff['enabled']||!(int)$staff['activated']))){
       $authorized=false;$_SESSION=[];session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));
       $err='Akses akun berubah. Silakan masuk lagi.';
    }else{
       $role=$staffId>0?$staff['role']:'superadmin';$allowedTabs=[...bunRoleTabs($role),'tutorial'];
       $firstLogin=!empty($staff['first_login']);
       if($firstLogin&&!empty($staff['temp_expired'])){
           $_SESSION=[];session_regenerate_id(true);
           flash('Sandi sementara sudah kedaluwarsa. Minta sandi baru ke Superadmin.','akun');
       }
       if($firstLogin){
           if(isset($_GET['asset'])){http_response_code(403);exit;}
           if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'&&!in_array(field('action'),['account-password','logout'],true)){http_response_code(403);exit('Ganti sandi sementara sebelum membuka menu admin.');}
           if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST'&&$tab!=='akun'){header('Location: /admin/?tab=akun',true,303);exit;}
           $tab='akun';$teamSettings=false;$homeSettings=false;
       }elseif(!isset($_GET['tab'])&&$staffId>0)$tab=$allowedTabs[0]??'akun';
       if(!in_array($tab,$allowedTabs,true)){http_response_code(403);exit('Role Anda tidak memiliki akses ke menu ini.');}
    }
 }
 if($tab==='tutorial'&&isset($_GET['guide_image'])){
    $key=$_GET['guide_image'];
    $guideMenus=['rekening'=>'pengaturan','qris'=>'pengaturan','artikel'=>'artikel','program'=>'program','transaksi'=>'donasi','beranda'=>'pengaturan','tim'=>'pengaturan','analitik'=>'analytics','akun'=>'akun'];
    if(!$authorized||$firstLogin||!is_string($key)||!isset($guideMenus[$key])||!in_array($guideMenus[$key],$allowedTabs,true)){http_response_code(404);exit;}
    $image='/opt/bunyanun/tutorial-shots/'.$key.'.webp';
    if(!is_file($image)){http_response_code(404);exit;}
    header('Content-Type: image/webp');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Content-Length: '.filesize($image));
    readfile($image);exit;
 }
 if($homeSettings&&($_GET['asset']??null)==='photo'){
    if(!$authorized||$role!=='superadmin'){http_response_code(404);exit;}
    bunHomeServePhoto($_GET['id']??null,true);
 }
 if(!$authorized||isset($_POST['action'])){
    $exists=(bool)query('SELECT id FROM bun_admin WHERE id=1')->fetchColumn();
    $setupReady=!$exists && preg_match('/^[0-9a-f]{64}$/D',setting('ADMIN_SETUP_HASH')) && time()<(int)setting('ADMIN_SETUP_UNTIL');
 }
 if (($_SERVER['REQUEST_METHOD']??'')==='POST'){
   $action=field('action');
   if($action!=='google-oauth-finish')requireCsrf();
   if($authorized&&!bunCanAct($role,$action)){http_response_code(403);exit('Role Anda tidak diizinkan melakukan tindakan ini.');}
   if($action==='staff-activate'&&!$authorized){
      if(!throttle('invite',8,900)){http_response_code(429);$err='Terlalu banyak percobaan aktivasi. Coba lagi nanti.';}
      elseif(($problem=adminPasswordError(pw(),$_POST['confirm']??null))!==null)$err=$problem;
      elseif(($member=bunActivateStaff(field('invite_code'),pw()))!==null){signedIn($member['auth_revision'],$member['id']);flash('Akun admin sudah aktif.',bunRoleTabs($member['role'])[0]);}
      else $err='Undangan tidak berlaku, sudah dipakai, atau sudah kedaluwarsa.';
   } elseif ($action==='setup'&&!$authorized){
      if (!throttle()) {http_response_code(429);$err='Terlalu banyak percobaan. Coba lagi sebentar.';}
      elseif(!$setupReady||!hash_equals(setting('ADMIN_SETUP_HASH'),hash('sha256',field('setup_code')))) $err='Tautan penyiapan tidak berlaku.';
      elseif(($problem=adminPasswordError(pw(),$_POST['confirm']??null))!==null) $err=$problem;
      else {
         try {query('INSERT INTO bun_admin (id,password_hash) VALUES (1,?)',[password_hash(pw(),PASSWORD_DEFAULT)]);}
         catch(PDOException $e){if((int)($e->errorInfo[1]??0)===1062){http_response_code(409);exit('Admin sudah dibuat. Muat ulang halaman.');}throw $e;}
         signedIn();flash('Akses admin sudah aktif.');
      }
   } elseif($action==='login'&&!$authorized){
      $mail=strtolower(field('login_email'));
      $loginKey=$mail===''?'owner':substr(hash('sha256',$mail),0,16);
      if(!throttle('login',15,900)||!throttle('identity-'.$loginKey,6,900)){http_response_code(429);$err='Terlalu banyak percobaan. Coba lagi nanti.';}
      else{
        $owner=query('SELECT a.password_hash,COALESCE(p.auth_revision,0) AS auth_revision,p.email FROM bun_admin a LEFT JOIN bun_admin_profile p ON p.id=a.id WHERE a.id=1')->fetch();
        $isOwner=$mail===''||($owner&&is_string($owner['email'])&&strtolower($owner['email'])===$mail);
        $auth=$isOwner?$owner:query('SELECT s.id,s.role,s.password_hash,s.auth_revision,f.staff_id IS NOT NULL AS first_login,COALESCE(f.expires_at<=UTC_TIMESTAMP(),0) AS temp_expired FROM bun_staff s LEFT JOIN bun_staff_first_login f ON f.staff_id=s.id WHERE s.email=? AND s.enabled=1',[$mail])->fetch();
        $hash=$auth['password_hash']??'$2y$10$YS.m9EoGoJo6YUKdg9MOduvXArfgZUzkso7A0Unr.AG.FH3gh34Pa';
        if(strlen(pw())<=72&&password_verify(pw(),$hash)&&is_string($auth['password_hash']??null)){
           if(!empty($auth['temp_expired']))flash('Sandi sementara sudah kedaluwarsa. Minta sandi baru ke Superadmin.','akun');
           $id=$isOwner?0:(int)$auth['id'];bunAudit($id,'Masuk panel admin');
           signedIn((int)$auth['auth_revision'],$id);
           if($tab==='tutorial'&&empty($auth['first_login'])){
              $_SESSION['flash']='Berhasil masuk.';header('Location: /tutorial',true,303);exit;
           }
           flash('Berhasil masuk.',$isOwner?'donasi':(!empty($auth['first_login'])?'akun':bunRoleTabs($auth['role'])[0]));
        }
        $err='Email atau sandi tidak valid.';
      }
   } elseif(!$authorized) {http_response_code(403);exit('Masuk sebagai admin terlebih dahulu.');}
   elseif($action==='home-upload'){bunHomeUpload();}
   elseif(in_array($action,['home-preview','home-draft','home-publish'],true)){bunHomeAction($action,$staffId,(int)($_SESSION['admin_rev']??0));}
   elseif($action==='program-save'){bunProgramSave($staffId,(int)($_SESSION['admin_rev']??0));}
   elseif(str_starts_with($action,'payment-')){bunSavePayment($action,$staffId,(int)($_SESSION['admin_rev']??0));}
   elseif(str_starts_with($action,'team-')){bunStaffAdminAction($action,$staffId,(int)($_SESSION['admin_rev']??0));}
   elseif($action==='logout'){
      bunAudit($staffId,'Keluar panel admin');
      $_SESSION=[]; session_regenerate_id(true);session_destroy();
      setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
      header('Location: /admin/',true,303);exit;
   } elseif($action==='account-profile'){
      $tab='akun';$name=field('name');$email=field('email');$wa=field('whatsapp');
      $wa=preg_replace('/[\s().-]+/u','',$wa)??'';
      if(chars($name)<2||chars($name)>90||preg_match('/[\x00-\x1f\x7f]/',$name))$err='Isi nama admin, 2–90 karakter.';
      elseif(($staffId>0||$email!=='')&&(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)))$err='Periksa alamat email.';
      elseif($wa!==''&&!preg_match('/^\+?[0-9]{8,15}$/D',$wa))$err='Masukkan nomor WhatsApp yang valid.';
      elseif($staffId>0&&strtolower($email)!==($staff['email']??'')&&!throttle('mail-change-'.$staffId,5,900))$err='Terlalu banyak percobaan ganti email. Coba nanti.';
      else {
         try {
           db()->beginTransaction();
           query('SELECT id FROM bun_admin WHERE id=1 FOR UPDATE')->fetchColumn();
           $normalized=strtolower($email);$ownerMail=strtolower((string)query('SELECT email FROM bun_admin_profile WHERE id=1')->fetchColumn());
           if(($staffId>0&&$normalized===$ownerMail)||($email!==''&&query('SELECT id FROM bun_staff WHERE email=? AND id<>?',[$normalized,$staffId])->fetchColumn()))throw new DomainException('Email ini sudah dipakai.');
           $changedEmail=false;
           if($staffId>0){
               $row=query('SELECT email,password_hash FROM bun_staff WHERE id=? FOR UPDATE',[$staffId])->fetch();
               $changedEmail=$normalized!==$row['email'];
               if($changedEmail){
                   $current=is_string($_POST['profile_password']??null)?$_POST['profile_password']:'';
                   if(strlen($current)>72||!password_verify($current,$row['password_hash']))throw new DomainException('Konfirmasi sandi saat mengganti email masuk.');
               }
               query('UPDATE bun_staff SET display_name=?,email=?,whatsapp=?,auth_revision=auth_revision+? WHERE id=?',[$name,$normalized,$wa?:null,(int)$changedEmail,$staffId]);
               $revision=(int)query('SELECT auth_revision FROM bun_staff WHERE id=?',[$staffId])->fetchColumn();
           }else query('INSERT INTO bun_admin_profile (id,display_name,email,whatsapp) VALUES (1,?,?,?) ON DUPLICATE KEY UPDATE display_name=VALUES(display_name),email=VALUES(email),whatsapp=VALUES(whatsapp)',[$name,$normalized?:null,$wa?:null]);
           bunAudit($staffId,'Simpan profil sendiri');
           db()->commit();
           if($changedEmail)signedIn($revision,$staffId);
           flash('Profil admin sudah disimpan.','akun');
         }catch(DomainException $e){if(db()->inTransaction())db()->rollBack();$err=$e->getMessage();}
         catch(Throwable $e){if(db()->inTransaction())db()->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)$err='Email ini sudah dipakai.';else throw $e;}
      }
   } elseif($action==='account-password'){
      $tab='akun';$current=is_string($_POST['current_password']??null)?$_POST['current_password']:'';
      $err=adminPasswordError(pw(),$_POST['confirm']??null)??'';
      if($firstLogin&&$err===''&&chars(pw())<12)$err='Sandi pribadi minimal 12 karakter.';
      if($err===''&&pw()===$current)$err='Gunakan sandi baru yang berbeda dari sandi sekarang.';
      if($err===''&&!throttle('password-change-'.$staffId,5,900)){http_response_code(429);$err='Terlalu banyak percobaan ganti sandi. Coba nanti.';}
      if($err===''){
          try {
            db()->beginTransaction();
            $hash=$staffId>0?query('SELECT password_hash FROM bun_staff WHERE id=? AND enabled=1 FOR UPDATE',[$staffId])->fetchColumn():query('SELECT password_hash FROM bun_admin WHERE id=1 FOR UPDATE')->fetchColumn();
            if(!is_string($hash)||strlen($current)>72||!password_verify($current,$hash)){db()->rollBack();$err='Sandi lama tidak cocok.';}
            else {
              if($staffId>0){
                 query('UPDATE bun_staff SET password_hash=?,auth_revision=auth_revision+1 WHERE id=?',[password_hash(pw(),PASSWORD_DEFAULT),$staffId]);
                 if($firstLogin)query('DELETE FROM bun_staff_first_login WHERE staff_id=?',[$staffId]);
                 $revision=(int)query('SELECT auth_revision FROM bun_staff WHERE id=?',[$staffId])->fetchColumn();
              }else{
                 query('UPDATE bun_admin SET password_hash=? WHERE id=1',[password_hash(pw(),PASSWORD_DEFAULT)]);
                 query('INSERT INTO bun_admin_profile (id,auth_revision) VALUES (1,1) ON DUPLICATE KEY UPDATE auth_revision=auth_revision+1');
                 $revision=(int)query('SELECT auth_revision FROM bun_admin_profile WHERE id=1')->fetchColumn();
              }
              bunAudit($staffId,'Ganti sandi sendiri');
              db()->commit();signedIn($revision,$staffId);
              flash('Sandi diganti. Sesi admin lain sudah dikeluarkan.','akun');
            }
          } catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
      }
   } elseif($action==='article-seo'){
      $slug=field('slug')?:bunSlug(field('title'));
      $p=['title'=>field('title'),'excerpt'=>field('excerpt'),'body'=>field('body'),'slug'=>$slug,'seo_title'=>field('seo_title'),'cover'=>field('has_cover')==='yes','cover_alt'=>field('cover_alt'),'focus_keyword'=>field('focus_keyword'),'host'=>$host,'formatted'=>field('format_article')==='yes'];
      if(strlen($p['body'])>60000){http_response_code(413);exit;}
      $result=bunSeo($p);
      if(field('preview')==='yes')$result['html']=bunArticleHtml($p['body'],$p['formatted']);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);exit;
   } elseif($action==='article-save'){
      $id=(int)field('id');$title=field('title');$excerpt=field('excerpt');$body=field('body');$cover=field('cover');
      $seoTitle=field('seo_title');$category=field('category');$keyword=field('focus_keyword');$alt=field('cover_alt');
      $slugInput=field('slug');$slug=$slugInput?:bunSlug($title);
      $formatted=field('format_article')==='yes';
      $now=field('publication')==='publish';$onHome=field('on_home')==='yes';
      $existing=$id>0?query('SELECT slug,cover_url FROM bun_articles WHERE id=?',[$id])->fetch():null;
      if($id>0&&!$existing)flash('Artikel tidak ditemukan.','artikel');
      if($existing)$slug=$existing['slug'];
      $file=$_FILES['cover_file']??null;$upload=null;$mime=null;
      if(is_array($file)&&($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
         if($file['error']!==UPLOAD_ERR_OK||$file['size']<1||$file['size']>3*1024*1024||!is_uploaded_file($file['tmp_name']))$err='Foto sampul maksimal 3 MB.';
         else {
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $size=getimagesize($file['tmp_name']);
            if(!in_array($mime,['image/jpeg','image/png','image/webp','image/avif'],true)||!$size||($size['mime']??null)!==$mime||$size[0]*$size[1]>24000000)$err='Pakai foto JPG, PNG, WebP, atau AVIF yang valid.';
            else {$upload=file_get_contents($file['tmp_name']);if(!is_string($upload)||$upload==='')$err='Foto sampul tidak dapat dibaca.';}
         }
      }
      $useSaved=field('keep_cover')==='yes'&&$existing&&(bool)preg_match('~^/artikel-media/\d+$~D',(string)$existing['cover_url']);
      if($cover!==''&&!validCover($cover))$err='Gunakan tautan HTTPS yang valid untuk foto sampul.';
      if(chars($title)<3||chars($title)>140||chars($excerpt)>280||chars($body)<5||strlen($body)>60000||chars($seoTitle)>140||chars($category)>100||chars($keyword)>120||chars($alt)>200)$err='Periksa judul, isi, dan batas panjang kolom artikel.';
      if($id===0&&$slugInput!==''&&!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slugInput))$err='Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.';
      if($id===0&&strlen($slug)>115)$err='Slug maksimal 115 karakter.';
      if($id===0&&$slug==='')$slug='artikel-'.bin2hex(random_bytes(4));
      if($id===0&&$err===''&&query('SELECT id FROM bun_articles WHERE slug=?',[$slug])->fetchColumn()){
         if($slugInput!=='')$err='Slug sudah digunakan. Pilih alamat artikel lain.';
         else $slug=substr($slug,0,106).'-'.bin2hex(random_bytes(4));
      }
      if($err===''){
         try {
            db()->beginTransaction();
            $target=$cover?:($useSaved?$existing['cover_url']:null);
            if($id>0)query('UPDATE bun_articles SET title=?,excerpt=?,body=?,cover_url=?,on_home=?,published_at=IF(?,COALESCE(published_at,UTC_TIMESTAMP()),NULL),updated_at=UTC_TIMESTAMP() WHERE id=?',[$title,$excerpt,$body,$target,(int)$onHome,(int)$now,$id]);
            else {
                query('INSERT INTO bun_articles (slug,title,excerpt,body,cover_url,on_home,published_at) VALUES (?,?,?,?,?,?,IF(?,UTC_TIMESTAMP(),NULL))',[$slug,$title,$excerpt,$body,$target,(int)$onHome,(int)$now]);
                $id=(int)db()->lastInsertId();
            }
            if(is_string($upload)&&$upload!==''){
               $q=db()->prepare('INSERT INTO bun_article_media (article_id,mime,image) VALUES (?,?,?) ON DUPLICATE KEY UPDATE mime=VALUES(mime),image=VALUES(image)');
               $q->bindValue(1,$id,PDO::PARAM_INT);$q->bindValue(2,$mime);$q->bindValue(3,$upload,PDO::PARAM_LOB);$q->execute();
               $target='/artikel-media/'.$id;
               query('UPDATE bun_articles SET cover_url=? WHERE id=?',[$target,$id]);
            }elseif(!$useSaved||$cover!=='')query('DELETE FROM bun_article_media WHERE article_id=?',[$id]);
            $score=bunSeo(['title'=>$title,'excerpt'=>$excerpt,'body'=>$body,'slug'=>$slug,'seo_title'=>$seoTitle,'cover'=>$target,'cover_alt'=>$alt,'focus_keyword'=>$keyword,'host'=>$host,'formatted'=>$formatted])['score'];
            query('INSERT INTO bun_article_meta (article_id,category,seo_title,focus_keyword,cover_alt,formatted,seo_score) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE category=VALUES(category),seo_title=VALUES(seo_title),focus_keyword=VALUES(focus_keyword),cover_alt=VALUES(cover_alt),formatted=VALUES(formatted),seo_score=VALUES(seo_score)',[$id,$category,$seoTitle,$keyword,$alt,(int)$formatted,$score]);
            bunAudit($staffId,$now?'Terbitkan artikel':'Simpan artikel sebagai draf',null,'Artikel #'.$id.' · '.$title);
            db()->commit();
            flash($now?'Artikel diterbitkan.':'Draf artikel disimpan.','artikel&edit='.$id);
         }catch(Throwable $e){
            if(db()->inTransaction())db()->rollBack();
            if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062){$err='Slug baru saja digunakan. Coba alamat lain.';$id=0;}
            else throw $e;
         }
      }
      $tab='artikel';
   } elseif(str_starts_with($action,'google-')){
      bunSeoAction($action);
   } elseif($action==='analytics-save'){
      $enabled=field('enabled')==='yes';$id=strtoupper(field('ga_id'));
      if($id!==''&&!preg_match('/^G-[A-Z0-9]{4,20}$/D',$id))flash('Masukkan Measurement ID GA4 dengan format G-…','analytics');
      query('INSERT INTO bun_analytics_settings (id,enabled,ga_id) VALUES (1,?,?) ON DUPLICATE KEY UPDATE enabled=?,ga_id=?',[(int)$enabled,$id?:null,(int)$enabled,$id?:null]);
      bunAudit($staffId,'Simpan pengaturan GA4');
      flash('Pengaturan analitik disimpan.','analytics');
   } else {http_response_code(400);exit('Aksi tidak tersedia.');}
 }
 if($authorized&&$tab==='donasi'){
    $totals=query("SELECT COUNT(*) AS total, COALESCE(SUM(amount),0) AS received FROM bun_donations WHERE status='verified'")->fetch();
    $usage=query('SELECT SUM(amount) AS used FROM bun_donation_usage')->fetch();
    $matched=(int)$totals['total'];$perPage=25;$lastPage=max(1,(int)ceil($matched/$perPage));
    $rawPage=$_GET['p']??'1';$page=is_string($rawPage)&&ctype_digit($rawPage)?max(1,min($lastPage,(int)$rawPage)):1;
    $offset=($page-1)*$perPage;
    $rows=query("SELECT d.payer,d.email,d.whatsapp,d.created_at,d.amount,p.title AS program_title FROM bun_donations d LEFT JOIN bun_donation_program_links l ON l.donation_id=d.id LEFT JOIN bun_programs p ON p.id=l.program_id WHERE d.status='verified' ORDER BY d.created_at DESC,d.id DESC LIMIT $perPage OFFSET $offset")->fetchAll();
 }
 if($tab==='artikel'&&($_GET['asset']??null)==='cover'){
    if(!$authorized){http_response_code(404);exit;}
    $id=$_GET['id']??null;
    if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,9}$/D',$id)){http_response_code(404);exit;}
    $asset=query("SELECT m.mime,m.image FROM bun_article_media m JOIN bun_articles a ON a.id=m.article_id WHERE a.id=? AND a.cover_url=CONCAT('/artikel-media/',a.id)",[(int)$id])->fetch();
    if(!$asset||!in_array($asset['mime'],['image/jpeg','image/png','image/webp','image/avif'],true)){http_response_code(404);exit;}
    header('X-Content-Type-Options: nosniff');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Content-Type: '.$asset['mime']);
    header('Content-Length: '.strlen($asset['image']));
    echo $asset['image'];exit;
 }
 if($authorized&&$tab==='artikel'){
    $list=query('SELECT a.id,a.slug,a.title,a.on_home,a.published_at,a.updated_at,a.cover_url,m.category,m.seo_score FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id ORDER BY a.updated_at DESC,a.id DESC LIMIT 100')->fetchAll();
    $editId=(int)($_GET['edit']??0);
    $edit=$editId>0?query('SELECT a.*,m.category,m.seo_title,m.focus_keyword,m.cover_alt,m.formatted FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id WHERE a.id=?',[$editId])->fetch():[];
    if($err&&field('action')==='article-save') $edit=['id'=>(int)field('id'),'title'=>field('title'),'excerpt'=>field('excerpt'),'body'=>field('body'),'slug'=>$existing['slug']??field('slug'),'cover_url'=>$existing&&$useSaved&&field('cover')===''?$existing['cover_url']:field('cover'),'category'=>field('category'),'seo_title'=>field('seo_title'),'focus_keyword'=>field('focus_keyword'),'cover_alt'=>field('cover_alt'),'formatted'=>field('format_article')==='yes','on_home'=>field('on_home')==='yes','published_at'=>field('publication')==='publish'?true:null];
 }
 if($authorized&&$tab==='program'){
    if(($_GET['asset']??null)==='cover'){
       $previewId=is_string($_GET['id']??null)&&preg_match('/^[1-9][0-9]{0,9}$/D',$_GET['id'])?(int)$_GET['id']:0;
       $row=$previewId?query('SELECT mime,image FROM bun_program_media WHERE program_id=?',[$previewId])->fetch():false;
       if(!$row||!in_array($row['mime'],BUN_PROGRAM_IMAGES,true)){http_response_code(404);exit;}
       header('X-Content-Type-Options: nosniff');header('Content-Type: '.$row['mime']);header('Content-Length: '.strlen($row['image']));echo $row['image'];exit;
    }
    $pick=$_GET['filter']??null;$programFilter=is_string($pick)&&isset(BUN_PROGRAM_STATUS[$pick])?$pick:'all';
    $where=$programFilter==='all'?'':' WHERE state=?';$args=$where?[$programFilter]:[];
    $programPages=max(1,(int)ceil((int)query("SELECT COUNT(*) FROM bun_programs$where",$args)->fetchColumn()/25));
    $num=$_GET['p']??'1';$programPage=is_string($num)&&ctype_digit($num)?max(1,min($programPages,(int)$num)):1;$programOffset=($programPage-1)*25;
    $programRows=query("SELECT id,slug,title,state,listed,has_image,legacy_cover,revision FROM bun_programs$where ORDER BY updated_at DESC,id DESC LIMIT 25 OFFSET $programOffset",$args)->fetchAll();
    $pickId=$_GET['edit']??null;
    $programEdit=is_string($pickId)&&preg_match('/^[1-9][0-9]{0,9}$/D',$pickId)?query('SELECT * FROM bun_programs WHERE id=?',[(int)$pickId])->fetch():(($_GET['new']??null)==='1'?[]:null);
 }
 if($authorized&&$tab==='pengaturan'&&$teamSettings){
     $adminRows=query('SELECT s.id,s.display_name,s.email,s.role,s.enabled,s.password_hash IS NOT NULL AS activated,f.staff_id IS NOT NULL AS first_login,COALESCE(f.expires_at<=UTC_TIMESTAMP(),0) AS temp_expired FROM bun_staff s LEFT JOIN bun_staff_first_login f ON f.staff_id=s.id ORDER BY s.id DESC LIMIT 200')->fetchAll();
     $ownerProfile=query('SELECT display_name,email FROM bun_admin_profile WHERE id=1')->fetch()?:[];
     $adminTab=($_GET['view']??null)==='riwayat'?'riwayat':'akun';
     $today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
     $picked=is_string($_GET['day']??null)?$_GET['day']:$today;
     $auditDay=$picked==='semua'?'semua':(bunAuditDay($picked)?$picked:$today);
     $audit=bunStaffHistory($auditDay,(int)($_GET['p']??1));
     $inviteLink=$_SESSION['team_invite']??null;unset($_SESSION['team_invite']);
 }
 if($authorized&&$homeSettings){
    $homeRecord=bunHomeSettings();
    $homeEdit=$_SESSION['home_form']??bunHomeDecode($homeRecord['draft']??$homeRecord['published']??null);
    unset($_SESSION['home_form']);
    $homePrograms=bunHomeEligiblePrograms();
    $homeArticles=bunHomeEligibleArticles();
 }
 if($authorized&&$tab==='pengaturan'&&!$teamSettings&&!$homeSettings){
     $payment=bunPaymentSettings();$banks=bunBanksForSettings($payment);
     $publicPayment=bunPublicPaymentConfig();
     if(($_GET['asset']??null)==='qris'){
         $rev=is_string($_GET['v']??null)&&(bool)preg_match('/^[1-9][0-9]{0,9}$/D',$_GET['v'])?(int)$_GET['v']:0;
         bunStreamQris(bunQrisMedia($rev,false));
     }
 }
 if($authorized&&$tab==='akun'){
     $profile=$staffId>0?($staff??[]):(query('SELECT display_name,email,whatsapp FROM bun_admin_profile WHERE id=1')->fetch()?:[]);
     if($err&&field('action')==='account-profile')$profile=['display_name'=>field('name'),'email'=>field('email'),'whatsapp'=>field('whatsapp')];
 }
 if($authorized&&$tab==='analytics'){
    $view=is_string($_GET['view']??null)&&in_array($_GET['view'],['ringkasan','seo','integrasi'],true)?$_GET['view']:'ringkasan';
    if($view==='integrasi'&&$role!=='superadmin'){http_response_code(403);exit('Integrasi Google hanya untuk Superadmin.');}
    if($view==='ringkasan'){
       $aset=analyticsSettings();
       $stats=query('SELECT page, SUM(views) AS total FROM bun_traffic_daily WHERE traffic_day>=DATE_SUB(DATE(DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 HOUR)),INTERVAL 6 DAY) GROUP BY page')->fetchAll();
    }else{
       $gcfg=bunGoogleConfig();$gReady=bunSeoKey()!==null;
       $gConnected=bunProperty($gcfg['property_url']??'')!==null&&bunUnseal($gcfg['refresh_token']??null,'refresh')!==null;
       $gPsi=bunUnseal($gcfg['psi_key']??null,'psi')!==null;
       if($view==='seo'){
          $days=(int)($_GET['days']??28);if(!in_array($days,[7,28,90],true))$days=28;
          $dates=bunSeoDates($days);$range=$gConnected?bunSeoCache($gcfg,'performance',$days.':'.$dates['endDate']):null;
          $seoRows=bunDashboardRows();$seoTotals=bunDashboardTotals();$seoCache=bunDashboardCache($gcfg);
       }
    }
 }
}catch(Throwable $e){http_response_code(503);$blocked=true;error_log('Bunyanun admin unavailable');}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Admin Bunyanun Marshush</title><link rel="icon" type="image/svg+xml" href="/v3/assets/bunyanun-favicon.svg"><link rel="stylesheet" href="/admin/style.css?v=20"><script src="/admin/setup.js?v=4" defer></script>
</head><body><header class="top"><div class="top-inner"><a href="/admin/" class="brand"><img src="/v3/assets/logo-bunyanun-marshush.jpg" alt="Admin Pesantren Bunyanun Marshush" width="899" height="182"></a><?php if($authorized&&!$blocked&&!$firstLogin):?><a href="/tutorial" class="site-link" <?=$tab==='tutorial'?'aria-current="page"':''?>>Tutorial</a><?php elseif($authorized&&!$blocked):?><a href="/admin/?tab=akun#sandi" class="site-link">Ganti sandi</a><?php else:?><a href="/" class="site-link">Lihat situs <span aria-hidden="true">↗</span></a><?php endif;?></div></header>
<main class="<?=$authorized&&!$blocked?'admin-shell':'auth-shell'?>">
<?php if($blocked):?><section class="panel"><h1>Admin belum tersedia</h1><p>Coba muat ulang sebentar lagi.</p></section>
<?php elseif(!$authorized):?>
<section class="panel auth"><p class="eyebrow">Panel pengurus</p><h1><?= $inviteMode?'Aktifkan akun admin':($setupReady?'Buat akses admin':'Masuk admin') ?></h1>
<?php if($err||$flash):?><p class="error" role="alert"><?=esc($err?:$flash)?></p><?php endif;?>
<form method="post" action="<?=$inviteMode?'/admin/?invite=1':($tab==='tutorial'?'/tutorial':'/admin/') ?>"><?php csrf(); ?><input type="hidden" name="action" value="<?=$inviteMode?'staff-activate':($setupReady?'setup':'login')?>">
<?php if($inviteMode):?><p>Buat sandi Anda. Setelah aktif, masuk memakai email yang didaftarkan Superadmin.</p><label>Kode undangan<input id="invite-code" name="invite_code" type="password" maxlength="64" autocomplete="off" required></label><?php elseif(!$setupReady):?><label>Email admin <small>(akun tim; akun pemilik boleh dikosongkan)</small><input name="login_email" type="email" autocomplete="username" maxlength="254" value="<?=esc(field('login_email'))?>"></label><?php endif;?>
<?= $setupReady&&!$inviteMode?'<p>Pakai tautan sekali pakai dan buat sandi pengurus.</p><label>Kode penyiapan<input id="setup-code" type="password" name="setup_code" autocomplete="off" required maxlength="80"></label>':'' ?>
<label>Sandi <input name="password" type="password" required maxlength="72" <?= ($setupReady||$inviteMode)?'minlength="6" autocomplete="new-password"':'autocomplete="current-password"' ?>></label>
<?php if($setupReady||$inviteMode):?><label>Ulangi sandi <input name="confirm" type="password" minlength="6" maxlength="72" autocomplete="new-password" required></label><?php endif;?>
<?php if($setupReady||$inviteMode):?><p class="muted account-help">Minimal 6 karakter. Untuk 6–9 karakter, gunakan huruf dan angka atau simbol. Sandi yang lebih panjang lebih baik.</p><?php endif;?>
<button><?=$inviteMode?'Aktifkan akun':($setupReady?'Buat akses':'Masuk')?></button></form></section>
<?php else: ?>
<header class="page-heading"><h1><?=esc(['donasi'=>'Donasi','artikel'=>'Artikel','analytics'=>'Analitik','akun'=>'Akun saya','program'=>'Program','pengaturan'=>'Pengaturan','tutorial'=>'Tutorial'][$tab])?></h1></header>
<?php if($flash):?><p class="notice" role="status"><?=esc($flash)?></p><?php endif; ?>
<?php if($err):?><p class="error" role="alert"><?=esc($err)?></p><?php endif; ?>
<?php if($tab==='donasi'):?>
<section class="stats report-stats" aria-label="Ringkasan laporan donasi">
  <div><small>Total donasi masuk</small><strong><?=esc(money($totals['received']))?></strong><small><?=esc(number_format($matched,0,',','.'))?> transaksi terkonfirmasi</small></div>
  <div><small>Donasi yang digunakan</small><strong class="<?=isset($usage['used'])?'':'report-unrecorded'?>"><?=isset($usage['used'])?esc(money($usage['used'])):'Belum tercatat'?></strong></div>
</section>
<section class="panel"><h2 id="donation-table-title">Daftar transaksi donasi</h2>
<p>Hanya donasi yang sudah terkonfirmasi masuk. Hari dan tanggal dalam WIB.</p>
<?php if(!$rows):?><p class="empty">Belum ada donasi masuk yang terkonfirmasi.</p><?php else: ?>
<p class="report-scroll-note" id="donation-scroll-note">Geser tabel ke samping untuk melihat seluruh kolom.</p>
<div class="report-table-wrap" tabindex="0" role="region" aria-labelledby="donation-table-title" aria-describedby="donation-scroll-note">
<table class="report-table">
<thead><tr><th scope="col">No.</th><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">WhatsApp</th><th scope="col">Hari dan tanggal</th><th scope="col">Jumlah donasi</th></tr></thead>
<tbody><?php foreach($rows as $i=>$r):?><tr>
<td><?=esc($offset+$i+1)?></td><th scope="row"><?=esc($r['payer'])?><?php if($r['program_title']):?><small class="muted report-program"><?=esc($r['program_title'])?></small><?php endif;?></th><td><?=esc($r['email']?:'—')?></td><td><?=esc($r['whatsapp']?:'—')?></td><td><?=esc(donationDate($r['created_at']))?></td><td><?=esc(money($r['amount']))?></td>
</tr><?php endforeach;?></tbody></table>
</div>
<nav class="actions report-pagination" aria-label="Halaman transaksi">
<span class="muted"><?=esc($offset+1)?>–<?=esc($offset+count($rows))?> dari <?=esc($matched)?> transaksi</span>
<?php if($page>1): ?><a href="?tab=donasi&amp;p=<?=$page-1?>" rel="prev">Sebelumnya</a><?php endif; ?>
<?php if($page<$lastPage): ?><a href="?tab=donasi&amp;p=<?=$page+1?>" rel="next">Berikutnya</a><?php endif; ?>
</nav>
<?php endif; ?>
</section>
<?php elseif($tab==='artikel'):?>
<div class="editor-stack">
<section class="panel" id="katalog-artikel">
 <div class="seo-section-title"><h2>Daftar artikel</h2><a class="program-add" href="/admin/?tab=artikel&amp;new=1#artikel-edit">Tulis artikel</a></div>
 <p>Kelola draf, artikel terbit, dan artikel yang tampil di beranda.</p>
 <?php if(!$list):?><p class="empty">Belum ada artikel. Klik Tulis artikel untuk mulai.</p><?php else:?>
 <div class="program-admin-grid">
 <?php foreach($list as $r):
    $cover=(string)($r['cover_url']??'');
    if($cover==='/artikel-media/'.(int)$r['id'])$cover='/admin/?tab=artikel&asset=cover&id='.(int)$r['id'];
    elseif(!validCover($cover))$cover='';
 ?>
 <article class="program-admin-card">
  <div class="program-admin-cover"><?php if($cover!==''):?><img src="<?=esc($cover)?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"><?php else:?><span>Belum ada foto</span><?php endif;?></div>
  <div class="program-admin-body">
   <span class="program-admin-status" data-state="<?=$r['published_at']?'published':'draft'?>"><?=$r['published_at']?'Terbit':'Draf'?></span>
   <h3><?=esc($r['title'])?></h3>
   <?php if(!empty($r['category'])):?><small class="program-admin-visibility"><?=esc($r['category'])?></small><?php endif;?>
   <?php if($r['published_at']&&$r['on_home']):?><small class="program-admin-visibility" title="Ditandai untuk beranda">Beranda</small><?php endif;?>
   <span class="program-admin-status">SEO: <?=isset($r['seo_score'])?esc($r['seo_score']).'/100':'belum dinilai'?></span>
   <div class="program-admin-actions">
    <a class="program-admin-edit" href="/admin/?tab=artikel&amp;edit=<?=(int)$r['id']?>#artikel-edit">Edit</a>
    <?php if($r['published_at']):?><a href="/artikel/<?=esc($r['slug'])?>">Lihat <span aria-hidden="true">↗</span></a><?php endif;?>
   </div>
  </div>
 </article>
 <?php endforeach;?>
 </div>
 <?php endif;?>
</section>
<?php if($edit||($_GET['new']??null)==='1'):?>
<section class="panel" id="artikel-edit"><h2><?= !empty($edit['id'])?'Edit artikel':'Tulis artikel baru' ?></h2>
<p>Tulis, cek skor SEO, lalu simpan sebagai draf atau terbitkan ke situs.</p>
<form id="article-form" method="post" action="/admin/?tab=artikel" enctype="multipart/form-data" data-origin="<?=esc('https://'.$host)?>"><?php csrf();?><input type="hidden" name="action" value="article-save"><input type="hidden" name="id" value="<?=esc($edit['id']??0)?>">
<label>Judul artikel<input name="title" required minlength="3" maxlength="140" value="<?=esc($edit['title']??'')?>"></label>
<details class="compact-fold"><summary>Detail SEO &amp; kategori</summary><div class="fold-body">
<label>Kategori <small>(opsional)</small><input name="category" maxlength="100" value="<?=esc($edit['category']??'')?>" placeholder="Contoh: Kabar Pesantren"></label>
<label>Judul SEO <small>(opsional)</small><input name="seo_title" maxlength="140" value="<?=esc($edit['seo_title']??'')?>" placeholder="Kosongkan untuk memakai judul artikel"></label>
<label>Ringkasan / deskripsi pencarian<textarea name="excerpt" rows="3" maxlength="280"><?=esc($edit['excerpt']??'')?></textarea><small id="seo-desc-count">Panduan: 70–165 karakter.</small></label>
<label>Kata kunci fokus<input name="focus_keyword" maxlength="120" value="<?=esc($edit['focus_keyword']??'')?>" placeholder="Contoh: sedekah subuh"></label>
<label>Alamat artikel (slug)<input name="slug" maxlength="115" value="<?=esc($edit['slug']??'')?>" <?=!empty($edit['id'])?'readonly':''?> placeholder="Otomatis dari judul jika kosong"><small><?=!empty($edit['id'])?'URL artikel lama dipertahankan.':'Gunakan huruf kecil, angka, dan tanda hubung.'?></small></label>
</div></details>
<label class="check"><input type="checkbox" name="format_article" value="yes" <?=empty($edit['id'])||!empty($edit['formatted'])?'checked':''?>> Gunakan format subjudul, tautan, gambar, dan daftar</label>
<div class="article-tools" aria-label="Format utama artikel">
<?php foreach(['h2'=>'H2','bold'=>'Tebal','list'=>'Daftar','link'=>'Tautan'] as $k=>$v):?><button class="secondary" type="button" data-editor-command="<?=$k?>"><?=esc($v)?></button><?php endforeach;?>
</div>
<details class="compact-fold format-more"><summary>Format lain</summary><div class="article-tools" aria-label="Format tambahan artikel">
<?php foreach(['h3'=>'H3','h4'=>'H4','italic'=>'Miring','underline'=>'Garis bawah','ordered'=>'Daftar nomor','quote'=>'Kutipan','image'=>'Gambar URL','table'=>'Tabel'] as $k=>$v):?><button class="secondary" type="button" data-editor-command="<?=$k?>"><?=esc($v)?></button><?php endforeach;?>
</div></details>
<label>Isi artikel<textarea name="body" rows="9" minlength="5" maxlength="30000" required><?=esc($edit['body']??'')?></textarea><small>Judul artikel menjadi H1. Gunakan H2 untuk subjudul utama. Pisahkan paragraf dengan baris kosong.</small></label>
<details class="compact-fold"><summary>Foto sampul &amp; alt text</summary><div class="fold-body">
<?php $coverVal=(string)($edit['cover_url']??'');$localCover=(bool)preg_match('~^/artikel-media/\d+$~D',$coverVal); ?>
<?php if($localCover):?><label class="check"><input type="checkbox" name="keep_cover" value="yes" checked> Pertahankan sampul yang sudah diunggah</label><?php endif;?>
<label>Unggah foto sampul <small>(JPG, PNG, WebP, AVIF · maks. 3 MB)</small><input name="cover_file" type="file" accept="image/jpeg,image/png,image/webp,image/avif,.avif"></label>
<label>Atau tautan foto sampul <small>(HTTPS)</small><input name="cover" type="url" maxlength="1000" value="<?=esc($localCover?'':$coverVal)?>"></label>
<label>Deskripsi foto sampul (alt text)<input name="cover_alt" maxlength="200" value="<?=esc($edit['cover_alt']??'')?>" placeholder="Jelaskan apa yang tampak di foto"></label>
</div></details>
<label class="check"><input type="checkbox" name="on_home" value="yes" <?= !isset($edit['on_home'])||(bool)$edit['on_home']?'checked':'' ?>> Tampilkan di beranda setelah terbit</label>
<section class="seo-box" aria-labelledby="seo-heading">
  <div class="seo-head"><h3 id="seo-heading">Skor SEO Artikel</h3><output id="seo-score">— / 100</output></div>
  <progress id="seo-progress" max="100" value="0" aria-label="Skor SEO artikel"></progress>
  <p id="seo-status" role="status" aria-live="polite">Mulai menulis untuk melihat skor.</p>
  <p id="seo-stats" class="muted"></p><div id="seo-checks"></div>
  <p><small>Skor ini panduan editorial, bukan skor dari Google. Tampilan Railway saat ini belum dibuka untuk pengindeksan.</small></p>
</section>
<details class="seo-box" id="search-preview">
  <summary>Pratinjau Google</summary>
  <div class="article-tools" role="group" aria-label="Ukuran pratinjau">
    <button type="button" class="secondary" data-preview-size="desktop" aria-pressed="true">Desktop</button>
    <button type="button" class="secondary" data-preview-size="mobile" aria-pressed="false">HP</button>
  </div>
  <div id="search-card"><small>Bunyanun Marshush</small><div id="seo-url"></div><strong id="seo-result-title">Judul artikel | Bunyanun Marshush</strong><p id="seo-result-desc">Ringkasan artikel akan tampil di sini.</p></div>
  <small>Ini simulasi. Google dapat menampilkan judul dan deskripsi berbeda.</small>
  <p><small><strong>Canonical URL:</strong> alamat di atas dipakai saat artikel terbit. Jika slug otomatis bentrok, alamat final diberi akhiran unik.</small></p>
</details>
<details class="seo-box" id="article-preview"><summary>Pratinjau isi artikel</summary><div id="article-rendered" class="article-prose"></div></details>
<div class="actions"><button type="submit" name="publication" value="publish">Terbitkan</button><button class="secondary" name="publication" value="draft"><?=!empty($edit['published_at'])?'Tarik ke draf':'Simpan draf'?></button><?php if(!empty($edit['id'])):?><a href="/admin/?tab=artikel&amp;new=1#artikel-edit">Artikel baru</a><?php endif;?></div></form>
<script src="/admin/article-editor.js?v=2" defer></script>
</section>
<?php endif;?>
</div>
<?php elseif($tab==='program'):?>
<?php require '/opt/bunyanun/programs-admin-view.php'; ?>
<?php elseif($tab==='pengaturan'):?>
<nav class="analytics-tabs" aria-label="Menu Pengaturan">
 <a href="/admin/?tab=pengaturan" <?=!$teamSettings&&!$homeSettings?'aria-current="page"':''?>>Pembayaran</a>
 <a href="/admin/?tab=pengaturan&amp;area=tim" <?=$teamSettings?'aria-current="page"':''?>>Tim Admin</a>
  <a href="/admin/?tab=pengaturan&amp;area=beranda" <?=$homeSettings?'aria-current="page"':''?>>Beranda</a>
</nav>
<?php require $homeSettings?'/opt/bunyanun/home-settings-view.php':($teamSettings?'/opt/bunyanun/admin-team-view.php':'/opt/bunyanun/payment-settings-view.php'); ?>
<?php elseif($tab==='tutorial'):?>
<?php require __DIR__.'/tutorial-view.php'; ?>
<?php elseif($tab==='akun'):?>
<?php if($firstLogin):?>
<section class="panel account-panel" id="sandi">
<h2>Buat sandi pribadi</h2><p>Ganti sandi sementara sebelum membuka menu admin. Gunakan minimal 12 karakter.</p>
<form method="post" action="/admin/?tab=akun#sandi"><?php csrf();?>
<label>Sandi sementara<input name="current_password" type="password" autocomplete="current-password" maxlength="72" required></label>
<label>Sandi pribadi<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<label>Ulangi sandi pribadi<input name="confirm" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<button type="submit" name="action" value="account-password">Simpan sandi pribadi</button></form>
<form method="post" action="/admin/?tab=akun"><?php csrf();?><button type="submit" class="secondary" name="action" value="logout">Keluar dari admin</button></form>
</section>
<?php else:?>
<section class="panel account-panel">
<h2>Profil admin</h2>
<p>Role: <strong><?=esc(BUN_STAFF_ROLES[$role])?></strong>. <?=$staffId>0?'Email digunakan untuk masuk. WhatsApp hanya untuk kontak.':'Untuk akun pemilik, email tetap opsional saat masuk.'?></p>
<form method="post" action="/admin/?tab=akun"><?php csrf();?>
<label>Nama<input name="name" autocomplete="name" required minlength="2" maxlength="90" value="<?=esc($profile['display_name']??'')?>"></label>
<label>Email <?=$staffId>0?'':'<small>(opsional)</small>'?><input name="email" type="email" autocomplete="email" maxlength="254" <?=$staffId>0?'required':''?> value="<?=esc($profile['email']??'')?>"></label>
<?php if($staffId>0):?><label>Konfirmasi sandi <small>(hanya jika mengganti email)</small><input name="profile_password" type="password" autocomplete="current-password" maxlength="72"></label><?php endif;?>
<label>WhatsApp <small>(opsional)</small><input name="whatsapp" type="tel" autocomplete="tel" maxlength="25" placeholder="+628123456789" value="<?=esc($profile['whatsapp']??'')?>"></label>
<button type="submit" name="action" value="account-profile">Simpan profil</button></form>
</section>
<section class="panel account-panel" id="sandi">
<h2>Ganti sandi</h2>
<p class="account-help">Minimal 6 karakter. Untuk 6–9 karakter, gunakan huruf dan angka atau simbol. Hindari pola umum; lebih baik gunakan 12 karakter atau lebih.</p>
<form method="post" action="/admin/?tab=akun"><?php csrf();?>
<?php foreach(['current_password'=>['Sandi lama','current-password',0],'password'=>['Sandi baru','new-password',6],'confirm'=>['Ulangi sandi baru','new-password',6]] as $key=>[$label,$auto,$min]):?>
<label for="account-<?=$key?>"><?=esc($label)?></label><div class="account-password-row">
<input id="account-<?=$key?>" name="<?=$key?>" type="password" autocomplete="<?=$auto?>" maxlength="72" <?=$min?'minlength="6"':''?> required>
<button hidden type="button" class="secondary account-show" data-password-toggle="account-<?=$key?>" aria-controls="account-<?=$key?>" aria-pressed="false" aria-label="Tampilkan <?=esc(strtolower($label))?>">Lihat</button></div>
<?php endforeach;?>
<p class="muted account-help">Setelah disimpan, perangkat lain harus masuk ulang.</p>
<button type="submit" name="action" value="account-password">Ganti sandi</button></form>
<script src="/admin/account.js?v=1" defer></script>
</section>
<section class="panel account-panel">
<h2>Sesi admin</h2>
<form method="post" action="/admin/"><?php csrf();?><button class="secondary" name="action" value="logout">Keluar dari admin</button></form>
</section>
<?php endif;?>
<?php else:?>
<nav class="analytics-tabs" aria-label="Menu Analitik"><?php foreach((['ringkasan'=>'Ringkasan & GA4','seo'=>'Dashboard SEO']+($role==='superadmin'?['integrasi'=>'Integrasi Google']:[])) as $k=>$caption):?><a href="/admin/?tab=analytics&amp;view=<?=$k?>" <?=$view===$k?'aria-current="page"':''?>><?=esc($caption)?></a><?php endforeach;?></nav>
<?php if($view!=='ringkasan'): ?>
<?php require '/opt/bunyanun/google-seo-views.php'; ?>
<?php else: ?>
<section class="panel"><h2>Analytics &amp; Google Analytics 4</h2>
<p>Data internal hanya menghitung tampilan halaman yang menyetujui analitik. Halaman admin dan donasi tidak dilacak.</p>
<div class="stats"><?php $mapped=array_column($stats,'total','page');foreach(['beranda'=>'Beranda','artikel'=>'Artikel'] as $k=>$label):?><div><small><?=esc($label)?> · 7 hari</small><strong><?=esc($mapped[$k]??0)?></strong></div><?php endforeach;?></div>
<?php if($role==='superadmin'):?><form method="post" action="/admin/?tab=analytics"><?php csrf();?><input type="hidden" name="action" value="analytics-save">
<label class="check"><input type="checkbox" name="enabled" value="yes" <?=$aset['enabled']?'checked':''?>> Nyalakan analitik setelah persetujuan pengunjung</label>
<label>Measurement ID GA4 <small>(opsional)</small><input name="ga_id" placeholder="G-XXXXXXXXXX" maxlength="24" value="<?=esc($aset['ga_id']??'')?>"></label>
<p class="muted">Boleh kosong untuk hitungan internal saja. Laporan Google tersedia di <a href="https://analytics.google.com/" rel="noreferrer">Google Analytics</a>, bukan disalin ke panel ini. Matikan pengukuran formulir dan jangan kirim data pribadi di setelan GA4.</p>
<button>Simpan pengaturan</button></form><?php else:?><p>Pengaturan GA4 hanya dapat diubah oleh Superadmin.</p><?php endif;?></section>
<?php endif;endif;endif; ?>
</main>
<?php if($authorized&&!$blocked&&!$firstLogin): ?>
<?php $dockTabs=array_values(array_diff($allowedTabs,['akun','tutorial'])); ?>
<nav class="admin-dock" aria-label="Menu admin" data-items="<?=count($dockTabs)?>">
<?php $navItems=['program'=>['Program','panels-top-left'],'artikel'=>['Artikel','newspaper'],'donasi'=>['Donasi','hand-heart'],'analytics'=>['Analitik','list-checks'],'pengaturan'=>['Pengaturan','settings']]; ?>
<?php foreach($navItems as $key=>[$caption,$icon]): if(!in_array($key,$dockTabs,true))continue;$primary=$key==='donasi'&&count($dockTabs)===5; ?>
<a class="dock-item<?=$primary?' dock-primary':''?>" href="/admin/?tab=<?=$key?>" <?=$tab===$key?'aria-current="page"':''?>><?=$primary?'<span class="dock-disc">':''?><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#<?=$icon?>"></use></svg><?=$primary?'</span>':''?><span><?=esc($caption)?></span></a>
<?php endforeach; ?>
</nav>
<?php endif; ?>
</body></html>
