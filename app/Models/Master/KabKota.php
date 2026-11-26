<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class KabKota extends Model
{
    protected $table = 'kab_kotas';
    protected $fillable = ['provinsi_id', 'name'];

    public $timestamps = false;

    public function provinsi()
    {
        return $this->belongsTo(Provinsi::class);
    }
}
