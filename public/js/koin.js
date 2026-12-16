// Cukup disertakan di game.php. Menyimpan koin otomatis dan menampilkan notif poin di samping ARRIVO.
(() => {
  // supaya pemanggilan lama (kalau sempat ditempel) tidak bikin error
  window.KoinArrivo = { mulai() {}, selesai() { return new Promise(() => {}); } };

  const POLA = /Kamu mengumpulkan\s+(\d+)\s+koin\.?\s*\(Belum disimpan ke poin akun\.?\)/;
  const kirim = data => fetch("simpan_koin.php", { method: "POST", body: new URLSearchParams(data) }).then(r => r.json());

  const notif = document.createElement("div");
  notif.style.cssText = "position:fixed;z-index:9999;display:none;padding:12px 18px;border-radius:14px;background:#0f2257;border:1px solid rgba(255,255,255,.25);color:#fff;font-weight:800;box-shadow:0 8px 24px rgba(0,0,0,.35);white-space:nowrap";
  document.body.appendChild(notif);

  // letakkan di kanan tombol ARRIVO (di bawahnya kalau layar sempit)
  function atur() {
    let el = [...document.querySelectorAll("body *")].find(e => !e.children.length && e.textContent.trim().toUpperCase() === "ARRIVO");
    while (el && el.parentElement && el.parentElement.textContent.trim().toUpperCase() === "ARRIVO") el = el.parentElement;
    const r = el && el.getBoundingClientRect();
    if (!r || !r.width) { notif.style.top = "90px"; notif.style.left = "16px"; return; }
    const muat = r.right + 12 + notif.offsetWidth < innerWidth;
    notif.style.left = (muat ? r.right + 12 : r.left) + "px";
    notif.style.top = (muat ? r.top + (r.height - notif.offsetHeight) / 2 : r.bottom + 8) + "px";
  }
  function tampil(poin) {
    if (poin === undefined) return;
    notif.textContent = "🪙 " + Number(poin).toLocaleString("id-ID") + " poin";
    notif.style.display = "block";
    atur();
  }
  addEventListener("resize", atur);
  addEventListener("scroll", atur, { passive: true });

  function mulai() {
    return kirim({ aksi: "mulai" }).then(m => { tampil(m.poin); return m; }).catch(() => ({ ok: false }));
  }
  let sesi = mulai();

  async function simpan(el, koin) {
    const awal = "Kamu mengumpulkan " + koin + " koin. ";
    el.textContent = awal + "(Menyimpan...)";
    const lama = sesi;
    let pesan = "Poin belum tersimpan.";
    try {
      const m = await lama;
      if (m.ok) {
        const h = await kirim({ aksi: "selesai", id: m.id, koin });
        pesan = h.pesan; tampil(h.poin);
      } else if (m.pesan) pesan = m.pesan;
    } catch (e) { }
    el.textContent = awal + pesan;
    sesi = mulai();   // siapkan sesi untuk permainan berikutnya
  }

  // pantau tulisan "Permainan selesai" dari game
  function periksa() {
    if (!POLA.test(document.body.textContent)) return;
    const cocok = e => e.tagName !== "SCRIPT" && POLA.test(e.textContent);
    const el = [...document.querySelectorAll("body *")].find(e => cocok(e) && ![...e.children].some(cocok));
    if (el) simpan(el, Number(el.textContent.match(POLA)[1]));
  }
  new MutationObserver(periksa).observe(document.body, { childList: true, subtree: true, characterData: true });
})();