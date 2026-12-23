<?php

namespace App\Services;

use App\Models\Pelanggan\Pelanggan;
use App\Models\Pelanggan\PelangganPoin;
use App\Support\PelangganPhone;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PelangganImporter
{
    /**
     * @return array{created: int, skipped: int, points: int, warnings: list<string>}
     */
    public function import(string $path, int $createdBy): array
    {
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);

        [$headerIndex, $columns] = $this->headerMap($rows);
        $created = 0;
        $skipped = 0;
        $points = 0;
        $warnings = [];
        $seenPhones = [];

        DB::transaction(function () use ($rows, $headerIndex, $columns, $createdBy, &$created, &$skipped, &$points, &$warnings, &$seenPhones): void {
            foreach (array_slice($rows, $headerIndex + 1) as $offset => $row) {
                $line = $headerIndex + $offset + 2;
                $name = trim((string) ($row[$columns['nama']] ?? ''));
                $phone = PelangganPhone::normalize($row[$columns['phone']] ?? null);
                $email = $columns['email'] === null ? '' : trim((string) ($row[$columns['email']] ?? ''));
                $poin = $columns['poin'] === null ? null : ($row[$columns['poin']] ?? null);
                $alamat = $columns['alamat'] === null ? '' : trim((string) ($row[$columns['alamat']] ?? ''));

                if ($name === '' && $phone === null) {
                    continue;
                }

                if ($phone === null) {
                    $skipped++;
                    $warnings[] = "Baris {$line}: nomor HP kosong, dilewati.";

                    continue;
                }

                if ($name === '') {
                    $name = $phone;
                    $warnings[] = "Baris {$line}: nama kosong, memakai nomor HP.";
                }

                if (isset($seenPhones[$phone])) {
                    $warnings[] = "Baris {$line}: nomor HP {$phone} dobel di file, tetap diimpor.";
                }
                $seenPhones[$phone] = true;

                $existing = Pelanggan::query()
                    ->where('no_telp', $phone)
                    ->orWhere('no_telp', ltrim($phone, '0'))
                    ->first();

                if ($existing) {
                    $skipped++;
                    $warnings[] = "Baris {$line}: nomor HP {$phone} sudah ada, dilewati.";

                    continue;
                }

                $pelanggan = Pelanggan::query()->create([
                    'name' => $name,
                    'no_telp' => $phone,
                    'email' => $email !== '' ? $email : null,
                    'alamat' => $alamat !== '' ? $alamat : null,
                    'is_member' => false,
                    'created_by' => $createdBy,
                    'updated_by' => $createdBy,
                ]);

                $poinValue = is_numeric($poin) ? (int) $poin : 0;
                if ($poinValue > 0) {
                    PelangganPoin::query()->create([
                        'pelanggan_id' => $pelanggan->id,
                        'poin' => $poinValue,
                        'tanggal_dapat' => now(),
                        'keterangan' => 'Import data pelanggan',
                        'created_by' => $createdBy,
                        'updated_by' => $createdBy,
                    ]);
                    $points++;
                }

                $created++;
            }
        });

        return [
            'created' => $created,
            'skipped' => $skipped,
            'points' => $points,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  list<list<mixed>>  $rows
     * @return array{0: int, 1: array{nama: int, phone: int, email: int|null, poin: int|null, alamat: int|null}}
     */
    private function headerMap(array $rows): array
    {
        foreach ($rows as $index => $row) {
            $labels = array_map(fn ($value) => strtolower(trim((string) $value)), $row);
            $nama = array_search('nama', $labels, true);
            $phone = array_search('nomor kontak', $labels, true);

            if ($nama === false || $phone === false) {
                continue;
            }

            $email = array_search('email', $labels, true);
            $poin = array_search('point terkumpul', $labels, true);
            $alamat = array_search('alamat baru', $labels, true);

            return [
                $index,
                [
                    'nama' => $nama,
                    'phone' => $phone,
                    'email' => $email === false ? null : $email,
                    'poin' => $poin === false ? null : $poin,
                    'alamat' => $alamat === false ? null : $alamat,
                ],
            ];
        }

        throw new \RuntimeException('Header Nama dan Nomor Kontak tidak ditemukan.');
    }
}
