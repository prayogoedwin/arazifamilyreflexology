<?php

namespace App\Models\Pelanggan;

use App\Models\Master\KabKota;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PelangganPoin extends Model
{
    use SoftDeletes;
    protected $table = 'pelanggan_poins';
    protected $fillable = [
        'user_id',
        'poin',
        'tanggal_dapat',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    protected $casts = [
        'poin' => 'integer',
        'tanggal_dapat' => 'datetime',
        'user_id' => 'integer'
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
                    'name' => 'user_id',
                    'data' => 'user.name',
                    'display_value' => 'user.name',
                    'type' => 'select',
                    'validation' => 'nullable|exists:users,id',
                    'label' => 'User',
                    'options' => User::all()->pluck('name', 'id')->toArray(),
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => false,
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
                
                
                
            ]
        ];
    }

    //untuk keluaran api
    public function transformed()
    {
        
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'poin' => $this->poin,
            'tanggal_dapat' => $this->tanggal_dapat,
            
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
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
