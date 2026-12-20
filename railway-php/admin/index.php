<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
require '/opt/bunyanun/article-editor.php';
require '/opt/bunyanun/google-seo.php';
require '/opt/bunyanun/google-seo-actions.php';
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
function throttle(): bool {
    $key='auth:'.intdiv(time(),300);
    query('DELETE FROM bun_auth_limits WHERE expires_at < UTC_TIMESTAMP()');
    query('INSERT INTO bun_auth_limits (bucket,tries,expires_at) VALUES (?,1,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 6 MINUTE)) ON DUPLICATE KEY UPDATE tries=tries+1',[$key]);
    return (int)query('SELECT tries FROM bun_auth_limits WHERE bucket=?',[$key])->fetchColumn()<=30;
}
function signedIn(): void {
   session_regenerate_id(true);
   $_SESSION=['admin'=>true,'started'=>time(),'seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];
}
function slugify(string $value): string {
  $plain=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$value);
  return trim(substr(preg_replace('/[^a-z0-9]+/','-',strtolower(is_string($plain)?$plain:'')),0,115),'-')?:'artikel';
}
function uuidValid(string $id): bool {return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD',$id);}
function money(int|string $v):string {return 'Rp '.number_format((int)$v,0,',','.');}
function chars(string $str): int {return preg_match_all('/./us',$str)?:0;}
$authorized=!empty($_SESSION['admin']);
$err='';$blocked=false;
$tab=is_string($_GET['tab']??null)&&in_array($_GET['tab'],['donasi','artikel','analytics'],true)?$_GET['tab']:'donasi';
$flash=$_SESSION['flash']??'';unset($_SESSION['flash']);
$setupReady=false;
try {
 if(!$authorized||isset($_POST['action'])){
    $exists=(bool)query('SELECT id FROM bun_admin WHERE id=1')->fetchColumn();
    $setupReady=!$exists && preg_match('/^[0-9a-f]{64}$/D',setting('ADMIN_SETUP_HASH')) && time()<(int)setting('ADMIN_SETUP_UNTIL');
 }
 if (($_SERVER['REQUEST_METHOD']??'')==='POST'){
   $action=field('action');
   if($action!=='google-oauth-finish')requireCsrf();
   if ($action==='setup'&&!$authorized){
      if (!throttle()) {http_response_code(429);$err='Terlalu banyak percobaan. Coba lagi sebentar.';}
      elseif(!$setupReady||!hash_equals(setting('ADMIN_SETUP_HASH'),hash('sha256',field('setup_code')))) $err='Tautan penyiapan tidak berlaku.';
      elseif(strlen(pw())<14||strlen(pw())>72||pw()!==($_POST['confirm']??null)) $err='Buat sandi 14–72 karakter dan ulangi dengan tepat.';
      else {
         try {query('INSERT INTO bun_admin (id,password_hash) VALUES (1,?)',[password_hash(pw(),PASSWORD_DEFAULT)]);}
         catch(PDOException $e){if((int)($e->errorInfo[1]??0)===1062){http_response_code(409);exit('Admin sudah dibuat. Muat ulang halaman.');}throw $e;}
         signedIn();flash('Akses admin sudah aktif.');
      }
   } elseif($action==='login'&&!$authorized){
      if(!throttle()){http_response_code(429);$err='Terlalu banyak percobaan. Coba lagi sebentar.';}
      else{
        $hash=query('SELECT password_hash FROM bun_admin WHERE id=1')->fetchColumn();
        if(is_string($hash)&&strlen(pw())<=72&&password_verify(pw(),$hash)){signedIn();flash('Berhasil masuk.');}
        $err='Sandi tidak valid.';
      }
   } elseif(!$authorized) {http_response_code(403);exit('Masuk sebagai admin terlebih dahulu.');}
   elseif($action==='logout'){
      $_SESSION=[]; session_regenerate_id(true);session_destroy();
      setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
      header('Location: /admin/',true,303);exit;
   } elseif($action==='donation-review'){
      $id=field('id');$status=field('status');$ref=strtoupper(field('reference'));
      if(!uuidValid($id)||!in_array($status,['verified','rejected'],true))flash('Data pemeriksaan tidak valid.');
      if($status==='verified' && (field('checked')!=='yes'||!preg_match('/^[A-Z0-9.\/_-]{4,100}$/D',$ref))) flash('Cocokkan mutasi dan masukkan referensi bank yang valid.');
      try{$p=query("UPDATE bun_donations SET status=?,settlement_ref=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'",[$status,$status==='verified'?$ref:null,$id]);}
      catch(PDOException $e){if((int)($e->errorInfo[1]??0)===1062)flash('Referensi transaksi sudah digunakan.');throw $e;}
      flash($p->rowCount()?'Status transaksi diperbarui.':'Donasi sudah diproses atau tidak ditemukan.');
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
      flash('Pengaturan analitik disimpan.','analytics');
   } else {http_response_code(400);exit('Aksi tidak tersedia.');}
 }
 if($authorized&&$tab==='donasi'){
    $filter=is_string($_GET['status']??null)&&in_array($_GET['status'],['pending','verified','rejected'],true)?$_GET['status']:'all';
    $page=max(1,min(100000,(int)($_GET['p']??1)));$offset=($page-1)*30;
    $statusWhere=$filter==='all'?'':'WHERE status=?';$b=$filter==='all'?[]:[$filter];
    $rows=query("SELECT * FROM bun_donations $statusWhere ORDER BY created_at DESC,id DESC LIMIT 30 OFFSET $offset",$b)->fetchAll();
    $matched=(int)query("SELECT COUNT(*) FROM bun_donations $statusWhere",$b)->fetchColumn();
    $totals=query("SELECT COUNT(*) AS total, COALESCE(SUM(status='pending'),0) AS pending, COALESCE(SUM(CASE WHEN status='verified' THEN amount ELSE 0 END),0) AS verified_amount FROM bun_donations")->fetch();
 }
 if($authorized&&$tab==='artikel'){
    $list=query('SELECT a.id,a.slug,a.title,a.on_home,a.published_at,a.updated_at,m.category,m.seo_score FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id ORDER BY a.updated_at DESC,a.id DESC LIMIT 100')->fetchAll();
    $editId=(int)($_GET['edit']??0);
    $edit=$editId>0?query('SELECT a.*,m.category,m.seo_title,m.focus_keyword,m.cover_alt,m.formatted FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id WHERE a.id=?',[$editId])->fetch():[];
    if($err&&field('action')==='article-save') $edit=['id'=>(int)field('id'),'title'=>field('title'),'excerpt'=>field('excerpt'),'body'=>field('body'),'slug'=>$existing['slug']??field('slug'),'cover_url'=>$existing&&$useSaved&&field('cover')===''?$existing['cover_url']:field('cover'),'category'=>field('category'),'seo_title'=>field('seo_title'),'focus_keyword'=>field('focus_keyword'),'cover_alt'=>field('cover_alt'),'formatted'=>field('format_article')==='yes','on_home'=>field('on_home')==='yes','published_at'=>field('publication')==='publish'?true:null];
 }
 if($authorized&&$tab==='analytics'){
    $view=is_string($_GET['view']??null)&&in_array($_GET['view'],['ringkasan','seo','integrasi'],true)?$_GET['view']:'ringkasan';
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
$labels=['pending'=>'Menunggu verifikasi','verified'=>'Terverifikasi','rejected'=>'Ditolak'];
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Admin Bunyanun Marshush</title><link rel="icon" type="image/svg+xml" href="/v3/assets/bunyanun-favicon.svg"><link rel="stylesheet" href="/admin/style.css?v=7"><script src="/admin/setup.js" defer></script>
</head><body><header class="top"><div class="top-inner"><a href="/admin/" class="brand"><img src="/v3/assets/logo-bunyanun-marshush.jpg" alt="Admin Pesantren Bunyanun Marshush" width="899" height="182"></a><a href="/" class="site-link">Lihat situs <span aria-hidden="true">↗</span></a></div></header>
<main class="<?=$authorized&&!$blocked?'admin-shell':'auth-shell'?>">
<?php if($blocked):?><section class="panel"><h1>Admin belum tersedia</h1><p>Coba muat ulang sebentar lagi.</p></section>
<?php elseif(!$authorized):?>
<section class="panel auth"><p class="eyebrow">Panel pengurus</p><h1><?= $setupReady?'Buat akses admin':'Masuk admin' ?></h1>
<?php if($err):?><p class="error" role="alert"><?=esc($err)?></p><?php endif;?>
<form method="post" action="/admin/"><?php csrf(); ?><input type="hidden" name="action" value="<?=$setupReady?'setup':'login'?>">
<?= $setupReady?'<p>Pakai tautan sekali pakai dan buat sandi pengurus.</p><label>Kode penyiapan<input id="setup-code" type="password" name="setup_code" autocomplete="off" required maxlength="80"></label>':'' ?>
<label>Sandi <input name="password" type="password" required maxlength="72" <?= $setupReady?'minlength="14" autocomplete="new-password"':'autocomplete="current-password"' ?>></label>
<?php if($setupReady):?><label>Ulangi sandi <input name="confirm" type="password" minlength="14" maxlength="72" autocomplete="new-password" required></label><?php endif;?>
<button><?=$setupReady?'Buat akses':'Masuk'?></button></form></section>
<?php else: ?>
<header class="page-heading"><p class="eyebrow">Panel pengurus</p><h1><?=esc(['donasi'=>'Donasi','artikel'=>'Artikel','analytics'=>'Analitik'][$tab])?></h1></header>
<?php if($flash):?><p class="notice" role="status"><?=esc($flash)?></p><?php endif; ?>
<?php if($err):?><p class="error" role="alert"><?=esc($err)?></p><?php endif; ?>
<?php if($tab==='donasi'):?>
<section class="stats"><div><small>Total transaksi</small><strong><?=esc($totals['total'])?></strong></div><div><small>Menunggu verifikasi</small><strong><?=esc($totals['pending'])?></strong></div><div><small>Nominal terverifikasi</small><strong><?=esc(money($totals['verified_amount']))?></strong></div></section>
<section class="panel"><h2>Transaksi Donasi</h2>
<p>Verifikasi hanya setelah dana benar-benar masuk dan nominalnya cocok di mutasi rekening. Rekening publik dan pembayaran tidak diatur dari sini.</p>
<form class="filters" method="get"><input type="hidden" name="tab" value="donasi"><label>Status<select name="status"><?php foreach(['all'=>'Semua']+$labels as $k=>$title):?><option value="<?=$k?>" <?=$k===$filter?'selected':''?>><?=esc($title)?></option><?php endforeach;?></select></label><button class="secondary">Tampilkan</button></form>
<?php if(!$rows):?><p class="empty">Belum ada transaksi pada filter ini.</p><?php endif;?>
<?php foreach($rows as $r):?><article class="record"><div><h3><?=esc(money($r['amount']))?> · <?=esc($r['payer'])?></h3><p><?=esc($labels[$r['status']]??$r['status'])?> · <?=esc($r['method']==='qris'?'QRIS':'Transfer')?> · <?=esc(timeWib($r['created_at']))?></p><p><?=esc($r['email'])?> · <?=esc($r['whatsapp'])?></p><code><?=esc($r['id'])?></code><?php if($r['settlement_ref']):?><p>Referensi: <?=esc($r['settlement_ref'])?></p><?php endif;?></div>
<?php if($r['status']==='pending'):?><details><summary>Periksa transaksi</summary><form method="post" action="/admin/?tab=donasi"><?php csrf();?><input type="hidden" name="action" value="donation-review"><input type="hidden" name="id" value="<?=esc($r['id'])?>"><label>Referensi mutasi<input name="reference" maxlength="100"></label><label class="check"><input type="checkbox" name="checked" value="yes"> Dana masuk dan nominal cocok</label><div class="actions"><button name="status" value="verified">Verifikasi</button><button class="secondary" name="status" value="rejected">Tolak konfirmasi</button></div></form></details><?php endif;?>
</article><?php endforeach;?>
<div class="actions"><?php if($page>1): ?><a href="?tab=donasi&amp;status=<?=esc($filter)?>&amp;p=<?=$page-1?>">Sebelumnya</a><?php endif; ?><?php if($offset+30<$matched): ?><a href="?tab=donasi&amp;status=<?=esc($filter)?>&amp;p=<?=$page+1?>">Berikutnya</a><?php endif; ?></div>
</section>
<?php elseif($tab==='artikel'):?>
<div class="editor-stack"><section class="panel"><h2><?= !empty($edit['id'])?'Edit artikel':'Tulis artikel baru' ?></h2>
<p>Tulis, cek skor SEO, lalu simpan sebagai draf atau terbitkan ke situs.</p>
<form id="article-form" method="post" action="/admin/?tab=artikel" enctype="multipart/form-data" data-origin="<?=esc('https://'.$host)?>"><?php csrf();?><input type="hidden" name="action" value="article-save"><input type="hidden" name="id" value="<?=esc($edit['id']??0)?>">
<label>Judul artikel<input name="title" required minlength="3" maxlength="140" value="<?=esc($edit['title']??'')?>"></label>
<label>Kategori <small>(opsional)</small><input name="category" maxlength="100" value="<?=esc($edit['category']??'')?>" placeholder="Contoh: Kabar Pesantren"></label>
<label>Judul SEO <small>(opsional)</small><input name="seo_title" maxlength="140" value="<?=esc($edit['seo_title']??'')?>" placeholder="Kosongkan untuk memakai judul artikel"></label>
<label>Ringkasan / deskripsi pencarian<textarea name="excerpt" rows="3" maxlength="280"><?=esc($edit['excerpt']??'')?></textarea><small id="seo-desc-count">Panduan: 70–165 karakter.</small></label>
<label>Kata kunci fokus<input name="focus_keyword" maxlength="120" value="<?=esc($edit['focus_keyword']??'')?>" placeholder="Contoh: sedekah subuh"></label>
<label>Alamat artikel (slug)<input name="slug" maxlength="115" value="<?=esc($edit['slug']??'')?>" <?=!empty($edit['id'])?'readonly':''?> placeholder="Otomatis dari judul jika kosong"><small><?=!empty($edit['id'])?'URL artikel lama dipertahankan.':'Gunakan huruf kecil, angka, dan tanda hubung.'?></small></label>
<label class="check"><input type="checkbox" name="format_article" value="yes" <?=empty($edit['id'])||!empty($edit['formatted'])?'checked':''?>> Gunakan format subjudul, tautan, gambar, dan daftar</label>
<div class="article-tools" aria-label="Format isi artikel">
<?php foreach(['h2'=>'H2','h3'=>'H3','h4'=>'H4','bold'=>'Tebal','italic'=>'Miring','underline'=>'Garis bawah','list'=>'• Daftar','ordered'=>'1. Daftar','quote'=>'Kutipan','link'=>'Tautan','image'=>'Gambar URL','table'=>'Tabel'] as $k=>$v):?><button class="secondary" type="button" data-editor-command="<?=$k?>"><?=esc($v)?></button><?php endforeach;?>
</div>
<label>Isi artikel<textarea name="body" rows="12" minlength="5" maxlength="30000" required><?=esc($edit['body']??'')?></textarea><small>Judul artikel menjadi H1. Gunakan H2 untuk subjudul utama. Pisahkan paragraf dengan baris kosong.</small></label>
<?php $coverVal=(string)($edit['cover_url']??'');$localCover=(bool)preg_match('~^/artikel-media/\d+$~D',$coverVal); ?>
<?php if($localCover):?><label class="check"><input type="checkbox" name="keep_cover" value="yes" checked> Pertahankan sampul yang sudah diunggah</label><?php endif;?>
<label>Unggah foto sampul <small>(JPG, PNG, WebP, AVIF · maks. 3 MB)</small><input name="cover_file" type="file" accept="image/jpeg,image/png,image/webp,image/avif,.avif"></label>
<label>Atau tautan foto sampul <small>(HTTPS)</small><input name="cover" type="url" maxlength="1000" value="<?=esc($localCover?'':$coverVal)?>"></label>
<label>Deskripsi foto sampul (alt text)<input name="cover_alt" maxlength="200" value="<?=esc($edit['cover_alt']??'')?>" placeholder="Jelaskan apa yang tampak di foto"></label>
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
<div class="actions"><button type="submit" name="publication" value="publish">Terbitkan</button><button class="secondary" name="publication" value="draft"><?=!empty($edit['published_at'])?'Tarik ke draf':'Simpan draf'?></button><?php if(!empty($edit['id'])):?><a href="?tab=artikel">Artikel baru</a><?php endif;?></div></form>
<script src="/admin/article-editor.js?v=1" defer></script>
</section><section class="panel"><h2>Daftar artikel</h2>
<?php if(!$list):?><p class="empty">Belum ada artikel. Tulis artikel pertama di formulir.</p><?php endif;?>
<?php foreach($list as $r):?><article class="record"><h3><?=esc($r['title'])?></h3><p><?= $r['published_at']?($r['on_home']?'Terbit · di beranda':'Terbit · tidak di beranda'):'Draf' ?><?=!empty($r['category'])?' · '.esc($r['category']):''?></p><span class="seo-pill">SEO: <?=isset($r['seo_score'])?esc($r['seo_score']).'/100':'belum dinilai'?></span><div class="actions"><a href="?tab=artikel&amp;edit=<?=esc($r['id'])?>">Edit</a><?php if($r['published_at']):?><a href="/artikel/<?=esc($r['slug'])?>">Lihat artikel</a><?php endif;?></div></article><?php endforeach;?>
</section></div>
<?php else:?>
<nav class="analytics-tabs" aria-label="Menu Analitik"><?php foreach(['ringkasan'=>'Ringkasan & GA4','seo'=>'Dashboard SEO','integrasi'=>'Integrasi Google'] as $k=>$caption):?><a href="/admin/?tab=analytics&amp;view=<?=$k?>" <?=$view===$k?'aria-current="page"':''?>><?=esc($caption)?></a><?php endforeach;?></nav>
<?php if($view!=='ringkasan'): ?>
<?php require '/opt/bunyanun/google-seo-views.php'; ?>
<?php else: ?>
<section class="panel"><h2>Analytics &amp; Google Analytics 4</h2>
<p>Data internal hanya menghitung tampilan halaman yang menyetujui analitik. Halaman admin dan donasi tidak dilacak.</p>
<div class="stats"><?php $mapped=array_column($stats,'total','page');foreach(['beranda'=>'Beranda','artikel'=>'Artikel'] as $k=>$label):?><div><small><?=esc($label)?> · 7 hari</small><strong><?=esc($mapped[$k]??0)?></strong></div><?php endforeach;?></div>
<form method="post" action="/admin/?tab=analytics"><?php csrf();?><input type="hidden" name="action" value="analytics-save">
<label class="check"><input type="checkbox" name="enabled" value="yes" <?=$aset['enabled']?'checked':''?>> Nyalakan analitik setelah persetujuan pengunjung</label>
<label>Measurement ID GA4 <small>(opsional)</small><input name="ga_id" placeholder="G-XXXXXXXXXX" maxlength="24" value="<?=esc($aset['ga_id']??'')?>"></label>
<p class="muted">Boleh kosong untuk hitungan internal saja. Laporan Google tersedia di <a href="https://analytics.google.com/" rel="noreferrer">Google Analytics</a>, bukan disalin ke panel ini. Matikan pengukuran formulir dan jangan kirim data pribadi di setelan GA4.</p>
<button>Simpan pengaturan</button></form></section>
<?php endif;endif;endif; ?>
</main>
<?php if($authorized&&!$blocked): ?>
<nav class="admin-dock" aria-label="Menu admin">
  <a class="dock-item" href="/"><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#panels-top-left"></use></svg><span>Beranda</span></a>
  <a class="dock-item" href="/admin/?tab=artikel" <?=$tab==='artikel'?'aria-current="page"':''?>><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#newspaper"></use></svg><span>Artikel</span></a>
  <a class="dock-item dock-primary" href="/admin/?tab=donasi" <?=$tab==='donasi'?'aria-current="page"':''?>><span class="dock-disc"><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#hand-heart"></use></svg></span><span>Donasi</span></a>
  <a class="dock-item" href="/admin/?tab=analytics" <?=$tab==='analytics'?'aria-current="page"':''?>><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#list-checks"></use></svg><span>Analitik</span></a>
  <details class="dock-account">
    <summary class="dock-item"><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#circle-user-round"></use></svg><span>Akun</span></summary>
    <div class="account-menu">
      <strong>Akun pengurus</strong>
      <form method="post" action="/admin/"><?php csrf();?><button class="secondary" name="action" value="logout">Keluar dari admin</button></form>
    </div>
  </details>
</nav>
<?php endif; ?>
</body></html>
