<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Setting extends Model
{
    protected $table = 'settings';
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    protected $casts = [
        'cabang_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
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
            'table' => 'settings',
            'title' => 'Setting',
            'table_has_actions' => true,
            'table_has_timestamps' => true,

            'columns' => [
                [
                    'name' => 'key',
                    'data' => 'key',
                    'display_value' => 'key',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Key',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'value',
                    'data' => 'value',
                    'display_value' => 'value',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Value',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'type',
                    'data' => 'type',
                    'display_value' => 'type',
                    'type' => 'enum',
                    'validation' => 'required|string|in:string,text,number,boolean,json',
                    'label' => 'Type',
                    'options' => ['string', 'text', 'number', 'boolean', 'json'],
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'group',
                    'data' => 'group',
                    'display_value' => 'group',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Group',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],

            ]
        ];
    }

    //untuk keluaran api
    public function transformed()
    {

        return [
            'id' => $this->id,
            'key' => $this->key,
            'value' => $this->value,
            'type' => $this->type,
            'group' => $this->group,
        ];
    }



    public function getValidationRules(): array
    {
        $structure = $this->structure();

        $rules = [];

        foreach ($structure['columns'] as $column) {
            if (!empty($column['validation'])) {
                $rules[$column['name']] = $column['validation'];
            }
        }

        return $rules;
    }

    public static function allAsObject(): self
    {
        $model = new self();
        $model->exists = true;

        foreach (self::query()->get() as $row) {
            $model->setAttribute($row->key, self::castValue($row->value, $row->type));
        }

        return $model;
    }

    protected static function castValue(?string $value, string $type)
    {
        return match ($type) {
            'number'  => is_numeric($value) ? (float) $value : null,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json'    => $value ? json_decode($value, true) : null,
            default   => $value,
        };
    }

    /**
     * Helper: ambil satu nilai by key.
     */
    public static function get(string $key, $default = null)
    {
        $row = self::where('key', $key)->first();
        return $row ? self::castValue($row->value, $row->type) : $default;
    }
}
