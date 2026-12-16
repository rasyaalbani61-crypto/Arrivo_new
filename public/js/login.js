var tabs = document.querySelectorAll(".tab");
var panels = document.querySelectorAll(".panel");
var err = document.getElementById("err");
var lupa = document.getElementById("lupa");

function tampil(id) {
  panels.forEach(function (p) { p.classList.toggle("hide", p.id !== id); });
  tabs.forEach(function (t) { t.classList.toggle("on", t.dataset.target === id); });
  err.style.display = "none";
  lupa.parentElement.classList.toggle("hide", id === "panel-lupa");
}

tabs.forEach(function (t) {
  t.addEventListener("click", function () { tampil(t.dataset.target); });
});

lupa.addEventListener("click", function (e) {
  e.preventDefault();
  tampil("panel-lupa");
});

function salah(e, pesan) {
  e.preventDefault();
  err.textContent = pesan;
  err.style.display = "block";
}

// Validasi sisi klien (validasi asli tetap di PHP nanti)
var emailOk = function (v) { return /^\S+@\S+\.\S+$/.test(v.trim()); };

document.getElementById("panel-masuk").addEventListener("submit", function (e) {
  if (!emailOk(this.email.value)) return salah(e, "Format email belum benar.");
  if (this.password.value.length < 6) return salah(e, "Kata sandi minimal 6 karakter.");
});

document.getElementById("panel-daftar").addEventListener("submit", function (e) {
  if (!this.nama.value.trim()) return salah(e, "Nama wajib diisi.");
  if (!emailOk(this.email.value)) return salah(e, "Format email belum benar.");
  if (!/^08\d{8,12}$/.test(this.no_hp.value)) return salah(e, "No. HP harus diawali 08 (10-14 digit).");
  if (this.password.value.length < 6) return salah(e, "Kata sandi minimal 6 karakter.");
  if (this.password.value !== this.password2.value) return salah(e, "Konfirmasi kata sandi tidak sama.");
});

document.getElementById("panel-lupa").addEventListener("submit", function (e) {
  if (!emailOk(this.email.value)) return salah(e, "Format email belum benar.");
});