<?php
declare(strict_types=1);

function bunProgramSave(int $actorId,int $actorRev): never {
    $rawId=field('id');$rawRevision=field('revision');
    if(!preg_match('/^[0-9]{1,10}$/D',$rawId)||!preg_match('/^[0-9]{1,10}$/D',$rawRevision))flash('Data program tidak valid.','program');
    $id=(int)$rawId;$revision=(int)$rawRevision;
    $title=field('title');$slugInput=field('slug');$summary=field('summary');$body=field('body');
    $state=field('state');$ends=field('ends_on');$order=field('sort_order');$goal=field('goal');
    $listed=field('listed')==='yes';
    $return='program'.($id?'&edit='.$id:'&new=1');
    if(!isset(BUN_PROGRAM_STATUS[$state])||(!$id&&$state==='archived')||chars($title)<3||chars($title)>145||chars($summary)>280||chars($body)<5||strlen($body)>40000||
        !preg_match('/^\d{1,4}$/D',$order)||($goal!==''&&!preg_match('/^[1-9][0-9]{0,11}$/D',$goal)))
        flash('Periksa judul, isi, urutan, target, dan status program.',$return);
    if($ends!==''){
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$ends,new DateTimeZone('Asia/Jakarta'));
        if(!$date||$date->format('Y-m-d')!==$ends||$ends<'2020-01-01'||$ends>'2099-12-31')flash('Isi tanggal penutupan yang valid.',$return);
    }
    $slug=$id?'':($slugInput?:bunSlug($title));
    if(!$id&&!bunProgramSlug($slug))flash('Alamat program hanya boleh berisi huruf kecil, angka, dan tanda hubung.',$return);
    $image=null;$mime=null;$file=$_FILES['cover']??null;
    if(is_array($file)&&($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
        if(($file['error']??null)!==UPLOAD_ERR_OK||!is_int($file['size']??null)||$file['size']<1||$file['size']>2*1024*1024||!is_uploaded_file($file['tmp_name']))
            flash('Ukuran foto maksimal 2 MB.',$return);
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$size=getimagesize($file['tmp_name']);
        if(!in_array($mime,BUN_PROGRAM_IMAGES,true)||!$size||($size['mime']??null)!==$mime||$size[0]*$size[1]>16000000)
            flash('Pilih foto JPG, PNG, WebP, atau AVIF yang valid.',$return);
        $image=file_get_contents($file['tmp_name']);if(!is_string($image)||$image==='')flash('Foto tidak dapat dibaca.',$return);
    }
    try{
        db()->beginTransaction();
        query('SELECT id FROM bun_admin WHERE id=1 FOR UPDATE')->fetchColumn();
        if($actorId>0){
            $actor=query('SELECT role,enabled,auth_revision FROM bun_staff WHERE id=? FOR UPDATE',[$actorId])->fetch();
            $allowed=$actor&&$actor['role']==='superadmin'&&(int)$actor['enabled']===1&&(int)$actor['auth_revision']===$actorRev;
        } else $allowed=(int)query('SELECT auth_revision FROM bun_admin_profile WHERE id=1 FOR UPDATE')->fetchColumn()===$actorRev;
        if(!$allowed){db()->rollBack();http_response_code(403);exit('Akses Superadmin diperlukan.');}
        $record=[$title,$summary?:null,$body,$goal===''?null:(int)$goal,$ends?:null,(int)$order,(int)$listed,$state];
        if($id){
            $updated=query('UPDATE bun_programs SET title=?,summary=?,body=?,goal=?,ends_on=?,sort_order=?,listed=?,state=?,revision=revision+1,updated_at=UTC_TIMESTAMP() WHERE id=? AND revision=?',[...$record,$id,$revision]);
            if($updated->rowCount()!==1)throw new DomainException('Program sudah berubah atau tidak ditemukan. Muat ulang dan coba lagi.');
        } else {
            query('INSERT INTO bun_programs (title,summary,body,goal,ends_on,sort_order,listed,state,slug) VALUES (?,?,?,?,?,?,?,?,?)',[...$record,$slug]);
            $id=(int)db()->lastInsertId();
        }
        if($image!==null){
            $q=db()->prepare('INSERT INTO bun_program_media (program_id,mime,image) VALUES (?,?,?) ON DUPLICATE KEY UPDATE mime=VALUES(mime),image=VALUES(image)');
            $q->bindValue(1,$id,PDO::PARAM_INT);$q->bindValue(2,$mime);$q->bindValue(3,$image,PDO::PARAM_LOB);$q->execute();
            query('UPDATE bun_programs SET has_image=1 WHERE id=?',[$id]);
        }
        bunAudit($actorId,match($state){'published'=>'Terbitkan program','archived'=>'Arsipkan program',default=>'Simpan draf program'},null,'Program #'.$id);
        db()->commit();
        flash('Program disimpan sebagai '.BUN_PROGRAM_STATUS[$state].'.','program&edit='.$id);
    }catch(DomainException $e){if(db()->inTransaction())db()->rollBack();flash($e->getMessage(),$return);}
    catch(Throwable $e){if(db()->inTransaction())db()->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)flash('Alamat program sudah dipakai. Pilih slug lain.',$return);throw $e;}
}
