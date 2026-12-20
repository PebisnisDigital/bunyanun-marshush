<?php
declare(strict_types=1);

const BUN_STAFF_ROLES=['superadmin'=>'Superadmin','admin'=>'Admin','editor'=>'Editor Artikel','marketing'=>'Marketing','finance'=>'Keuangan'];

function bunRoleTabs(string $role): array {
    return match($role){
       'superadmin'=>['program','donasi','artikel','analytics','pengaturan','akun'],
       'admin'=>['donasi','artikel','analytics','akun'],
       'editor'=>['artikel','akun'],
       'marketing'=>['analytics','akun'],
       'finance'=>['donasi','akun'],
       default=>[],
    };
}
function bunCanAct(string $role,string $action): bool {
    if(in_array($action,['program-save','home-preview','home-draft','home-publish','home-upload'],true))return $role==='superadmin';
    if(in_array($action,['logout','account-profile','account-password'],true))return $role!=='';
    if(str_starts_with($action,'team-')||str_starts_with($action,'payment-')||str_starts_with($action,'google-')||$action==='analytics-save')return $role==='superadmin';
    return in_array($action,['article-seo','article-save'],true)&&in_array('artikel',bunRoleTabs($role),true);
}
function bunStaffById(int $id): ?array {
    return $id>0?(query('SELECT s.id,s.display_name,s.email,s.whatsapp,s.role,s.enabled,s.auth_revision,s.password_hash IS NOT NULL AS activated,f.staff_id IS NOT NULL AS first_login,COALESCE(f.expires_at<=UTC_TIMESTAMP(),0) AS temp_expired FROM bun_staff s LEFT JOIN bun_staff_first_login f ON f.staff_id=s.id WHERE s.id=?',[$id])->fetch()?:null):null;
}
function bunAudit(int $actorId,string $action,?int $targetId=null,string $summary=''): void {
    query('INSERT INTO bun_staff_activity (actor_id,action_name,target_id,summary,happened_at) VALUES (?,?,?,?,UTC_TIMESTAMP())',[$actorId,$action,$targetId,$summary]);
}
function bunInvite(int $id): string {
    $token=bin2hex(random_bytes(32));
    query('INSERT INTO bun_staff_invites (staff_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 DAY)) ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash),expires_at=VALUES(expires_at),claimed_at=NULL',[$id,hash('sha256',$token)]);
    return 'https://'.setting('BUN_ADMIN_HOST').'/admin/?invite=1#invite='.$token;
}
function bunAuditDay(string $day): ?array {
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))return null;
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$day,new DateTimeZone('Asia/Jakarta'));
    if(!$d||$d->format('Y-m-d')!==$day)return null;
    $utc=new DateTimeZone('UTC');
    return [$d->setTimezone($utc)->format('Y-m-d H:i:s'),$d->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s')];
}
function bunStaffHistory(string $day,int $page): array {
    $bounds=bunAuditDay($day);$where=$bounds?' WHERE e.happened_at>=? AND e.happened_at<?':'';
    $args=$bounds??[];$n=(int)query("SELECT COUNT(*) FROM bun_staff_activity e$where",$args)->fetchColumn();
    $pages=max(1,(int)ceil($n/25));$page=max(1,min($page,$pages));$offset=($page-1)*25;
    $rows=query("SELECT e.*,s.display_name AS actor_name,t.display_name AS target_name FROM bun_staff_activity e LEFT JOIN bun_staff s ON s.id=e.actor_id LEFT JOIN bun_staff t ON t.id=e.target_id$where ORDER BY e.happened_at DESC,e.id DESC LIMIT 25 OFFSET $offset",$args)->fetchAll();
    return compact('rows','pages','page','n');
}
function bunTemporaryStaffPassword(): string {
    return rtrim(strtr(base64_encode(random_bytes(18)),'+/','-_'),'=');
}
function bunSetStaffTemporaryPassword(int $staffId,string $password): void {
    query('UPDATE bun_staff SET password_hash=?,auth_revision=auth_revision+1 WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$staffId]);
    query('INSERT INTO bun_staff_first_login (staff_id,expires_at) VALUES (?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 48 HOUR)) ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at)',[$staffId]);
}
function bunStaffDirectReply(int $status,array $data): never {
    http_response_code($status);header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
}
function bunStaffAdminAction(string $action,int $actor,int $actorRev): never {
    $direct=in_array($action,['team-direct','team-activate-direct'],true);
    try {
        if($direct&&!throttle('staff-direct-'.$actor,15,3600))bunStaffDirectReply(429,['error'=>'Terlalu banyak aktivasi. Coba lagi nanti.']);
        db()->beginTransaction();
        // Serialize access mutations under the permanent owner row.
        query('SELECT id FROM bun_admin WHERE id=1 FOR UPDATE')->fetchColumn();
        if($actor>0){
            $me=query('SELECT role,enabled,auth_revision FROM bun_staff WHERE id=? FOR UPDATE',[$actor])->fetch();
            if(!$me||(int)$me['enabled']!==1||$me['role']!=='superadmin'||(int)$me['auth_revision']!==$actorRev){db()->rollBack();http_response_code(403);exit('Akses Superadmin diperlukan.');}
        } else {
            $version=(int)query('SELECT auth_revision FROM bun_admin_profile WHERE id=1')->fetchColumn();
            if($version!==$actorRev){db()->rollBack();http_response_code(403);exit('Sesi Superadmin sudah berakhir.');}
        }
        $email=strtolower(field('email'));$role=field('role');$id=(int)field('staff_id');$name=field('name');
        $message='';
        if($action==='team-add'||$action==='team-direct'){
            if(chars($name)<2||chars($name)>90||preg_match('/[\x00-\x1f\x7f]/',$name))throw new DomainException('Isi nama admin, 2–90 karakter.');
            if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('Masukkan email admin yang valid.');
            if(!isset(BUN_STAFF_ROLES[$role]))throw new DomainException('Pilih role admin yang tersedia.');
            $ownerMail=strtolower((string)query('SELECT email FROM bun_admin_profile WHERE id=1')->fetchColumn());
            if($email===$ownerMail)throw new DomainException('Email ini dipakai oleh pemilik.');
            if(query('SELECT id FROM bun_staff WHERE email=?',[$email])->fetchColumn())throw new DomainException($direct?'Email ini sudah terdaftar. Jika masih menunggu aktivasi, buka Atur akses pada akun tersebut, lalu klik Aktifkan langsung.':'Email ini sudah dipakai.');
            query('INSERT INTO bun_staff (display_name,email,role) VALUES (?,?,?)',[$name,$email,$role]);
            $id=(int)db()->lastInsertId();
            if($direct){
                $temporary=bunTemporaryStaffPassword();bunSetStaffTemporaryPassword($id,$temporary);
                bunAudit($actor,'Tambah dan aktifkan admin langsung',$id,'Role: '.BUN_STAFF_ROLES[$role]);
            }else{
                $link=bunInvite($id);
                bunAudit($actor,'Tambah admin',$id,'Role: '.BUN_STAFF_ROLES[$role]);
                $message='Admin ditambahkan. Salin undangannya dan kirim secara pribadi.';
            }
        }elseif($action==='team-activate-direct'){
            if($id<1||$id===$actor)throw new DomainException('Akun pemilik dan akun sendiri tidak dapat diubah di sini.');
            $row=query('SELECT display_name,email,role,enabled,password_hash IS NOT NULL AS activated FROM bun_staff WHERE id=? FOR UPDATE',[$id])->fetch();
            if(!$row||(int)$row['enabled']!==1)throw new DomainException('Pilih akun tim yang tidak dinonaktifkan.');
            $pending=query('SELECT staff_id FROM bun_staff_first_login WHERE staff_id=? FOR UPDATE',[$id])->fetchColumn();
            if((int)$row['activated']===1&&!$pending)throw new DomainException('Akun sudah memiliki sandi pribadi.');
            $temporary=bunTemporaryStaffPassword();bunSetStaffTemporaryPassword($id,$temporary);
            query('DELETE FROM bun_staff_invites WHERE staff_id=? AND claimed_at IS NULL',[$id]);
            $name=$row['display_name'];$email=$row['email'];$role=$row['role'];
            bunAudit($actor,$pending?'Terbitkan ulang sandi sementara':'Aktifkan admin langsung',$id,'Role: '.BUN_STAFF_ROLES[$role]);
        }elseif($action==='team-update'||$action==='team-invite'){
            if($id<1||$id===$actor)throw new DomainException('Akun pemilik dan akun sendiri tidak dapat diubah di sini.');
            $row=query('SELECT role,enabled,password_hash IS NOT NULL AS activated FROM bun_staff WHERE id=? FOR UPDATE',[$id])->fetch();
            if(!$row)throw new DomainException('Akun admin tidak ditemukan.');
            if($action==='team-update'){
                if(!isset(BUN_STAFF_ROLES[$role])||!in_array(field('enabled'),['0','1'],true))throw new DomainException('Pilih role dan status yang valid.');
                $enabled=(int)field('enabled');
                if($role!==$row['role']||$enabled!==(int)$row['enabled']){
                    query('UPDATE bun_staff SET role=?,enabled=?,auth_revision=auth_revision+1 WHERE id=?',[$role,$enabled,$id]);
                    if(!$enabled)query('DELETE FROM bun_staff_invites WHERE staff_id=? AND claimed_at IS NULL',[$id]);
                    bunAudit($actor,'Ubah hak akses',$id,BUN_STAFF_ROLES[$row['role']].' → '.BUN_STAFF_ROLES[$role].'; '.((int)$row['enabled']?'aktif':'nonaktif').' → '.($enabled?'aktif':'nonaktif'));
                    $message='Hak akses diperbarui. Sesi lama akun tersebut tidak berlaku lagi.';
                }else $message='Tidak ada perubahan hak akses.';
            }else{
                if((int)$row['enabled']!==1||(int)$row['activated']!==0)throw new DomainException('Undangan baru hanya untuk akun aktif yang belum membuat sandi.');
                $link=bunInvite($id);bunAudit($actor,'Terbitkan ulang undangan',$id,'Undangan sebelumnya tidak berlaku.');
                $message='Undangan baru siap. Tautan sebelumnya sudah tidak berlaku.';
            }
        }else{db()->rollBack();http_response_code(400);exit('Aksi admin tidak tersedia.');}
        db()->commit();
        if($direct)bunStaffDirectReply(200,['id'=>$id,'name'=>$name,'email'=>$email,'role'=>BUN_STAFF_ROLES[$role],'password'=>$temporary,'login'=>'https://'.setting('BUN_ADMIN_HOST').'/admin/']);
        if(isset($link))$_SESSION['team_invite']=$link;
        flash($message,'pengaturan&area=tim');
    }catch(DomainException $e){if(db()->inTransaction())db()->rollBack();if($direct)bunStaffDirectReply(422,['error'=>$e->getMessage()]);flash($e->getMessage(),'pengaturan&area=tim');}
    catch(Throwable $e){
        if(db()->inTransaction())db()->rollBack();
        if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062){
            if($direct)bunStaffDirectReply(409,['error'=>'Email ini sudah dipakai.']);
            flash('Email ini sudah dipakai.','pengaturan&area=tim');
        }
        if($direct){error_log('Bunyanun direct staff activation unavailable');bunStaffDirectReply(503,['error'=>'Aktivasi belum dapat dikonfirmasi. Muat ulang daftar admin.']);}
        throw $e;
    }
}
function bunActivateStaff(string $token,string $password): ?array {
    if(!preg_match('/^[0-9a-f]{64}$/D',$token))return null;
    $hash=hash('sha256',$token);
    // Find the account first, then take locks in staff→invite order.
    $id=(int)query('SELECT staff_id FROM bun_staff_invites WHERE token_hash=?',[$hash])->fetchColumn();
    if($id===0)return null;
    try {
        db()->beginTransaction();
        $s=query('SELECT id,role,enabled,auth_revision,password_hash IS NOT NULL AS activated FROM bun_staff WHERE id=? FOR UPDATE',[$id])->fetch();
        $valid=$s&&(int)$s['enabled']===1&&(int)$s['activated']===0&&query('SELECT staff_id FROM bun_staff_invites WHERE staff_id=? AND token_hash=? AND claimed_at IS NULL AND expires_at>UTC_TIMESTAMP() FOR UPDATE',[$id,$hash])->fetchColumn();
        if(!$valid){db()->rollBack();return null;}
        query('UPDATE bun_staff SET password_hash=?,auth_revision=auth_revision+1 WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
        query('UPDATE bun_staff_invites SET claimed_at=UTC_TIMESTAMP() WHERE staff_id=?',[$id]);
        bunAudit($id,'Aktivasi akun',$id,'Akun diaktifkan melalui undangan.');
        db()->commit();return ['id'=>$id,'role'=>$s['role'],'auth_revision'=>(int)$s['auth_revision']+1];
    }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}
}
