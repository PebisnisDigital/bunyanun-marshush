<?php
function bunHomePhotoField(string $name,string $current,string $fallback): void {
 $asset=bunHomeMediaId($current)?$current:'';
 $url=$asset===''?$current:'';
 $src=$current!==''?bunHomeMediaSource($current,true):$fallback;
?>
<div class="home-photo-picker" data-home-photo data-fallback="<?=esc($fallback)?>">
 <img class="home-photo-thumb" data-photo-preview src="<?=esc($src)?>" alt="" loading="lazy" referrerpolicy="no-referrer">
 <label>Unggah foto <small>JPG, PNG, WebP, AVIF · maks. 2 MB</small><input type="file" accept="image/jpeg,image/png,image/webp,image/avif" data-photo-file></label>
 <label>Atau tautan foto HTTPS<input data-photo-url name="<?=esc($name)?>[url]" type="url" maxlength="500" value="<?=esc($url)?>"></label>
 <input type="hidden" data-photo-asset name="<?=esc($name)?>[asset]" value="<?=esc($asset)?>">
 <button type="button" class="secondary" data-photo-reset>Gunakan foto bawaan</button>
 <small data-photo-status role="status"></small>
</div>
<?php }
function bunHomeSlideField(string $key,int $pos,array $s,array $programs): void {
 $name='slides['.$key.']';$preset=(int)$s['preset'];
?>
<details class="home-slide" data-home-slide>
 <summary><span data-slide-title>Slide <?=$pos?><?=empty($s['title'])?'':' · '.esc($s['title'])?></span></summary>
 <input name="<?=esc($name)?>[preset]" type="hidden" value="<?=$preset?>">
 <label>Judul<input data-slide-name name="<?=esc($name)?>[title]" required maxlength="70" value="<?=esc($s['title'])?>"></label>
 <label>Label<input name="<?=esc($name)?>[label]" maxlength="36" value="<?=esc($s['label'])?>"></label>
 <label>Ringkasan<input name="<?=esc($name)?>[caption]" maxlength="135" value="<?=esc($s['caption'])?>"></label>
 <?php bunHomePhotoField($name,$s['image'],'/assets/banner-'.(max(0,$preset)+1).'.webp');?>
 <label>Tujuan klik<select name="<?=esc($name)?>[program]">
  <option value=""><?=$preset<0?'Daftar program':'Tautan bawaan'?></option>
  <?php if($s['program']!==''&&!in_array($s['program'],array_column($programs,'slug'),true)):?><option value="<?=esc($s['program'])?>" selected>Program tidak tersedia · ke daftar program</option><?php endif;?>
  <?php foreach($programs as $p):?><option value="<?=esc($p['slug'])?>" <?=$s['program']===$p['slug']?'selected':''?>><?=esc($p['title'])?></option><?php endforeach;?>
 </select></label>
 <div class="home-slide-actions">
  <button type="button" class="secondary" data-slide-move="up">Naik</button>
  <button type="button" class="secondary" data-slide-move="down">Turun</button>
  <button type="button" class="secondary" data-slide-remove>Hapus slide</button>
 </div>
</details>
<?php } ?>
<section class="panel home-editor">
 <h2>Atur Beranda</h2>
 <p class="team-subtitle">Susun isi tanpa mengubah desain. Draf tidak terlihat oleh pengunjung.</p>
 <form method="post" action="/admin/?tab=pengaturan&amp;area=beranda" id="bun-home-form">
  <?php csrf();?><input type="hidden" name="revision" value="<?=(int)($homeRecord['revision']??0)?>">
  <details class="seo-box" open>
   <summary>Program Unggulan</summary>
   <p class="team-subtitle">Pilih hingga 6 program sesuai urutan. Hanya program terbit yang tampil di katalog dan masih berjalan. Kosongkan slot yang tidak dibutuhkan.</p>
   <div class="home-fields">
   <?php for($i=0;$i<6;$i++):?>
    <label>Posisi <?=$i+1?><select name="programs[]">
     <option value="">Kosong</option>
     <?php foreach($homePrograms as $p):?><option value="<?=esc($p['slug'])?>" <?=($homeEdit['programs'][$i]??'')===$p['slug']?'selected':''?>><?=esc($p['title'])?></option><?php endforeach;?>
    </select></label>
   <?php endfor;?>
   </div>
  </details>
  <details class="seo-box">
   <summary>Artikel Pilihan</summary>
   <label>Cara memilih artikel<select name="article_mode" id="bun-article-mode">
    <option value="auto" <?=$homeEdit['article_mode']==='auto'?'selected':''?>>Otomatis dari menu Artikel</option>
    <option value="manual" <?=$homeEdit['article_mode']==='manual'?'selected':''?>>Pilih &amp; urutkan di sini</option>
   </select></label>
   <p class="team-subtitle">Mode otomatis mengikuti centang “Tampilkan di beranda”. Mode pilihan mengikuti urutan di bawah. Artikel draf tidak tampil.</p>
   <div class="home-fields" id="bun-manual-articles">
   <?php for($i=0;$i<8;$i++):?>
    <label>Posisi <?=$i+1?><select name="articles[]">
     <option value="">Kosong</option>
     <?php foreach($homeArticles as $p):?><option value="<?=esc($p['slug'])?>" <?=($homeEdit['articles'][$i]??'')===$p['slug']?'selected':''?>><?=esc($p['title'])?></option><?php endforeach;?>
    </select></label>
   <?php endfor;?>
   </div>
  </details>
  <details class="seo-box">
   <summary>Pembuka &amp; foto beranda</summary>
   <label>Judul pembuka<input name="opening" required maxlength="55" value="<?=esc($homeEdit['opening'])?>"></label>
   <details class="home-slide"><summary>Foto latar pembuka</summary><?php bunHomePhotoField('photos[opening]',$homeEdit['photos']['opening'],'/assets/students.webp');?></details>
   <details class="home-slide"><summary>Foto Kemitraan CSR</summary><?php bunHomePhotoField('photos[csr]',$homeEdit['photos']['csr'],'/assets/banner-1.webp');?></details>
  </details>
  <details class="seo-box" open>
   <summary>Slide hero</summary>
   <p class="team-subtitle">Maksimal <?=HOME_MAX_SLIDES?> slide. Gunakan Naik/Turun untuk mengatur urutan. Jika kosong, slider disembunyikan.</p>
   <div id="bun-home-slides" data-max="<?=HOME_MAX_SLIDES?>">
   <?php foreach($homeEdit['slides'] as $i=>$slide)bunHomeSlideField((string)$i,$i+1,$slide,$homePrograms);?>
   </div>
   <template id="bun-home-slide-template"><?php bunHomeSlideField('__INDEX__',1,['preset'=>-1,'title'=>'','label'=>'','caption'=>'','image'=>'','program'=>''],$homePrograms);?></template>
   <button type="button" class="secondary" id="bun-home-add-slide">Tambah slide</button>
   <small id="bun-home-slide-count" role="status"></small>
  </details>
  <details class="seo-box">
   <summary>Bagian yang ditampilkan</summary>
   <p class="team-subtitle">Centang bagian yang ingin ditampilkan. Menu bawah, logo, dan navigasi utama tetap.</p>
   <?php foreach(HOME_AREAS as $key=>$label):?>
   <label class="check"><input type="checkbox" name="visible[]" value="<?=esc($key)?>" <?=!in_array($key,$homeEdit['hidden'],true)?'checked':''?>> <?=esc($label)?></label>
   <?php endforeach;?>
  </details>
  <div class="home-editor-actions">
   <button class="secondary" type="submit" name="action" value="home-preview" formtarget="bun-home-preview">Pratinjau HP</button>
   <button class="secondary" type="submit" name="action" value="home-draft">Simpan Draf</button>
   <button type="submit" name="action" value="home-publish">Terbitkan Beranda</button>
  </div>
 </form>
</section>
<section class="panel home-preview-card" id="bun-home-preview-card" hidden>
 <h2>Pratinjau HP</h2><p class="team-subtitle">Perubahan ini belum tayang. Gulir di dalam bingkai untuk memeriksa beranda.</p>
 <iframe title="Pratinjau beranda di HP" name="bun-home-preview" id="bun-home-preview" sandbox="allow-scripts allow-same-origin" referrerpolicy="no-referrer"></iframe>
</section>
<script defer src="/admin/home-editor.js?v=3"></script>
