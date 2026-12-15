<?php
// includes/keranjang_isi.php
// Isi <ul id="keranjang-list">: daftar item keranjang satu tenant.
// Dipakai oleh pages/buyer/pilih_menu.php (render awal) dan
// pages/buyer/handlers/keranjang_ajax.php (render ulang setelah tambah/kurang).
// Butuh variabel: $itemKeranjang (array item keranjang milik tenant yang dibuka)

if (empty($itemKeranjang)): ?>
<li class="py-4 text-center text-sm text-muted">Belum ada menu yang dipilih.</li>
<?php else:
  foreach ($itemKeranjang as $idItem => $item):
    $subtotalItem = $item['harga'] * $item['jumlah'];
    $catatanItem  = (string)($item['catatan'] ?? '');
  ?>
<li class="py-3 text-sm">
  <div class="flex items-center justify-between gap-2">
    <div class="min-w-0 pr-2">
      <p class="font-semibold text-ink"><?= (int)$item['jumlah'] ?>&times; <?= e($item['nama_menu']) ?></p>
      <p class="text-xs text-muted">Rp<?= number_format($subtotalItem, 0, ',', '.') ?></p>
    </div>
    <div class="flex shrink-0 items-center gap-1">
      <button type="button" data-cart-action="decrease" data-id-menu="<?= (int)$idItem ?>"
        aria-label="Kurangi <?= e($item['nama_menu']) ?>"
        class="grid size-8 place-items-center rounded bg-surface text-base font-bold text-ink hover:bg-line transition">&minus;</button>
      <button type="button" data-cart-action="add" data-id-menu="<?= (int)$idItem ?>"
        aria-label="Tambah <?= e($item['nama_menu']) ?>"
        class="grid size-8 place-items-center rounded bg-surface text-base font-bold text-ink hover:bg-line transition">+</button>
    </div>
  </div>

  <!-- Catatan untuk menu ini (kolom muncul setelah "+ Catatan" diklik) -->
  <button type="button" data-buka-catatan class="mt-1 text-xs font-semibold text-primary"
    <?= $catatanItem !== '' ? 'hidden' : '' ?>>+ Catatan</button>
  <textarea data-catatan="<?= (int)$idItem ?>" name="catatan[<?= (int)$idItem ?>]" form="form-lanjut" rows="2"
    maxlength="200" placeholder="Mis. tanpa sambal" aria-label="Catatan <?= e($item['nama_menu']) ?>"
    <?= $catatanItem === '' ? 'hidden' : '' ?>
    class="mt-2 w-full resize-none rounded-lg border border-line bg-surface px-3 py-2 text-sm text-ink placeholder:text-muted focus:border-primary focus:outline-none"><?= e($catatanItem) ?></textarea>
</li>
<?php endforeach;
endif;