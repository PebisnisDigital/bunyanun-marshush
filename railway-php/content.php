<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
header('Referrer-Policy: no-referrer');
try {
    $method=$_SERVER['REQUEST_METHOD']??'';
    if ($method==='POST'){
        $host=(string)($_SERVER['HTTP_HOST']??'');
        if(($_SERVER['HTTP_ORIGIN']??'')!=='https://'.$host || ($_SERVER['HTTP_SEC_GPC']??'')==='1'
          || ($_SERVER['HTTP_DNT']??'')==='1' || isset($_COOKIE['__Secure-bunadmin'])
          || !str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE']??'')),'application/json')){http_response_code(403);exit;}
        $raw=file_get_contents('php://input',false,null,0,512);
        $data=is_string($raw)&&strlen($raw)<512?json_decode($raw,true):null;
        $page=$data['page']??null;
        if(!in_array($page,['beranda','artikel'],true)){http_response_code(400);exit;}
        if((int)analyticsSettings()['enabled']===1){
            query('INSERT INTO bun_traffic_daily (traffic_day,page,views) VALUES (DATE(DATE_ADD(UTC_TIMESTAMP(), INTERVAL 7 HOUR)),?,1) ON DUPLICATE KEY UPDATE views=views+1',[$page]);
        }
        http_response_code(204);exit;
    }
    if($method!=='GET'){http_response_code(405);exit;}
    $s=analyticsSettings();
    $collect=(int)$s['enabled']===1&&!isset($_COOKIE['__Secure-bunadmin'])&&($_SERVER['HTTP_SEC_GPC']??'')!=='1'&&($_SERVER['HTTP_DNT']??'')!=='1';
    $rows=query('SELECT slug,title,excerpt,cover_url FROM bun_articles WHERE published_at IS NOT NULL AND on_home=1 ORDER BY published_at DESC,id DESC LIMIT 8')->fetchAll();
    echo json_encode(['analytics'=>$collect,'ga'=>$collect?$s['ga_id']:null,'articles'=>$rows],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);echo '{"analytics":false,"ga":null,"articles":[]}';}
