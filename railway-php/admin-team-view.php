<nav class="analytics-tabs" aria-label="Menu pengelolaan admin">
<a href="/admin/?tab=pengaturan&amp;area=tim" <?=$adminTab==='akun'?'aria-current="page"':''?>>Daftar admin</a>
<a href="/admin/?tab=pengaturan&amp;area=tim&amp;view=riwayat" <?=$adminTab==='riwayat'?'aria-current="page"':''?>>Riwayat aktivitas</a>
</nav>
<?php if($adminTab==='akun'): ?>
<section class="panel">
<h2>Tambah admin</h2>
<p>Aktifkan langsung dengan sandi sementara, atau buat tautan undangan 7 hari.</p>
<form method="post" action="/admin/?tab=pengaturan&amp;area=tim"><?php csrf();?>
<label>Nama<input name="name" required minlength="2" maxlength="90"></label>
<label>Email masuk<input name="email" type="email" required maxlength="254"></label>
<label>Role<select name="role"><?php foreach(BUN_STAFF_ROLES as $key=>$label):?><option value="<?=$key?>" <?=$key==='editor'?'selected':''?>><?=esc($label)?></option><?php endforeach;?></select></label>
<div class="actions"><button name="action" value="team-direct" data-team-direct hidden>Aktifkan langsung</button><button class="secondary" name="action" value="team-add">Buat undangan</button></div>
</form>
<?php if(is_string($inviteLink)&&$inviteLink!==''): ?>
<div class="seo-info"><label>Tautan undangan pribadi<input id="team-invite-url" type="text" value="<?=esc($inviteLink)?>" readonly autocomplete="off"></label>
<button type="button" class="secondary" data-copy-invite="team-invite-url">Salin undangan</button>
<p class="team-subtitle">Bagikan hanya ke admin yang dituju. Jika sedang login sebagai pemilik, buka tautan di jendela privat untuk memakai akun lain.</p></div>
<?php endif;?>
<p id="team-direct-feedback" role="status" hidden></p>
<div class="seo-info" id="team-direct-result" hidden>
 <strong>Akses admin siap</strong>
 <p>Sandi sementara ditampilkan sekali. Kirim hanya melalui chat pribadi. Berlaku 48 jam atau sampai diganti.</p>
 <label>Chat WhatsApp<textarea rows="11" id="team-direct-chat" readonly autocomplete="off" spellcheck="false"></textarea></label>
 <div class="actions"><button type="button" data-copy-invite="team-direct-chat">Salin chat WA</button><button type="button" class="secondary" id="team-direct-close">Selesai</button></div>
</div>
</section>
<section class="panel">
<h2>Daftar admin</h2>
<div class="team-entry"><h3><?=esc(($ownerProfile['display_name']??'')?:'Pemilik Bunyanun')?></h3>
<?php if(!empty($ownerProfile['email'])):?><span class="team-subtitle"><?=esc($ownerProfile['email'])?></span><?php endif;?>
<span class="team-role">Superadmin pemilik</span><small>Role pemilik tidak dapat diturunkan.</small></div>
<?php foreach($adminRows as $user):$uid=(int)$user['id'];$enabled=(bool)$user['enabled'];$activated=(bool)$user['activated'];?>
<article class="team-entry">
<h3><?=esc($user['display_name'])?><?=$staffId===$uid?' (Anda)':''?></h3>
<span class="team-subtitle"><?=esc($user['email'])?> · Admin #<?=$uid?></span>
<span class="team-role"><?=esc(BUN_STAFF_ROLES[$user['role']])?></span>
<small><?=$enabled?(!empty($user['first_login'])?(!empty($user['temp_expired'])?'Sandi sementara kedaluwarsa':'Aktif · belum ganti sandi'):($activated?'Aktif':'Menunggu aktivasi')):'Nonaktif'?></small>
<?php if($staffId!==$uid): ?>
<details><summary>Atur akses</summary>
<form method="post" action="/admin/?tab=pengaturan&amp;area=tim"><?php csrf();?><input type="hidden" name="staff_id" value="<?=$uid?>">
<label>Role<select name="role"><?php foreach(BUN_STAFF_ROLES as $key=>$label):?><option value="<?=$key?>" <?=$key===$user['role']?'selected':''?>><?=esc($label)?></option><?php endforeach;?></select></label>
<label>Status<select name="enabled"><option value="1" <?=$enabled?'selected':''?>>Aktif</option><option value="0" <?=$enabled?'':'selected'?>>Nonaktif</option></select></label>
<button type="submit" name="action" value="team-update">Simpan akses</button></form>
<?php if($enabled&&(!$activated||!empty($user['first_login']))):?>
<form method="post" action="/admin/?tab=pengaturan&amp;area=tim"><?php csrf();?><input type="hidden" name="staff_id" value="<?=$uid?>"><button class="secondary" name="action" value="team-activate-direct" data-team-direct hidden><?=$activated?'Buat sandi sementara baru':'Aktifkan langsung'?></button></form>
<?php endif;?>
<?php if($enabled&&!$activated):?><form method="post" action="/admin/?tab=pengaturan&amp;area=tim"><?php csrf();?><input type="hidden" name="staff_id" value="<?=$uid?>"><button class="secondary" name="action" value="team-invite">Buat undangan baru</button></form><?php endif;?>
</details>
<?php endif;?>
</article>
<?php endforeach;?>
</section>
<section class="panel"><details class="compact-fold"><summary>Hak akses tiap role</summary>
<ul>
<li><strong>Superadmin:</strong> semua menu, kelola admin dan role, riwayat aktivitas, serta pengaturan Google.</li>
<li><strong>Admin:</strong> laporan Donasi, kelola Artikel, dan baca Analitik.</li>
<li><strong>Editor Artikel:</strong> buat, edit, dan terbitkan artikel.</li>
<li><strong>Marketing:</strong> baca Analitik dan Dashboard SEO tanpa mengubah pengaturan.</li>
<li><strong>Keuangan:</strong> baca laporan Donasi.</li>
</ul><p>Setiap admin bisa mengelola akun sendiri.</p></details></section>
<?php else: ?>
<section class="panel team-history">
<h2>Riwayat aktivitas admin</h2>
<p>Lihat siapa yang masuk, mengubah akses, profil, atau pengaturan, dan menyimpan atau menerbitkan artikel. Riwayat dimulai sejak fitur ini diaktifkan.</p>
<form method="get" class="filters" action="/admin/"><input type="hidden" name="tab" value="pengaturan"><input type="hidden" name="area" value="tim"><input type="hidden" name="view" value="riwayat">
<label>Tanggal (WIB)<input type="date" name="day" value="<?=esc($auditDay==='semua'?$today:$auditDay)?>"></label><button class="secondary">Tampilkan</button></form>
<p class="team-actions"><a href="?tab=pengaturan&amp;area=tim&amp;view=riwayat&amp;day=<?=esc($today)?>">Hari ini</a><a href="?tab=pengaturan&amp;area=tim&amp;view=riwayat&amp;day=semua">Semua riwayat</a><span class="team-subtitle"><?=esc($auditDay==='semua'?'Semua tanggal':$auditDay)?> · <?=esc($audit['n'])?> aktivitas</span></p>
<?php if(!$audit['rows']):?><p class="empty">Belum ada aktivitas pada pilihan ini.</p><?php endif; ?>
<?php foreach($audit['rows'] as $event): ?>
<article><strong><?=esc($event['action_name'])?></strong><p class="team-subtitle"><?=esc(timeWib($event['happened_at']))?> · <?=esc((int)$event['actor_id']===0?'Superadmin pemilik':(($event['actor_name']??'Admin').' · #'.$event['actor_id']))?></p>
<?php if($event['target_id']!==null):?><p>Untuk <?=esc(($event['target_name']??'Admin').' · #'.$event['target_id'])?></p><?php endif;?>
<?php if($event['summary']!==''):?><p><?=esc($event['summary'])?></p><?php endif;?></article>
<?php endforeach;?>
<div class="actions">
<?php if($audit['page']>1):?><a rel="prev" href="?tab=pengaturan&amp;area=tim&amp;view=riwayat&amp;day=<?=esc($auditDay)?>&amp;p=<?=$audit['page']-1?>">Sebelumnya</a><?php endif;?>
<?php if($audit['page']<$audit['pages']):?><a rel="next" href="?tab=pengaturan&amp;area=tim&amp;view=riwayat&amp;day=<?=esc($auditDay)?>&amp;p=<?=$audit['page']+1?>">Berikutnya</a><?php endif;?>
</div>
</section>
<?php endif;?>
