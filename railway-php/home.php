<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/content-common.php';
require '/opt/bunyanun/programs.php';
require '/opt/bunyanun/home-settings.php';

header('Cache-Control: no-store');
if(isset($_GET['media']))bunHomeServePhoto($_GET['media'],false);
$data=null;
try{$data=bunHomePublicData(bunHomeDecode(bunHomeSettings()['published']??null));}
catch(Throwable $e){error_log('Bunyanun homepage data unavailable');}
bunHomeRender($data);
