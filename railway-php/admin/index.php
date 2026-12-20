<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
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
   requireCsrf();
   $action=field('action');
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
   } elseif($action==='article-save'){
      $id=(int)field('id');$title=field('title');$excerpt=field('excerpt');$body=field('body');$cover=field('cover');
      $now=field('publication')==='publish';$onHome=field('on_home')==='yes';
      if(chars($title)<3||chars($title)>140||chars($excerpt)>280||chars($body)<5||strlen($body)>30000||!validCover($cover)){
          $err='Periksa judul, isi, ringkasan, dan tautan HTTPS untuk foto.'; $tab='artikel';
      } else {
          if($id>0) {
             if(!query('SELECT id FROM bun_articles WHERE id=?',[$id])->fetchColumn())flash('Artikel tidak ditemukan.','artikel');
             query('UPDATE bun_articles SET title=?,excerpt=?,body=?,cover_url=?,on_home=?,published_at=IF(?,COALESCE(published_at,UTC_TIMESTAMP()),NULL) WHERE id=?',[$title,$excerpt,$body,$cover?:null,(int)$onHome,(int)$now,$id]);
          } else {
             $slug=slugify($title).'-'.bin2hex(random_bytes(4));
             query('INSERT INTO bun_articles (slug,title,excerpt,body,cover_url,on_home,published_at) VALUES (?,?,?,?,?,?,IF(?,UTC_TIMESTAMP(),NULL))',[$slug,$title,$excerpt,$body,$cover?:null,(int)$onHome,(int)$now]);
          }
          flash($now?'Artikel diterbitkan.':'Draf artikel disimpan.','artikel');
      }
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
    $list=query('SELECT id,slug,title,on_home,published_at,updated_at FROM bun_articles ORDER BY updated_at DESC,id DESC LIMIT 100')->fetchAll();
    $editId=(int)($_GET['edit']??0);
    $edit=$editId>0?query('SELECT * FROM bun_articles WHERE id=?',[$editId])->fetch():[];
    if($err&&field('action')==='article-save') $edit=['id'=>(int)field('id'),'title'=>field('title'),'excerpt'=>field('excerpt'),'body'=>field('body'),'cover_url'=>field('cover'),'on_home'=>field('on_home')==='yes','published_at'=>field('publication')==='publish'?true:null];
 }
 if($authorized&&$tab==='analytics'){
    $aset=analyticsSettings();
    $stats=query('SELECT page, SUM(views) AS total FROM bun_traffic_daily WHERE traffic_day>=DATE_SUB(DATE(DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 HOUR)),INTERVAL 6 DAY) GROUP BY page')->fetchAll();
 }
}catch(Throwable $e){http_response_code(503);$blocked=true;error_log('Bunyanun admin unavailable');}
$labels=['pending'=>'Menunggu verifikasi','verified'=>'Terverifikasi','rejected'=>'Ditolak'];
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Admin Bunyanun Marshush</title><link rel="icon" type="image/svg+xml" href="/v3/assets/bunyanun-favicon.svg"><link rel="stylesheet" href="/admin/style.css?v=4"><script src="/admin/setup.js" defer></script>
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
<header class="page-heading"><p class="eyebrow">Panel pengurus</p><h1><?=esc(['donasi'=>'Donasi','artikel'=>'Artikel','analytics'=>'Analytics & GA4'][$tab])?></h1></header>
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
<div class="editor-stack"><section class="panel"><h2><?= !empty($edit['id'])?'Edit artikel':'Tambah artikel' ?></h2>
<form method="post" action="/admin/?tab=artikel"><?php csrf();?><input type="hidden" name="action" value="article-save"><input type="hidden" name="id" value="<?=esc($edit['id']??0)?>">
<label>Judul<input name="title" required minlength="3" maxlength="140" value="<?=esc($edit['title']??'')?>"></label>
<label>Ringkasan <small>(opsional)</small><textarea name="excerpt" rows="2" maxlength="280"><?=esc($edit['excerpt']??'')?></textarea></label>
<label>Isi artikel<textarea name="body" rows="9" minlength="5" maxlength="15000" required><?=esc($edit['body']??'')?></textarea></label>
<label>Link foto sampul <small>(opsional, HTTPS)</small><input name="cover" type="url" maxlength="1000" value="<?=esc($edit['cover_url']??'')?>"></label>
<label class="check"><input type="checkbox" name="on_home" value="yes" <?= !isset($edit['on_home'])||(bool)$edit['on_home']?'checked':'' ?>> Tampilkan di beranda setelah terbit</label>
<div class="actions"><button type="submit" name="publication" value="publish">Terbitkan</button><button class="secondary" name="publication" value="draft">Simpan draf</button><?php if(!empty($edit['id'])):?><a href="?tab=artikel">Artikel baru</a><?php endif;?></div></form>
</section><section class="panel"><h2>Daftar artikel</h2>
<?php if(!$list):?><p class="empty">Belum ada artikel. Tulis artikel pertama di formulir.</p><?php endif;?>
<?php foreach($list as $r):?><article class="record"><h3><?=esc($r['title'])?></h3><p><?= $r['published_at']?($r['on_home']?'Terbit · di beranda':'Terbit · tidak di beranda'):'Draf' ?></p><div class="actions"><a href="?tab=artikel&amp;edit=<?=esc($r['id'])?>">Edit</a><?php if($r['published_at']):?><a href="/artikel/<?=esc($r['slug'])?>">Lihat artikel</a><?php endif;?></div></article><?php endforeach;?>
</section></div>
<?php else:?>
<section class="panel"><h2>Analytics &amp; Google Analytics 4</h2>
<p>Data internal hanya menghitung tampilan halaman yang menyetujui analitik. Halaman admin dan donasi tidak dilacak.</p>
<div class="stats"><?php $mapped=array_column($stats,'total','page');foreach(['beranda'=>'Beranda','artikel'=>'Artikel'] as $k=>$label):?><div><small><?=esc($label)?> · 7 hari</small><strong><?=esc($mapped[$k]??0)?></strong></div><?php endforeach;?></div>
<form method="post" action="/admin/?tab=analytics"><?php csrf();?><input type="hidden" name="action" value="analytics-save">
<label class="check"><input type="checkbox" name="enabled" value="yes" <?=$aset['enabled']?'checked':''?>> Nyalakan analitik setelah persetujuan pengunjung</label>
<label>Measurement ID GA4 <small>(opsional)</small><input name="ga_id" placeholder="G-XXXXXXXXXX" maxlength="24" value="<?=esc($aset['ga_id']??'')?>"></label>
<p class="muted">Boleh kosong untuk hitungan internal saja. Laporan Google tersedia di <a href="https://analytics.google.com/" rel="noreferrer">Google Analytics</a>, bukan disalin ke panel ini. Matikan pengukuran formulir dan jangan kirim data pribadi di setelan GA4.</p>
<button>Simpan pengaturan</button></form></section>
<?php endif;endif; ?>
</main>
<?php if($authorized&&!$blocked): ?>
<nav class="admin-dock" aria-label="Menu admin">
  <a class="dock-item" href="/"><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#panels-top-left"></use></svg><span>Beranda</span></a>
  <a class="dock-item" href="/admin/?tab=artikel" <?=$tab==='artikel'?'aria-current="page"':''?>><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#newspaper"></use></svg><span>Artikel</span></a>
  <a class="dock-item dock-primary" href="/admin/?tab=donasi" <?=$tab==='donasi'?'aria-current="page"':''?>><span class="dock-disc"><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#hand-heart"></use></svg></span><span>Donasi</span></a>
  <a class="dock-item" href="/admin/?tab=analytics" <?=$tab==='analytics'?'aria-current="page"':''?>><svg aria-hidden="true" width="24" height="24"><use href="/v3/assets/icons.svg#list-checks"></use></svg><span>Analytics</span></a>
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
