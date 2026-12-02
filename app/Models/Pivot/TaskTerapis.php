<?php

namespace App\Models\Pivot;

use Illuminate\Database\Eloquent\Model;
use App\Models\Task;
use App\Models\Terapis;

class TaskTerapis extends Model
{
    protected $table = 'task_terapis';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['task_id', 'terapis_id'];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function terapis()
    {
        return $this->belongsTo(Terapis::class);
    }
}
