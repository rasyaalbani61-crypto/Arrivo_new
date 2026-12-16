<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\DompetService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class DompetController extends Controller
{
    private function pdo(): PDO
    {
        return DB::connection()->getPdo();
    }

    public function topup(Request $request)
    {
        $pdo = $this->pdo();
        $uid = (int) session('user_id');
        $err = '';

        if ($request->isMethod('post') && $request->input('aksi') === 'buat') {
            $isi = preg_replace('/\D/', '', (string) $request->input('jumlah', ''));
            $nominal = $isi !== '' ? (int) $isi : (int) $request->input('preset', 0);
            try {
                $c = $pdo->prepare("SELECT COUNT(*) FROM topup WHERE user_id = ? AND status = 'menunggu'");
                $c->execute([$uid]);
                if ($nominal < DompetService::TOPUP_MIN || $nominal > DompetService::TOPUP_MAX) {
                    $err = 'Nominal top up ' . DompetService::fmtRp(DompetService::TOPUP_MIN) . ' sampai ' . DompetService::fmtRp(DompetService::TOPUP_MAX) . '.';
                } elseif ((int) $c->fetchColumn() >= 3) {
                    $err = 'Masih ada 3 top up yang belum dibayar. Selesaikan atau batalkan salah satunya dulu.';
                } else {
                    $kode = 'TUP' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
                    $pdo->prepare("INSERT INTO topup (user_id, kode, total, status) VALUES (?, ?, ?, 'menunggu')")->execute([$uid, $kode, $nominal]);
                    return redirect('/topup_bayar?kode=' . urlencode($kode) . '&auto=1');
                }
            } catch (PDOException $e) {
                $err = 'Top up belum bisa dipakai. Pastikan database sudah di-import.';
            }
        }

        $menunggu = [];
        $riwayat = [];
        $tabelAda = true;
        try {
            MidtransService::sinkron($pdo, $uid, 'topup');
            $q = $pdo->prepare('SELECT kode, total, status, metode, dibuat_pada FROM topup WHERE user_id = ? ORDER BY dibuat_pada DESC LIMIT 15');
            $q->execute([$uid]);
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ($r['status'] === 'menunggu') {
                    $menunggu[] = $r;
                } else {
                    $riwayat[] = $r;
                }
            }
        } catch (PDOException $e) {
            $tabelAda = false;
        }

        [$saldo, $poin] = DompetService::dompetAmbil($pdo, $uid);
        $flash = session('flash');
        session()->forget(['flash', 'panel']);
        if ($err) {
            $flash = ['error', $err];
        }

        return view('user.topup', compact('menunggu', 'riwayat', 'tabelAda', 'saldo', 'poin', 'flash'));
    }

    public function topupBayar(Request $request)
    {
        $pdo = $this->pdo();
        $uid = (int) session('user_id');
        $kode = trim((string) ($request->query('kode') ?? $request->input('kode') ?? ''));

        $q = $pdo->prepare('SELECT * FROM topup WHERE kode = ? AND user_id = ?');
        $q->execute([$kode, $uid]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            session(['flash' => ['error', 'Top up tidak ditemukan.']]);
            return redirect('/topup');
        }
        $poinDapat = DompetService::poinHitung('topup', (int) $row['total']);

        if ($request->isMethod('post') && $request->input('aksi') === 'batal' && $row['status'] === 'menunggu') {
            $d = MidtransService::cari($row);
            if ($d && MidtransService::terapkan($pdo, $row, $d, 'topup') === 'berhasil') {
                session(['flash' => ['sukses', "Top up $kode sudah dibayar. Saldomu sudah bertambah."]]);
                return redirect('/topup');
            }
            MidtransService::batalkan(MidtransService::orderId($row));
            $pdo->prepare("UPDATE topup SET status = 'dibatalkan' WHERE id = ? AND status = 'menunggu'")->execute([$row['id']]);
            session(['flash' => ['sukses', "Top up $kode dibatalkan."]]);
            return redirect('/topup');
        }

        if ($row['status'] === 'menunggu' && (!empty($row['snap_token']) || $row['percobaan'] > 0)) {
            $d = MidtransService::cari($row);
            if ($d) {
                $row['status'] = MidtransService::terapkan($pdo, $row, $d, 'topup');
            }
        }
        if ($row['status'] === 'berhasil') {
            return redirect('/topup_sukses?kode=' . urlencode($row['kode']));
        }

        if ($request->isMethod('post') && $request->input('aksi') === 'ganti' && $row['status'] === 'menunggu') {
            if ((int) $row['percobaan'] >= 5) {
                session(['flash' => ['error', 'Sudah terlalu sering ganti metode. Selesaikan pembayaran atau batalkan top up.']]);
                return redirect('/topup_bayar?kode=' . urlencode($row['kode']));
            }
            $lama = MidtransService::orderId($row);
            $pdo->prepare('UPDATE topup SET percobaan = percobaan + 1, snap_token = NULL WHERE id = ? AND percobaan = ?')
                ->execute([$row['id'], $row['percobaan']]);
            MidtransService::batalkan($lama);
            return redirect('/topup_bayar?kode=' . urlencode($row['kode']) . '&auto=1');
        }

        $token = '';
        $errBayar = '';
        if ($row['status'] === 'menunggu') {
            $token = (string) ($row['snap_token'] ?? '');
            if ($token === '') {
                $uq = $pdo->prepare('SELECT nama, email, no_hp FROM users WHERE id = ?');
                $uq->execute([$uid]);
                $usr = $uq->fetch(PDO::FETCH_ASSOC) ?: ['nama' => '', 'email' => '', 'no_hp' => ''];
                $untukMidtrans = $row + [
                    'item_nama' => 'Top Up ArrivoPay',
                    'selesai' => 'topup_selesai',
                    'nama_pemesan' => $usr['nama'],
                    'email' => $usr['email'],
                    'no_hp' => $usr['no_hp'],
                ];
                [$t, $e] = MidtransService::buatToken($untukMidtrans);
                if ($t) {
                    $token = $t;
                    $pdo->prepare('UPDATE topup SET snap_token = ? WHERE id = ?')->execute([$token, $row['id']]);
                } else {
                    $errBayar = $e;
                }
            }
        }

        $flash = session('flash');
        session()->forget(['flash', 'panel']);

        return view('user.topup_bayar', compact('row', 'kode', 'poinDapat', 'token', 'errBayar', 'flash'));
    }

    public function topupSelesai(Request $request)
    {
        $pdo = $this->pdo();
        $kode = trim((string) $request->query('kode', ''));
        $q = $pdo->prepare('SELECT * FROM topup WHERE kode = ? AND user_id = ?');
        $q->execute([$kode, (int) session('user_id')]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return redirect('/topup');
        }

        $trx = trim((string) $request->query('trx', ''));
        $tunggu = $trx !== '' || $request->has('order_id');
        $ts = '';
        for ($coba = 0; $coba < ($tunggu ? 5 : 1); $coba++) {
            if ($coba > 0) {
                sleep(1);
            }
            $d = $trx !== '' ? MidtransService::status($trx) : null;
            if (!MidtransService::milik($d, $row)) {
                $d = MidtransService::cari($row);
            }
            $ts = $d['transaction_status'] ?? '';
            if ($d) {
                $row['status'] = MidtransService::terapkan($pdo, $row, $d, 'topup');
            }
            if ($row['status'] !== 'menunggu' || $ts === 'deny' || $ts === 'failure') {
                break;
            }
        }

        if ($row['status'] === 'berhasil') {
            return redirect('/topup_sukses?kode=' . urlencode($row['kode']));
        }
        if ($row['status'] === 'menunggu') {
            if ($ts === 'deny' || $ts === 'failure') {
                session(['flash' => ['error', 'Pembayaran ditolak. Coba lagi dengan metode lain.']]);
            } else {
                $msg = 'Top up ' . $row['kode'] . ' menunggu pembayaran. Saldo bertambah otomatis setelah pembayaran diterima.';
                if (!config('arrivo.midtrans.production')) {
                    $msg .= ' [debug: ' . MidtransService::debug($row) . ']';
                }
                session(['flash' => ['sukses', $msg]]);
            }
            return redirect('/topup_bayar?kode=' . urlencode($row['kode']));
        }
        session(['flash' => ['error', 'Top up ' . $row['kode'] . ' berstatus ' . $row['status'] . '.']]);
        return redirect('/topup');
    }

    public function topupStatus(Request $request)
    {
        $pdo = $this->pdo();
        $kode = trim((string) $request->query('kode', ''));
        $q = $pdo->prepare('SELECT * FROM topup WHERE kode = ? AND user_id = ?');
        $q->execute([$kode, (int) session('user_id')]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return response()->json(['status' => 'tidak_ada']);
        }
        $status = $row['status'];
        if ($status === 'menunggu') {
            $d = MidtransService::cari($row);
            if ($d) {
                $status = MidtransService::terapkan($pdo, $row, $d, 'topup');
            }
        }
        return response()->json(['status' => $status]);
    }

    public function topupSukses(Request $request)
    {
        $pdo = $this->pdo();
        $uid = (int) session('user_id');
        $kode = trim((string) $request->query('kode', ''));
        $q = $pdo->prepare("SELECT * FROM topup WHERE kode = ? AND user_id = ? AND status = 'berhasil'");
        $q->execute([$kode, $uid]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return redirect('/topup');
        }
        [$saldo, $poin] = DompetService::dompetAmbil($pdo, $uid);
        $poinDapat = DompetService::poinHitung('topup', (int) $row['total']);
        $poinTotal = $poin;
        $metode = !empty($row['metode']) ? strtoupper(str_replace('_', ' ', $row['metode'])) : 'Midtrans';
        $waktu = date('d M Y, H:i', strtotime($row['dibayar_pada'] ?? $row['dibuat_pada']));
        return view('user.topup_sukses', compact('row', 'saldo', 'poin', 'poinDapat', 'poinTotal', 'metode', 'waktu'));
    }

    public function tukarPoin(Request $request)
    {
        $pdo = $this->pdo();
        $uid = (int) session('user_id');
        if ($request->isMethod('post')) {
            if ($request->input('aksi') === 'saldo') {
                $err = DompetService::tukarKeSaldo($pdo, $uid, (int) $request->input('poin', 0));
            } else {
                $err = DompetService::bayarPakaiPoin($pdo, $uid, (int) $request->input('id', 0));
            }
            session(['pesan_tukar' => $err ?: 'Penukaran berhasil.']);
            return redirect('/tukar_poin');
        }

        $pesan = session('pesan_tukar', '');
        session()->forget('pesan_tukar');
        [$saldo, $poin] = DompetService::dompetAmbil($pdo, $uid);
        $q = $pdo->prepare("SELECT id, kode, asal, tujuan, total FROM pemesanan WHERE user_id = ? AND status = 'menunggu' AND tanggal_berangkat >= CURDATE() ORDER BY id DESC");
        $q->execute([$uid]);
        $pesanan = $q->fetchAll(PDO::FETCH_ASSOC);

        return view('user.tukar_poin', compact('pesan', 'saldo', 'poin', 'pesanan'));
    }

    public function riwayat()
    {
        $pdo = $this->pdo();
        $TIER = [
            ['kode' => 'beginner', 'nama' => 'Beginner', 'ikon' => '🌱', 'min' => 0],
            ['kode' => 'silver',   'nama' => 'Silver',   'ikon' => '🥈', 'min' => 20],
            ['kode' => 'gold',     'nama' => 'Gold',     'ikon' => '🥇', 'min' => 50],
        ];
        $login = session()->has('user_id');
        $u = ['nama' => '', 'email' => '', 'no_hp' => ''];
        if ($login) {
            $q = $pdo->prepare('SELECT nama, email, no_hp FROM users WHERE id = ?');
            $q->execute([session('user_id')]);
            $u = $q->fetch(PDO::FETCH_ASSOC);
            if (!$u) {
                return redirect('/logout');
            }
        }
        $nama = $u['nama'];
        [$saldo, $poin] = $login ? DompetService::dompetAmbil($pdo, (int) session('user_id')) : [0, 0];
        $jumlah = 0;
        $riwayat = [];
        $riwayatTopup = [];
        $riwayatPoin = [];

        if ($login) {
            try {
                $c = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE user_id = ? AND status = 'berhasil'");
                $c->execute([session('user_id')]);
                $jumlah = (int) $c->fetchColumn();

                $r = $pdo->prepare('SELECT id, kode, asal, tujuan, kelas, jumlah_penumpang, tanggal_berangkat, total, status FROM pemesanan WHERE user_id = ? ORDER BY dibuat_pada DESC LIMIT 50');
                $r->execute([session('user_id')]);
                $riwayat = $r->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
            }
            try {
                $t = $pdo->prepare('SELECT kode, total, status, dibuat_pada FROM topup WHERE user_id = ? ORDER BY dibuat_pada DESC LIMIT 20');
                $t->execute([session('user_id')]);
                $riwayatTopup = $t->fetchAll(PDO::FETCH_ASSOC);

                $t = $pdo->prepare('SELECT poin, keterangan, dibuat_pada FROM poin_log WHERE user_id = ? ORDER BY id DESC LIMIT 20');
                $t->execute([session('user_id')]);
                $riwayatPoin = $t->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
            }
        }

        $tier = $TIER[0];
        $berikut = null;
        foreach ($TIER as $i => $t) {
            if ($jumlah >= $t['min']) {
                $tier = $t;
                $berikut = $TIER[$i + 1] ?? null;
            }
        }
        $persen = 100;
        $sisa = 0;
        if ($berikut) {
            $rentang = $berikut['min'] - $tier['min'];
            $persen = (int) min(100, floor(($jumlah - $tier['min']) / max(1, $rentang) * 100));
            $sisa = $berikut['min'] - $jumlah;
        }

        return view('user.riwayat', compact('TIER', 'login', 'nama', 'saldo', 'poin', 'jumlah', 'riwayat', 'riwayatTopup', 'riwayatPoin', 'tier', 'berikut', 'persen', 'sisa'));
    }
}
