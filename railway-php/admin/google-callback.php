<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
header('Cache-Control: no-store, private');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$host=setting('BUN_ADMIN_HOST');
if($host===''||!hash_equals($host,(string)($_SERVER['HTTP_HOST']??''))){http_response_code(404);exit('Tidak ditemukan.');}
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);exit;}
$get=fn($k)=>is_string($_GET[$k]??null)?$_GET[$k]:'';
$state=$get('state');$code=$get('code');$error=$get('error')!==''?'denied':'';
if(!preg_match('/^[0-9a-f]{64}$/D',$state)||($error===''&&!preg_match('/^[\x21-\x7e]{1,1800}$/D',$code))){http_response_code(400);exit('Sambungan Google tidak valid. Mulai lagi dari Analitik.');}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Selesaikan sambungan Google</title><link rel="stylesheet" href="/admin/style.css?v=13"></head><body>
<main><section class="panel auth"><p class="eyebrow">Bunyanun Marshush</p><h1>Selesaikan sambungan Google</h1><p>Konfirmasi untuk kembali ke panel pengurus. Jika sesi admin sudah berakhir, masuk dan ulangi sambungan dari Analitik.</p>
<form action="/admin/?tab=analytics&amp;view=integrasi" method="post">
<input type="hidden" name="action" value="google-oauth-finish"><input type="hidden" name="state" value="<?=esc($state)?>"><input type="hidden" name="code" value="<?=esc($code)?>"><input type="hidden" name="oauth_error" value="<?=esc($error)?>">
<button type="submit">Kembali ke Analitik</button></form></section></main>
</body></html>