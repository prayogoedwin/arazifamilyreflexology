<?php

namespace App\Models\Pelanggan;

use App\Models\Master\KabKota;
use App\Models\Penjualan\Penjualan;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pelanggan extends Model
{
    use SoftDeletes;

    protected $table = 'pelanggans';

    protected $fillable = [
        'user_id',
        'name',
        'no_telp',
        'email',
        'alamat',
        'is_member',
        'kab_kota_id',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'is_member' => 'boolean',
        'kab_kota_id' => 'integer',
        'user_id' => 'integer',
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
            'table' => 'pelanggans',
            'title' => 'Pelanggan',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'user_id',
                    'data' => 'user.name',
                    'display_value' => 'user.name',
                    'type' => 'select',
                    'validation' => 'nullable|exists:users,id',
                    'label' => 'User',
                    'options' => User::all()->pluck('name', 'id')->toArray(),
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => false,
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
                    'name' => 'no_telp',
                    'data' => 'no_telp',
                    'display_value' => 'no_telp',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'No Telp',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'email',
                    'data' => 'email',
                    'display_value' => 'email',
                    'type' => 'string',
                    'validation' => 'nullable|string|email|max:255',
                    'label' => 'Email',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'alamat',
                    'data' => 'alamat',
                    'display_value' => 'alamat',
                    'type' => 'textarea',
                    'validation' => 'nullable|string|max:2000',
                    'label' => 'Alamat',
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'is_member',
                    'data' => 'is_member',
                    'display_value' => 'is_member',
                    'type' => 'checkbox',
                    'validation' => 'nullable|boolean',
                    'label' => 'Is Member',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'kab_kota_id',
                    'data' => 'kab_kota.name',
                    'display_value' => 'kabKota.name',
                    'type' => 'integer',
                    'validation' => 'nullable|integer|exists:kab_kotas,id',
                    'label' => 'Kota',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],

            ],
        ];
    }

    // untuk keluaran api
    public function transformed()
    {

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'is_member' => $this->is_member,
            'kab_kota_id' => $this->kab_kota_id,
            'email' => $this->email,
            'alamat' => $this->alamat,
            'no_telp' => $this->no_telp,

        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kabKota()
    {
        return $this->belongsTo(KabKota::class, 'kab_kota_id');
    }

    public function orders()
    {
        return $this->hasMany(Penjualan::class, 'pelanggan_id');
    }

    /**
     * @return array<int, string>
     */
    public static function optionsForSelect(): array
    {
        return static::query()
            ->orderBy('name')
            ->get(['id', 'name', 'no_telp'])
            ->mapWithKeys(function (self $pelanggan) {
                $label = $pelanggan->name;
                if (filled($pelanggan->no_telp)) {
                    $label .= ' - '.$pelanggan->no_telp;
                }

                return [$pelanggan->id => $label];
            })
            ->all();
    }

    public function pelangganPoin()
    {
        return $this->hasMany(PelangganPoin::class, 'pelanggan_id');
    }

    public function totalPoin()
    {
        // hitung poin: poin masuk - poin keluar (total poin pelanggan)
        return $this->pelangganPoin()->sum('poin');
    }

    public function getValidationRules(): array
    {
        $structure = $this->structure();

        $rules = [];

        foreach ($structure['columns'] as $column) {
            if (! empty($column['validation'])) {
                $rules[$column['name']] = $column['validation'];
            }
        }

        return $rules;
    }
}
