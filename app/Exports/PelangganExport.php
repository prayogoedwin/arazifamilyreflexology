<?php

namespace App\Exports;

use App\Models\Pelanggan\Pelanggan;
use App\Support\PelangganPhone;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class PelangganExport extends DefaultValueBinder implements FromCollection, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        return Pelanggan::query()
            ->with('kabKota')
            ->withSum('pelangganPoin as total_poin', 'poin')
            ->orderBy('name')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Nama',
            'No Telp',
            'Email',
            'Alamat',
            'Member',
            'Kota',
            'Poin',
        ];
    }

    /**
     * @param  Pelanggan  $pelanggan
     */
    public function map($pelanggan): array
    {
        return [
            $pelanggan->name,
            PelangganPhone::normalize($pelanggan->no_telp) ?? (string) $pelanggan->no_telp,
            $pelanggan->email,
            $pelanggan->alamat,
            $pelanggan->is_member ? 'Ya' : 'Tidak',
            $pelanggan->kabKota?->name,
            (int) ($pelanggan->total_poin ?? 0),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() === 'B' && $cell->getRow() > 1) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
