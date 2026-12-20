<?php
declare(strict_types=1);
require '/opt/bunyanun/database.php';
require '/opt/bunyanun/programs.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function send(int $code,array $body): never {
    http_response_code($code);
    echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    exit;
}
function errorResponse(int $code,string $error): never {send($code,['error'=>$error]);}
function strField(array $data,string $key): string {return is_string($data[$key] ?? null) ? trim($data[$key]) : '';}
function isUuid(string $s): bool {return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD',$s);}
function publicRow(array $row): array {
    $out=array_intersect_key($row,array_flip(['id','amount','method','status','created_at','reviewed_at']));
    $out['amount']=(int)$out['amount'];
    foreach(['created_at','reviewed_at'] as $k) if($out[$k]!==null) $out[$k]=str_replace(' ','T',$out[$k]).'Z';
    return $out;
}
function isDuplicate(PDOException $e): bool {return (int)($e->errorInfo[1] ?? 0)===1062;}
try {
    $action=strField($_GET,'action'); $method=$_SERVER['REQUEST_METHOD'] ?? '';
    if($action==='qris'&&$method==='GET'){
        $v=strField($_GET,'v');
        bunStreamQris(preg_match('/^[1-9][0-9]{0,9}$/D',$v)?bunQrisMedia((int)$v,true):null);
    }
    $conf=publicConfig();
    if($action==='config' && $method==='GET'){
        if($conf['mode']==='live') try {checkDatabase();} catch(Throwable $e){send(200,['mode'=>'unavailable']);}
        if(array_key_exists('program',$_GET)){
            $campaign=bunPublishedProgram(strField($_GET,'program'));
            $conf['program']=$campaign?['slug'=>$campaign['slug'],'title'=>$campaign['title'],'open'=>bunProgramAccepts($campaign)]:null;
        }
        send(200,$conf);
    }
    if(!bunPaymentGate()||($action==='create'&&$conf['mode']!=='live')) errorResponse(503,'Pencatatan donasi sungguhan belum aktif.');
    if(in_array($action,['admin','review'],true) && !hash_equals('Bearer '.setting('DONASI_ADMIN_KEY'),(string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''))) errorResponse(401,'Kunci admin tidak valid.');
    $data=$_GET;
    if($method==='POST'){
        if(!preg_match('/^application\/json(?:;|$)/i',(string)($_SERVER['CONTENT_TYPE'] ?? ''))) errorResponse(415,'Format tidak didukung.');
        $raw=file_get_contents('php://input',false,null,0,4097);
        if($raw===false || strlen($raw)>4096) errorResponse(413,'Data terlalu besar.');
        try { $data=json_decode($raw,true,16,JSON_THROW_ON_ERROR); }catch(JsonException $e){errorResponse(400,'Data tidak valid.');}
        if(!is_array($data)||array_is_list($data))errorResponse(400,'Data tidak valid.');
    }
    $id=strtolower(strField($data,'id'));
    if($action==='create' && $method==='POST'){
        $payer=strField($data,'payer'); $email=strField($data,'email');
        $wa=preg_replace('/[\s()\-]/','',strField($data,'wa'));
        if(str_starts_with($wa,'08')) $wa='+62'.substr($wa,1);
        if(str_starts_with($wa,'628')) $wa='+'.$wa;
        $m=strField($data,'method'); $amount=$data['amount'] ?? null;
        if(strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^\+628\d{7,11}$/D',$wa)) errorResponse(400,'Masukkan email dan nomor WhatsApp yang valid.');
        if($m==='qris' && !isset($conf['qris'])) errorResponse(400,'QRIS belum tersedia.');
        if($m==='transfer' && empty($conf['banks'])) errorResponse(400,'Transfer bank belum tersedia.');
        if(!isUuid($id)||!is_int($amount)||$amount<1000||$amount>100000000||!in_array($m,['transfer','qris'],true)||!preg_match('/^[^\x00-\x1f\x7f]{2,90}$/uD',$payer)) errorResponse(400,'Periksa nominal, metode, dan nama pengirim.');
        $programSlug=strField($data,'program');
        if(array_key_exists('program',$data)&&!bunProgramSlug($programSlug))errorResponse(400,'Program donasi tidak valid.');
        $created=true;
        try {
            db()->beginTransaction();
            query('INSERT INTO bun_donations (id,amount,method,payer,email,whatsapp) VALUES (?,?,?,?,?,?)',[$id,$amount,$m,$payer,$email,$wa]);
            if($programSlug!==''){
                $campaign=bunPublishedProgram($programSlug,true);
                if(!$campaign||!bunProgramAccepts($campaign)){
                    db()->rollBack();
                    errorResponse(400,'Program ini tidak menerima donasi.');
                }
                query('INSERT INTO bun_donation_program_links (donation_id,program_id) VALUES (?,?)',[$id,(int)$campaign['id']]);
            }
            db()->commit();
        }catch(Throwable $e){
            if(db()->inTransaction())db()->rollBack();
            if(!($e instanceof PDOException)||!isDuplicate($e))throw $e;
            $created=false;
        }
        $row=query('SELECT d.*,p.slug AS program_slug FROM bun_donations d LEFT JOIN bun_donation_program_links l ON l.donation_id=d.id LEFT JOIN bun_programs p ON p.id=l.program_id WHERE d.id=?',[$id])->fetch();
        if(!$row||(int)$row['amount']!==$amount||$row['method']!==$m||$row['payer']!==$payer||$row['email']!==$email||$row['whatsapp']!==$wa||($row['program_slug']??'')!==$programSlug) errorResponse(409,'Kode ini sudah tercatat dengan rincian berbeda.');
        send($created?201:200,publicRow($row));
    }
    if($action==='status' && $method==='GET'){
        if(!isUuid($id)) errorResponse(400,'Kode donasi tidak valid.');
        $row=query('SELECT * FROM bun_donations WHERE id=?',[$id])->fetch();
        if(!$row) errorResponse(404,'Kode donasi belum tercatat.');
        send(200,publicRow($row));
    }
    if($action==='admin' && $method==='GET'){
        $rows=query('SELECT * FROM bun_donations ORDER BY created_at DESC,id DESC LIMIT 100')->fetchAll();
        $totals=query("SELECT COALESCE(SUM(amount),0) AS total,COUNT(*) AS count FROM bun_donations WHERE status='verified'")->fetch();
        send(200,['total'=>(string)$totals['total'],'count'=>(int)$totals['count'],'rows'=>array_map(fn($row)=>publicRow($row)+array_intersect_key($row,array_flip(['payer','email','whatsapp','settlement_ref'])),$rows)]);
    }
    if($action==='review' && $method==='POST'){
        $status=strField($data,'status'); $ref=strtoupper(strField($data,'ref'));
        if(!isUuid($id)||!in_array($status,['verified','rejected'],true))errorResponse(400,'Data pemeriksaan tidak valid.');
        if($status==='verified' && !preg_match('/^[A-Z0-9.\/_-]{4,100}$/D',$ref)) errorResponse(400,'Masukkan referensi mutasi yang unik (4–100 karakter).');
        try {$p=query("UPDATE bun_donations SET status=?,settlement_ref=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'",[$status,$status==='verified'?$ref:null,$id]);}
        catch(PDOException $e){if(isDuplicate($e))errorResponse(409,'Referensi bank atau QRIS ini sudah dipakai.'); throw $e;}
        if(!$p->rowCount())errorResponse(409,'Donasi sudah diproses atau tidak ditemukan.');
        send(200,publicRow(query('SELECT * FROM bun_donations WHERE id=?',[$id])->fetch()));
    }
    errorResponse(404,'Aksi tidak tersedia.');
} catch(Throwable $e){error_log('Donation API unavailable');errorResponse(503,'Layanan sedang tidak tersedia. Coba lagi nanti.');}
