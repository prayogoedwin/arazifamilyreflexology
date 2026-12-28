<?php

namespace App\Models\Penjualan;

use App\Models\Cabang;
use App\Models\Diskon;
use App\Models\Layanan\Layanan;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penjualan extends Model
{
    use SoftDeletes;

    protected $table = 'penjualans';

    protected $fillable = [
        'cabang_id',
        'no_invoice',
        'pelanggan_id',
        'diskon_id',
        'diskon_nama',
        'diskon_tipe',
        'diskon_nilai',
        'diskon_nominal',
        'poin_digunakan',
        'nilai_poin',
        'poin_nominal',
        'status',
        'start_at',
        'end_at',
        'keterangan',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $attributes = [
        'poin_digunakan' => 0,
        'poin_nominal' => 0,
    ];

    protected $casts = [
        'cabang_id' => 'integer',
        'pelanggan_id' => 'integer',
        'diskon_id' => 'integer',
        'diskon_nilai' => 'float',
        'diskon_nominal' => 'float',
        'poin_digunakan' => 'integer',
        'nilai_poin' => 'float',
        'poin_nominal' => 'float',

        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'deleted_by' => 'integer',
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();
            }
            // format no_invoice = P[tahun][bulan]#[id]
            $no_invoice = 'temp';
            $model->no_invoice = $no_invoice;
        });

        static::created(function ($model) {
            // format no_invoice = P[tahun][bulan]#[id]
            $no_invoice = 'P'.now()->format('Ym').'#'.$model->id;
            $model->no_invoice = $no_invoice;
            $model->save();
        });

        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });

        static::deleting(function ($model) {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
        });
    }

    public function structure()
    {
        return [
            'parent' => null,
            'table' => 'penjualans',
            'title' => 'Order',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'cabang_id',
                    'data' => 'cabang.name',
                    'display_value' => 'cabang.name',
                    'type' => 'select',
                    'validation' => 'nullable|exists:cabangs,id',
                    'label' => 'Cabang',
                    'options' => Cabang::all()->pluck('name', 'id')->toArray(),
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'no_invoice',
                    'data' => 'no_invoice',
                    'display_value' => 'no_invoice',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255', // di auto generate
                    'label' => 'No Invoice',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'pelanggan_id',
                    'data' => 'pelanggan.name',
                    'display_value' => 'pelanggan.name',
                    'type' => 'custom_pelanggan',
                    'validation' => 'nullable|exists:pelanggans,id',
                    'label' => 'Pelanggan',
                    'options' => Pelanggan::optionsForSelect(),
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'status',
                    'data' => 'status',
                    'display_value' => 'status',
                    'type' => 'enum',
                    'validation' => 'nullable|in:booking,in_progress,completed,cancelled',
                    'label' => 'Status',
                    'options' => ['booking', 'in_progress', 'completed', 'cancelled'],
                    'default' => 'in_progress',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'status_pembayaran',
                    'data' => 'status_pembayaran',
                    'display_value' => 'status_pembayaran',
                    'type' => 'enum',
                    'validation' => 'nullable|in:pending,lunas,dp',
                    'label' => 'Status Pembayaran',
                    'options' => ['pending', 'lunas', 'dp'],
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => false,
                ],
                [
                    'name' => 'start_at',
                    'data' => 'start_at',
                    'display_value' => 'start_at',
                    'type' => 'time',
                    'validation' => 'nullable|date',
                    'label' => 'Mulai Pada',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'end_at',
                    'data' => 'end_at',
                    'display_value' => 'end_at',
                    'type' => 'time',
                    'validation' => 'nullable|date',
                    'label' => 'Selesai Pada',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'keterangan',
                    'data' => 'keterangan',
                    'display_value' => 'keterangan',
                    'type' => 'textarea',
                    'validation' => 'nullable|string',
                    'label' => 'Keterangan',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],

            ],
        ];
    }

    // untuk keluaran api
    public function transformed()
    {

        return [
            'id' => $this->id,
            'no_invoice' => $this->no_invoice,
            'pelanggan_id' => $this->pelanggan_id,
            'status' => $this->status,
            'start_at' => $this->start_at,
            'end_at' => $this->end_at,

            'keterangan' => $this->keterangan,

        ];
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function details()
    {
        return $this->hasMany(PenjualanDetail::class, 'penjualan_id');
    }

    public function layanans()
    {
        return $this->belongsToMany(Layanan::class, 'penjualan_details', 'penjualan_id', 'layanan_id');
    }

    public function penjualanPembayarans()
    {
        return $this->hasMany(PenjualanPembayaran::class, 'penjualan_id');
    }

    public function diskon()
    {
        return $this->belongsTo(Diskon::class, 'diskon_id');
    }

    public function subtotalHarga(): float
    {
        return (float) $this->details->sum(function ($detail) {
            return $detail->layanan ? $detail->layanan->harga : 0;
        });
    }

    public function totalHarga()
    {
        return max($this->subtotalHarga() - (float) ($this->diskon_nominal ?? 0), 0);
    }

    public function labelDiskon(): string
    {
        if (! $this->diskon_nama) {
            return 'Tanpa diskon';
        }

        if ($this->diskon_tipe === 'persen') {
            $nilai = rtrim(rtrim(number_format((float) $this->diskon_nilai, 2, ',', '.'), '0'), ',');

            return $this->diskon_nama.' ('.$nilai.'%)';
        }

        return $this->diskon_nama.' (Rp '.number_format((float) $this->diskon_nilai, 0, ',', '.').')';
    }

    public function totalPoin(): int
    {
        // jika statusnya belum selesai, poin belum didapat
        if ($this->status !== 'completed') {
            return 0;
        }

        return $this->details->sum(function ($detail) {
            return $detail->layanan ? $detail->layanan->poin : 0;
        });
    }

    public function totalPembayaran()
    {
        return $this->penjualanPembayarans->sum('nominal');
    }

    public function statusPembayaran() : string
    {
        $totalHarga = $this->totalHarga();
        $totalPembayaran = $this->penjualanPembayarans->sum('nominal');

        if ($totalPembayaran >= $totalHarga) {
            return 'Lunas';
        } elseif ($totalPembayaran > 0) {
            return 'Kurang';
        } else {
            return 'Belum Dibayar';
        }
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'booking' => 'Booking',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            default => $this->status ?: '-',
        };
    }

    public function sudahLunas(): bool
    {
        return $this->statusPembayaran() === 'Lunas';
    }

    public function labelLunas(): string
    {
        return $this->sudahLunas() ? 'Lunas' : 'Belum Lunas';
    }

    public function scopePembayaranLunas(Builder $query): Builder
    {
        return $query->whereRaw($this->paidAmountSql().' >= '.$this->billAmountSql());
    }

    public function scopePembayaranBelumLunas(Builder $query): Builder
    {
        return $query->whereRaw($this->paidAmountSql().' < '.$this->billAmountSql());
    }

    private function paidAmountSql(): string
    {
        return '(select coalesce(sum(penjualan_pembayarans.nominal), 0) from penjualan_pembayarans where penjualan_pembayarans.penjualan_id = penjualans.id and penjualan_pembayarans.deleted_at is null)';
    }

    private function billAmountSql(): string
    {
        return '((select coalesce(sum(layanans.harga), 0) from penjualan_details inner join layanans on layanans.id = penjualan_details.layanan_id and layanans.deleted_at is null where penjualan_details.penjualan_id = penjualans.id and penjualan_details.deleted_at is null) - coalesce(penjualans.diskon_nominal, 0))';
    }

    public function totalKekurangan()
    {
        $totalHarga = $this->totalHarga();
        $totalPembayaran = $this->totalPembayaran();

        return max($totalHarga - $totalPembayaran, 0);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'penjualan_id');
    }

    public function getValidationRules(): array
    {
        $structure = $this->structure();

        $rules = [];

        foreach ($structure['columns'] as $column) {
            if (! empty($column['validation'])) {
                $rules[$column['name']] = $column['validation'];
            }
        }

        return $rules;
    }
}
