<?php

namespace App\Models\Layanan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Layanan extends Model
{
    use SoftDeletes;
    protected $table = 'layanans';
    protected $fillable = [
        'name',
        'tipe',
        'layanan_kategori_id',
        'harga',
        'poin',
        'keterangan',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected $casts = [
        'layanan_kategori_id' => 'integer',
        'harga' => 'integer',
        'poin' => 'integer',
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
            'table' => 'layanans',
            'title' => 'Layanan',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'layanan_kategori_id',
                    'data' => 'layanan_kategori.name',
                    'display_value' => 'layananKategori.name',
                    'type' => 'select',
                    'validation' => 'required|exists:layanan_kategoris,id',
                    'label' => 'Kategori Layanan',
                    'options' => \App\Models\Layanan\LayananKategori::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'tipe',
                    'data' => 'tipe',
                    'display_value' => 'tipe',
                    'type' => 'enum',
                    'validation' => 'nullable|in:jasa,produk',
                    'label' => 'Tipe',
                    'options' => ['jasa', 'produk'],
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => false,
                ],
                [
                    'name' => 'name',
                    'data' => 'name',
                    'display_value' => 'name',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Nama',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'harga',
                    'data' => 'harga',
                    'display_value' => 'harga',
                    'type' => 'integer',
                    'validation' => 'required|integer|min:0',
                    'label' => 'Harga',
                    'required' => true,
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
                    'validation' => 'nullable|integer|min:0',
                    'label' => 'Poin',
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
                    'type' => 'text',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Keterangan',
                    'required' => false,
                    'inTable' => false,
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
            'name' => $this->name,
            'tipe' => $this->tipe,
            'layanan_kategori_id' => $this->layanan_kategori_id,
            'harga' => $this->harga,
            'poin' => $this->poin,
            'keterangan' => $this->keterangan,
            
        ];
    }

    public function layananKategori()
    {
        return $this->belongsTo(LayananKategori::class, 'layanan_kategori_id');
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
