<?php
declare(strict_types=1);
function bunHomeFromForm(): array {
    $slides=$_POST['slides']??[];
    if(!is_array($slides))throw new DomainException('Format slide tidak valid.');
    foreach($slides as &$slide){
        if(!is_array($slide))throw new DomainException('Format slide tidak valid.');
        $slide['image']=bunHomePostedImage($slide);
    }
    unset($slide);
    $photos=[];
    foreach(['opening','csr'] as $key){
        $raw=$_POST['photos'][$key]??[];
        if(!is_array($raw))throw new DomainException('Format foto tidak valid.');
        $photos[$key]=bunHomePostedImage($raw);
    }
    return bunHomeNormalize([
        'opening'=>$_POST['opening']??'','article_mode'=>$_POST['article_mode']??'auto',
        'articles'=>$_POST['articles']??[],'programs'=>$_POST['programs']??[],
        'hidden'=>array_values(array_diff(array_keys(HOME_AREAS),is_array($_POST['visible']??null)?array_filter($_POST['visible'],'is_string'):[])),'slides'=>$slides,'photos'=>$photos
    ]);
}
function bunHomePostedImage(array $entry): string {
    $url=bunHomeText($entry['url']??$entry['image']??'',500,'Tautan foto');
    if($url!=='')return $url;
    $asset=bunHomeText($entry['asset']??'',30,'Foto unggahan');
    if($asset!==''&&!bunHomeMediaId($asset))throw new DomainException('Foto unggahan tidak valid.');
    return $asset;
}
function bunHomeAction(string $action,int $staffId,int $sessionRev): never {
    $returnTo='/admin/?tab=pengaturan&area=beranda';
    try{
        $cfg=bunHomeFromForm();
        if($action==='home-preview'){
            bunHomeVerifyMedia($cfg);
            $data=bunHomePublicData($cfg,true);
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' https:; frame-src https://www.youtube-nocookie.com; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
            header('Referrer-Policy: no-referrer');
            bunHomeRender($data);
        }
        $expected=field('revision');
        if(!preg_match('/^[0-9]{1,10}$/D',$expected))throw new DomainException('Muat ulang halaman sebelum menyimpan.');
        db()->beginTransaction();
        query('SELECT id FROM bun_admin WHERE id=1 FOR UPDATE')->fetchColumn();
        if($staffId>0){
            $me=query('SELECT enabled,role,auth_revision FROM bun_staff WHERE id=? FOR UPDATE',[$staffId])->fetch();
            if(!$me||!(int)$me['enabled']||$me['role']!=='superadmin'||(int)$me['auth_revision']!==$sessionRev)throw new DomainException('Akses Superadmin diperlukan.');
        }elseif((int)query('SELECT auth_revision FROM bun_admin_profile WHERE id=1')->fetchColumn()!==$sessionRev){
            throw new DomainException('Sesi berubah. Masuk kembali.');
        }
        $json=json_encode($cfg,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $goLive=$action==='home-publish';
        $out=query('UPDATE bun_home_settings SET draft=?, published=IF(?,?,published), revision=revision+1, updated_at=UTC_TIMESTAMP() WHERE id=1 AND revision=?',[$json,(int)$goLive,$json,(int)$expected]);
        if($out->rowCount()!==1)throw new DomainException('Pengaturan sudah berubah di tab lain. Muat data terbaru dan ulangi.');
        $media=bunHomeVerifyMedia($cfg);
        if($goLive)bunHomePublishMedia($media);
        bunAudit($staffId,$goLive?'Terbitkan pengaturan beranda':'Simpan draf beranda');
        db()->commit();
        $_SESSION['flash']=$goLive?'Pengaturan beranda sudah tayang.':'Draf disimpan. Beranda publik belum berubah.';
    }catch(DomainException $e){
        if(db()->inTransaction())db()->rollBack();
        if($action==='home-preview'){
            http_response_code(422);header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: default-src 'none'; frame-ancestors 'self'; base-uri 'none'");
            echo '<p>'.esc($e->getMessage()).'</p>';exit;
        }
        $_SESSION['flash']=$e->getMessage();
        try{$_SESSION['home_form']=bunHomeFromForm();}catch(DomainException $ignore){}
    }catch(Throwable $e){
        if(db()->inTransaction())db()->rollBack();
        error_log('Bunyanun homepage settings unavailable');
        $_SESSION['flash']='Pengaturan belum tersimpan. Coba lagi.';
    }
    header('Location: '.$returnTo,true,303);exit;
}
