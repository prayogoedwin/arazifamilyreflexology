<?php

namespace App\Models\Penjualan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PenjualanPembayaran extends Model
{
    use SoftDeletes;

    public const METODE = [
        'cash' => 'Cash',
        'transfer' => 'Transfer',
        'qris' => 'QRIS',
        'debit' => 'Debit',
    ];

    protected $table = 'penjualan_pembayarans';

    protected $attributes = [
        'metode' => 'cash',
    ];

    protected $fillable = [
        'penjualan_id',
        'nominal',
        'metode',

        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'penjualan_id' => 'integer',
        'nominal' => 'double',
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
            'table' => 'penjualan_pembayarans',
            'title' => 'Pembayaran Penjualan',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'penjualan_id',
                    'data' => 'penjualan.tanggal',
                    'display_value' => 'penjualan.tanggal',
                    'type' => 'custom_penjualan',
                    'validation' => 'required|exists:penjualans,id',
                    'label' => 'Penjualan',
                    'options' => Penjualan::all()->pluck('tanggal', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'nominal',
                    'data' => 'nominal',
                    'display_value' => 'nominal',
                    'type' => 'number',
                    'validation' => 'required|numeric',
                    'label' => 'Nominal',
                    'required' => true,
                    'inTable' => true,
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
            'penjualan_id' => $this->penjualan_id,
            'nominal' => $this->nominal,
            'metode' => $this->metode,

        ];
    }

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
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
