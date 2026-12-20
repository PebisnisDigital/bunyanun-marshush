<section class="panel">
<h2>Rekening &amp; QRIS donasi</h2>
<?php if(!bunPaymentGate()):?><p class="notice">Pembayaran publik masih tertutup. Rekening dan QRIS yang disimpan belum ditampilkan kepada donatur.</p>
<?php elseif(($publicPayment['mode']??'')!=='live'):?><p class="notice">Belum ada metode pembayaran yang ditampilkan.</p>
<?php else:?><p class="notice">Pembayaran publik terbuka. Perubahan metode berlaku untuk donatur.</p><?php endif;?>
<p>Cocokkan nama penerima sebelum menampilkan metode pembayaran. Perubahan meminta sandi Superadmin dan tercatat di riwayat.</p>
</section>
<section class="panel">
<h2>Transfer bank</h2>
<p>Isi hanya rekening yang disetujui pengurus. Kosongkan baris yang tidak dipakai.</p>
<form method="post" action="/admin/?tab=pengaturan"><?php csrf();?>
<?php for($n=0;$n<5;$n++): $b=$banks[$n]??[]; ?>
<details class="team-entry" <?php if($n===0):?>open<?php endif;?>>
<summary>Rekening <?=$n+1?><?=!empty($b['bank'])?' · '.esc($b['bank']):''?></summary>
<div class="field-pair">
<label>Nama bank <input name="banks[<?=$n?>][bank]" maxlength="45" value="<?=esc($b['bank']??'')?>"></label>
<label>Nomor rekening <input name="banks[<?=$n?>][account]" inputmode="numeric" maxlength="40" value="<?=esc($b['account']??'')?>"></label>
</div>
<label>Nama pemilik rekening <input name="banks[<?=$n?>][holder]" maxlength="120" value="<?=esc($b['holder']??'')?>"></label>
</details>
<?php endfor;?>
<label class="check"><input type="checkbox" name="transfer_enabled" value="yes" <?=($payment['transfer_enabled']??(bool)$banks)?'checked':''?>> Tampilkan Transfer Bank saat pembayaran dibuka</label>
<label class="check"><input type="checkbox" name="verified_target" value="yes"> Saya sudah mencocokkan nomor dan nama pemilik rekening resmi.</label>
<label>Sandi Superadmin<input type="password" name="payment_password" autocomplete="current-password" maxlength="72" required></label>
<button name="action" value="payment-banks">Simpan rekening</button>
</form>
</section>
<section class="panel">
<h2>QRIS statis</h2>
<p>Unggah gambar QRIS resmi. Jangan mengubah, menutup, atau memotong bagian kode.</p>
<?php if(in_array($payment['qris_mime']??null,BUN_QRIS_TYPES,true)): ?><figure class="payment-qris"><img src="/admin/?tab=pengaturan&amp;asset=qris&amp;v=<?=esc($payment['qris_revision'])?>" alt="Pratinjau QRIS tersimpan"><figcaption><a href="/admin/?tab=pengaturan&amp;asset=qris&amp;v=<?=esc($payment['qris_revision'])?>" target="_blank" rel="noopener noreferrer">Lihat gambar QRIS penuh</a></figcaption></figure><?php endif;?>
<form method="post" action="/admin/?tab=pengaturan" enctype="multipart/form-data"><?php csrf();?>
<label>Gambar QRIS <small>(PNG, JPG, WebP · maks. 2 MB)</small><input name="qris_file" type="file" accept="image/png,image/jpeg,image/webp"></label>
<label class="check"><input type="checkbox" name="qris_enabled" value="yes" <?=!empty($payment['qris_enabled'])?'checked':''?>> Tampilkan QRIS saat pembayaran dibuka</label>
<label class="check"><input type="checkbox" name="verified_target" value="yes"> Saya sudah mencocokkan nama merchant pada QRIS resmi.</label>
<label>Sandi Superadmin<input type="password" name="payment_password" autocomplete="current-password" maxlength="72" required></label>
<button name="action" value="payment-qris">Simpan QRIS</button>
</form>
</section>
