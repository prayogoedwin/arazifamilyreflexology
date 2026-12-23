<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PelangganImporter;
use Illuminate\Console\Command;

class ImportPelangganCommand extends Command
{
    protected $signature = 'pelanggan:import {file : Path file Excel pelanggan} {--user= : ID user pencatat}';

    protected $description = 'Import data pelanggan dari Excel dan awali nomor HP dengan 0';

    public function handle(PelangganImporter $importer): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path)) {
            $this->error('File tidak ditemukan: '.$path);

            return self::FAILURE;
        }

        $userId = $this->option('user')
            ? (int) $this->option('user')
            : User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super-admin'))->value('id');

        if (! $userId || ! User::query()->whereKey($userId)->exists()) {
            $this->error('User pencatat tidak ditemukan.');

            return self::FAILURE;
        }

        $result = $importer->import($path, $userId);

        $this->info("Dibuat: {$result['created']}");
        $this->info("Dilewati: {$result['skipped']}");
        $this->info("Poin diisi: {$result['points']}");

        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
