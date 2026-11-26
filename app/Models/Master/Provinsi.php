<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Model;

class Provinsi extends Model
{
    protected $table = 'provinsis';
    protected $fillable = ['name'];

    public $timestamps = false;

    public function kabKotas()
    {
        return $this->hasMany(KabKota::class);
    }
}
