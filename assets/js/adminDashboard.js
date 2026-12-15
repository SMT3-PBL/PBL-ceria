(() => {
  // === 1. LIVE SEARCH / FILTER TENANT ===
  const inputCari = document.querySelector('[data-filter-input="tenant"]');
  const daftarBaris = document.querySelectorAll('[data-filter-item="tenant"]');
  const pesanKosong = document.querySelector('[data-filter-empty="tenant"]');

  if (inputCari) {
    const formCari = inputCari.closest('form');

    // Cegah halaman reload saat pengguna menekan tombol Enter
    if (formCari) {
      formCari.addEventListener('submit', (e) => e.preventDefault());
    }

    const filterTenant = () => {
      const kataKunci = inputCari.value.trim().toLowerCase();
      let jumlahTampil = 0;

      daftarBaris.forEach((baris) => {
        const nama = baris.querySelector('[data-label="Nama Tenant"]')?.textContent.toLowerCase() || '';
        const email = baris.querySelector('[data-label="Akun Penjual"]')?.textContent.toLowerCase() || '';
        const id = baris.querySelector('[data-label="ID"]')?.textContent.toLowerCase() || '';

        const cocok = nama.includes(kataKunci) || email.includes(kataKunci) || id.includes(kataKunci);

        // Gunakan inline style agar tetap aman dengan class max-md:block di tampilan mobile
        baris.style.display = cocok ? '' : 'none';
        if (cocok) jumlahTampil++;
      });

      if (pesanKosong) {
        pesanKosong.hidden = jumlahTampil > 0;
      }
    };

    // Jalankan otomatis saat mengetik maupun saat tombol clear (X) di input search diklik
    inputCari.addEventListener('input', filterTenant);

     const modal = document.getElementById('confirmModal');
    const msgEl = document.getElementById('confirmMessage');
    const btnYes = document.getElementById('confirmYes');
    const btnCancel = document.getElementById('confirmCancel');
    let activeForm = null;

    document.querySelectorAll('form[data-confirm]').forEach(form => {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        activeForm = this;
        msgEl.textContent = this.dataset.confirm;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
      });
    });

    btnCancel.addEventListener('click', () => {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
      activeForm = null;
    });

    btnYes.addEventListener('click', () => {
      if (activeForm) {
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'hapus';
        hiddenInput.value = '1';
        activeForm.appendChild(hiddenInput);
        activeForm.submit();
      }
    });
  }
})();