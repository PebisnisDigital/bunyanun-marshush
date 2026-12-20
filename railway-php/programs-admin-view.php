<?php
declare(strict_types=1);
$editing=is_array($programEdit);
?>
<section class="panel">
 <div class="seo-section-title"><h2>Katalog program donasi</h2><a class="program-add" href="/admin/?tab=program&amp;new=1#program-edit">Tambah program</a></div>
 <p>Atur program yang tampil di website. Draf dan arsip hanya terlihat di admin.</p>
 <nav class="analytics-tabs" aria-label="Filter program"><?php foreach(['all'=>'Semua']+BUN_PROGRAM_STATUS as $k=>$caption):?><a href="/admin/?tab=program&amp;filter=<?=esc($k)?>" <?=$programFilter===$k?'aria-current="page"':''?>><?=esc($caption)?></a><?php endforeach;?></nav>
 <?php if(!$programRows):?><p class="empty">Belum ada program pada kategori ini.</p><?php endif;?>
 <?php if($programRows):?>
 <div class="program-admin-grid">
 <?php foreach($programRows as $item):
    $cover=bunProgramCover($item);
    if(!empty($item['has_image']))$cover='/admin/?tab=program&asset=cover&id='.(int)$item['id'].'&v='.(int)$item['revision'];
 ?>
 <article class="program-admin-card">
  <div class="program-admin-cover">
   <?php if($cover):?><img src="<?=esc($cover)?>" alt="" loading="lazy" decoding="async">
   <?php else:?><span>Belum ada foto</span><?php endif;?>
  </div>
  <div class="program-admin-body">
   <span class="program-admin-status" data-state="<?=esc($item['state'])?>"><?=esc(BUN_PROGRAM_STATUS[$item['state']])?></span>
   <h3><?=esc($item['title'])?></h3>
   <?php if($item['state']==='published'&&!(int)$item['listed']):?><small class="program-admin-visibility">Tidak tampil dalam daftar publik</small><?php endif;?>
   <div class="program-admin-actions">
    <a class="program-admin-edit" href="/admin/?tab=program&amp;edit=<?=(int)$item['id']?>#program-edit">Edit</a>
    <?php if($item['state']==='published'):?><a href="/campaign/<?=esc($item['slug'])?>/">Lihat <span aria-hidden="true">↗</span></a><?php endif;?>
   </div>
  </div>
 </article>
 <?php endforeach;?>
 </div>
 <?php endif;?>
 <?php if($programPages>1):?><nav class="actions report-pagination" aria-label="Halaman katalog">
 <span>Halaman <?=(int)$programPage?> dari <?=(int)$programPages?></span>
 <?php if($programPage>1):?><a href="?tab=program&amp;filter=<?=esc($programFilter)?>&amp;p=<?=($programPage-1)?>">Sebelumnya</a><?php endif;?>
 <?php if($programPage<$programPages):?><a href="?tab=program&amp;filter=<?=esc($programFilter)?>&amp;p=<?=($programPage+1)?>">Berikutnya</a><?php endif;?></nav><?php endif;?>
</section>
<?php if($editing):?>
<section class="panel" id="program-edit">
 <h2><?=empty($programEdit['id'])?'Tambah program':'Edit program'?></h2>
 <form method="post" action="/admin/?tab=program" enctype="multipart/form-data">
 <?php csrf();?><input type="hidden" name="action" value="program-save">
 <input type="hidden" name="id" value="<?=(int)($programEdit['id']??0)?>"><input type="hidden" name="revision" value="<?=(int)($programEdit['revision']??0)?>">
 <label>Nama program<input name="title" required maxlength="145" value="<?=esc($programEdit['title']??'')?>"></label>
 <?php if(empty($programEdit['id'])):?><label>Alamat program <small>(opsional, dibuat dari nama bila kosong)</small><input name="slug" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxlength="115" placeholder="contoh-program-donasi" value=""></label>
 <?php else:?><p class="muted">Alamat halaman tetap: /campaign/<?=esc($programEdit['slug'])?>/</p><?php endif;?>
 <label>Ringkasan <small>(opsional)</small><textarea name="summary" rows="2" maxlength="280"><?=esc($programEdit['summary']??'')?></textarea></label>
 <label>Detail program<textarea name="body" rows="8" maxlength="10000" required><?=esc($programEdit['body']??'')?></textarea></label>
 <details class="compact-fold" <?=empty($programEdit['id'])?'open':''?>><summary>Foto, target, dan urutan</summary><div class="fold-body">
 <?php if($cover=bunProgramCover($programEdit)):?>
 <?php if(!empty($programEdit['has_image']))$cover='/admin/?tab=program&asset=cover&id='.(int)$programEdit['id'];?>
 <figure class="payment-qris"><img src="<?=esc($cover)?>" alt="Foto sampul tersimpan"></figure><?php endif;?>
 <label>Foto sampul <small>JPG, PNG, WebP, AVIF · maks. 2 MB</small><input name="cover" type="file" accept="image/jpeg,image/png,image/webp,image/avif"></label>
 <div class="field-pair"><label>Target donasi (Rp) <small>opsional</small><input type="number" name="goal" min="1" max="999999999999" step="1" value="<?=esc($programEdit['goal']??'')?>"></label>
 <label>Batas waktu <small>opsional · WIB</small><input name="ends_on" type="date" min="2020-01-01" max="2099-12-31" value="<?=esc($programEdit['ends_on']??'')?>"></label></div>
 <label>Urutan tampil <small>angka kecil lebih dulu</small><input name="sort_order" type="number" min="0" max="9999" step="1" required value="<?=(int)($programEdit['sort_order']??10)?>"></label>
 </div></details>
 <label class="check"><input type="checkbox" name="listed" value="yes" <?=($programEdit['listed']??1)?'checked':''?>> Tampilkan di halaman Program jika diterbitkan</label>
 <label>Status<select name="state"><?php foreach(BUN_PROGRAM_STATUS as $k=>$caption): if($k==='archived'&&empty($programEdit['id']))continue;?><option value="<?=esc($k)?>" <?=($programEdit['state']??'draft')===$k?'selected':''?>><?=esc($caption)?></option><?php endforeach;?></select></label>
 <p class="muted">Program terbit memiliki halaman sendiri dan tombol menuju Donasi. Mengarsipkan program tidak menghapus riwayat transaksi.</p>
 <div class="actions"><button type="submit">Simpan program</button><a href="/admin/?tab=program">Batal</a></div>
 </form>
</section>
<?php endif;?>
