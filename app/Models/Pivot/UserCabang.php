<?php

namespace App\Models\Pivot;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Cabang;

class UserCabang extends Model
{
    protected $table = 'user_cabangs';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['user_id', 'cabang_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class);
    }
}
