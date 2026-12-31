<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->upgradePivotTable('task_ruangs', 'ruang_id', 'ruangs');
        $this->upgradePivotTable('task_terapis', 'terapis_id', 'terapis');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->downgradePivotTable('task_ruangs', 'ruang_id', 'ruangs');
        $this->downgradePivotTable('task_terapis', 'terapis_id', 'terapis');
    }

    private function upgradePivotTable(string $tableName, string $foreignKey, string $referencedTable): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $existing = DB::table($tableName)
                ->leftJoin('tasks', 'tasks.id', '=', $tableName.'.task_id')
                ->select(
                    $tableName.'.task_id',
                    $tableName.'.'.$foreignKey,
                    'tasks.start_at',
                    'tasks.end_at'
                )
                ->get();

            Schema::drop($tableName);

            Schema::create($tableName, function (Blueprint $table) use ($foreignKey, $referencedTable) {
                $table->id();
                $table->foreignId('task_id')->constrained('tasks')->onDelete('cascade');
                $table->foreignId($foreignKey)->constrained($referencedTable)->onDelete('cascade');
                $table->timestamp('start_at')->nullable();
                $table->timestamp('end_at')->nullable();
                $table->index(['task_id', $foreignKey]);
                $table->index([$foreignKey, 'start_at', 'end_at']);
            });

            if ($existing->isNotEmpty()) {
                DB::table($tableName)->insert(
                    $existing->map(fn ($row) => [
                        'task_id' => $row->task_id,
                        $foreignKey => $row->{$foreignKey},
                        'start_at' => $row->start_at,
                        'end_at' => $row->end_at,
                    ])->all()
                );
            }

            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($foreignKey) {
            $table->index('task_id');
            $table->index($foreignKey);
        });

        Schema::table($tableName, function (Blueprint $table) use ($foreignKey) {
            $table->dropPrimary(['task_id', $foreignKey]);
        });

        Schema::table($tableName, function (Blueprint $table) use ($foreignKey) {
            $table->id()->first();
            $table->timestamp('start_at')->nullable()->after($foreignKey);
            $table->timestamp('end_at')->nullable()->after('start_at');
            $table->index([$foreignKey, 'start_at', 'end_at']);
        });

        DB::table($tableName)
            ->join('tasks', 'tasks.id', '=', $tableName.'.task_id')
            ->whereNull($tableName.'.start_at')
            ->whereNull($tableName.'.end_at')
            ->update([
                $tableName.'.start_at' => DB::raw('tasks.start_at'),
                $tableName.'.end_at' => DB::raw('tasks.end_at'),
            ]);
    }

    private function downgradePivotTable(string $tableName, string $foreignKey, string $referencedTable): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $existing = DB::table($tableName)
                ->select('task_id', $foreignKey)
                ->distinct()
                ->get();

            Schema::drop($tableName);

            Schema::create($tableName, function (Blueprint $table) use ($foreignKey, $referencedTable) {
                $table->foreignId('task_id')->constrained('tasks')->onDelete('cascade');
                $table->foreignId($foreignKey)->constrained($referencedTable)->onDelete('cascade');
                $table->primary(['task_id', $foreignKey]);
            });

            if ($existing->isNotEmpty()) {
                DB::table($tableName)->insert(
                    $existing->map(fn ($row) => [
                        'task_id' => $row->task_id,
                        $foreignKey => $row->{$foreignKey},
                    ])->all()
                );
            }

            return;
        }

        // Deduplicate before restoring composite primary key
        $duplicates = DB::table($tableName)
            ->selectRaw('MIN(id) as keep_id, task_id, '.$foreignKey)
            ->groupBy('task_id', $foreignKey)
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table($tableName)
                ->where('task_id', $dup->task_id)
                ->where($foreignKey, $dup->{$foreignKey})
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }

        Schema::table($tableName, function (Blueprint $table) use ($foreignKey) {
            $table->dropIndex([$foreignKey, 'start_at', 'end_at']);
            $table->dropColumn(['id', 'start_at', 'end_at']);
            $table->primary(['task_id', $foreignKey]);
        });
    }
};
