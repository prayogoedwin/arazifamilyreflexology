<?php

namespace Tests\Feature;

use App\Models\Pelanggan\Pelanggan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PelangganImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_prefixes_phone_with_zero_and_stores_points(): void
    {
        $user = User::factory()->create();
        $path = $this->makeExcel([
            ['Nama', 'Nomor Kontak', 'Email', 'Point terkumpul', 'Alamat Baru'],
            ['diki', 82611403067, null, 3, 'tegal'],
            ['Aris', null, null, 0, null],
        ]);

        $this->artisan('pelanggan:import', [
            'file' => $path,
            '--user' => $user->id,
        ])->assertSuccessful();

        $pelanggan = Pelanggan::query()->where('name', 'diki')->first();

        $this->assertNotNull($pelanggan);
        $this->assertSame('082611403067', $pelanggan->no_telp);
        $this->assertSame('tegal', $pelanggan->alamat);
        $this->assertSame(3, $pelanggan->totalPoin());
        $this->assertSame(1, Pelanggan::query()->count());

        @unlink($path);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function makeExcel(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'pelanggan').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
