<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        if ($request->isMethod('post') && $request->has('keluar')) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/');
        }

        $isAdmin = session()->has('admin_id');
        $id = session('id') ?? session('user_id') ?? session('id_user') ?? session('admin_id');
        $email = session('email');
        $nama = session('nama') ?? session('admin_nama');

        if (!$id && !$email && !$nama) {
            return redirect('/login');
        }

        $pdo = DB::connection()->getPdo();
        $user = ['nama' => $nama, 'email' => $email, 'no_hp' => '', 'created_at' => ''];

        try {
            $q = null;
            if ($isAdmin) {
                $q = $pdo->prepare("SELECT nama, email, '' AS no_hp, dibuat_pada AS created_at FROM admin WHERE id = ?");
                $q->execute([session('admin_id')]);
            } elseif ($id) {
                $q = $pdo->prepare('SELECT nama, email, no_hp, created_at FROM users WHERE id = ?');
                $q->execute([$id]);
            } elseif ($email) {
                $q = $pdo->prepare('SELECT nama, email, no_hp, created_at FROM users WHERE email = ?');
                $q->execute([$email]);
            }
            if ($q && ($r = $q->fetch(PDO::FETCH_ASSOC))) {
                $user = $r;
            }
        } catch (PDOException $e) {
        }

        $namaTampil = trim((string) ($user['nama'] ?? '')) !== '' ? $user['nama'] : ($isAdmin ? 'Admin' : 'Pengguna');
        $inisial = mb_strtoupper(mb_substr($namaTampil, 0, 1));
        $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $gabung = '-';
        if (!empty($user['created_at'])) {
            $t = strtotime($user['created_at']);
            $gabung = date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
        }

        return view('user.akun', compact('isAdmin', 'user', 'namaTampil', 'inisial', 'gabung'));
    }
}
