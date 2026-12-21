<?php

namespace App\Models\Pelanggan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PelangganPoin extends Model
{
    use SoftDeletes;

    protected $table = 'pelanggan_poins';

    protected $fillable = [
        'pelanggan_id',
        'penjualan_id',
        'poin',
        'tanggal_dapat',
        'keterangan',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'poin' => 'integer',
        'tanggal_dapat' => 'datetime',
        'pelanggan_id' => 'integer',
        'penjualan_id' => 'integer',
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
            'table' => 'pelanggan-poins',
            'title' => 'Pelanggan Poin',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'pelanggan_id',
                    'data' => 'pelanggan.name',
                    'display_value' => 'pelanggan.name',
                    'type' => 'select',
                    'validation' => 'nullable|exists:pelanggans,id',
                    'label' => 'Pelanggan',
                    'options' => Pelanggan::all()->pluck('name', 'id')->toArray(),
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'poin',
                    'data' => 'poin',
                    'display_value' => 'poin',
                    'type' => 'integer',
                    'validation' => 'required|integer',
                    'label' => 'Poin',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'tanggal_dapat',
                    'data' => 'tanggal_dapat',
                    'display_value' => 'tanggal_dapat',
                    'type' => 'date',
                    'validation' => 'required|date',
                    'label' => 'Tanggal Dapat',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'keterangan',
                    'data' => 'keterangan',
                    'display_value' => 'keterangan',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Keterangan',
                    'required' => false,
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
            'pelanggan_id' => $this->pelanggan_id,
            'poin' => $this->poin,
            'tanggal_dapat' => $this->tanggal_dapat,

        ];
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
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
