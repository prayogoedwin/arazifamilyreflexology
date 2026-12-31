<?php

namespace App\Models\Pivot;

use Illuminate\Database\Eloquent\Model;
use App\Models\Task;
use App\Models\Ruang;
class TaskRuang extends Model
{
    protected $table = 'task_ruangs';

    public $timestamps = false;

    protected $fillable = ['task_id', 'ruang_id', 'start_at', 'end_at'];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function ruang()
    {
        return $this->belongsTo(Ruang::class);
    }
}
