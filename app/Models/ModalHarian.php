<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModalHarian extends Model
{
    protected $table = 'modal_harians';

    protected $fillable = [
        'cabang_id',
        'tanggal',
        'modal',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'cabang_id' => 'integer',
        'tanggal' => 'date',
        'modal' => 'double',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (ModalHarian $model) {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();
            }
        });

        static::updating(function (ModalHarian $model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }
}
