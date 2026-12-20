<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
require '/opt/bunyanun/programs.php';
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
$slug=is_string($_GET['slug']??null)?$_GET['slug']:'';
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
<?php } ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow,noarchive">
<title><?=esc($title)?> | Bunyanun Marshush</title>
<link rel="icon" href="/v3/assets/bunyanun-favicon.svg"><link rel="stylesheet" href="/v3/migrasi/program.css?v=2"><link rel="stylesheet" href="/v3/public-dock.css?v=1"></head>
<body class="with-public-dock"><div class="program-shell">
<header class="program-top">
 <a href="<?=$listing?'/#beranda':'/program/'?>" class="program-back" aria-label="<?=$listing?'Kembali ke beranda':'Kembali ke daftar Program'?>"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#arrow-right"></use></svg></a>
 <h1><?=$listing?'Program':'Detail Program'?></h1>
</header>
<main class="program-list" aria-label="<?=$listing?'Daftar program':'Detail program'?>">
<?php if($unavailable):?><p class="program-note">Daftar program belum dapat dimuat. Silakan coba lagi.</p>
<?php elseif($listing):?>
 <?php if(!$programs):?><p>Belum ada program yang ditayangkan.</p><?php endif;?>
 <?php $hasLegacy=false;foreach($programs as $item):
  $url='/campaign/'.$item['slug'].'/';$img=bunProgramCover($item);$days=programDays($item['ends_on'],$today);
  $hasLegacy=$hasLegacy||($item['legacy_collected']!==null&&!isset($amounts[$item['id']]));
 ?>
 <article class="program-row">
  <a class="program-picture" href="<?=esc($url)?>" aria-label="<?=esc($item['title'])?>"><?php if($img):?><img src="<?=esc($img)?>" alt="" width="750" height="528" loading="lazy"><?php else:?><svg aria-hidden="true"><use href="/v3/assets/icons.svg#hand-heart"></use></svg><?php endif;?></a>
  <div class="program-content"><h2><a href="<?=esc($url)?>"><?=esc($item['title'])?></a></h2>
   <?php programNumbers($item,$amounts,$days); ?>
   <a class="program-organizer" href="/bm/">bunyanun-marshush</a>
  </div>
 </article>
 <?php endforeach;?>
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
  <?php if($days===null||$days>=0):?><a class="program-donate" href="/donasi/?program=<?=esc($program['slug'])?>">Donasi untuk Program Ini</a><?php else:?><p class="program-note">Periode donasi untuk program ini sudah berakhir.</p><?php endif;?>
 </article>
<?php else:?><p>Program tidak ditemukan atau tidak lagi ditayangkan.</p><a href="/program/">Lihat daftar program</a><?php endif;?>
</main></div>
<nav class="public-dock" aria-label="Navigasi bawah">
 <a href="/program/" aria-current="page"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#panels-top-left"></use></svg>Program</a>
 <a href="/kalkulator-zakat/"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#list-checks"></use></svg>Kalkulator</a>
 <a class="dock-main" href="/donasi/"><span><svg aria-hidden="true"><use href="/v3/assets/icons.svg#hand-heart"></use></svg></span>Donasi</a>
 <a href="/artikel/"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#newspaper"></use></svg>Artikel</a>
 <a href="/bm/"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#circle-user-round"></use></svg>Profil</a>
</nav>
</body></html>
