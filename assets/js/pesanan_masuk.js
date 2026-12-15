// assets/js/pesanan_masuk.js

// Konfirmasi form (event delegation)
// Hapus bagian ini kalau sellerDashboard.js sudah menangani data-confirm
document.addEventListener("submit", (event) => {
  const form = event.target.closest("form[data-confirm]");
  if (form && !window.confirm(form.dataset.confirm)) event.preventDefault();
});

(() => {
  const pemuat = document.querySelector("script[data-url-poll]");
  if (!pemuat) {
    console.log("[pesanan] polling tidak aktif (bukan halaman daftar)");
    return;
  }

  const urlPoll = pemuat.dataset.urlPoll;
  const INTERVAL = 3000; // 3 detik
  const judulAsli = document.title;
  let sidikTerakhir = null;
  let maksIdTerakhir = null;
  let jumlahBaru = 0;

  // --- Bunyi notifikasi (browser baru mengizinkan setelah ada klik pertama) ---
  let audioCtx = null;
  document.addEventListener(
    "click",
    () => {
      if (!audioCtx)
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    },
    { once: true },
  );

  function bunyi() {
    if (!audioCtx) return;
    [880, 1100].forEach((freq, i) => {
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      osc.frequency.value = freq;
      osc.connect(gain);
      gain.connect(audioCtx.destination);
      const t = audioCtx.currentTime + i * 0.25;
      gain.gain.setValueAtTime(0.25, t);
      gain.gain.exponentialRampToValueAtTime(0.001, t + 0.22);
      osc.start(t);
      osc.stop(t + 0.22);
    });
  }

  function tandaiJudul() {
    document.title = `(${jumlahBaru}) Pesanan baru! · ${judulAsli}`;
  }
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) {
      jumlahBaru = 0;
      document.title = judulAsli;
      cek();
    }
  });

  async function cek() {
    try {
      const res = await fetch(urlPoll, {
        credentials: "same-origin",
        cache: "no-store",
      });
      if (!res.ok) {
        console.warn("[pesanan] poll gagal, status", res.status);
        return;
      }
      const data = await res.json();

      // Poll pertama: simpan sebagai pembanding
      if (sidikTerakhir === null) {
        sidikTerakhir = data.sidik;
        maksIdTerakhir = data.maks_id;
        console.log("[pesanan] polling aktif, baseline", data);
        return;
      }
      if (data.sidik === sidikTerakhir) return;

      // Jangan timpa halaman saat penjual sedang mengetik di kolom cari
      const aktif = document.activeElement;
      if (aktif && aktif.matches('input[type="search"]')) return;

      const html = await (
        await fetch(location.href, { credentials: "same-origin" })
      ).text();
      const baru = new DOMParser()
        .parseFromString(html, "text/html")
        .querySelector("main");
      const main = document.querySelector("main");
      if (!baru || !main) return;
      main.innerHTML = baru.innerHTML;

      // Ada pesanan baru (id lebih besar dari sebelumnya)?
      if (data.maks_id > maksIdTerakhir) {
        bunyi();
        if (document.hidden) {
          jumlahBaru++;
          tandaiJudul();
        }
      }
      sidikTerakhir = data.sidik;
      maksIdTerakhir = data.maks_id;
      console.log("[pesanan] daftar diperbarui");
    } catch (e) {
      console.error("[pesanan] error polling:", e);
    }
  }

  cek();
  setInterval(cek, INTERVAL);
})();
