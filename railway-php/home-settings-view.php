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
   <summary>Pembuka &amp; slider</summary>
   <label>Judul pembuka<input name="opening" required maxlength="55" value="<?=esc($homeEdit['opening'])?>"></label>
   <?php foreach($homeEdit['slides'] as $i=>$s):?>
   <details class="home-slide">
    <summary>Slide <?=$i+1?> · <?=esc($s['title'])?></summary>
    <label>Label<input name="slides[<?=$i?>][label]" maxlength="36" value="<?=esc($s['label'])?>"></label>
    <label>Judul<input name="slides[<?=$i?>][title]" required maxlength="70" value="<?=esc($s['title'])?>"></label>
    <label>Ringkasan<input name="slides[<?=$i?>][caption]" maxlength="135" value="<?=esc($s['caption'])?>"></label>
    <label>Tautan gambar HTTPS<input name="slides[<?=$i?>][image]" type="url" maxlength="500" value="<?=esc($s['image'])?>" placeholder="Kosong = gambar bawaan"></label>
    <label>Tujuan klik<select name="slides[<?=$i?>][program]">
     <option value="">Tautan bawaan</option>
     <?php foreach($homePrograms as $p):?><option value="<?=esc($p['slug'])?>" <?=$s['program']===$p['slug']?'selected':''?>><?=esc($p['title'])?></option><?php endforeach;?>
    </select></label>
   </details>
   <?php endforeach;?>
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
<script defer src="/admin/home-editor.js?v=1"></script>
