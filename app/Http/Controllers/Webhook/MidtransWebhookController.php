<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $n = json_decode($request->getContent(), true);
        if (!is_array($n) || empty($n['order_id']) || !isset($n['status_code'], $n['gross_amount'], $n['signature_key'])) {
            return response('Bad request', 400);
        }

        $serverKey = (string) config('arrivo.midtrans.server_key');
        $sig = hash('sha512', $n['order_id'] . $n['status_code'] . $n['gross_amount'] . $serverKey);
        if (!hash_equals($sig, (string) $n['signature_key'])) {
            return response('Invalid signature', 403);
        }

        $kodeAsli = explode('-', $n['order_id'])[0];
        $tabel = strpos($kodeAsli, 'TUP') === 0 ? 'topup' : 'pemesanan';
        $pdo = DB::connection()->getPdo();
        $q = $pdo->prepare("SELECT * FROM $tabel WHERE kode = ?");
        $q->execute([$kodeAsli]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return response('Ignored', 200);
        }

        $d = MidtransService::status((string) ($n['transaction_id'] ?? ''));
        if (!MidtransService::milik($d, $row) || MidtransService::keStatus($d) !== 'berhasil') {
            $d = MidtransService::cari($row);
        }
        if (!$d && MidtransService::keStatus($n) === 'berhasil') {
            $d = $n;
        }
        if ($d) {
            MidtransService::terapkan($pdo, $row, $d, $tabel);
        }

        return response('OK', 200);
    }
}
