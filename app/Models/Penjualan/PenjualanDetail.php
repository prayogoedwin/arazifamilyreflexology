<?php

namespace App\Models\Penjualan;

use App\Models\Layanan\Layanan;
use App\Models\Pelanggan\PelangganPoin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PenjualanDetail extends Model
{
    use SoftDeletes;
    protected $table = 'penjualan_details';
    protected $fillable = [
        'penjualan_id',
        'layanan_id',
        
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected $casts = [
        'penjualan_id' => 'integer',
        'layanan_id' => 'integer',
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

        static::created(function ($model) {
            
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
            'table' => 'penjualan_details',
            'title' => 'Detail Penjualan',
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
                    'options' => \App\Models\Penjualan\Penjualan::all()->pluck('tanggal', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'layanan_id',
                    'data' => 'layanan.name',
                    'display_value' => 'layanan.name',
                    'type' => 'custom_layanan',
                    'validation' => 'required|exists:layanans,id',
                    'label' => 'Layanan',
                    'options' => \App\Models\Layanan\Layanan::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                
                
                
                
            ]
        ];
    }

    //untuk keluaran api
    public function transformed()
    {
        
        return [
            'id' => $this->id,
            'penjualan_id' => $this->penjualan_id,
            'layanan_id' => $this->layanan_id,
            
        ];
    }

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function getValidationRules(): array
    {
        $structure = $this->structure();

        $rules = [];

        foreach ($structure['columns'] as $column) {
            if (!empty($column['validation'])) {
                $rules[$column['name']] = $column['validation'];
            }
        }

        return $rules;
    }
}
