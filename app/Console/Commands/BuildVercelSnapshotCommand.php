<?php

namespace App\Console\Commands;

use Faker\Factory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class BuildVercelSnapshotCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nutridesk:vercel-snapshot {--fresh : Regenera el snapshot demo desde cero}';

    /**
     * @var string
     */
    protected $description = 'Prepara database/demo.sqlite con los datos demo para la función serverless de Vercel';

    public function handle(): int
    {
        $snapshot = database_path('demo.sqlite');
        $hasSnapshot = is_file($snapshot) && filesize($snapshot) > 0;
        $hasFaker = class_exists(Factory::class);

        if (! $hasSnapshot || $this->option('fresh')) {
            if (! $hasFaker) {
                if ($hasSnapshot) {
                    $this->warn('Faker no está instalado (composer install --no-dev); se conserva el snapshot versionado.');

                    return $this->migrateSnapshot($snapshot);
                }

                $this->error('No existe database/demo.sqlite y Faker no está instalado para generarlo.');

                return self::FAILURE;
            }

            return $this->buildSnapshot($snapshot);
        }

        $this->info('Snapshot demo existente: '.$snapshot);

        return $this->migrateSnapshot($snapshot);
    }

    private function buildSnapshot(string $snapshot): int
    {
        foreach (['', '-journal', '-wal', '-shm'] as $suffix) {
            if (is_file($snapshot.$suffix)) {
                unlink($snapshot.$suffix);
            }
        }

        touch($snapshot);
        $this->configureDatabase($snapshot);

        $status = Artisan::call('migrate', [
            '--seed' => true,
            '--force' => true,
            '--no-interaction' => true,
        ]);

        $this->line(trim(Artisan::output()));

        if ($status !== self::SUCCESS) {
            $this->error('No se pudo generar el snapshot demo de Vercel.');

            return self::FAILURE;
        }

        $this->info('Snapshot demo generado: '.$snapshot);

        return self::SUCCESS;
    }

    private function migrateSnapshot(string $snapshot): int
    {
        $this->configureDatabase($snapshot);

        $status = Artisan::call('migrate', [
            '--force' => true,
            '--no-interaction' => true,
        ]);

        $this->line(trim(Artisan::output()));

        if ($status !== self::SUCCESS) {
            $this->error('No se pudieron aplicar las migraciones al snapshot demo.');

            return self::FAILURE;
        }

        $this->info('Snapshot demo listo: '.$snapshot);

        return self::SUCCESS;
    }

    private function configureDatabase(string $snapshot): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $snapshot,
        ]);

        DB::purge('sqlite');
    }
}
