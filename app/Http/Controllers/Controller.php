<?php

namespace App\Http\Controllers;

abstract class Controller
{
    protected function formatRupiah(float $amount)
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
