<?php

namespace App\Models;

use App\Models\Penjualan\Penjualan;
use App\Models\Pivot\TaskRuang;
use App\Models\Pivot\TaskTerapis;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $table = 'tasks';

    protected $fillable = [
        'title',
        'penjualan_id',
        'cabang_id',
        'keterangan',
        'start_at',
        'end_at',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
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
            'table' => 'tasks',
            'title' => 'Task',
            'table_has_actions' => true,
            'table_has_timestamps' => true,
            'canCreate' => false,
            'table_order_column' => 0,
            'table_order_dir' => 'desc',

            'columns' => [
                [
                    'name' => 'title',
                    'data' => 'title',
                    'display_value' => 'title',
                    'type' => 'string',
                    'validation' => 'required|string|max:255',
                    'label' => 'Title',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'penjualan_id',
                    'data' => 'penjualans.no_invoice',
                    'display_value' => 'penjualan.no_invoice',
                    'type' => 'select',
                    'validation' => 'nullable|exists:penjualans,id',
                    'label' => 'Penjualan',
                    'options' => [],
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'cabang_id',
                    'data' => 'cabangs.name',
                    'display_value' => 'cabang.name',
                    'type' => 'select',
                    'validation' => 'nullable|exists:cabangs,id',
                    'label' => 'Cabang',
                    'options' => [],
                    'required' => false,
                    'inTable' => false,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                ],

                [
                    'name' => 'status_order',
                    'data' => 'status_order',
                    'display_value' => 'status_order',
                    'type' => 'string',
                    'validation' => '',
                    'label' => 'Status',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                    'searchable' => false,
                    'orderable' => false,
                ],
                [
                    'name' => 'status_bayar',
                    'data' => 'status_bayar',
                    'display_value' => 'status_bayar',
                    'type' => 'string',
                    'validation' => '',
                    'label' => 'Pembayaran',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => true,
                    'searchable' => false,
                    'orderable' => false,
                ],
                [
                    'name' => 'start_at',
                    'data' => 'start_at',
                    'display_value' => 'start_at',
                    'type' => 'time',
                    'validation' => 'nullable|date',
                    'label' => 'Mulai Pada',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'end_at',
                    'data' => 'end_at',
                    'display_value' => 'end_at',
                    'type' => 'time',
                    'validation' => 'nullable|date',
                    'label' => 'Selesai Pada',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
                    'inShowPage' => true,
                ],
                [
                    'name' => 'sisa_waktu',
                    'data' => 'sisa_waktu',
                    'display_value' => 'sisa_waktu',
                    'type' => 'string',
                    'validation' => '',
                    'label' => 'Sisa Waktu',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => false,
                    'searchable' => false,
                    'orderable' => false,
                ],
                // [
                //     'name' => 'terapis',
                //     'data' => 'terapis',
                //     'display_value' => 'terapis',
                //     'type' => 'has-many',
                //     'validation' => 'nullable|exists:terapis,id',
                //     'label' => 'Terapis',
                //     'options' => Terapis::all()->pluck('name', 'id')->toArray(),
                //     'required' => false,
                //     'inTable' => false,
                //     'inCreateForm' => true,
                //     'inEditForm' => true,
                //     'inShowPage' => true,
                // ],
                [
                    'name' => 'ruang_status',
                    'data' => 'ruang_status',
                    'display_value' => 'ruang_status',
                    'type' => 'string',
                    'validation' => '',
                    'label' => 'Ruang',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => false,
                    'searchable' => false,
                    'orderable' => true,
                ],
                [
                    'name' => 'terapis_status',
                    'data' => 'terapis_status',
                    'display_value' => 'terapis_status',
                    'type' => 'string',
                    'validation' => '',
                    'label' => 'Terapis',
                    'required' => false,
                    'inTable' => true,
                    'inCreateForm' => false,
                    'inEditForm' => false,
                    'inShowPage' => false,
                    'searchable' => false,
                    'orderable' => true,
                ],
                [
                    'name' => 'keterangan',
                    'data' => 'keterangan',
                    'display_value' => 'keterangan',
                    'type' => 'text',
                    'validation' => 'required|string|max:255',
                    'label' => 'Keterangan',
                    'required' => true,
                    'inTable' => true,
                    'inCreateForm' => true,
                    'inEditForm' => true,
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
            'title' => $this->title,
            'penjualan_id' => $this->penjualan_id,
            'cabang_id' => $this->cabang_id,
            'start_at' => $this->start_at,
            'end_at' => $this->end_at,
            'keterangan' => $this->keterangan,
        ];
    }

    public function ruangs()
    {
        return $this->belongsToMany(Ruang::class, 'task_ruangs', 'task_id', 'ruang_id')
            ->withPivot(['id', 'start_at', 'end_at']);
    }

    public function terapis()
    {
        return $this->belongsToMany(Terapis::class, 'task_terapis', 'task_id', 'terapis_id')
            ->withPivot(['id', 'start_at', 'end_at']);
    }

    public function taskRuangs()
    {
        return $this->hasMany(TaskRuang::class, 'task_id')
            ->orderBy('start_at')
            ->orderBy('id');
    }

    public function taskTerapis()
    {
        return $this->hasMany(TaskTerapis::class, 'task_id')
            ->orderBy('start_at')
            ->orderBy('id');
    }

    public function effectiveStartAt(): ?Carbon
    {
        $ruangStarts = $this->relationLoaded('taskRuangs')
            ? $this->taskRuangs->pluck('start_at')
            : $this->taskRuangs()->pluck('start_at');

        $terapisStarts = $this->relationLoaded('taskTerapis')
            ? $this->taskTerapis->pluck('start_at')
            : $this->taskTerapis()->pluck('start_at');

        $earliest = $ruangStarts->merge($terapisStarts)
            ->filter()
            ->map(fn ($value) => $value instanceof Carbon ? $value : Carbon::parse($value))
            ->sortBy(fn (Carbon $dt) => $dt->getTimestamp())
            ->first();

        return $earliest ?? $this->start_at;
    }

    public function effectiveEndAt(): ?Carbon
    {
        $ruangEnds = $this->relationLoaded('taskRuangs')
            ? $this->taskRuangs->pluck('end_at')
            : $this->taskRuangs()->pluck('end_at');

        $terapisEnds = $this->relationLoaded('taskTerapis')
            ? $this->taskTerapis->pluck('end_at')
            : $this->taskTerapis()->pluck('end_at');

        $latest = $ruangEnds->merge($terapisEnds)
            ->filter()
            ->map(fn ($value) => $value instanceof Carbon ? $value : Carbon::parse($value))
            ->sortByDesc(fn (Carbon $dt) => $dt->getTimestamp())
            ->first();

        return $latest ?? $this->end_at;
    }

    public function syncScheduleBounds(): void
    {
        $this->load(['taskRuangs', 'taskTerapis']);
        $start = $this->effectiveStartAt();
        $end = $this->effectiveEndAt();

        if ($start || $end) {
            $this->start_at = $start;
            $this->end_at = $end;
            $this->saveQuietly();
        }
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function penjualan()
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function scopeOverlapping(Builder $query, $startAt, $endAt, ?int $exceptId = null): Builder
    {
        return $query
            ->where(function (Builder $q) use ($startAt, $endAt) {
                $q->whereHas('taskRuangs', function (Builder $rq) use ($startAt, $endAt) {
                    $rq->where('start_at', '<', $endAt)->where('end_at', '>', $startAt);
                })->orWhereHas('taskTerapis', function (Builder $tq) use ($startAt, $endAt) {
                    $tq->where('start_at', '<', $endAt)->where('end_at', '>', $startAt);
                })->orWhere(function (Builder $fallback) use ($startAt, $endAt) {
                    $fallback->whereDoesntHave('taskRuangs', fn (Builder $rq) => $rq->whereNotNull('start_at'))
                        ->whereDoesntHave('taskTerapis', fn (Builder $tq) => $tq->whereNotNull('start_at'))
                        ->where('start_at', '<', $endAt)
                        ->where('end_at', '>', $startAt);
                });
            })
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId));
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
