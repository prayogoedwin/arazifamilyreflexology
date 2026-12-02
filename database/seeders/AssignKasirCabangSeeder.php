<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AssignKasirCabangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminTokoA = \App\Models\User::where('email', 'kasircabanga@example.com')->first();
        $cabangA = \App\Models\Cabang::find(1);
        if ($adminTokoA && $cabangA) {
            $adminTokoA->cabangs()->sync([$cabangA->id]);
        }

        $adminTokoB = \App\Models\User::where('email', 'kasircabangb@example.com')->first();
        $cabangB = \App\Models\Cabang::find(2);
        if ($adminTokoB && $cabangB) {
            $adminTokoB->cabangs()->sync([$cabangB->id]);
        }

        $adminTokoC = \App\Models\User::where('email', 'kasircabangc@example.com')->first();
        $cabangC = \App\Models\Cabang::find(3);
        if ($adminTokoC && $cabangC) {
            $adminTokoC->cabangs()->sync([$cabangC->id]);
        }
    }
}
