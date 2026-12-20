<?php
declare(strict_types=1);
const HOME_PHOTO_MIMES=['image/jpeg','image/png','image/webp','image/avif'];
function bunHomeMediaId(string $path): int {
    return preg_match('~^/home-media/([1-9][0-9]{0,9})$~D',$path,$m)?(int)$m[1]:0;
}
function bunHomeMediaSource(string $path,bool $private): string {
    return $private&&($id=bunHomeMediaId($path))?'/admin/?tab=pengaturan&area=beranda&asset=photo&id='.$id:$path;
}
function bunHomeServePhoto(mixed $id,bool $private): never {
    if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,9}$/D',$id)){http_response_code(404);exit;}
    try{
        $row=query('SELECT mime,image FROM bun_home_media WHERE id=?'.($private?'':' AND is_public=1'),[(int)$id])->fetch();
        if(!$row||!in_array($row['mime'],HOME_PHOTO_MIMES,true)){http_response_code(404);exit;}
        header('Cache-Control: no-store'.($private?', private':''));
        header('X-Content-Type-Options: nosniff');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('Content-Type: '.$row['mime']);
        header('Content-Length: '.strlen($row['image']));
        echo $row['image'];exit;
    }catch(Throwable $e){http_response_code(503);exit;}
}
function bunHomeInspectPhoto(string $path): array {
    $bytes=filesize($path);
    if($bytes===false||$bytes<1||$bytes>2*1024*1024)throw new DomainException('Ukuran foto maksimal 2 MB.');
    $shape=@getimagesize($path);
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    if(!$shape||!in_array($mime,HOME_PHOTO_MIMES,true)||$shape['mime']!==$mime||$shape[0]>6000||$shape[1]>6000||$shape[0]*$shape[1]>20000000)
        throw new DomainException('Pilih foto JPG, PNG, WebP, atau AVIF yang valid (maks. 20 megapiksel).');
    $image=file_get_contents($path);
    if($image===false||strlen($image)!==$bytes)throw new DomainException('Foto tidak bisa dibaca.');
    return [$mime,$image];
}
function bunHomeUpload(): never {
    header('Content-Type: application/json; charset=UTF-8');
    try{
        if(!throttle('home-photo',30,3600)){http_response_code(429);echo json_encode(['error'=>'Terlalu banyak unggahan. Coba lagi nanti.']);exit;}
        $f=$_FILES['photo']??null;
        if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))
            throw new DomainException('Unggah satu foto berukuran maksimal 2 MB.');
        [$mime,$image]=bunHomeInspectPhoto($f['tmp_name']);
        $q=db()->prepare('INSERT INTO bun_home_media (mime,image) VALUES (?,?)');
        $q->bindValue(1,$mime);$q->bindValue(2,$image,PDO::PARAM_LOB);$q->execute();
        $path='/home-media/'.(int)db()->lastInsertId();
        echo json_encode(['path'=>$path,'preview'=>bunHomeMediaSource($path,true)],JSON_THROW_ON_ERROR);exit;
    }catch(DomainException $e){http_response_code(422);echo json_encode(['error'=>$e->getMessage()]);exit;}
    catch(Throwable $e){error_log('Bunyanun home upload unavailable');http_response_code(503);echo json_encode(['error'=>'Foto belum bisa diunggah. Coba lagi.']);exit;}
}
function bunHomeVerifyMedia(array $cfg): array {
    $ids=array_values(array_unique(array_filter(array_map('bunHomeMediaId',[...array_column($cfg['slides'],'image'),...array_values($cfg['photos'])]))));
    if($ids){
        $marks=implode(',',array_fill(0,count($ids),'?'));
        if((int)query("SELECT COUNT(*) FROM bun_home_media WHERE id IN ($marks)",$ids)->fetchColumn()!==count($ids))
            throw new DomainException('Ada foto yang tidak ditemukan. Unggah kembali sebelum menyimpan.');
    }
    return $ids;
}
function bunHomePublishMedia(array $ids): void {
    if(!$ids){query('UPDATE bun_home_media SET is_public=0 WHERE is_public=1');return;}
    $marks=implode(',',array_fill(0,count($ids),'?'));
    query("UPDATE bun_home_media SET is_public=(id IN ($marks)) WHERE is_public=1 OR id IN ($marks)",[...$ids,...$ids]);
}
