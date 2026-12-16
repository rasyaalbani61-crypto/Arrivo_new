<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\DompetService;
use App\Services\PromoDataService;
use App\Services\SmtpMailerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;

class BerandaController extends Controller
{
    public function index()
    {
        if (session()->has('admin_id')) {
            return redirect('/admin');
        }
        return $this->renderBeranda();
    }

    public function beranda()
    {
        if (session()->has('admin_id')) {
            return redirect('/admin');
        }
        if (session()->has('user_id') && session()->has('draft')) {
            return redirect('/kereta');
        }
        return $this->renderBeranda();
    }

    private function renderBeranda()
    {
        $pdo = DB::connection()->getPdo();
        $login = session()->has('user_id');
        $nama = '';
        $saldo = 0;
        $poin = 0;

        if ($login) {
            $uid = (int) session('user_id');
            $q = $pdo->prepare('SELECT nama FROM users WHERE id = ?');
            $q->execute([$uid]);
            $u = $q->fetch(PDO::FETCH_ASSOC);
            if (!$u) {
                session()->forget(['user_id', 'user_nama']);
                $login = false;
            } else {
                $nama = $u['nama'];
                [$saldo, $poin] = DompetService::dompetAmbil($pdo, $uid);
            }
        }

        $jam = (int) date('G');
        $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));

        $sapaKecil = $salam;
        $sapaBesar = $login
            ? 'Mau ke mana hari ini, ' . (explode(' ', trim($nama))[0] ?: 'Pengguna') . '?'
            : 'Jelajahi Indonesia dengan Kereta';

        $TIER = [
            ['kode' => 'beginner', 'nama' => 'Beginner', 'ikon' => '🌱', 'min' => 0],
            ['kode' => 'silver',   'nama' => 'Silver',   'ikon' => '🥈', 'min' => 20],
            ['kode' => 'gold',     'nama' => 'Gold',     'ikon' => '🥇', 'min' => 50],
        ];
        $tier = $TIER[0];
        if ($login) {
            try {
                $c = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE user_id = ? AND status = 'berhasil'");
                $c->execute([(int) session('user_id')]);
                $jumlah = (int) $c->fetchColumn();
                foreach ($TIER as $t) {
                    if ($jumlah >= $t['min']) {
                        $tier = $t;
                    }
                }
            } catch (\PDOException $e) {
            }
        }

        $dataPromo = PromoDataService::all();
        $PROMO = $dataPromo['promo'];
        $ARTIKEL = $dataPromo['artikel'];

        return view('user.beranda', compact('login', 'nama', 'saldo', 'poin', 'salam', 'sapaKecil', 'sapaBesar', 'tier', 'PROMO', 'ARTIKEL'));
    }

    public function hubungi(Request $request)
    {
        $pdo = DB::connection()->getPdo();
        $login = session()->has('user_id');
        $nama = (string) (session('user_nama') ?? session('admin_nama') ?? '');
        $email = '';

        if ($login) {
            $q = $pdo->prepare('SELECT nama, email FROM users WHERE id = ?');
            $q->execute([(int) session('user_id')]);
            if ($u = $q->fetch(PDO::FETCH_ASSOC)) {
                $nama = $u['nama'];
                $email = $u['email'];
            }
        } elseif (session()->has('admin_id')) {
            $q = $pdo->prepare('SELECT nama, email FROM admin WHERE id = ?');
            $q->execute([(int) session('admin_id')]);
            if ($a = $q->fetch(PDO::FETCH_ASSOC)) {
                $nama = $a['nama'];
                $email = $a['email'];
            }
        }

        $flash = null;
        $old = ['nama' => $nama, 'email' => $email, 'subjek' => 'Laporan / Bantuan Arrivo', 'pesan' => ''];

        if ($request->isMethod('post')) {
            $old['nama'] = trim((string) $request->input('nama', ''));
            $old['email'] = trim((string) $request->input('email', ''));
            $old['subjek'] = trim((string) $request->input('subjek', 'Laporan / Bantuan Arrivo'));
            $old['pesan'] = trim((string) $request->input('pesan', ''));

            if ($old['nama'] === '') {
                $flash = ['error', 'Nama wajib diisi.'];
            } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $flash = ['error', 'Format email pengirim belum benar.'];
            } elseif ($old['pesan'] === '') {
                $flash = ['error', 'Pesan laporan tidak boleh kosong.'];
            } else {
                $mailCfg = config('arrivo.email');
                $isi = '<div style="font-family:Arial,sans-serif;max-width:540px;margin:auto">'
                     . '<h2 style="color:#0b3d91">Laporan / Bantuan Pengguna Arrivo</h2>'
                     . '<p><b>Nama:</b> ' . htmlspecialchars($old['nama']) . '</p>'
                     . '<p><b>Email Pengirim:</b> ' . htmlspecialchars($old['email']) . '</p>'
                     . '<p><b>Subjek:</b> ' . htmlspecialchars($old['subjek']) . '</p>'
                     . '<hr style="border:0;border-top:1px solid #e5e7eb;margin:16px 0">'
                     . '<p style="white-space:pre-line">' . htmlspecialchars($old['pesan']) . '</p>'
                     . '</div>';

                $err = '';
                $ok = SmtpMailerService::kirim(
                    $mailCfg['gmail_user'],
                    $mailCfg['gmail_app_password'],
                    'arrivo.789@gmail.com',
                    'Admin Arrivo',
                    '[Arrivo] ' . $old['subjek'],
                    $isi,
                    $err
                );

                if ($ok) {
                    $flash = ['sukses', 'Pesan berhasil dikirim ke arrivo.789@gmail.com! Terima kasih atas laporannya.'];
                    $old['pesan'] = '';
                } else {
                    $flash = ['error', 'Pesan belum bisa dikirim lewat server: ' . $err];
                }
            }
        }

        return view('user.hubungi', compact('login', 'nama', 'flash', 'old'));
    }
}
