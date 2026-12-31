<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Penjualan\Penjualan;
use App\Models\Ruang;
use App\Models\Task;
use App\Models\Terapis;
use App\Support\CabangScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $bisaPilihCabang = CabangScope::canSelectCabang($user);
        $selectedCabangId = CabangScope::resolveSelectedCabangId($request, $user);

        if (! $bisaPilihCabang && ! $selectedCabangId) {
            return redirect()->route('penjualans.pilihCabang');
        }

        $selectedDate = now()->toDateString();
        if ($request->filled('tanggal')) {
            $selectedDate = $request->input('tanggal');
        }

        $orders = Penjualan::query()->whereDate('start_at', $selectedDate);

        if ($selectedCabangId) {
            $orders->where('cabang_id', $selectedCabangId);
        }

        $cabangs = Cabang::query()->orderBy('name')->get(['id', 'name']);
        $selectedCabangNama = $selectedCabangId
            ? optional($cabangs->firstWhere('id', $selectedCabangId))->name
            : null;
        $ruangs = Ruang::query()
            ->when($selectedCabangId, fn ($query) => $query->where('cabang_id', $selectedCabangId))
            ->orderBy('name')
            ->get(['id', 'name']);
        $terapisList = Terapis::query()
            ->when($selectedCabangId, fn ($query) => $query->where('cabang_id', $selectedCabangId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $totalOrders = (clone $orders)->count();
        $countComplete = (clone $orders)->where('status', 'completed')->count();
        $countCancelled = (clone $orders)->where('status', 'cancelled')->count();
        $countProgress = (clone $orders)->where('status', 'in_progress')->count();
        $countBooking = (clone $orders)->where('status', 'booking')->count();

        $dayStart = Carbon::parse($selectedDate)->startOfDay();
        $dayEnd = Carbon::parse($selectedDate)->endOfDay();
        $jadwal = Task::query()
            ->with([
                'taskRuangs.ruang:id,name',
                'taskTerapis.terapis:id,name',
                'ruangs:id,name',
                'terapis:id,name',
                'penjualan:id,status,no_invoice',
            ])
            ->where(function ($dateQuery) use ($dayStart, $dayEnd) {
                $dateQuery->whereHas('taskRuangs', function ($rq) use ($dayStart, $dayEnd) {
                    $rq->where('start_at', '<=', $dayEnd)->where('end_at', '>=', $dayStart);
                })->orWhereHas('taskTerapis', function ($tq) use ($dayStart, $dayEnd) {
                    $tq->where('start_at', '<=', $dayEnd)->where('end_at', '>=', $dayStart);
                })->orWhere(function ($fallback) use ($dayStart, $dayEnd) {
                    $fallback->whereDoesntHave('taskRuangs', fn ($rq) => $rq->whereNotNull('start_at'))
                        ->whereDoesntHave('taskTerapis', fn ($tq) => $tq->whereNotNull('start_at'))
                        ->where('start_at', '<=', $dayEnd)
                        ->where('end_at', '>=', $dayStart);
                });
            })
            ->where(function ($statusQuery) {
                $statusQuery->whereNull('penjualan_id')
                    ->orWhereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', '!=', 'cancelled'));
            })
            ->when($selectedCabangId, fn ($query) => $query->where('cabang_id', $selectedCabangId))
            ->get()
            ->sortBy(fn (Task $task) => $task->effectiveStartAt()?->getTimestamp() ?? PHP_INT_MAX)
            ->values();

        return view('dashboard', compact(
            'totalOrders',
            'countComplete',
            'countCancelled',
            'countProgress',
            'countBooking',
            'selectedDate',
            'cabangs',
            'selectedCabangId',
            'selectedCabangNama',
            'bisaPilihCabang',
            'jadwal',
            'ruangs',
            'terapisList'
        ));
    }

    public function ruangTable(Request $request)
    {
        $cabangId = CabangScope::resolveSelectedCabangId($request, auth()->user());
        $date = $request->input('tanggal', now()->toDateString());
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();
        $now = now();
        $isToday = $dayStart->isSameDay($now);

        $slotFilter = $this->makePivotSlotFilter($dayStart, $dayEnd);

        $query = Ruang::query()->with(['taskRuangs' => function ($slotQuery) use ($slotFilter) {
            $slotFilter($slotQuery);
            $slotQuery->with('task:id,start_at,end_at')->orderBy('start_at')->orderBy('id');
        }]);

        $this->applyCabangFilter($query, $cabangId);

        if ($request->filled('ruang_id')) {
            $query->where('id', $request->input('ruang_id'));
        }

        $status = $request->input('status');
        if ($status === 'available') {
            $query->whereDoesntHave('taskRuangs', $slotFilter);
        } elseif ($status === 'busy') {
            if (! $isToday) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('taskRuangs', function ($q) use ($slotFilter, $now) {
                    $slotFilter($q);
                    $this->applySlotActiveAt($q, $now);
                });
            }
        } elseif ($status === 'booked') {
            $query->whereHas('taskRuangs', $slotFilter);
            if ($isToday) {
                $query->whereDoesntHave('taskRuangs', function ($q) use ($slotFilter, $now) {
                    $slotFilter($q);
                    $this->applySlotActiveAt($q, $now);
                });
            }
        }

        return DataTables::of($query)
            ->addColumn('status', fn ($row) => $this->ruangScheduleStatus($row->taskRuangs, $now, $isToday))
            ->addColumn('mulai', fn ($row) => $this->scheduleTimes($row->taskRuangs, 'start_at'))
            ->addColumn('selesai', fn ($row) => $this->scheduleTimes($row->taskRuangs, 'end_at'))
            ->rawColumns(['mulai', 'selesai'])
            ->make(true);
    }

    public function terapisTable(Request $request)
    {
        $cabangId = CabangScope::resolveSelectedCabangId($request, auth()->user());
        $date = $request->input('tanggal', now()->toDateString());
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();
        $now = now();
        $isToday = $dayStart->isSameDay($now);

        $slotFilter = $this->makePivotSlotFilter($dayStart, $dayEnd);

        $query = Terapis::query()->with(['taskTerapis' => function ($slotQuery) use ($slotFilter) {
            $slotFilter($slotQuery);
            $slotQuery->with('task:id,start_at,end_at')->orderBy('start_at')->orderBy('id');
        }]);

        $this->applyCabangFilter($query, $cabangId);

        if ($request->filled('terapis_id')) {
            $query->where('id', $request->input('terapis_id'));
        }

        $status = $request->input('status');
        if (in_array($status, ['not_ready', 'not ready'], true)) {
            $query->where('status', '!=', 'Ready');
        } elseif ($status === 'available') {
            $query->where('status', 'Ready');
            if ($isToday) {
                $query->whereDoesntHave('taskTerapis', function ($q) use ($slotFilter, $now) {
                    $slotFilter($q);
                    $this->applySlotEndsAtOrAfter($q, $now);
                });
            } else {
                $query->whereDoesntHave('taskTerapis', $slotFilter);
            }
        } elseif ($status === 'busy') {
            if (! $isToday) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('status', 'Ready')
                    ->whereHas('taskTerapis', function ($q) use ($slotFilter, $now) {
                        $slotFilter($q);
                        $this->applySlotActiveAt($q, $now);
                    });
            }
        } elseif ($status === 'booked') {
            $query->where('status', 'Ready');
            if ($isToday) {
                $query->whereHas('taskTerapis', function ($q) use ($slotFilter, $now) {
                    $slotFilter($q);
                    $this->applySlotStartsAfter($q, $now);
                })->whereDoesntHave('taskTerapis', function ($q) use ($slotFilter, $now) {
                    $slotFilter($q);
                    $this->applySlotActiveAt($q, $now);
                });
            } else {
                $query->whereHas('taskTerapis', $slotFilter);
            }
        }

        return DataTables::of($query)
            ->addColumn('status', fn ($row) => $this->terapisScheduleStatus($row, $now, $isToday))
            ->addColumn('mulai', fn ($row) => $this->scheduleTimes($row->taskTerapis, 'start_at'))
            ->addColumn('selesai', fn ($row) => $this->scheduleTimes($row->taskTerapis, 'end_at'))
            ->rawColumns(['mulai', 'selesai'])
            ->make(true);
    }

    private function makePivotSlotFilter(Carbon $dayStart, Carbon $dayEnd): \Closure
    {
        return function ($slotQuery) use ($dayStart, $dayEnd) {
            $slotQuery
                ->whereHas('task', function ($taskQuery) {
                    $taskQuery->where(function ($statusQuery) {
                        $statusQuery->whereNull('penjualan_id')
                            ->orWhereHas('penjualan', fn ($penjualanQuery) => $penjualanQuery->where('status', '!=', 'cancelled'));
                    });
                })
                ->where(function ($timeQuery) use ($dayStart, $dayEnd) {
                    $timeQuery->where(function ($pivotTime) use ($dayStart, $dayEnd) {
                        $pivotTime->whereNotNull('start_at')
                            ->whereNotNull('end_at')
                            ->where('start_at', '<=', $dayEnd)
                            ->where('end_at', '>=', $dayStart);
                    })->orWhere(function ($fallbackTime) use ($dayStart, $dayEnd) {
                        $fallbackTime->whereNull('start_at')
                            ->whereHas('task', function ($taskTime) use ($dayStart, $dayEnd) {
                                $taskTime->where('start_at', '<=', $dayEnd)
                                    ->where('end_at', '>=', $dayStart);
                            });
                    });
                });
        };
    }

    private function applySlotActiveAt($slotQuery, Carbon $now): void
    {
        $slotQuery->where(function ($active) use ($now) {
            $active->where(function ($pivotTime) use ($now) {
                $pivotTime->whereNotNull('start_at')
                    ->whereNotNull('end_at')
                    ->where('start_at', '<=', $now)
                    ->where('end_at', '>=', $now);
            })->orWhere(function ($fallbackTime) use ($now) {
                $fallbackTime->whereNull('start_at')
                    ->whereHas('task', fn ($taskTime) => $taskTime->where('start_at', '<=', $now)->where('end_at', '>=', $now));
            });
        });
    }

    private function applySlotEndsAtOrAfter($slotQuery, Carbon $now): void
    {
        $slotQuery->where(function ($q) use ($now) {
            $q->where(function ($pivotTime) use ($now) {
                $pivotTime->whereNotNull('end_at')->where('end_at', '>=', $now);
            })->orWhere(function ($fallbackTime) use ($now) {
                $fallbackTime->whereNull('end_at')
                    ->whereHas('task', fn ($taskTime) => $taskTime->where('end_at', '>=', $now));
            });
        });
    }

    private function applySlotStartsAfter($slotQuery, Carbon $now): void
    {
        $slotQuery->where(function ($q) use ($now) {
            $q->where(function ($pivotTime) use ($now) {
                $pivotTime->whereNotNull('start_at')->where('start_at', '>', $now);
            })->orWhere(function ($fallbackTime) use ($now) {
                $fallbackTime->whereNull('start_at')
                    ->whereHas('task', fn ($taskTime) => $taskTime->where('start_at', '>', $now));
            });
        });
    }

    private function applyCabangFilter($query, ?int $cabangId): void
    {
        if ($cabangId) {
            $query->where('cabang_id', $cabangId);
        } elseif (! CabangScope::canSelectCabang(auth()->user())) {
            $query->whereRaw('1 = 0');
        }
    }

    private function ruangScheduleStatus($slots, Carbon $now, bool $isToday): string
    {
        if ($slots->isEmpty()) {
            return 'available';
        }

        if ($isToday && $slots->contains(function ($slot) use ($now) {
            $start = $slot->start_at ?? $slot->task?->start_at;
            $end = $slot->end_at ?? $slot->task?->end_at;

            return $start && $end && $start <= $now && $end >= $now;
        })) {
            return 'busy';
        }

        return 'booked';
    }

    private function terapisScheduleStatus(Terapis $terapis, Carbon $now, bool $isToday): string
    {
        if ($terapis->status !== 'Ready') {
            return 'not ready';
        }

        $slots = $terapis->taskTerapis;

        if ($isToday) {
            if ($slots->contains(function ($slot) use ($now) {
                $start = $slot->start_at ?? $slot->task?->start_at;
                $end = $slot->end_at ?? $slot->task?->end_at;

                return $start && $end && $start <= $now && $end >= $now;
            })) {
                return 'busy';
            }

            if ($slots->contains(function ($slot) use ($now) {
                $start = $slot->start_at ?? $slot->task?->start_at;

                return $start && $start > $now;
            })) {
                return 'booked';
            }

            return 'available';
        }

        return $slots->isEmpty() ? 'available' : 'booked';
    }

    private function scheduleTimes($slots, string $field): string
    {
        if ($slots->isEmpty()) {
            return '-';
        }

        return $slots
            ->sortBy(fn ($slot) => ($slot->start_at ?? $slot->task?->start_at)?->getTimestamp() ?? PHP_INT_MAX)
            ->map(function ($slot) use ($field) {
                $time = $slot->{$field} ?? $slot->task?->{$field};

                return e($time?->format('H:i') ?? '-');
            })
            ->implode('<br>');
    }
}
