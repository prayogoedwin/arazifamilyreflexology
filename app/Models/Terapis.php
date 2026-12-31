<?php

namespace App\Models;

use App\Models\Pivot\TaskTerapis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Terapis extends Model
{
    use SoftDeletes;
    protected $table = 'terapis';
    protected $fillable = [
        'user_id',
        'cabang_id',
        'name',
        'nik',
        'alamat',
        'kode_terapis',
        'status',
        'keterangan',
        'foto_url',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'cabang_id' => 'integer',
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

            // auto generate kode_terapis if not set
            // format: TRP-Cabang#id
            if (empty($model->kode_terapis)) {
                $model->kode_terapis = 'TRP' . '-' . $model->cabang_id . '#' . $model->id;
                $model->saveQuietly(); // biar tidak trigger event lagi (infinite loop)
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
            'table' => 'terapis',
            'title' => 'Terapis',
            'table_has_actions' => true,
            'table_has_timestamps' => true,
            'index_has_filter' => true,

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
                    'name' => 'cabang_id',
                    'data' => 'cabang.name',
                    'display_value' => 'cabang.name',
                    'type' => 'select',
                    'has_filter' => true,
                    'validation' => 'nullable|exists:cabangs,id',
                    'label' => 'Cabang',
                    'options' => Cabang::all()->pluck('name', 'id')->toArray(),
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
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
                    'name' => 'nik',
                    'data' => 'nik',
                    'display_value' => 'nik',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'NIK',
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
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'kode_terapis',
                    'data' => 'kode_terapis',
                    'display_value' => 'kode_terapis',
                    'type' => 'string',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Kode Terapis',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'status',
                    'data' => 'status',
                    'display_value' => 'status',
                    'type' => 'enum',
                    'validation' => 'required|string|max:255',
                    'label' => 'Status',
                    'options' => ['Ready', 'Not Ready', 'Prepare'],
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
                    'type' => 'text',
                    'validation' => 'nullable|string|max:255',
                    'label' => 'Keterangan',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'foto_url',
                    'data' => 'foto_url',
                    'display_value' => 'foto_url',
                    'type' => 'image',
                    'validation' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg',
                    'label' => 'Foto',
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
            'user_id' => $this->user_id,
            'cabang_id' => $this->cabang_id,
            'name' => $this->name,
            'nik' => $this->nik,
            'alamat' => $this->alamat,
            'kode_terapis' => $this->kode_terapis,
            'status' => $this->status,
            'keterangan' => $this->keterangan,
            'foto_url' => $this->foto_url,
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }

    public function tasks()
    {
        return $this->belongsToMany(Task::class, 'task_terapis', 'terapis_id', 'task_id')
            ->withPivot(['id', 'start_at', 'end_at']);
    }

    public function taskTerapis()
    {
        return $this->hasMany(TaskTerapis::class, 'terapis_id');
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
