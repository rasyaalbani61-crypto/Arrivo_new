<?php

namespace App\Services;

class PromoDataService
{
    public static function all(): array
    {
        require app_path('Data/promo_data.php');
        return [
            'promo'        => $PROMO ?? [],
            'syarat_umum'  => $SYARAT_UMUM ?? [],
            'artikel'      => $ARTIKEL ?? [],
        ];
    }

    public static function tglIndo(string $ymd): string
    {
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        $t = strtotime($ymd);
        return $t ? date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t) : $ymd;
    }
}
