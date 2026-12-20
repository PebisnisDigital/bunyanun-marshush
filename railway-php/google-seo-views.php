<?php if($view==='integrasi'): ?>
<section class="panel seo-panel">
<h2>Integrasi Google</h2>
<p>Hubungkan layanan Google milik Bunyanun. Skor konten artikel berjalan tanpa akun Google.</p>
<?php if(!$gReady):?><p class="error">Penyimpanan kredensial belum tersedia di server. Pengaturan Google belum bisa disimpan.</p><?php endif;?>
<div class="seo-info"><strong>Kredensial tidak ditampilkan kembali</strong><p>Masukkan API key dan Client Secret di panel ini, bukan lewat chat. Integrasi tidak mengubah pengaturan indeks atau persetujuan GA4.</p></div>
</section>
<section class="panel seo-panel">
<h2>PageSpeed Insights</h2>
<p><span class="seo-pill"><?=$gPsi?(!empty($gcfg['psi_checked_at'])?'Tes berhasil':'API key tersimpan · belum dites'):'Belum dikonfigurasi'?></span></p>
<?php if(!empty($gcfg['psi_checked_at'])):?><p class="seo-meta">Tes terakhir: <?=esc(timeWib($gcfg['psi_checked_at']))?></p><?php endif;?>
<form method="post" action="/admin/?tab=analytics&amp;view=integrasi"><?php csrf();?>
<label>API key PageSpeed<input name="psi_key" type="password" autocomplete="new-password" minlength="20" maxlength="150" required placeholder="<?=$gPsi?'Masukkan key baru untuk mengganti':'Masukkan API key'?>"></label>
<button name="action" value="google-psi-save" <?=$gReady?'':'disabled'?>>Simpan API key</button></form>
<?php if($gPsi):?><form class="actions" method="post" action="/admin/?tab=analytics&amp;view=integrasi"><?php csrf();?>
<button class="secondary" name="action" value="google-psi-test">Tes PageSpeed</button><button class="secondary" name="action" value="google-psi-remove">Hapus key</button></form><?php endif;?>
<details class="seo-guide"><summary>Cara mendapat API key</summary><ol><li>Buka <a href="https://console.cloud.google.com/" rel="noopener noreferrer" target="_blank">Google Cloud Console</a> milik Bunyanun.</li><li>Aktifkan PageSpeed Insights API, lalu buat API key dan batasi ke API PageSpeed Insights.</li><li>Simpan key di sini, lalu pilih Tes PageSpeed.</li></ol></details>
</section>
<section class="panel seo-panel">
<h2>Google Search Console</h2>
<p><span class="seo-pill"><?=$gConnected?'Terhubung · izin baca':(!empty($gcfg['client_id'])?'Konfigurasi tersimpan · belum terhubung':'Belum terhubung')?></span></p>
<?php if(!empty($gcfg['gsc_checked_at'])):?><p class="seo-meta">Tes terakhir: <?=esc(timeWib($gcfg['gsc_checked_at']))?></p><?php endif;?>
<form method="post" action="/admin/?tab=analytics&amp;view=integrasi"><?php csrf();?>
<label>Properti Search Console<input name="property_url" required maxlength="255" value="<?=esc($gcfg['property_url']??'')?>" placeholder="<?=esc(bunSeoOrigin().'/')?>"><small>Gunakan properti yang terverifikasi dan mencakup alamat situs saat ini.</small></label>
<label>OAuth Client ID<input name="client_id" required maxlength="255" value="<?=esc($gcfg['client_id']??'')?>" placeholder="…apps.googleusercontent.com"></label>
<label>OAuth Client Secret<input name="client_secret" type="password" maxlength="200" autocomplete="new-password" <?=empty($gcfg['client_secret'])?'required':''?> placeholder="<?=empty($gcfg['client_secret'])?'Masukkan Client Secret':'Kosongkan untuk mempertahankan secret lama'?>"></label>
<label>URL pengalihan OAuth <small>(salin persis ke Google Cloud)</small><input type="url" value="<?=esc(bunSeoCallback())?>" readonly></label>
<?php if($gConnected):?><p class="seo-disabled">Menyimpan konfigurasi mengharuskan sambungan Google diotorisasi ulang.</p><?php endif;?>
<button name="action" value="google-gsc-save" <?=$gReady?'':'disabled'?>>Simpan konfigurasi</button></form>
<?php if(!empty($gcfg['client_id'])):?><form class="actions" method="post" action="/admin/?tab=analytics&amp;view=integrasi"><?php csrf();?>
<button class="secondary" name="action" value="google-gsc-connect"><?=$gConnected?'Hubungkan ulang':'Hubungkan Google'?></button>
<?php if($gConnected):?><button class="secondary" name="action" value="google-gsc-test">Tes akses</button><button class="secondary" name="action" value="google-gsc-disconnect">Putuskan koneksi</button><?php endif;?>
<button class="secondary" name="action" value="google-gsc-remove">Hapus konfigurasi</button></form><?php endif;?>
<details class="seo-guide"><summary>Panduan konfigurasi OAuth</summary><ol><li>Verifikasi situs di <a href="https://search.google.com/search-console" rel="noopener noreferrer" target="_blank">Google Search Console</a>.</li><li>Aktifkan Google Search Console API dan buat OAuth Client tipe <strong>Web application</strong> di Google Cloud.</li><li>Setel layar persetujuan dan, jika aplikasi masih dalam mode pengujian, masukkan akun pengurus sebagai pengguna uji. Tambahkan URL pengalihan di atas.</li><li>Simpan properti dan kredensial, pilih Hubungkan Google, lalu beri izin baca saja.</li></ol></details>
</section>
<?php else: ?>
<?php
$formatSeoNumber=fn($v,$dec=0)=>$v===null?'—':number_format((float)$v,$dec,',','.');
$metricMarkup=function(?array $values)use($formatSeoNumber){foreach(['clicks'=>'Klik','impressions'=>'Tayangan','ctr'=>'CTR','position'=>'Posisi rata-rata'] as $key=>$label){$v=$values[$key]??null;?><div><small><?=esc($label)?></small><strong><?=esc($formatSeoNumber($v,in_array($key,['ctr','position'],true)?2:0))?><?=$key==='ctr'&&$v!==null?'%':''?></strong></div><?php }};
$psiMarkup=function(int $id)use($seoCache){foreach(['mobile'=>'HP','desktop'=>'Desktop'] as $m=>$label){$result=$seoCache['psi:'.$id.':'.$m]??null;if(!$result)continue;$d=$result['data'];?><div class="seo-info"><strong><?=esc($label)?> · Performa <?=esc($d['performance']??'—')?>/100 · SEO teknis <?=esc($d['seo']??'—')?>/100</strong><small class="seo-meta">LCP <?=esc($d['lcp']??'—')?> · CLS <?=esc($d['cls']??'—')?> · TBT <?=esc($d['tbt']??'—')?> · <?=esc(timeWib($result['time']))?></small></div><?php }};
$psiForm=function(int $id)use($gPsi,$role){if(!$gPsi||$role!=='superadmin')return;?><form method="post" action="/admin/?tab=analytics&amp;view=seo"><?php csrf();?><input type="hidden" name="article_id" value="<?=$id?>"><label>Perangkat<select name="strategy"><option value="mobile">HP</option><option value="desktop">Desktop</option></select></label><button class="secondary" name="action" value="google-psi-run">Uji PageSpeed</button></form><?php };
?>
<section class="panel">
<div class="seo-section-title"><h2>Dashboard SEO</h2><?php if(in_array('artikel',$allowedTabs,true)):?><a href="/admin/?tab=artikel">Kelola artikel</a><?php endif;?></div>
<p>Ringkasan kualitas konten, performa pencarian, dan pemeriksaan teknis.</p>
<div class="seo-grid"><?php foreach(['total'=>'Total artikel','published'=>'Terbit','on_home'=>'Tayang di beranda','average'=>'Rata-rata SEO'] as $k=>$v):?><div><small><?=esc($v)?></small><strong><?=esc($seoTotals[$k]??'—')?><?=$k==='average'&&isset($seoTotals[$k])?'/100':''?></strong></div><?php endforeach;?></div>
</section>
<section class="panel">
<div class="seo-section-title"><h2>Performa Google Search</h2><span class="seo-pill"><?=$gConnected?'Terhubung':'Belum terhubung'?></span></div>
<?php if(!$gConnected):?><p>Hubungkan Search Console untuk melihat klik, tayangan, CTR, dan posisi. <?php if($role==='superadmin'):?><a href="/admin/?tab=analytics&amp;view=integrasi">Buka Integrasi Google</a><?php else:?>Minta Superadmin menghubungkan akun Google.<?php endif;?>.</p><?php endif;?>
<form class="seo-tool-actions" method="get" action="/admin/"><input type="hidden" name="tab" value="analytics"><input type="hidden" name="view" value="seo">
<label>Periode<select name="days"><?php foreach([7,28,90] as $n):?><option value="<?=$n?>" <?=$days===$n?'selected':''?>><?=$n?> hari</option><?php endforeach;?></select></label><button class="secondary">Tampilkan</button></form>
<p class="seo-meta"><?=esc($dates['startDate'])?> hingga <?=esc($dates['endDate'])?> · data final dari Google.</p>
<div class="seo-grid"><?php $metricMarkup($range['data']['total']??null);?></div>
<?php if($range):?><p class="seo-meta">Diperbarui: <?=esc(timeWib($range['time']))?></p><?php endif;?>
<?php if($gConnected&&$role==='superadmin'):?><form method="post" action="/admin/?tab=analytics&amp;view=seo"><?php csrf();?><input type="hidden" name="days" value="<?=$days?>"><button name="action" value="google-gsc-refresh">Ambil data Search Console</button></form><?php endif;?>
</section>
<section class="panel" id="uji-pagespeed">
<h2>PageSpeed beranda</h2>
<?php $psiMarkup(0);?><div class="seo-tool-actions"><?php $psiForm(0);?></div>
<?php if(!$gPsi):?><p><?php if($role==='superadmin'):?>Tambahkan API key di <a href="/admin/?tab=analytics&amp;view=integrasi">Integrasi Google</a> untuk menjalankan audit HP atau desktop.<?php else:?>Audit PageSpeed tersedia setelah Superadmin menyambungkan Google.<?php endif;?></p><?php endif;?>
</section>
<section class="panel">
<h2>SEO per artikel</h2>
<p class="seo-meta">Menampilkan hingga 50 artikel terakhir. Inspeksi membaca kondisi yang diketahui Google, bukan permintaan pengindeksan.</p>
<?php if(!$seoRows):?><p class="empty">Belum ada artikel.<?php if(in_array('artikel',$allowedTabs,true)):?> <a href="/admin/?tab=artikel">Tulis artikel pertama</a>.<?php endif;?></p><?php endif;?>
<?php foreach($seoRows as $row): $id=(int)$row['id'];$u=bunSeoOrigin().'/artikel/'.$row['slug'];$inspect=$seoCache['index:'.$id]??null; ?>
<article class="record" id="article-seo-<?=$id?>">
<h3><?=esc($row['title'])?></h3>
<p><span class="seo-pill">Konten SEO <?=isset($row['seo_score'])?esc($row['seo_score']).'/100':'belum dinilai'?></span> · <?=$row['published_at']?'Terbit':'Draf'?></p>
<p><?php if(in_array('artikel',$allowedTabs,true)):?><a href="/admin/?tab=artikel&amp;edit=<?=$id?>">Edit artikel</a> <?php endif;?><?php if($row['published_at']):?><a href="/artikel/<?=esc($row['slug'])?>">Lihat artikel</a><?php endif;?></p>
<?php if($row['published_at']): ?>
<details><summary>Performa, indeks &amp; PageSpeed</summary>
<div class="seo-grid"><?php $metricMarkup($range['data']['pages'][$u]??null);?></div>
<?php if($inspect):$ds=$inspect['data'];?><div class="seo-info"><strong><?=esc($ds['coverageState']??$ds['verdict']??'Status belum tersedia')?></strong><small class="seo-meta">Indeks: <?=esc($ds['indexingState']??'—')?> · terakhir diperiksa <?=esc(timeWib($inspect['time']))?></small><?php if(!empty($ds['googleCanonical'])):?><small class="seo-meta">Canonical Google: <?=esc($ds['googleCanonical'])?></small><?php endif;?></div><?php else:?><p class="seo-meta">Belum ada hasil inspeksi indeks.</p><?php endif;?>
<?php $psiMarkup($id);?>
<div class="seo-tool-actions"><?php if($gConnected&&$role==='superadmin'):?><form method="post" action="/admin/?tab=analytics&amp;view=seo"><?php csrf();?><input type="hidden" name="article_id" value="<?=$id?>"><button class="secondary" name="action" value="google-gsc-inspect">Periksa indeks</button></form><?php endif;?><?php $psiForm($id);?></div>
</details><?php endif;?>
</article><?php endforeach;?>
</section>
<section class="panel"><p class="seo-meta">Pengindeksan versi Railway masih dinonaktifkan. Pengaturan Google tidak mengubah status tersebut.</p></section>
<?php endif; ?>
