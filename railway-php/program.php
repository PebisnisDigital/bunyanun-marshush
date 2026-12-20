<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
require '/opt/bunyanun/programs.php';
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
$isProgramIndex=in_array(parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH),['/program','/program/'],true);
$slug=!$isProgramIndex&&is_string($_GET['slug']??null)?$_GET['slug']:'';
$listing=$slug==='';$program=null;$programs=[];$amounts=[];$unavailable=false;
try{
 if($listing)$programs=bunProgramsPublicList();else $program=bunPublishedProgram($slug);
 $amounts=bunProgramAmounts();
}catch(Throwable $e){http_response_code(503);$unavailable=true;}
if(!$listing&&!$program&&!$unavailable)http_response_code(404);
$title=$listing?'Program':($program['title']??'Program tidak tersedia');
$today=new DateTimeImmutable('today',new DateTimeZone('Asia/Jakarta'));
function programDays(?string $end,DateTimeImmutable $today): ?int {
 if(!$end)return null;
 $date=DateTimeImmutable::createFromFormat('!Y-m-d',$end,new DateTimeZone('Asia/Jakarta'));
 return $date?(int)$today->diff($date)->format('%r%a'):null;
}
function programMoney(int $amount): string {return 'Rp '.number_format($amount,0,',','.');}
function programNumbers(array $item,array $amounts,?int $days): void {
 $total=bunProgramAmount($item,$amounts);$goal=(int)($item['goal']??0);
 if($goal>0):?><progress class="program-track program-progress" max="100" value="<?=min(100,(int)floor(($total/$goal)*100))?>" aria-label="Persentase target dana"></progress><?php else:?><div class="program-track" aria-hidden="true"></div><?php endif;?>
 <dl><div><dt>Terkumpul</dt><dd><?=esc(programMoney($total))?></dd></div><div><dt>Sisa hari</dt><dd <?=$days===null?'aria-label="Tanpa batas waktu"':''?>><?=$days===null?'∞':($days<0?'Tutup':(string)$days)?></dd></div></dl>
<?php }
$catalogQ='';$catalogOrder='pilihan';$catalogStatus='semua';
if($listing){
 $catalogQ=is_string($_GET['q']??null)?trim(substr($_GET['q'],0,240)):'';
 if(!preg_match('//u',$catalogQ))$catalogQ='';
 $sort=$_GET['urut']??null;
 if(is_string($sort)&&in_array($sort,['terbaru','berakhir'],true))$catalogOrder=$sort;
 $status=$_GET['status']??null;
 if(is_string($status)&&in_array($status,['aktif','tanpa-batas','ditutup'],true))$catalogStatus=$status;
 $programs=array_values(array_filter($programs,static function(array $item) use($catalogQ,$catalogStatus,$today): bool{
  if($catalogQ!==''&&stripos($item['title'].' '.($item['summary']??''),$catalogQ)===false)return false;
  $days=programDays($item['ends_on'],$today);
  return match($catalogStatus){'aktif'=>$days===null||$days>=0,'tanpa-batas'=>$days===null,'ditutup'=>$days!==null&&$days<0,default=>true};
 }));
 if($catalogOrder==='terbaru')usort($programs,static fn($a,$b)=>((int)$b['id'])<=>((int)$a['id']));
 if($catalogOrder==='berakhir')usort($programs,static function($a,$b) use($today){
  $rank=static function($v)use($today){$days=programDays($v['ends_on'],$today);return $days===null?PHP_INT_MAX-1:($days<0?PHP_INT_MAX:$days);};
  return ($rank($a)<=>$rank($b))?:((int)$a['sort_order']<=>(int)$b['sort_order'])?:((int)$b['id']<=>(int)$a['id']);
 });
}
$sortLabels=['pilihan'=>'Urutan program','terbaru'=>'Terbaru','berakhir'=>'Segera berakhir'];
$statusLabels=['semua'=>'Semua program','aktif'=>'Masih dibuka','tanpa-batas'=>'Tanpa batas waktu','ditutup'=>'Sudah ditutup'];
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow,noarchive">
<title><?=esc($title)?> | Bunyanun Marshush</title>
<link rel="icon" href="/v3/assets/bunyanun-favicon.svg"><link rel="stylesheet" href="/v3/migrasi/program.css?v=<?=$listing?'2':'4'?>"><?php if($listing):?><link rel="stylesheet" href="/v3/public-dock.css?v=1"><link rel="stylesheet" href="/v3/migrasi/program-catalog.css?v=1"><script defer src="/v3/migrasi/program-catalog.js?v=1"></script><?php endif;?><?php if(!$listing&&$program&&!$unavailable):
 $host=(string)($_SERVER['HTTP_HOST']??'');
 if(!preg_match('/\A[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\z/i',$host))$host='bunyanun-marshush.up.railway.app';
 $origin='https://'.$host;
 $shareUrl=$origin.'/campaign/'.rawurlencode($program['slug']).'/';
 $shareTitle=$program['title'];
 $shareSummary=trim((string)($program['summary']??''))?:'Lihat detail program Bunyanun Marshush.';
 $shareCover=bunProgramCover($program);
 if($shareCover&&str_starts_with($shareCover,'/')&&!str_starts_with($shareCover,'//'))$shareCover=$origin.$shareCover;
?>
<link rel="canonical" href="<?=esc($shareUrl)?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="Bunyanun Marshush">
<meta property="og:url" content="<?=esc($shareUrl)?>"><meta property="og:title" content="<?=esc($shareTitle)?>"><meta property="og:description" content="<?=esc($shareSummary)?>">
<?php if($shareCover&&str_starts_with($shareCover,'https://')):?><meta property="og:image" content="<?=esc($shareCover)?>"><?php endif;?>
<script defer src="/v3/migrasi/program-share.js?v=1"></script>
<?php endif;?>
</head>
<body class="<?=$listing?'with-public-dock catalog-page':($program&&!$unavailable?'program-detail-page':'')?>"><div class="program-shell">
<header class="program-top">
 <a href="<?=$listing?'/#beranda':'/program/'?>" class="program-back" aria-label="<?=$listing?'Kembali ke beranda':'Kembali ke daftar Program'?>"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#arrow-right"></use></svg></a>
 <h1><?=$listing?'Program':'Detail Program'?></h1>
<?php if($listing):?><button class="catalog-search-toggle" type="button" aria-label="Cari program" aria-controls="catalog-search" aria-expanded="<?=$catalogQ!==''?'true':'false'?>"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#search"></use></svg></button><?php endif;?>
</header>
<?php if($listing):?>
<form class="catalog-search" role="search" action="/program/" id="catalog-search" <?=($catalogQ===''?'data-collapsed':'')?>>
 <input type="hidden" name="urut" value="<?=esc($catalogOrder)?>"><input type="hidden" name="status" value="<?=esc($catalogStatus)?>">
 <label class="catalog-sr" for="catalog-q">Cari program</label><input id="catalog-q" name="q" type="search" maxlength="120" value="<?=esc($catalogQ)?>" placeholder="Cari program">
 <button type="submit">Cari</button>
</form>
<div class="catalog-tools" aria-label="Pengaturan tampilan katalog">
 <button type="button" data-catalog-open="filter" aria-haspopup="dialog"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#list-checks"></use></svg>Filter<?php if($catalogStatus!=='semua'):?><span class="catalog-sr">: <?=esc($statusLabels[$catalogStatus])?></span><span class="catalog-dot" aria-hidden="true"></span><?php endif;?></button>
 <button type="button" data-catalog-open="sort" aria-haspopup="dialog"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#list-checks"></use></svg><?=esc($sortLabels[$catalogOrder])?></button>
 <?php if($catalogQ!==''||$catalogOrder!=='pilihan'||$catalogStatus!=='semua'):?><a href="/program/">Reset</a><?php endif;?>
</div>
<?php endif;?>
<main class="program-list" aria-label="<?=$listing?'Daftar program':'Detail program'?>">
<?php if($unavailable):?><p class="program-note">Daftar program belum dapat dimuat. Silakan coba lagi.</p>
<?php elseif($listing):?>
 <?php if(!$programs):?><p class="catalog-empty"><?=$catalogQ!==''||$catalogStatus!=='semua'?'Tidak ada program yang cocok.':'Belum ada program yang ditayangkan.'?></p><?php endif;?>
 <div class="catalog-grid">
 <?php $hasLegacy=false;foreach($programs as $item):
  $url='/campaign/'.$item['slug'].'/';$img=bunProgramCover($item);$days=programDays($item['ends_on'],$today);
  $legacy=$item['legacy_collected']!==null&&!isset($amounts[$item['id']]);$hasLegacy=$hasLegacy||$legacy;
  $goal=(int)($item['goal']??0);$total=bunProgramAmount($item,$amounts);$pct=$goal>0?min(100,(int)floor($total/$goal*100)):null;
 ?>
 <article class="catalog-card">
  <a href="<?=esc($url)?>" aria-labelledby="program-<?=(int)$item['id']?>">
   <div class="program-picture catalog-picture"><?php if($img):?><img src="<?=esc($img)?>" alt="" width="750" height="528" loading="lazy"><?php else:?><svg aria-hidden="true"><use href="/v3/assets/icons.svg#hand-heart"></use></svg><?php endif;?></div>
   <div class="catalog-card-body">
    <h2 id="program-<?=(int)$item['id']?>"><?=esc($item['title'])?></h2>
    <p class="catalog-organizer">Bunyanun Marshush</p>
    <?php if($pct!==null):?><p class="catalog-progress-note"><?=$pct?>%</p><progress max="100" value="<?=$pct?>" aria-label="Persentase target dana"></progress>
    <?php else:?><p class="catalog-progress-note">Tanpa target</p><div class="catalog-progress-track" aria-hidden="true"></div><?php endif;?>
    <dl><div><dt>Terkumpul</dt><dd><?=esc(programMoney($total))?></dd></div><div><dt>Sisa waktu</dt><dd><?=$days===null?'Tanpa batas':($days<0?'Tutup':($days===0?'Hari ini':$days.' hari'))?></dd></div></dl>
   </div>
  </a>
 </article>
 <?php endforeach;?>
 </div>
 <?php if($hasLegacy):?><p class="program-note">Angka historis program lama berasal dari situs sebelumnya per 20 Desember 2026, bukan saldo baru.</p><?php endif;?>
<?php elseif($program):
 $img=bunProgramCover($program);$days=programDays($program['ends_on'],$today);
 ?>
 <article class="program-detail">
  <h2><?=esc($program['title'])?></h2>
  <?php if($img):?><img class="program-detail-cover" src="<?=esc($img)?>" alt="" width="750" height="528"><?php endif;?>
  <div class="program-content program-detail-facts"><?php programNumbers($program,$amounts,$days); ?>
  <?php if($program['goal']!==null):?><p class="program-note">Target: <?=esc(programMoney((int)$program['goal']))?></p><?php endif;?>
  <?php if($program['legacy_collected']!==null&&!isset($amounts[$program['id']])):?><p class="program-note">Angka historis dari situs sebelumnya, bukan saldo baru.</p><?php endif;?></div>
  <?php if($program['summary']):?><p><strong><?=esc($program['summary'])?></strong></p><?php endif;?>
  <div class="program-copy"><?php foreach(preg_split('/\n{2,}/',str_replace("\r","",$program['body']))?:[] as $p): if(trim($p)==='')continue;?><p><?=nl2br(esc($p),false)?></p><?php endforeach;?></div>
 </article>
<?php else:?><p>Program tidak ditemukan atau tidak lagi ditayangkan.</p><a href="/program/">Lihat daftar program</a><?php endif;?>
</main></div>
<?php if($listing):?><dialog class="catalog-dialog" id="catalog-dialog" aria-labelledby="catalog-dialog-title">
 <div class="catalog-dialog-heading"><h2 id="catalog-dialog-title">Filter Program</h2><form method="dialog"><button aria-label="Tutup filter">×</button></form></div>
 <form action="/program/">
  <input type="hidden" name="q" value="<?=esc($catalogQ)?>">
  <fieldset><legend>Urutkan</legend><?php foreach($sortLabels as $k=>$label):?><label><input type="radio" name="urut" value="<?=esc($k)?>" <?=$k===$catalogOrder?'checked':''?>> <?=esc($label)?></label><?php endforeach;?></fieldset>
  <fieldset id="catalog-status"><legend>Status Program</legend><?php foreach($statusLabels as $k=>$label):?><label><input type="radio" name="status" value="<?=esc($k)?>" <?=$k===$catalogStatus?'checked':''?>> <?=esc($label)?></label><?php endforeach;?></fieldset>
  <div class="catalog-dialog-actions"><a href="/program/">Reset</a><button type="submit">Terapkan</button></div>
 </form>
</dialog>
<nav class="public-dock" aria-label="Navigasi bawah">
 <a href="/program/" aria-current="page"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#panels-top-left"></use></svg>Program</a>
 <a href="/kalkulator-zakat/"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#list-checks"></use></svg>Kalkulator</a>
 <a class="dock-main" href="/donasi/"><span><svg aria-hidden="true"><use href="/v3/assets/icons.svg#hand-heart"></use></svg></span>Donasi</a>
 <a href="/artikel/"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#newspaper"></use></svg>Artikel</a>
 <a href="/tentang/"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg>Tentang</a>
</nav>
<?php elseif($program&&!$unavailable):?>
<footer class="program-action" aria-label="Aksi program">
  <button class="program-share-trigger" type="button" aria-haspopup="dialog" aria-controls="program-share" hidden>
   <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4m-6.8 7 6.8 4"/></svg>Bagikan
  </button>
  <?php if($days===null||$days>=0):?><a class="program-donate" href="/donasi/?program=<?=esc($program['slug'])?>">Donasi Sekarang</a><?php else:?><p class="program-action-closed">Periode donasi sudah berakhir.</p><?php endif;?>
</footer>
<dialog class="program-share-dialog" id="program-share" aria-labelledby="program-share-title">
  <div class="program-share-heading"><h2 id="program-share-title">Bagikan program</h2><form method="dialog"><button type="submit" aria-label="Tutup menu bagikan" autofocus>×</button></form></div>
  <p class="program-share-title"><?=esc($shareTitle)?></p>
  <div class="program-share-options">
   <a href="https://wa.me/?text=<?=esc(rawurlencode($shareTitle."\n".$shareUrl))?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
   <button type="button" data-program-copy="instagram">Instagram</button>
   <a href="https://www.facebook.com/sharer/sharer.php?u=<?=esc(rawurlencode($shareUrl))?>" target="_blank" rel="noopener noreferrer">Facebook</a>
   <a href="https://www.threads.com/intent/post?text=<?=esc(rawurlencode($shareTitle))?>&amp;url=<?=esc(rawurlencode($shareUrl))?>" target="_blank" rel="noopener noreferrer">Threads</a>
  </div>
  <label class="program-share-label" for="program-share-link">Tautan program</label>
  <div class="program-share-copy"><input id="program-share-link" type="url" value="<?=esc($shareUrl)?>" readonly><button type="button" data-program-copy="link">Salin</button></div>
  <p class="program-share-status" role="status"></p>
</dialog>
<?php endif;?>
</body></html>
