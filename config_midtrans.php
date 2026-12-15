<?php
// ===== PENGATURAN MIDTRANS =====
// 1. Daftar akun SANDBOX gratis di https://dashboard.sandbox.midtrans.com
// 2. Buka: Settings -> Access Keys, lalu salin Server Key dan Client Key.
// Jangan bagikan file ini dan jangan upload ke GitHub (Server Key itu rahasia).

$MIDTRANS_SERVER_KEY = "SB-Mid-server-AIZwHvSiwWhECaG2dbM6mxHq";   // rahasia, hanya dipakai di server
$MIDTRANS_CLIENT_KEY = "Mid-client-psRapPC3Wmx4XNzw";   // boleh tampil di browser
$MIDTRANS_PRODUCTION = false;                         // false = uji coba (sandbox), true = uang sungguhan

// Kalau muncul error "SSL certificate problem" saat dites di WAMP/localhost,
// ubah jadi false. HANYA untuk komputer sendiri, jangan false di server asli.
$MIDTRANS_VERIFY_SSL = true;