<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
require '/opt/bunyanun/article-editor.php';
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$slug=is_string($_GET['slug']??null)?$_GET['slug']:'';
$row=false; $listing=$slug===''; $items=[];
try {
    if($listing) $items=query('SELECT a.slug,a.title,a.excerpt,a.cover_url,a.published_at,m.category FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id WHERE a.published_at IS NOT NULL ORDER BY a.published_at DESC,a.id DESC LIMIT 60')->fetchAll();
    elseif(preg_match('/^[a-z0-9-]{1,140}$/D',$slug)) $row=query('SELECT a.title,a.excerpt,a.body,a.cover_url,a.published_at,m.category,m.seo_title,m.cover_alt,m.formatted FROM bun_articles a LEFT JOIN bun_article_meta m ON m.article_id=a.id WHERE a.slug=? AND a.published_at IS NOT NULL',[$slug])->fetch();
}catch(Throwable $e){http_response_code(503);}
$archive=[
 'sosialisasi'=>['title'=>'Sosialisasi Program Persiapan Kuliah Al-Azhar','excerpt'=>'Materi sosialisasi dan gambaran persiapan studi.'],
 'registrasi-idad'=>['title'=>'Registrasi Beasiswa I’dad Al-Azhar','excerpt'=>'Arsip informasi registrasi.'],
 'daftar-2026'=>['title'=>'Pendaftaran Beasiswa I’dad Al-Azhar','excerpt'=>'Arsip informasi penerimaan.'],
];
if(!$listing&&!$row&&isset($archive[$slug])){
    http_response_code(200);
    readfile(__DIR__.'/v3/migrasi/'.$slug.'.html');
    exit;
}
if($listing){
    $existing=array_fill_keys(array_column($items,'slug'),true);
    foreach($archive as $key=>$entry) if(!isset($existing[$key])) $items[]=array_merge($entry,['slug'=>$key,'published_at'=>null]);
}
if(!$listing&&!$row&&http_response_code()!==503) http_response_code(404);
$meta=$row?bunSeo(array_merge($row,['slug'=>$slug]))['preview']:null;
$origin='https://'.(setting('BUN_ADMIN_HOST')?:'bunyanun-marshush.up.railway.app');
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1<?=$listing?',viewport-fit=cover':''?>">
<title><?=esc($meta['title']??($listing?'Artikel':'Artikel tidak tersedia'))?> | Bunyanun Marshush</title><?php if($row): ?><meta name="description" content="<?=esc($meta['summary'])?>"><link rel="canonical" href="<?=esc($origin.'/artikel/'.$slug)?>"><meta property="og:title" content="<?=esc($meta['title'])?>"><meta property="og:description" content="<?=esc($meta['summary'])?>"><?php endif; ?><link rel="icon" type="image/svg+xml" href="/v3/assets/bunyanun-favicon.svg">
<?php if($listing): ?><link rel="stylesheet" href="/v3/migrasi/program.css?v=3"><link rel="stylesheet" href="/v3/migrasi/program-catalog.css?v=1"><link rel="stylesheet" href="/v3/migrasi/article-catalog.css?v=1"><?php else: ?><link rel="stylesheet" href="/v3/reading.css?v=2"><?php endif; ?><script defer src="/v3/content.js"></script><link rel="stylesheet" href="/v3/public-dock.css?v=1"></head><body class="with-public-dock<?=$listing?' catalog-page article-catalog':''?>" data-web-page="artikel">
<?php if($listing): ?>
<div class="program-shell">
<header class="program-top"><a href="/#beranda" class="program-back" aria-label="Kembali ke beranda"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#arrow-right"></use></svg></a><h1>Artikel</h1></header>
<main class="program-list" aria-label="Daftar artikel">
<?php if(!$items): ?><p class="catalog-empty">Belum ada artikel yang diterbitkan.</p><?php endif; ?>
<div class="catalog-grid">
<?php foreach($items as $item):
 $cover=$item['cover_url']??'';
 $picture=$cover&&(validCover($cover)||preg_match('~^/artikel-media/\d+$~D',$cover));
 $label=$item['published_at']?(trim((string)($item['category']??''))?:'Artikel'):'Arsip';
?>
<article class="catalog-card">
 <a href="/artikel/<?=esc($item['slug'])?>" aria-labelledby="article-<?=esc($item['slug'])?>">
  <div class="program-picture catalog-picture article-cover"><?php if($picture): ?><img src="<?=esc($cover)?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" width="420" height="296"><?php else: ?><svg aria-hidden="true"><use href="/v3/assets/icons.svg#newspaper"></use></svg><?php endif; ?></div>
  <div class="catalog-card-body">
   <p class="article-category"><?=esc($label)?></p>
   <h2 id="article-<?=esc($item['slug'])?>"><?=esc($item['title'])?></h2>
   <?php if($item['excerpt']!==''): ?><p class="article-summary"><?=esc($item['excerpt'])?></p><?php endif; ?>
   <p class="article-card-foot"><?=$item['published_at']?esc(timeWib($item['published_at'])):'Arsip dari situs sebelumnya'?></p>
  </div>
 </a>
</article>
<?php endforeach; ?>
</div>
<?php else: ?>
<main><a href="/#beranda">← Kembali ke beranda</a>
<?php if($row): ?><article><h1><?=esc($row['title'])?></h1><p class="date"><?=esc(timeWib($row['published_at']))?></p>
<?php if(!empty($row['category'])): ?><p class="date"><?=esc($row['category'])?></p><?php endif; ?>
<?php if($row['cover_url']&&(validCover($row['cover_url'])||preg_match('~^/artikel-media/\d+$~D',$row['cover_url']))): ?><img alt="<?=esc($row['cover_alt']??'')?>" referrerpolicy="no-referrer" src="<?=esc($row['cover_url'])?>"><?php endif; ?>
<p class="intro"><?=esc($row['excerpt'])?></p><div class="article-prose"><?=bunArticleHtml($row['body'],!empty($row['formatted']))?></div></article>
<?php else: ?><h1>Artikel tidak tersedia</h1><p>Cek artikel lain di beranda.</p><?php endif; ?>
<?php endif; ?>
</main><?php if($listing): ?></div><?php endif; ?><nav class="public-dock" aria-label="Navigasi bawah">
 <a href="/program/"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#panels-top-left"></use></svg>Program</a>
 <a href="/kalkulator-zakat/"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#list-checks"></use></svg>Kalkulator</a>
 <a class="dock-main" href="/donasi/"><span><svg aria-hidden="true"><use href="/v3/assets/icons.svg#hand-heart"></use></svg></span>Donasi</a>
 <a href="/artikel/" aria-current="page"><svg aria-hidden="true"><use href="/v3/assets/icons.svg#newspaper"></use></svg>Artikel</a>
 <a href="/tentang/"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg>Tentang</a>
</nav>
</body></html>
