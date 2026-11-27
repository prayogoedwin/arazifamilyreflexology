<?php

namespace App\Models\Layanan;

use App\Models\Layanan\Layanan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LayananKategori extends Model
{
    use SoftDeletes;
    protected $table = 'layanan_kategoris';
    protected $fillable = [
        'name',
        
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected $casts = [
        'layanan_kategori_id' => 'integer',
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
                
                
            ]
        ];
    }

    //untuk keluaran api
    public function transformed()
    {
        
        return [
            'id' => $this->id,
            'name' => $this->name,            
        ];
    }

    public function layanans()
    {
        return $this->hasMany(Layanan::class, 'layanan_kategori_id');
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
