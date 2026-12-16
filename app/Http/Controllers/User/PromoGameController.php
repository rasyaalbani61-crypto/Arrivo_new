<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\DompetService;
use App\Services\PromoDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class PromoGameController extends Controller
{
    private function pdo(): PDO
    {
        return DB::connection()->getPdo();
    }

    public function promo(Request $request)
    {
        $pdo = $this->pdo();
        $login = session()->has('user_id');
        $u = ['nama' => '', 'email' => '', 'no_hp' => '', 'created_at' => ''];
        if ($login) {
            $q = $pdo->prepare('SELECT nama, email, no_hp, created_at FROM users WHERE id = ?');
            $q->execute([session('user_id')]);
            $u = $q->fetch(PDO::FETCH_ASSOC);
            if (!$u) {
                return redirect('/logout');
            }
        }
        $nama = $u['nama'];
        $flash = session('flash');
        session()->forget('flash');

        $dataPromo = PromoDataService::all();
        $PROMO = $dataPromo['promo'];
        $SYARAT_UMUM = $dataPromo['syarat_umum'];

        $id = (string) ($request->query('id') ?? $request->input('id') ?? '');
        $detail = ($id !== '' && isset($PROMO[$id])) ? $PROMO[$id] : null;
        if ($id !== '' && !$detail) {
            return redirect('/promo');
        }

        if ($detail && !$login && $request->query('klaim') === '1') {
            session(['setelah_login' => '/promo?id=' . $id]);
            return redirect('/login?perlu=promo');
        }

        if ($detail && $request->isMethod('post') && $request->input('aksi') === 'klaim') {
            if (!$login) {
                session(['setelah_login' => '/promo?id=' . $id]);
                return redirect('/login?perlu=promo');
            }
            $hariIni = date('Y-m-d');
            $statusPromo = $hariIni > $detail['sampai'] ? 'berakhir' : ($hariIni < $detail['mulai'] ? 'segera' : 'aktif');
            if ($statusPromo !== 'aktif') {
                session(['flash' => ['error', 'Promo ini sedang tidak aktif.']]);
            } else {
                try {
                    $ins = $pdo->prepare('INSERT IGNORE INTO klaim_promo (user_id, promo) VALUES (?, ?)');
                    $ins->execute([session('user_id'), $id]);
                    session(['flash' => $ins->rowCount() > 0
                        ? ['sukses', 'Promo berhasil diklaim! Kode promo kamu: ' . $detail['kode']]
                        : ['sukses', 'Promo ini sudah pernah kamu klaim.'],
                    ]);
                } catch (PDOException $e) {
                    session(['flash' => ['error', 'Klaim gagal diproses. Coba lagi nanti.']]);
                }
            }
            return redirect('/promo?id=' . urlencode($id));
        }

        if ($request->isMethod('post') && $request->input('aksi') === 'tukar_poin') {
            if (!$login) {
                session(['setelah_login' => '/promo#tukar-poin']);
                return redirect('/login?perlu=1');
            }
            $poinTukar = (int) $request->input('poin', 0);
            $errTukar = DompetService::tukarKeSaldo($pdo, (int) session('user_id'), $poinTukar);
            if ($errTukar === '') {
                $rp = $poinTukar * DompetService::POIN_NILAI_RP;
                session(['flash' => ['sukses', number_format($poinTukar, 0, ',', '.') . ' poin berhasil ditukar menjadi saldo ArrivoPay ' . DompetService::fmtRp($rp) . '!']]);
            } else {
                session(['flash' => ['error', $errTukar]]);
            }
            return redirect('/promo#tukar-poin');
        }

        $saldo = 0;
        $poin = 0;
        $klaim = [];
        $progresKlaim = 0;
        if ($login) {
            $uid = (int) session('user_id');
            [$saldo, $poin] = DompetService::dompetAmbil($pdo, $uid);
            try {
                $r = $pdo->prepare('SELECT promo, dibuat_pada FROM klaim_promo WHERE user_id = ?');
                $r->execute([$uid]);
                foreach ($r->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $klaim[$row['promo']] = $row['dibuat_pada'];
                }
                if ($detail && isset($klaim[$id])) {
                    $qProg = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE user_id = ? AND status = 'berhasil' AND dibuat_pada >= ?");
                    $qProg->execute([$uid, $klaim[$id]]);
                    $progresKlaim = (int) $qProg->fetchColumn();
                }
            } catch (PDOException $e) {
            }
        }

        $PRICELIST_POIN = [
            ['poin' => 1000,  'saldo' => 10000,  'label' => 'Paket Hemat'],
            ['poin' => 2500,  'saldo' => 25000,  'label' => 'Paket Reguler'],
            ['poin' => 5000,  'saldo' => 50000,  'label' => 'Paket Populer'],
            ['poin' => 10000, 'saldo' => 100000, 'label' => 'Paket Sultan'],
        ];

        return view('user.promo', compact('login', 'u', 'nama', 'saldo', 'poin', 'flash', 'PROMO', 'SYARAT_UMUM', 'id', 'detail', 'klaim', 'progresKlaim', 'PRICELIST_POIN'));
    }

    public function game()
    {
        $pdo = $this->pdo();
        $login = session()->has('user_id');
        $nama = '';
        $poin = 0;
        $hariIni = 0;
        if ($login) {
            $uid = (int) session('user_id');
            $q = $pdo->prepare('SELECT nama FROM users WHERE id = ?');
            $q->execute([$uid]);
            $u = $q->fetch(PDO::FETCH_ASSOC);
            if ($u) {
                $nama = $u['nama'];
                [, $poin] = DompetService::dompetAmbil($pdo, $uid);
                $hariIni = DompetService::poinGameHariIni($pdo, $uid);
            }
        }
        $poinAkun = $poin;
        return view('user.game', compact('login', 'nama', 'poin', 'poinAkun', 'hariIni'));
    }

    public function simpanKoin(Request $request)
    {
        $pdo = $this->pdo();
        $balas = function (array $d) use ($pdo) {
            if (session()->has('user_id')) {
                $uid = (int) session('user_id');
                $d['poin'] = DompetService::dompetAmbil($pdo, $uid)[1];
                $d['hariIni'] = DompetService::poinGameHariIni($pdo, $uid);
            }
            return response()->json($d);
        };

        if (!session()->has('user_id')) {
            return $balas(['ok' => false, 'pesan' => 'Masuk dulu untuk menyimpan poin.']);
        }

        if ($request->input('aksi') === 'mulai') {
            $main = ['id' => bin2hex(random_bytes(8)), 'waktu' => time()];
            session(['main' => $main]);
            return $balas(['ok' => true, 'id' => $main['id']]);
        }

        $main = session('main');
        if (!$main || !hash_equals($main['id'], (string) $request->input('id', ''))) {
            return $balas(['ok' => false, 'pesan' => 'Sesi permainan tidak valid.']);
        }
        session()->forget('main');

        $koin = max(0, (int) $request->input('koin', 0));
        if ($koin > (time() - $main['waktu']) * 3 + 3) {
            return $balas(['ok' => false, 'pesan' => 'Skor tidak wajar, tidak disimpan.']);
        }

        $masuk = DompetService::poinDariGame($pdo, (int) session('user_id'), $main['id'], $koin);
        return $balas([
            'ok'    => true,
            'pesan' => $masuk > 0
                ? "+$masuk poin masuk ke akunmu."
                : 'Tidak ada poin yang masuk (batas harian ' . DompetService::GAME_MAKS_HARIAN . ' poin).',
        ]);
    }
}
