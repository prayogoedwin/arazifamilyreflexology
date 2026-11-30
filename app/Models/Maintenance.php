<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Maintenance extends Model
{
    protected $table = 'maintenances';
    protected $fillable = [
        'perkiraan_selesai',
        'status'
    ];


    public function structure()
    {
        return [
            'parent' => null,
            'table' => 'maintenances',
            'title' => 'Maintenance',
            'table_has_actions' => false,
            'table_has_timestamps' => false,

            'columns' => [
                [
                    'name' => 'status',
                    'data' => 'status',
                    'display_value' => 'status',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Status',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                
                [
                    'name' => 'perkiraan_selesai',
                    'data' => 'perkiraan_selesai',
                    'display_value' => 'perkiraan_selesai',
                    'type' => 'date',
                    'validation' => 'nullable|date',
                    'label' => 'Perkiraan Selesai',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
            ]
        ];
    }
}
