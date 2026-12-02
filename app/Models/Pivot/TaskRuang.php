<?php

namespace App\Models\Pivot;

use Illuminate\Database\Eloquent\Model;
use App\Models\Task;
use App\Models\Ruang;
class TaskRuang extends Model
{
    protected $table = 'task_ruangs';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['task_id', 'ruang_id'];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function ruang()
    {
        return $this->belongsTo(Ruang::class);
    }
}
