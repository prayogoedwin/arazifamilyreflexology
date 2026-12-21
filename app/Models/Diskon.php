<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Diskon extends Model
{
    use SoftDeletes;

    public const TIPE_PERSEN = 'persen';

    public const TIPE_NOMINAL = 'nominal';

    protected $table = 'diskons';

    protected $fillable = [
        'name',
        'tipe',
        'nilai',
        'is_active',
    ];

    protected $casts = [
        'nilai' => 'float',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Diskon $model): void {
            if (auth()->check()) {
                $model->created_by = auth()->id();
                $model->updated_by = auth()->id();
            }
        });

        static::updating(function (Diskon $model): void {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });

        static::deleting(function (Diskon $model): void {
            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->save();
            }
        });
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function labelNilai(): string
    {
        if ($this->tipe === self::TIPE_PERSEN) {
            return rtrim(rtrim(number_format((float) $this->nilai, 2, ',', '.'), '0'), ',').'%';
        }

        return 'Rp '.number_format((float) $this->nilai, 0, ',', '.');
    }

    public function hitungPotongan(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0;
        }

        $potongan = $this->tipe === self::TIPE_PERSEN
            ? round($subtotal * ((float) $this->nilai / 100))
            : (float) $this->nilai;

        return min(max($potongan, 0), $subtotal);
    }
}
