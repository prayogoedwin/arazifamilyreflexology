<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cabang extends Model
{
    use SoftDeletes;
    protected $table = 'cabangs';
    protected $fillable = [
        'name',
        'no_telp',
        'kota',
        'alamat',
        'latitude',
        'longitude',
        'link_google_maps',
        'kode_cabang',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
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
            'table' => 'cabangs',
            'title' => 'Cabang',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'name',
                    'data' => 'name',
                    'display_value' => 'name',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Name',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'no_telp',
                    'data' => 'no_telp',
                    'display_value' => 'no_telp',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'No Telp',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'kota',
                    'data' => 'kota',
                    'display_value' => 'kota',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Kota',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'alamat',
                    'data' => 'alamat',
                    'display_value' => 'alamat',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Alamat',
                    'required' => true,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'latitude',
                    'data' => 'latitude',
                    'display_value' => 'latitude',
                    'type' => 'float',
                    'validation' => 'required|numeric',
                    'label' => 'Latitude',
                    'required' => true,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'longitude',
                    'data' => 'longitude',
                    'display_value' => 'longitude',
                    'type' => 'float',
                    'validation' => 'required|numeric',
                    'label' => 'Longitude',
                    'required' => true,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'link_google_maps',
                    'data' => 'link_google_maps',
                    'display_value' => 'link_google_maps',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Link Google Maps',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'kode_cabang',
                    'data' => 'kode_cabang',
                    'display_value' => 'kode_cabang',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Kode Cabang',
                    'required' => true,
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
            'kota' => $this->kota,
            'no_telp' => $this->no_telp,
            'alamat' => $this->alamat,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'link_google_maps' => $this->link_google_maps,
            'kode_cabang' => $this->kode_cabang,
        ];
    }

    public function ruangs()
    {
        return $this->hasMany(Ruang::class);
    }

    public function terapis()
    {
        return $this->hasMany(Terapis::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_cabangs', 'cabang_id', 'user_id');
    }

    public function kasirs()
    {
        return $this->belongsToMany(User::class, 'user_cabangs', 'cabang_id', 'user_id');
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
