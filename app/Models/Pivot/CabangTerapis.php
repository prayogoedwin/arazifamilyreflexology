<?php

namespace App\Models\Pivot;

use Illuminate\Database\Eloquent\Model;
use App\Models\Cabang;
use App\Models\Terapis;

class CabangTerapis extends Model
{
    protected $table = 'cabang_terapis';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['cabang_id', 'terapis_id'];

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }

    public function terapis()
    {
        return $this->belongsTo(Terapis::class);
    }
}
