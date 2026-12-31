<?php

namespace App\Models;

use App\Models\Pivot\TaskRuang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ruang extends Model
{
    use SoftDeletes;
    protected $table = 'ruangs';
    protected $fillable = [
        'cabang_id',
        'name',
        'kelas',
        'keterangan',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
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
            'table' => 'ruangs',
            'title' => 'Ruang',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'cabang_id',
                    'data' => 'cabang.name',
                    'display_value' => 'cabang.name',
                    'type' => 'select',
                    'validation' => 'required|exists:cabangs,id',
                    'label' => 'Cabang',
                    'options' => Cabang::all()->pluck('name', 'id')->toArray(),
                    'required' => true,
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
                    'name' => 'kelas',
                    'data' => 'kelas',
                    'display_value' => 'kelas',
                    'type' => 'text',
                    'validation' => 'required|string|max:255',
                    'label' => 'Kelas',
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
                
            ]
        ];
    }

    //untuk keluaran api
    public function transformed()
    {
        
        return [
            'id' => $this->id,
            'cabang_id' => $this->cabang_id,
            'name' => $this->name,
            'kelas' => $this->kelas,
            'keterangan' => $this->keterangan,
        ];
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }

    public function tasks()
    {
        return $this->belongsToMany(Task::class, 'task_ruangs', 'ruang_id', 'task_id')
            ->withPivot(['id', 'start_at', 'end_at']);
    }

    public function taskRuangs()
    {
        return $this->hasMany(TaskRuang::class, 'ruang_id');
    }

    public function status()
    {
        //jika ada task_ruangs yang start_at dan end_at mencakup waktu sekarang, maka statusnya 'busy'
        $inProgressTask = $this->currentTask();
        if ($inProgressTask) {
            return 'busy';
        }
        return 'available';
    }

    public function currentTask()
    {
        $currentTime = now();

        return $this->tasks()
            ->whereRaw('COALESCE(task_ruangs.start_at, tasks.start_at) <= ?', [$currentTime])
            ->whereRaw('COALESCE(task_ruangs.end_at, tasks.end_at) >= ?', [$currentTime])
            ->first();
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
