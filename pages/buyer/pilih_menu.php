<?php
require_once __DIR__ . '/../../includes/init.php';
if (empty($_SESSION['sesi']['id_sesi'])) {
  redirect('pages/buyer/dashboard.php');
}
require_once __DIR__ . '/../../models/Tenant.php';
require_once __DIR__ . '/../../models/Menu.php';

$pageTitle = 'Pilih Menu & Tenant';
$role      = 'buyer';
$active    = 'menu';

if (!isset($_SESSION['cart'])) {
  $_SESSION['cart'] = [];
}

// Buang item lama yang tidak punya id_tenant
$_SESSION['cart'] = array_filter(
  $_SESSION['cart'],
  fn($i) => !empty($i['id_tenant'])
);

$tenantModel = new Tenant($pdo);
$menuModel   = new Menu($pdo);

$kategori_filter = $_GET['kategori'] ?? 'Semua Menu';

// Hanya tenant yang statusnya buka
$daftarTenant = array_filter(
  $tenantModel->semua(),
  fn($t) => $t['status_tenant'] === 'buka'
);

$daftarTenant = array_reverse($daftarTenant);

// Tenant yang sedang dibuka (kalau ?tenant kosong, pakai tenant pertama yang buka)
$tenant_id = (int)($_GET['tenant'] ?? ($daftarTenant[0]['id_tenant'] ?? 0));

// Tolak tenant yang tutup walaupun id-nya diketik manual di URL
$idBuka         = array_map('intval', array_column($daftarTenant, 'id_tenant'));
$tenantTerpilih = in_array($tenant_id, $idBuka, true) ? $tenantModel->cari($tenant_id) : null;

// 'Semua Menu' = tanpa filter kategori
$kategoriQuery = ($kategori_filter === 'Semua Menu') ? '' : $kategori_filter;
$menuList = $tenantTerpilih ? $menuModel->getMenusByTenant((string)$tenant_id, $kategoriQuery) : [];

$jumlahBuka = count(array_filter($daftarTenant, fn($t) => $t['status_tenant'] === 'buka'));

// Jumlah item per tenant (untuk badge di daftar tenant)
$jumlahPerTenant = [];
foreach ($_SESSION['cart'] as $item) {
  $tid = (int)$item['id_tenant'];
  $jumlahPerTenant[$tid] = ($jumlahPerTenant[$tid] ?? 0) + (int)$item['jumlah'];
}

// Keranjang milik tenant yang sedang dibuka
$itemKeranjang = $tenantTerpilih
  ? array_filter($_SESSION['cart'], fn($i) => (int)$i['id_tenant'] === $tenant_id)
  : [];

// Total tagihan tenant ini
$total = 0;
foreach ($itemKeranjang as $item) {
  $total += $item['harga'] * $item['jumlah'];
}

require __DIR__ . '/../../includes/header.php';
?>
<main
  class="mx-auto grid max-w-7xl grid-cols-1 gap-4 p-4 pb-28 md:grid-cols-[minmax(0,1fr)_320px] md:pb-6 lg:grid-cols-[300px_minmax(0,1fr)_330px] lg:gap-5">

  <!-- Daftar Tenant -->
  <aside id="daftar-tenant"
    class="h-fit min-w-0 rounded-xl border border-line bg-white p-4 md:col-span-2 lg:sticky lg:top-24 lg:col-span-1">
    <div class="mb-3 flex items-center justify-between gap-2">
      <h2 class="text-xs font-bold uppercase tracking-wider text-muted">Daftar Tenant</h2>
      <span class="rounded-full bg-soft px-2.5 py-0.5 text-xs font-semibold text-primary">
        <?= $jumlahBuka ?> Buka
      </span>
    </div>
    <ul class="space-y-2">
      <?php foreach ($daftarTenant as $t): ?>
      <?php $badge = $jumlahPerTenant[(int)$t['id_tenant']] ?? 0; ?>
      <li>
        <a href="?tenant=<?= (int)$t['id_tenant'] ?>&kategori=<?= urlencode($kategori_filter) ?>" data-spa
          data-tenant-link data-id-tenant="<?= (int)$t['id_tenant'] ?>"
          class="flex items-center gap-3 rounded-xl border <?= $tenant_id == $t['id_tenant'] ? 'border-primary bg-soft' : 'border-line bg-white' ?> p-3 text-sm">
          <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-surface font-bold text-muted">
            <?= e(strtoupper(substr($t['nama_tenant'], 0, 2))) ?>
          </span>
          <span class="font-semibold text-ink"><?= e($t['nama_tenant']) ?></span>
          <span data-badge <?= $badge ? '' : 'hidden' ?>
            class="ml-auto rounded-full bg-primary px-2 py-0.5 text-xs font-semibold text-white"><?= $badge ?></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </aside>

  <!-- Daftar Menu & Kategori -->
  <section id="panel-menu" class="min-w-0 rounded-xl border border-line bg-white p-4 sm:p-5">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="min-w-0">
        <p class="text-xs font-bold uppercase tracking-wider text-primary">Tenant Terpilih</p>
        <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">
          <?= e($tenantTerpilih['nama_tenant'] ?? 'Tidak ada tenant yang buka') ?>
        </h1>
      </div>
    </div>

    <!-- Kategori Menu -->
    <nav aria-label="Kategori menu"
      class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 text-sm sm:mx-0 sm:flex-wrap sm:px-0">
      <?php
      $kategoriList = ['Semua Menu', 'Makanan', 'Minuman', 'Snack'];
      foreach ($kategoriList as $kat):
        $isActive = ($kategori_filter === $kat);
      ?>
      <a href="?tenant=<?= $tenant_id ?>&kategori=<?= urlencode($kat) ?>" data-spa
        class="shrink-0 rounded-full px-4 py-1.5 font-medium transition <?= $isActive ? 'bg-primary text-white' : 'bg-surface text-muted hover:bg-line' ?>">
        <?= $kat ?>
      </a>
      <?php endforeach; ?>
    </nav>

    <hr class="my-4 border-line/60">
    <h2 class="sr-only">Daftar Menu</h2>
    <ul class="space-y-3">
      <?php if (empty($menuList)): ?>
      <li class="py-6 text-center text-sm text-muted">Belum ada menu di kategori ini.</li>
      <?php endif; ?>

      <?php foreach ($menuList as $m): ?>
      <?php
        $idMenu = (int)$m['id_menu'];
        $qty    = (int)($_SESSION['cart'][$idMenu]['jumlah'] ?? 0);
        $tersedia = ($m['status_menu'] ?? '') === 'tersedia';
        ?>
      <li class="flex items-center justify-between gap-3 rounded-xl border border-line bg-white p-4">
        <div class="min-w-0 pr-2">
          <p class="font-semibold text-ink"><?= e($m['nama_menu']) ?></p>
          <p class="mt-0.5 text-sm text-muted"><?= e($m['deskripsi']) ?></p>
          <p class="mt-1.5 font-bold text-ink">Rp<?= number_format($m['harga'], 0, ',', '.') ?></p>
        </div>

        <!-- Tombol Tambah berubah jadi stepper (- jumlah +) setelah masuk keranjang -->
        <div class="shrink-0" data-menu-ctl="<?= $idMenu ?>" data-qty="<?= $qty ?>"
          data-tersedia="<?= $tersedia ? '1' : '0' ?>">
          <div data-role="add" <?= $qty > 0 ? 'hidden' : '' ?>>
            <button type="button" data-cart-action="add" data-id-menu="<?= $idMenu ?>"
              <?= !$tersedia ? 'disabled' : '' ?>
              class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white whitespace-nowrap hover:bg-primary-dark transition shadow-sm disabled:cursor-not-allowed disabled:opacity-50">
              <span data-add-icon <?= !$tersedia ? 'hidden' : '' ?>>+</span>
              <span data-add-label><?= $tersedia ? 'Tambah' : 'Habis' ?></span>
            </button>
          </div>
          <div data-role="stepper" <?= $qty > 0 ? '' : 'hidden' ?>>
            <div class="inline-flex items-center gap-1 rounded-lg bg-soft p-1">
              <button type="button" data-cart-action="decrease" data-id-menu="<?= $idMenu ?>"
                aria-label="Kurangi <?= e($m['nama_menu']) ?>"
                class="grid size-9 place-items-center rounded-md bg-white text-lg font-bold text-primary shadow-sm hover:bg-line transition">&minus;</button>
              <span data-qty-text aria-live="polite"
                class="w-8 text-center text-sm font-bold text-ink"><?= $qty ?></span>
              <button type="button" data-cart-action="add" data-id-menu="<?= $idMenu ?>"
                aria-label="Tambah <?= e($m['nama_menu']) ?>"
                <?= !$tersedia ? 'disabled' : '' ?>
                class="grid size-9 place-items-center rounded-md bg-primary text-lg font-bold text-white shadow-sm hover:bg-primary-dark transition disabled:cursor-not-allowed disabled:opacity-50">+</button>
            </div>
          </div>
          <span data-role="sold-out" <?= $tersedia || $qty <= 0 ? 'hidden' : '' ?>
            class="mt-1 block text-right text-xs font-semibold text-muted">Habis</span>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- Keranjang Belanja (per tenant) -->
  <aside id="panel-keranjang" data-id-tenant="<?= $tenant_id ?>"
    class="h-fit rounded-xl border-2 border-primary/70 bg-white p-4 shadow-sm md:sticky md:top-24">
    <div class="flex items-start justify-between gap-2">
      <span
        class="rounded-md bg-soft px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-primary">Keranjang</span>
      <span id="keranjang-jenis" class="text-xs font-semibold text-muted"><?= count($itemKeranjang) ?> Jenis Menu</span>
    </div>

    <ul id="keranjang-list" class="mt-4 divide-y divide-dashed divide-line">
      <?php require __DIR__ . '/../../includes/keranjang_isi.php'; ?>
    </ul>

    <div class="mt-4 rounded-lg bg-surface p-3 text-sm">
      <p class="flex justify-between font-bold text-ink">
        <span>Total Tagihan</span>
        <span id="keranjang-total" class="text-primary">Rp<?= number_format($total, 0, ',', '.') ?></span>
      </p>
    </div>

    <form id="form-lanjut" action="handlers/keranjang.php" method="POST" class="mt-4">
      <input type="hidden" name="id_tenant" value="<?= $tenant_id ?>">
      <input type="hidden" name="kategori" value="<?= e($kategori_filter) ?>">
      <input type="hidden" name="action" value="lanjut">
      <button id="btn-lanjut" type="submit" <?= empty($itemKeranjang) ? 'disabled' : '' ?>
        class="flex h-12 w-full items-center justify-center rounded-lg bg-primary font-semibold text-white hover:bg-primary-dark transition shadow-sm disabled:cursor-not-allowed disabled:opacity-50">
        Lanjut Pembayaran
      </button>
    </form>
  </aside>
</main>

<script>
(() => {
  const ENDPOINT = 'handlers/keranjang_ajax.php';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const tenantAktif = () => $('#panel-keranjang')?.dataset.idTenant || '';

  let antrean = Promise.resolve(); // request keranjang dikirim berurutan
  let tertunda = 0; // jumlah request keranjang yang belum selesai
  let sedangLanjut = false; // true kalau "Lanjut Pembayaran" sedang loading

  // ---------- Util ----------
  async function kirim(data) {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch(ENDPOINT, {
      method: 'POST',
      body: fd,
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'fetch'
      },
    });
    try {
      return await res.json();
    } catch {
      return {
        ok: false,
        pesan: 'Terjadi kesalahan di server.'
      };
    }
  }

  function toast(pesan) {
    let t = $('#toast-keranjang');
    if (!t) {
      t = document.createElement('div');
      t.id = 'toast-keranjang';
      t.setAttribute('role', 'status');
      t.style.cssText = 'position:fixed;left:50%;bottom:6rem;transform:translateX(-50%);' +
        'background:#1f2937;color:#fff;padding:.6rem 1rem;border-radius:.5rem;font-size:.875rem;' +
        'z-index:60;box-shadow:0 4px 12px rgba(0,0,0,.2);transition:opacity .2s;opacity:0;pointer-events:none;';
      document.body.appendChild(t);
    }
    t.textContent = pesan;
    t.style.opacity = '1';
    clearTimeout(t._t);
    t._t = setTimeout(() => {
      t.style.opacity = '0';
    }, 2500);
  }

  // ---------- Tampilan ----------
  function setControl(ctl, qty) {
    ctl.dataset.qty = qty;
    $('[data-role="add"]', ctl).hidden = qty > 0;
    $('[data-role="stepper"]', ctl).hidden = qty <= 0;
    $('[data-qty-text]', ctl).textContent = qty;
  }

  function setKetersediaan(ctl, tersedia) {
    ctl.dataset.tersedia = tersedia ? '1' : '0';
    const tombolTambah = $('[data-role="add"] button', ctl);
    tombolTambah.disabled = !tersedia;
    $('[data-add-icon]', tombolTambah).hidden = !tersedia;
    $('[data-add-label]', tombolTambah).textContent = tersedia ? 'Tambah' : 'Habis';
    $('[data-role="stepper"] [data-cart-action="add"]', ctl).disabled = !tersedia;
    $('[data-role="sold-out"]', ctl).hidden = tersedia || parseInt(ctl.dataset.qty || '0', 10) <= 0;
  }

  function renderBadges(badges) {
    $$('[data-tenant-link]').forEach(a => {
      const n = badges[a.dataset.idTenant] || 0;
      const b = $('[data-badge]', a);
      b.textContent = n;
      b.hidden = n === 0;
    });
  }

  // Isi keranjang dirender ulang dari server, tapi kolom catatan yang sedang
  // terbuka dan isi ketikannya dipertahankan supaya tidak hilang
  function renderKeranjang(html) {
    const list = $('#keranjang-list');
    const terbuka = $$('[data-catatan]:not([hidden])', list).map(ta => ({
      id: ta.dataset.catatan,
      isi: ta.value,
      fokus: ta === document.activeElement
    }));
    list.innerHTML = html;
    terbuka.forEach(({
      id,
      isi,
      fokus
    }) => {
      const ta = $(`[data-catatan="${id}"]`, list);
      if (!ta) return;
      ta.value = isi;
      ta.hidden = false;
      ta.previousElementSibling.hidden = true;
      if (fokus) {
        ta.focus();
        ta.setSelectionRange(isi.length, isi.length);
      }
    });
  }

  // Perbarui perubahan angka langsung (tanpa menunggu server) supaya terasa cepat
  function optimis(action, idMenu) {
    const ctl = $(`[data-menu-ctl="${idMenu}"]`);
    if (!ctl) return;
    const sekarang = parseInt(ctl.dataset.qty || '0', 10);
    const baru = action === 'add' ? Math.min(99, sekarang + 1) : Math.max(0, sekarang - 1);
    setControl(ctl, baru);
  }

  // Terapkan keadaan dari server (hanya kalau tidak ada request lain yang menunggu)
  function terapkan(res, tenant) {
    if (!res || tertunda > 0 || res.qty === undefined) return;
    if (res.badges) renderBadges(res.badges);
    if (tenant !== tenantAktif()) return; // user sudah pindah tenant
    $$('[data-menu-ctl]').forEach(ctl => {
      setControl(ctl, res.qty[ctl.dataset.menuCtl] || 0);
      if (typeof res.menu_tersedia?.[ctl.dataset.menuCtl] === 'boolean') {
        setKetersediaan(ctl, res.menu_tersedia[ctl.dataset.menuCtl]);
      }
    });
    renderKeranjang(res.html);
    $('#keranjang-jenis').textContent = res.jenis + ' Jenis Menu';
    $('#keranjang-total').textContent = res.total_text;
    $('#btn-lanjut').disabled = sedangLanjut || res.jenis === 0;
  }

  // ---------- Tambah / kurang ----------
  function aksi(action, idMenu) {
    const tenant = tenantAktif();
    optimis(action, idMenu);
    tertunda++;
    antrean = antrean.then(async () => {
      let res = null;
      try {
        res = await kirim({
          action,
          id_menu: idMenu,
          id_tenant: tenant
        });
      } catch {
        /* koneksi putus */
      }
      tertunda--;

      if (!res) {
        toast('Koneksi bermasalah, coba lagi.');
      } else if (!res.ok) {
        toast(res.pesan || 'Gagal memperbarui keranjang.');
      }
      // Gagal atau tidak ada data? Ambil keadaan terbaru supaya tampilan kembali benar
      if (!res || res.qty === undefined) {
        try {
          res = await kirim({
            action: 'state',
            id_tenant: tenant
          });
        } catch {
          res = null;
        }
      }
      terapkan(res, tenant);
    });
  }

  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-cart-action]');
    if (btn && !sedangLanjut) {
      aksi(btn.dataset.cartAction, btn.dataset.idMenu);
    }
  });

  // ---------- Catatan per menu (disimpan ke sesi supaya tidak hilang saat pindah tenant) ----------
  function simpanCatatan(ta) {
    clearTimeout(ta._timer);
    const data = {
      action: 'catatan',
      id_tenant: tenantAktif(),
      id_menu: ta.dataset.catatan,
      catatan: ta.value
    };
    antrean = antrean.then(() => kirim(data)).catch(() => {});
  }

  // Klik "+ Catatan" -> tampilkan kolom isinya
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-buka-catatan]');
    if (!btn) return;
    btn.hidden = true;
    btn.nextElementSibling.hidden = false;
    btn.nextElementSibling.focus();
  });
  document.addEventListener('input', e => {
    const ta = e.target.closest('[data-catatan]');
    if (!ta) return;
    clearTimeout(ta._timer);
    ta._timer = setTimeout(() => simpanCatatan(ta), 800);
  });
  document.addEventListener('change', e => {
    if (e.target.matches('[data-catatan]')) simpanCatatan(e.target);
  });

  // ---------- Cegah klik dua kali di "Lanjut Pembayaran" ----------
  document.addEventListener('submit', async e => {
    if (e.target.id !== 'form-lanjut') return;
    e.preventDefault();
    if (sedangLanjut) return;
    sedangLanjut = true;

    const form = e.target;
    const btn = $('#btn-lanjut');
    btn.disabled = true;
    btn.innerHTML = `
      <svg class="mr-2 size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".3"/>
        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
      </svg>
      Memproses...`;

    await antrean; // tunggu perubahan keranjang selesai tersimpan
    window.setLoading?.(true); // halaman dipudarkan (script di header.php)
    form.submit();
  });

  // Kalau pembeli menekan Back, muat ulang supaya tombol normal lagi
  window.addEventListener('pageshow', e => {
    if (e.persisted && sedangLanjut) location.reload();
  });

  // ---------- Ganti tenant / kategori tanpa refresh ----------
  let muatKe = 0;
  async function muat(url, dorongHistori) {
    const id = ++muatKe;
    const main = $('main');
    main.style.transition = 'opacity .15s';
    main.style.opacity = '.55';
    try {
      await antrean; // tunggu perubahan keranjang yang masih berjalan
      const res = await fetch(url, {
        credentials: 'same-origin'
      });
      if (!res.ok) throw new Error('gagal');
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      const bagian = ['#daftar-tenant', '#panel-menu', '#panel-keranjang'];
      if (bagian.some(s => !$(s, doc))) throw new Error('halaman tidak sesuai');
      if (id !== muatKe) return; // sudah ada klik yang lebih baru
      bagian.forEach(s => $(s).replaceWith(document.importNode($(s, doc), true)));
      if (dorongHistori) history.pushState(null, '', url);
      if (window.innerWidth < 1024) {
        $('#panel-menu').scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    } catch {
      location.href = url; // cadangan: pindah halaman biasa
    } finally {
      if (id === muatKe) main.style.opacity = '';
    }
  }

  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-spa]');
    if (!a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    if (sedangLanjut || a.href === location.href) return;
    muat(a.href, true);
  });

  window.addEventListener('popstate', () => muat(location.href, false));
})();
</script>
</body>

</html>