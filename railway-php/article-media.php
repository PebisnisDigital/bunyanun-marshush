<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
$id=$_GET['id']??null;
if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,9}$/D',$id)){http_response_code(404);exit;}
try {
    $row=query("SELECT m.mime,m.image FROM bun_article_media m JOIN bun_articles a ON a.id=m.article_id WHERE a.id=? AND a.published_at IS NOT NULL AND a.cover_url=CONCAT('/artikel-media/',a.id)",[$id])->fetch();
    if(!$row||!in_array($row['mime'],['image/jpeg','image/png','image/webp','image/avif'],true)){http_response_code(404);exit;}
    header('Content-Type: '.$row['mime']);header('Cache-Control: no-store');header('Cross-Origin-Resource-Policy: same-origin');header('X-Content-Type-Options: nosniff');
    echo $row['image'];
}catch(Throwable $e){http_response_code(503);}
