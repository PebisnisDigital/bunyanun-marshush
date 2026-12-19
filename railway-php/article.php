<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$slug=is_string($_GET['slug']??null)?$_GET['slug']:'';
$row=false; $listing=$slug===''; $items=[];
try {
    if($listing) $items=query('SELECT slug,title,excerpt,published_at FROM bun_articles WHERE published_at IS NOT NULL ORDER BY published_at DESC,id DESC LIMIT 60')->fetchAll();
    elseif(preg_match('/^[a-z0-9-]{1,140}$/D',$slug)) $row=query('SELECT title,excerpt,body,cover_url,published_at FROM bun_articles WHERE slug=? AND published_at IS NOT NULL',[$slug])->fetch();
}catch(Throwable $e){http_response_code(503);}
if(!$listing&&!$row&&http_response_code()!==503) http_response_code(404);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=esc($row['title']??($listing?'Artikel':'Artikel tidak tersedia'))?> | Bunyanun Marshush</title><link rel="icon" type="image/svg+xml" href="/v3/assets/bunyanun-favicon.svg">
<link rel="stylesheet" href="/v3/reading.css"><script defer src="/v3/content.js"></script></head><body data-web-page="artikel">
<main><a href="/#beranda">← Kembali ke beranda</a>
<?php if($listing): ?><h1>Artikel Bunyanun Marshush</h1>
<?php if(!$items): ?><p>Belum ada artikel yang diterbitkan.</p><?php endif; ?>
<?php foreach($items as $item): ?><article class="list-item"><h2><a href="/artikel/<?=esc($item['slug'])?>"><?=esc($item['title'])?></a></h2><p class="date"><?=esc(timeWib($item['published_at']))?></p><p><?=esc($item['excerpt'])?></p></article><?php endforeach; ?>
<?php elseif($row): ?><article><h1><?=esc($row['title'])?></h1><p class="date"><?=esc(timeWib($row['published_at']))?></p>
<?php if($row['cover_url']&&validCover($row['cover_url'])): ?><img alt="" referrerpolicy="no-referrer" src="<?=esc($row['cover_url'])?>"><?php endif; ?>
<p class="intro"><?=esc($row['excerpt'])?></p><div class="paragraphs"><?=nl2br(esc($row['body']))?></div></article>
<?php else: ?><h1>Artikel tidak tersedia</h1><p>Cek artikel lain di beranda.</p><?php endif; ?>
</main></body></html>
