<?php
// ============ DATA PROMO (satu sumber, dipakai beranda.php dan promo.php) ============
// Untuk menambah promo: salin satu blok di bawah, ganti kunci (slug) dan isinya, taruh gambarnya di img/.
//   kategori : cashback | diskon | member   (dipakai untuk filter di halaman Promo)
//   syarat   : syarat khusus promo; ketentuan umum ($SYARAT_UMUM) otomatis ditambahkan di bawahnya
//   target   : (opsional) jumlah pembelian tiket yang dibutuhkan; kalau ada, tampil bar progres setelah diklaim
//   mulai / sampai : format Y-m-d. Promo yang sudah lewat "sampai" tidak bisa diklaim lagi.
// ===== FOTO PROMO: taruh file berikut di folder img/ (nama harus persis sama) =====
//   promo-cashback-3x.jpg        promo-cashback-5x.jpg      promo-cashback-10x.jpg
//   promo-nataru.jpg             promo-night-train.jpg      promo-akhir-tahun.jpg
//   promo-arrivopay.jpg          promo-nusantara-explorer.jpg
//   promo-pengguna-baru.jpg      promo-weekday.jpg
// Kalau mau pakai nama/format lain (mis. .png), ubah nilai "gambar" di promo bersangkutan.
// Rasio gambar disarankan 15:8 (mis. 1500x800 px). Foto belum ada = otomatis tampil img/kereta.jpg.
$PROMO = [
    "cashback-dana-3x" => [
        "judul" => "Beli 3x Tiket, Cashback Rp25.000 ke DANA",
        "label" => "Cashback DANA", "kategori" => "cashback",
        "ringkas" => "Selesaikan 3 pembelian tiket dan terima cashback Rp25.000 langsung ke DANA.",
        "gambar" => "img/promo-cashback-3x.jpg",
        "hadiah" => "Cashback Rp25.000", "kode" => "CBDANA3", "target" => 3,
        "mulai" => "2026-12-01", "sampai" => "2027-01-31",
        "deskripsi" => "Naik kereta makin sering, makin untung. Setelah promo diklaim, setiap pemesanan tiket yang berhasil akan dihitung. Begitu 3 pemesanan terpenuhi, cashback Rp25.000 dikirim ke akun DANA yang terhubung dengan nomor HP akunmu.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 31 Januari 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Pengguna wajib mengklaim promo sebelum melakukan pemesanan. Pemesanan yang dibuat sebelum promo diklaim tidak dihitung.",
            "Cashback diberikan apabila pengguna menyelesaikan 3 (tiga) pemesanan tiket kereta dengan status berhasil selama periode promo.",
            "Pemesanan yang dibatalkan tidak dihitung sebagai bagian dari target.",
            "Cashback sebesar Rp25.000 diberikan satu kali per akun dalam bentuk saldo DANA.",
            "Cashback dikirim ke akun DANA dengan nomor yang sama dengan nomor HP yang terdaftar di akun Arrivo, paling lambat 3 x 24 jam setelah target terpenuhi.",
            "Pengguna bertanggung jawab memastikan nomor HP terdaftar sebagai akun DANA yang aktif. Kegagalan pengiriman akibat nomor tidak aktif atau tidak terdaftar bukan tanggung jawab Arrivo.",
            "Promo ini dapat digabung dengan promo Cashback DANA tingkat lainnya.",
        ],
    ],
    "cashback-dana-5x" => [
        "judul" => "Beli 5x Tiket, Cashback Rp60.000 ke DANA",
        "label" => "Cashback DANA", "kategori" => "cashback",
        "ringkas" => "Lima kali pesan tiket, cashback Rp60.000 meluncur ke DANA.",
        "gambar" => "img/promo-cashback-5x.jpg",
        "hadiah" => "Cashback Rp60.000", "kode" => "CBDANA5", "target" => 5,
        "mulai" => "2026-12-01", "sampai" => "2027-02-28",
        "deskripsi" => "Level kedua untuk penumpang yang rajin. Kumpulkan 5 pemesanan tiket berhasil dan dapatkan cashback Rp60.000 ke DANA. Cocok untuk kamu yang rutin pulang kampung atau perjalanan dinas.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 28 Februari 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Pengguna wajib mengklaim promo sebelum melakukan pemesanan. Pemesanan yang dibuat sebelum promo diklaim tidak dihitung.",
            "Cashback diberikan apabila pengguna menyelesaikan 5 (lima) pemesanan tiket kereta dengan status berhasil selama periode promo.",
            "Pemesanan yang dibatalkan tidak dihitung sebagai bagian dari target.",
            "Cashback sebesar Rp60.000 diberikan satu kali per akun dalam bentuk saldo DANA.",
            "Cashback dikirim ke akun DANA dengan nomor yang sama dengan nomor HP yang terdaftar di akun Arrivo, paling lambat 3 x 24 jam setelah target terpenuhi.",
            "Pengguna bertanggung jawab memastikan nomor HP terdaftar sebagai akun DANA yang aktif. Kegagalan pengiriman akibat nomor tidak aktif atau tidak terdaftar bukan tanggung jawab Arrivo.",
            "Promo ini dapat digabung dengan promo Cashback DANA tingkat lainnya.",
        ],
    ],
    "cashback-dana-10x" => [
        "judul" => "Sultan Rel: Beli 10x Tiket, Cashback Rp150.000",
        "label" => "Cashback DANA", "kategori" => "cashback",
        "ringkas" => "Cashback terbesar Rp150.000 ke DANA untuk penumpang paling setia.",
        "gambar" => "img/promo-cashback-10x.jpg",
        "hadiah" => "Cashback Rp150.000", "kode" => "SULTANREL", "target" => 10,
        "mulai" => "2026-12-01", "sampai" => "2027-03-31",
        "deskripsi" => "Untuk para penumpang langganan. Selesaikan 10 pemesanan tiket berhasil selama periode promo dan terima cashback Rp150.000 ke DANA. Sekaligus naik tingkat member lebih cepat.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 31 Maret 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Pengguna wajib mengklaim promo sebelum melakukan pemesanan. Pemesanan yang dibuat sebelum promo diklaim tidak dihitung.",
            "Cashback diberikan apabila pengguna menyelesaikan 10 (sepuluh) pemesanan tiket kereta dengan status berhasil selama periode promo.",
            "Pemesanan yang dibatalkan tidak dihitung sebagai bagian dari target.",
            "Cashback sebesar Rp150.000 diberikan satu kali per akun dalam bentuk saldo DANA.",
            "Cashback dikirim ke akun DANA dengan nomor yang sama dengan nomor HP yang terdaftar di akun Arrivo, paling lambat 5 x 24 jam setelah target terpenuhi.",
            "Pengguna bertanggung jawab memastikan nomor HP terdaftar sebagai akun DANA yang aktif. Kegagalan pengiriman akibat nomor tidak aktif atau tidak terdaftar bukan tanggung jawab Arrivo.",
            "Target harus terpenuhi sebelum periode promo berakhir. Pemesanan setelah periode promo tidak dihitung.",
            "Promo ini dapat digabung dengan promo Cashback DANA tingkat lainnya.",
        ],
    ],
    "diskon-nataru" => [
        "judul" => "Diskon Nataru 20% Semua Kelas",
        "label" => "Diskon", "kategori" => "diskon",
        "ringkas" => "Pulang kampung dan liburan akhir tahun lebih hemat, diskon 20% untuk semua kelas.",
        "gambar" => "img/promo-nataru.jpg",
        "hadiah" => "Diskon 20%", "kode" => "NATARU20", "target" => 0,
        "mulai" => "2026-12-15", "sampai" => "2027-01-10",
        "deskripsi" => "Rayakan Natal dan Tahun Baru bersama keluarga tanpa pusing soal ongkos. Klaim promo ini dan dapatkan diskon 20% untuk pemesanan tiket Ekonomi, Bisnis, maupun Eksekutif pada keberangkatan di periode Nataru.",
        "syarat" => [
            "Periode klaim berlaku mulai 15 Desember 2026 sampai dengan 10 Januari 2027.",
            "Diskon berlaku untuk tanggal keberangkatan 20 Desember 2026 sampai dengan 5 Januari 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Potongan harga sebesar 20% dihitung dari tarif dasar tiket, dengan potongan maksimal Rp150.000 per pemesanan.",
            "Berlaku untuk kelas Ekonomi, Bisnis, dan Eksekutif pada seluruh rute yang tersedia di Arrivo.",
            "Berlaku untuk maksimal 4 (empat) penumpang dalam satu pemesanan.",
            "Kuota promo terbatas dan dapat habis sebelum periode promo berakhir.",
            "Promo tidak dapat digabung dengan promo diskon lainnya.",
        ],
    ],
    "night-train-20" => [
        "judul" => "The Night Train, Diskon 20%",
        "label" => "Diskon", "kategori" => "diskon",
        "ringkas" => "Berangkat malam, tiba pagi. Diskon 20% untuk perjalanan kereta malam.",
        "gambar" => "img/promo-night-train.jpg",
        "hadiah" => "Diskon 20%", "kode" => "NIGHT20", "target" => 0,
        "mulai" => "2026-12-01", "sampai" => "2027-02-28",
        "deskripsi" => "Tidur di perjalanan, tiba segar di tujuan. Dapatkan diskon 20% untuk keberangkatan kereta malam (berangkat setelah pukul 18.00) pada rute antarkota.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 28 Februari 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Berlaku untuk keberangkatan kereta malam dengan jam berangkat pukul 18.00 sampai dengan 04.00 waktu setempat.",
            "Potongan harga sebesar 20% dihitung dari tarif dasar tiket, dengan potongan maksimal Rp100.000 per pemesanan.",
            "Berlaku untuk semua kelas pada rute antarkota yang tersedia di Arrivo.",
            "Berlaku untuk maksimal 4 (empat) penumpang dalam satu pemesanan.",
            "Promo tidak dapat digabung dengan promo diskon lainnya.",
        ],
    ],
    "tiket-99-ribu" => [
        "judul" => "Promo Akhir Tahun, Tiket Mulai Rp99 Ribu",
        "label" => "Diskon", "kategori" => "diskon",
        "ringkas" => "Jelajahi kota baru sebelum tahun berganti, tiket mulai Rp99.000.",
        "gambar" => "img/promo-akhir-tahun.jpg",
        "hadiah" => "Tiket mulai Rp99.000", "kode" => "AKHIR99", "target" => 0,
        "mulai" => "2026-12-10", "sampai" => "2026-12-31",
        "deskripsi" => "Tiket spesial akhir tahun mulai Rp99.000 untuk rute-rute pilihan jarak menengah. Kuota harian terbatas, jadi klaim dan pesan lebih awal.",
        "syarat" => [
            "Periode promo berlaku mulai 10 Desember 2026 sampai dengan 31 Desember 2026.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Harga Rp99.000 per penumpang berlaku untuk kelas Ekonomi pada rute jarak menengah pilihan.",
            "Kuota tiket promo terbatas setiap harinya dan tersedia selama persediaan masih ada.",
            "Berlaku untuk maksimal 4 (empat) penumpang dalam satu pemesanan.",
            "Tiket promo tidak dapat dijadwalkan ulang.",
            "Promo tidak dapat digabung dengan promo lainnya.",
        ],
    ],
    "cashback-arrivopay-15" => [
        "judul" => "Cashback ArrivoPay 15%",
        "label" => "Cashback", "kategori" => "cashback",
        "ringkas" => "Bayar tiket pakai ArrivoPay dan dapat cashback 15% ke saldo.",
        "gambar" => "img/promo-arrivopay.jpg",
        "hadiah" => "Cashback 15%", "kode" => "PAY15", "target" => 0,
        "mulai" => "2026-12-01", "sampai" => "2027-01-31",
        "deskripsi" => "Pakai ArrivoPay sebagai metode pembayaran tiketmu dan dapatkan cashback 15% dalam bentuk saldo ArrivoPay yang bisa dipakai untuk pemesanan berikutnya.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 31 Januari 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Berlaku untuk pembayaran tiket kereta menggunakan saldo ArrivoPay.",
            "Cashback sebesar 15% dari nilai transaksi, maksimal Rp50.000 per transaksi dan Rp150.000 per pengguna setiap bulan.",
            "Cashback dikreditkan ke saldo ArrivoPay paling lambat 1 x 24 jam setelah pembayaran berhasil.",
            "Cashback dalam bentuk saldo ArrivoPay dan tidak dapat diuangkan atau ditarik.",
            "Pembayaran yang dibatalkan atau dikembalikan tidak mendapatkan cashback.",
        ],
    ],
    "nusantara-explorer" => [
        "judul" => "The Nusantara Explorer: Eksekutif Jakarta - Surabaya",
        "label" => "Edisi Terbatas", "kategori" => "member",
        "ringkas" => "Perjalanan Eksekutif Jakarta - Surabaya dengan welcome snack dan bonus poin.",
        "gambar" => "img/promo-nusantara-explorer.jpg",
        "hadiah" => "Welcome snack + 200 poin", "kode" => "EXPLORER", "target" => 0,
        "mulai" => "2026-12-01", "sampai" => "2027-03-31",
        "deskripsi" => "Edisi terbatas untuk penjelajah Nusantara. Pesan kelas Eksekutif rute Jakarta Gambir - Surabaya dan nikmati welcome snack, selimut perjalanan, serta bonus 200 poin Arrivo.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 31 Maret 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Berlaku untuk pemesanan kelas Eksekutif rute Jakarta Gambir - Surabaya (Gubeng atau Pasar Turi), pergi maupun pulang.",
            "Benefit berupa welcome snack diberikan satu porsi per penumpang pada saat perjalanan berlangsung.",
            "Bonus 200 poin Arrivo diberikan kepada pemesan setelah perjalanan selesai.",
            "Kuota benefit terbatas untuk setiap keberangkatan.",
            "Benefit tidak dapat diuangkan atau ditukar dengan bentuk lain.",
        ],
    ],
    "pengguna-baru-30rb" => [
        "judul" => "Pengguna Baru: Potongan Rp30.000",
        "label" => "Pengguna Baru", "kategori" => "member",
        "ringkas" => "Pemesanan tiket pertamamu langsung dapat potongan Rp30.000.",
        "gambar" => "img/promo-pengguna-baru.jpg",
        "hadiah" => "Potongan Rp30.000", "kode" => "HALOARRIVO", "target" => 0,
        "mulai" => "2026-12-01", "sampai" => "2027-06-30",
        "deskripsi" => "Selamat datang di Arrivo! Untuk pemesanan tiket pertamamu, kami beri potongan Rp30.000 supaya perjalanan perdanamu makin ringan di kantong.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 30 Juni 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Berlaku khusus untuk pengguna baru yang belum pernah melakukan pemesanan dengan status berhasil.",
            "Potongan Rp30.000 berlaku untuk pemesanan dengan total pembayaran minimal Rp150.000.",
            "Potongan hanya dapat digunakan satu kali per akun.",
            "Promo tidak dapat digabung dengan promo diskon lainnya.",
        ],
    ],
    "weekday-saver-15" => [
        "judul" => "Weekday Saver: Diskon 15% Senin - Kamis",
        "label" => "Diskon", "kategori" => "diskon",
        "ringkas" => "Berangkat di hari kerja lebih hemat, diskon 15% untuk keberangkatan Senin sampai Kamis.",
        "gambar" => "img/promo-weekday.jpg",
        "hadiah" => "Diskon 15%", "kode" => "WEEKDAY15", "target" => 0,
        "mulai" => "2026-12-01", "sampai" => "2027-03-31",
        "deskripsi" => "Fleksibel soal jadwal? Berangkat Senin sampai Kamis dan hemat 15% dari harga tiket. Cocok untuk perjalanan dinas atau liburan di luar jam sibuk.",
        "syarat" => [
            "Periode promo berlaku mulai 1 Desember 2026 sampai dengan 31 Maret 2027.",
            "Promo hanya dapat diklaim oleh pengguna yang sudah login ke akun Arrivo melalui tombol Klaim Promo pada halaman ini.",
            "Berlaku untuk keberangkatan hari Senin sampai dengan Kamis, di luar tanggal libur nasional dan cuti bersama.",
            "Potongan harga sebesar 15% dihitung dari tarif dasar tiket, dengan potongan maksimal Rp75.000 per pemesanan.",
            "Berlaku untuk semua kelas pada seluruh rute yang tersedia di Arrivo.",
            "Promo tidak dapat digabung dengan promo diskon lainnya.",
        ],
    ],
];

// ============ KETENTUAN UMUM (ditambahkan di bawah syarat khusus setiap promo) ============
$SYARAT_UMUM = [
    "Promo hanya berlaku untuk pengguna yang memiliki akun Arrivo yang terdaftar dan aktif.",
    "Setiap akun hanya dapat mengklaim masing-masing promo satu kali. Pembuatan lebih dari satu akun oleh orang yang sama untuk memperoleh promo yang sama tidak diperbolehkan.",
    "Promo tidak dapat dipindahtangankan, diuangkan, maupun ditukar dengan bentuk lain.",
    "Apabila pemesanan dibatalkan, manfaat promo yang melekat pada pemesanan tersebut dianggap hangus dan tidak dapat dikembalikan.",
    "Arrivo berhak membatalkan promo dan/atau manfaat yang telah diberikan apabila ditemukan indikasi kecurangan, transaksi yang tidak wajar, atau pelanggaran terhadap syarat dan ketentuan.",
    "Arrivo berhak mengubah, menunda, atau menghentikan promo sewaktu-waktu tanpa pemberitahuan terlebih dahulu.",
    "Dengan mengklaim promo ini, pengguna dianggap telah membaca, memahami, dan menyetujui seluruh syarat dan ketentuan yang berlaku.",
];

// ============ ARTIKEL PILIHAN: berita KAI (ringkasan sendiri, klik untuk baca sumbernya) ============
$ARTIKEL = [
    ["Empat Hari Jelang Nataru, KAI Catat 1,56 Juta Tiket Terjual, Masih Ada 2 Juta Kursi Tersedia", "Masyarakat yang berencana bepergian menggunakan kereta api pada libur Natal 2026 dan Tahun Baru 2027 (Nataru) masih memiliki banyak pilihan jadwal keberangkatan", "ArtikelKAI, 13 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/empat-hari-jelang-nataru-kai-catat-156-juta-tiket-terjual-masih-ada-2-juta-kursi-tersedia"],
    ["Whoosh Layani Lebih dari 1 Juta Pelanggan Mancanegara, Jumlah Penumpang Terus Tumbuh", "Kereta Cepat Whoosh semakin menarik minat masyarakat, termasuk pelanggan dari berbagai negara.", "ArtikelKAI, 13 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/whoosh-layani-lebih-dari-1-juta-pelanggan-mancanegara-jumlah-penumpang-terus-tumbuh"],
    ["KAI dan Krakatau Steel Perkuat Sinergi, Kembangkan Material Kereta dan Integrasi Logistik Nasional", "PT Kereta Api Indonesia (Persero) (KAI) dan PT Krakatau Steel (Persero) Tbk memperkuat sinergi antara industri perkeretaapian dan industri baja melalui kerja sama strategis dalam penyediaan serta pengembangan material perkeretaapian dan bisnis terintegrasi.", "ArtikelKAI, 12 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/kai-dan-krakatau-steel-perkuat-sinergi-kembangkan-material-kereta-dan-integrasi-logistik-nasional"],
    ["Mau Liburan Nataru Naik Kereta? KAI Tambah Hampir 400 Ribu Kursi, Total Kapasitas Capai 3,62 Juta", "Rencana liburan Natal 2026 dan Tahun Baru 2027 (Nataru) kini punya lebih banyak pilihan perjalanan dengan kereta api. PT Kereta Api Indonesia (Persero) (KAI) menambah kapasitas angkut sebanyak 397.806 tempat duduk atau 12,34 persen.", "ArtikelKAI, 10 Des 2026",
     "https://www.kai.id/publikasi/artikel-berita/mau-liburan-nataru-naik-kereta-kai-tambah-hampir-400-ribu-kursi-total-kapasitas-capai-362-juta"],
];

// ---------- fungsi bantu ----------
if (!function_exists('tgl_indo')) {
    function tgl_indo($ymd) {
        static $bln = ["", "Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];
        $t = strtotime($ymd);
        return date("j", $t) . " " . $bln[(int)date("n", $t)] . " " . date("Y", $t);
    }
}
// status waktu: "belum" | "aktif" | "berakhir"
if (!function_exists('promo_status')) {
    function promo_status($p) {
        $hari = (new DateTime("now", new DateTimeZone("Asia/Jakarta")))->format("Y-m-d");
        if ($hari < $p["mulai"])  return "belum";
        if ($hari > $p["sampai"]) return "berakhir";
        return "aktif";
    }
}