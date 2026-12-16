<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminOtpService;
use App\Services\DompetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use Throwable;

class AdminController extends Controller
{
    private function pdo(): PDO
    {
        return DB::connection()->getPdo();
    }

    public function otpForm(Request $request)
    {
        if ($request->query('batal')) {
            session()->forget('admin_otp');
            return redirect('/login');
        }
        $p = session('admin_otp');
        if (!$p) {
            return redirect('/login');
        }
        $pesan = '';
        $tipe = 'error';
        if (session()->has('admin_info')) {
            $pesan = session('admin_info');
            $tipe = 'sukses';
            session()->forget('admin_info');
        }
        $ke = $p['ke'] ?? '';
        $at = strpos($ke, '@');
        $tampilKe = $at !== false ? substr($ke, 0, min(2, $at)) . '***' . substr($ke, $at) : 'email Arrivo';

        return view('admin.otp', compact('pesan', 'tipe', 'tampilKe'));
    }

    public function otpPost(Request $request)
    {
        $p = session('admin_otp');
        if (!$p) {
            return redirect('/login');
        }
        $pdo = $this->pdo();
        $aksi = (string) $request->input('aksi', '');
        $sisa = AdminOtpService::sisaKunci($pdo, $p['id']);
        $pesan = '';
        $tipe = 'error';

        if ($sisa > 0) {
            $pesan = "Terlalu banyak percobaan. Coba lagi dalam $sisa menit.";
        } elseif ($aksi === 'kirim_ulang') {
            $tunggu = 60 - (time() - $p['kirim']);
            if ($tunggu > 0) {
                $pesan = "Tunggu $tunggu detik sebelum meminta kode baru.";
            } else {
                $q = $pdo->prepare('SELECT * FROM admin WHERE id = ?');
                $q->execute([$p['id']]);
                $admin = $q->fetch(PDO::FETCH_ASSOC);
                if ($admin) {
                    [$ok, $err, $dev] = AdminOtpService::kirimOtp($admin);
                    $p = session('admin_otp') ?? $p;
                    if ($ok) {
                        $pesan = 'Kode baru sudah dikirim.';
                        $tipe = 'sukses';
                    } elseif ($dev !== '') {
                        $pesan = "MODE TES - email gagal ($err). Kode OTP kamu: $dev";
                        $tipe = 'sukses';
                    } else {
                        $pesan = "Gagal mengirim email: $err";
                    }
                }
            }
        } elseif ($aksi === 'verifikasi') {
            $kode = trim((string) $request->input('otp', ''));
            if (time() > $p['exp']) {
                $pesan = 'Kode OTP kedaluwarsa. Kirim ulang kode.';
            } elseif (password_verify($kode, $p['hash'])) {
                $request->session()->regenerate();
                session([
                    'admin_id'   => $p['id'],
                    'admin_nama' => $p['nama'],
                ]);
                session()->forget('admin_otp');
                AdminOtpService::resetGagal($pdo, $p['id']);
                return redirect('/admin');
            } else {
                AdminOtpService::catatGagal($pdo, $p['id']);
                $pesan = 'Kode OTP salah.';
            }
        }

        $ke = $p['ke'] ?? '';
        $at = strpos($ke, '@');
        $tampilKe = $at !== false ? substr($ke, 0, min(2, $at)) . '***' . substr($ke, $at) : 'email Arrivo';
        return view('admin.otp', compact('pesan', 'tipe', 'tampilKe'));
    }

    public function dashboard(Request $request)
    {
        $pdo = $this->pdo();
        $namaAdmin = session('admin_nama', 'Admin');

        $TAB = ['menunggu' => 'Menunggu ACC', 'acc' => 'Ter-ACC', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
        $tab = (string) $request->query('tab', 'menunggu');
        if (!isset($TAB[$tab])) {
            $tab = 'menunggu';
        }
        $cari = trim((string) $request->query('q', ''));

        $hit = ['menunggu' => 0, 'acc' => 0, 'batal' => 0, 'total' => 0];
        $baris = [];
        try {
            $q = $pdo->query("SELECT
                SUM(status='berhasil' AND status_acc='menunggu') AS menunggu,
                SUM(status_acc='acc') AS acc,
                SUM(status_acc='ditolak') AS batal,
                SUM(status='berhasil' OR status_acc<>'menunggu') AS total
                FROM pemesanan");
            if ($r = $q->fetch(PDO::FETCH_ASSOC)) {
                $hit = array_map('intval', $r);
            }

            $where = [];
            $par = [];
            if ($tab === 'menunggu') {
                $where[] = "p.status = 'berhasil' AND p.status_acc = 'menunggu'";
            } elseif ($tab === 'acc') {
                $where[] = "p.status_acc = 'acc'";
            } elseif ($tab === 'ditolak') {
                $where[] = "p.status_acc = 'ditolak'";
            } else {
                $where[] = "(p.status = 'berhasil' OR p.status_acc <> 'menunggu')";
            }
            if ($cari !== '') {
                $where[] = '(p.kode LIKE ? OR p.nama_pemesan LIKE ? OR p.asal LIKE ? OR p.tujuan LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)';
                $k = '%' . $cari . '%';
                array_push($par, $k, $k, $k, $k, $k, $k);
            }
            $sql = 'SELECT p.*, u.nama AS akun_nama, u.email AS akun_email
                    FROM pemesanan p LEFT JOIN users u ON u.id = p.user_id
                    WHERE ' . implode(' AND ', $where) . '
                    ORDER BY p.id DESC LIMIT 100';
            $st = $pdo->prepare($sql);
            $st->execute($par);
            $baris = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
        }

        $flash = session('admin_flash');
        session()->forget('admin_flash');
        $log = session('admin_log', []);

        return view('admin.dashboard', compact('namaAdmin', 'TAB', 'tab', 'cari', 'hit', 'baris', 'flash', 'log'));
    }

    public function prosesAcc(Request $request)
    {
        $pdo = $this->pdo();
        $namaAdmin = session('admin_nama', 'Admin');
        $TAB = ['menunggu' => 'Menunggu ACC', 'acc' => 'Ter-ACC', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
        $tabBalik = (string) $request->input('tab', 'menunggu');
        if (!isset($TAB[$tabBalik])) {
            $tabBalik = 'menunggu';
        }
        $qParam = (string) $request->input('q', '');
        $balik = '/admin?tab=' . urlencode($tabBalik) . ($qParam !== '' ? '&q=' . urlencode($qParam) : '') . '#acc';

        $aksi = (string) $request->input('aksi', '');
        $id = (int) $request->input('id', 0);
        $log = session('admin_log', []);

        try {
            $q = $pdo->prepare("SELECT id, user_id, kode FROM pemesanan WHERE id = ? AND status = 'berhasil' AND status_acc = 'menunggu'");
            $q->execute([$id]);
            $t = $q->fetch(PDO::FETCH_ASSOC);
            if (!$t) {
                session(['admin_flash' => ['error', 'Tiket tidak ditemukan atau sudah diproses.']]);
            } elseif ($aksi === 'acc') {
                $u = $pdo->prepare("UPDATE pemesanan SET status_acc = 'acc', acc_pada = ?, acc_oleh = ? WHERE id = ? AND status = 'berhasil' AND status_acc = 'menunggu'");
                $u->execute([date('Y-m-d H:i:s'), $namaAdmin, $id]);
                if ($u->rowCount() === 1) {
                    session(['admin_flash' => ['sukses', 'Tiket ' . $t['kode'] . ' di-ACC.']]);
                    array_unshift($log, [date('H.i'), 'ACC', $t['kode']]);
                }
            } elseif ($aksi === 'tolak') {
                $u = $pdo->prepare("UPDATE pemesanan SET status = 'dibatalkan', status_acc = 'ditolak', acc_pada = ?, acc_oleh = ? WHERE id = ? AND status = 'berhasil' AND status_acc = 'menunggu'");
                $u->execute([date('Y-m-d H:i:s'), $namaAdmin, $id]);
                if ($u->rowCount() === 1) {
                    try {
                        DompetService::poinCabutPemesanan($pdo, $id, (int) $t['user_id']);
                    } catch (Throwable $e) {
                    }
                    session(['admin_flash' => ['sukses', 'Tiket ' . $t['kode'] . ' ditolak.']]);
                    array_unshift($log, [date('H.i'), 'Tolak', $t['kode']]);
                }
            }
            session(['admin_log' => array_slice($log, 0, 10)]);
        } catch (PDOException $e) {
            session(['admin_flash' => ['error', 'Gagal memproses tiket.']]);
        }

        return redirect($balik);
    }

    public function scanForm()
    {
        return view('admin.scan');
    }

    public function scanApi(Request $request)
    {
        $pdo = $this->pdo();
        $kode = strtoupper(trim((string) $request->input('kode', '')));
        if (str_contains($kode, 'ARV')) {
            if (preg_match('/ARV[A-Z0-9]{4,10}/', $kode, $m)) {
                $kode = $m[0];
            }
        }
        $aksi = (string) $request->input('aksi', 'cek');
        if (!preg_match('/^[A-Z0-9]{5,12}$/', $kode)) {
            return response()->json(['ok' => false, 'pesan' => 'Kode tiket tidak valid.']);
        }

        $q = $pdo->prepare('SELECT p.*, u.nama AS akun_nama FROM pemesanan p LEFT JOIN users u ON u.id = p.user_id WHERE p.kode = ?');
        $q->execute([$kode]);
        $t = $q->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            return response()->json(['ok' => false, 'pesan' => "Tiket $kode tidak ditemukan."]);
        }

        $pesan = '';
        $statusErr = false;
        if ($aksi === 'naik' || $aksi === 'selesai') {
            if ($t['status'] !== 'berhasil') {
                $pesan = 'Tiket belum dibayar / sudah dibatalkan.';
                $statusErr = true;
            } elseif (($t['status_acc'] ?? 'menunggu') !== 'acc') {
                $pesan = ($t['status_acc'] ?? 'menunggu') === 'ditolak'
                    ? 'Tiket ditolak oleh admin.'
                    : 'Tiket belum di-ACC admin. Setujui dulu di halaman admin.';
                $statusErr = true;
            } elseif ($aksi === 'naik') {
                if ($t['status_perjalanan'] === 'belum_naik') {
                    $pdo->prepare("UPDATE pemesanan SET status_perjalanan = 'dalam_perjalanan', diverifikasi_pada = NOW() WHERE id = ?")->execute([$t['id']]);
                    $t['status_perjalanan'] = 'dalam_perjalanan';
                    $t['diverifikasi_pada'] = date('Y-m-d H:i:s');
                    $pesan = 'Berhasil! Penumpang tercatat sudah naik kereta.';
                } else {
                    $pesan = 'Tiket ini sudah dipakai naik kereta sebelumnya.';
                    $statusErr = true;
                }
            } elseif ($aksi === 'selesai') {
                if ($t['status_perjalanan'] !== 'selesai') {
                    $pdo->prepare("UPDATE pemesanan SET status_perjalanan = 'selesai', diverifikasi_pada = COALESCE(diverifikasi_pada, NOW()), selesai_pada = NOW() WHERE id = ?")->execute([$t['id']]);
                    $t['status_perjalanan'] = 'selesai';
                    $t['selesai_pada'] = date('Y-m-d H:i:s');
                    $pesan = 'Perjalanan ditandai selesai.';
                } else {
                    $pesan = 'Perjalanan tiket ini sudah selesai.';
                    $statusErr = true;
                }
            }
        }

        $pnp = json_decode($t['penumpang'] ?? '[]', true);
        if (!is_array($pnp)) {
            $pnp = [];
        }

        return response()->json([
            'ok' => true,
            'pesan' => $pesan,
            'peringatan' => $statusErr,
            'tiket' => [
                'kode'              => $t['kode'],
                'asal'              => $t['asal'],
                'tujuan'            => $t['tujuan'],
                'kelas'             => $t['kelas'],
                'tanggal_berangkat' => $t['tanggal_berangkat'],
                'jumlah_penumpang'  => (int) $t['jumlah_penumpang'],
                'nama_pemesan'      => $t['nama_pemesan'] ?: ($t['akun_nama'] ?? '-'),
                'status'            => $t['status'],
                'status_acc'        => $t['status_acc'] ?? 'menunggu',
                'status_perjalanan' => $t['status_perjalanan'],
                'diverifikasi_pada' => $t['diverifikasi_pada'],
                'selesai_pada'      => $t['selesai_pada'],
                'penumpang'         => $pnp,
            ],
        ]);
    }
}
