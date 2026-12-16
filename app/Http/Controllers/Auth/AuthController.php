<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AdminOtpService;
use App\Services\SmtpMailerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;

class AuthController extends Controller
{
    private function pdo(): PDO
    {
        return DB::connection()->getPdo();
    }

    public function showLogin(Request $request)
    {
        $pesan = '';
        $tipe = 'error';
        if ($request->query('perlu')) {
            $pesan = 'Silakan masuk dulu untuk melanjutkan.';
        } elseif ($request->query('reset') === 'sukses') {
            $pesan = 'Kata sandi berhasil diperbarui. Silakan masuk.';
            $tipe = 'sukses';
        }
        return view('auth.login', [
            'pesan' => $pesan,
            'tipe'  => $tipe,
            'tab'   => $request->query('tab', 'masuk'),
        ]);
    }

    public function handleLoginOrRegister(Request $request)
    {
        $pdo = $this->pdo();
        $aksi = (string) $request->input('aksi', 'login');
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if ($aksi === 'daftar') {
            $nama = trim((string) $request->input('nama', ''));
            $noHp = trim((string) $request->input('no_hp', ''));
            $pw2 = (string) $request->input('password2', '');
            $err = '';

            if ($nama === '') {
                $err = 'Nama wajib diisi.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $err = 'Format email belum benar.';
            } elseif (!preg_match('/^08\d{8,12}$/', $noHp)) {
                $err = 'No. HP harus diawali 08 (10-14 digit).';
            } elseif (strlen($password) < 6) {
                $err = 'Kata sandi minimal 6 karakter.';
            } elseif ($password !== $pw2) {
                $err = 'Konfirmasi kata sandi tidak sama.';
            } else {
                $cek = $pdo->prepare('SELECT id FROM users WHERE email = ?');
                $cek->execute([$email]);
                if ($cek->fetch() || AdminOtpService::emailAda($pdo, $email)) {
                    $err = 'Email sudah terdaftar. Silakan masuk.';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare('INSERT INTO users (nama, email, no_hp, password) VALUES (?, ?, ?, ?)')
                        ->execute([$nama, $email, $noHp, $hash]);
                    return view('auth.login', [
                        'pesan' => 'Akun berhasil dibuat. Silakan masuk.',
                        'tipe'  => 'sukses',
                        'tab'   => 'masuk',
                    ]);
                }
            }

            return view('auth.login', [
                'pesan' => $err,
                'tipe'  => 'error',
                'tab'   => 'daftar',
            ]);
        }

        // 1) Cek apakah email milik Admin
        $admin = AdminOtpService::cari($pdo, $email);
        if ($admin) {
            $sisa = AdminOtpService::sisaKunci($pdo, (int) $admin['id']);
            if ($sisa > 0) {
                return view('auth.login', ['pesan' => "Terlalu banyak percobaan. Coba lagi dalam $sisa menit.", 'tipe' => 'error', 'tab' => 'masuk']);
            }
            if (password_verify($password, $admin['password'])) {
                [$ok, $err, $dev] = AdminOtpService::kirimOtp($admin);
                if ($ok || $dev !== '') {
                    if (!$ok) {
                        session(['admin_info' => "MODE TES - email gagal ($err). Kode OTP kamu: $dev"]);
                    }
                    return redirect('/admin/otp');
                }
                session()->forget('admin_otp');
                return view('auth.login', ['pesan' => "Gagal mengirim kode OTP: $err", 'tipe' => 'error', 'tab' => 'masuk']);
            }
            AdminOtpService::catatGagal($pdo, (int) $admin['id']);
            return view('auth.login', ['pesan' => 'Email atau kata sandi salah.', 'tipe' => 'error', 'tab' => 'masuk']);
        }

        // 2) Cek pengguna biasa
        $q = $pdo->prepare('SELECT id, nama, password FROM users WHERE email = ?');
        $q->execute([$email]);
        $user = $q->fetch(PDO::FETCH_ASSOC);

        if ($user && (password_verify($password, $user['password']) || (!password_get_info($user['password'])['algo'] && hash_equals($user['password'], $password)))) {
            $request->session()->regenerate();
            session([
                'user_id'   => (int) $user['id'],
                'user_nama' => $user['nama'],
            ]);
            return redirect('/beranda');
        }

        return view('auth.login', [
            'pesan' => 'Email atau kata sandi salah.',
            'tipe'  => 'error',
            'tab'   => 'masuk',
        ]);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function showLupa(Request $request)
    {
        if ($request->query('ulang')) {
            session()->forget('reset_email');
            return redirect('/lupa');
        }
        return view('auth.lupa', [
            'step'  => session()->has('reset_email') ? 2 : 1,
            'pesan' => '',
            'tipe'  => 'error',
        ]);
    }

    public function handleLupa(Request $request)
    {
        $pdo = $this->pdo();
        $pesan = '';
        $tipe = 'error';
        $step = session()->has('reset_email') ? 2 : 1;

        if ($request->has('kirim')) {
            $email = trim((string) $request->input('email', ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $pesan = 'Format email belum benar.';
            } else {
                $q = $pdo->prepare('SELECT id, nama FROM users WHERE email = ?');
                $q->execute([$email]);
                $user = $q->fetch(PDO::FETCH_ASSOC);
                if (!$user) {
                    $pesan = 'Email tidak terdaftar.';
                } else {
                    $otp = (string) random_int(100000, 999999);
                    $hash = password_hash($otp, PASSWORD_DEFAULT);
                    $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
                    $pdo->prepare('INSERT INTO password_resets (email, otp_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))')
                        ->execute([$email, $hash]);

                    $isi = '<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto">'
                         . '<h2 style="color:#0b3d91">Arrivo</h2>'
                         . '<p>Halo ' . htmlspecialchars($user['nama']) . ',</p>'
                         . '<p>Gunakan kode OTP berikut untuk mengatur ulang kata sandi akunmu:</p>'
                         . '<p style="font-size:32px;font-weight:bold;letter-spacing:8px;color:#e8590c">' . $otp . '</p>'
                         . '<p>Kode berlaku <b>5 menit</b>. Jangan bagikan ke siapa pun.</p>'
                         . '<p style="color:#667085;font-size:13px">Kalau bukan kamu yang meminta, abaikan email ini.</p></div>';

                    $err = '';
                    $mailCfg = config('arrivo.email');
                    if (SmtpMailerService::kirim($mailCfg['gmail_user'], $mailCfg['gmail_app_password'], $email, $user['nama'], 'Kode OTP reset kata sandi Arrivo', $isi, $err)) {
                        session(['reset_email' => $email]);
                        $step = 2;
                        $pesan = 'Kode OTP sudah dikirim. Cek kotak masuk atau folder spam.';
                        $tipe = 'sukses';
                    } else {
                        $pesan = 'Email gagal dikirim. Periksa konfigurasi Gmail di file .env.';
                    }
                }
            }
        } elseif ($request->has('verifikasi') && session()->has('reset_email')) {
            $email = session('reset_email');
            $kode = trim((string) $request->input('otp', ''));
            $step = 2;
            $q = $pdo->prepare('SELECT * FROM password_resets WHERE email = ? AND expires_at > NOW()');
            $q->execute([$email]);
            $row = $q->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $pesan = 'Kode OTP kedaluwarsa. Silakan kirim ulang.';
            } elseif ($row['attempts'] >= 5) {
                $pesan = 'Terlalu banyak percobaan. Silakan kirim ulang kode.';
            } elseif (password_verify($kode, $row['otp_hash'])) {
                session(['reset_verified' => $email]);
                session()->forget('reset_email');
                $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
                return redirect('/reset');
            } else {
                $pdo->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
                $pesan = 'Kode OTP salah.';
            }
        }

        return view('auth.lupa', compact('step', 'pesan', 'tipe'));
    }

    public function showReset()
    {
        if (!session()->has('reset_verified')) {
            return redirect('/lupa');
        }
        return view('auth.reset', [
            'email' => session('reset_verified'),
            'pesan' => '',
            'tipe'  => 'error',
        ]);
    }

    public function handleReset(Request $request)
    {
        if (!session()->has('reset_verified')) {
            return redirect('/lupa');
        }
        $email = session('reset_verified');
        $pass1 = (string) $request->input('password', '');
        $pass2 = (string) $request->input('konfirmasi', '');
        $pesan = '';

        if (strlen($pass1) < 6) {
            $pesan = 'Kata sandi minimal 6 karakter.';
        } elseif ($pass1 !== $pass2) {
            $pesan = 'Konfirmasi kata sandi tidak sama.';
        } else {
            $hash = password_hash($pass1, PASSWORD_DEFAULT);
            $this->pdo()->prepare('UPDATE users SET password = ? WHERE email = ?')->execute([$hash, $email]);
            session()->forget('reset_verified');
            return redirect('/login?reset=sukses');
        }

        return view('auth.reset', [
            'email' => $email,
            'pesan' => $pesan,
            'tipe'  => 'error',
        ]);
    }
}
