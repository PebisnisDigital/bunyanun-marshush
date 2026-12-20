<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/programs.php';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$id=is_string($_GET['id']??null)&&preg_match('/^[1-9][0-9]{0,9}$/D',$_GET['id'])?(int)$_GET['id']:0;
if(!$id){http_response_code(404);exit;}
try{
 $row=query("SELECT m.mime,m.image FROM bun_program_media m JOIN bun_programs p ON p.id=m.program_id WHERE m.program_id=? AND p.state='published'",[$id])->fetch();
 if(!$row||!in_array($row['mime'],BUN_PROGRAM_IMAGES,true)){http_response_code(404);exit;}
 header('Content-Type: '.$row['mime']);header('Content-Length: '.strlen($row['image']));echo $row['image'];
}catch(Throwable $e){http_response_code(503);}
