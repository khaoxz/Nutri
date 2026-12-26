<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class BuildVercelSnapshotCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nutridesk:vercel-snapshot';

    /**
     * @var string
     */
    protected $description = 'Genera database/demo.sqlite con los datos demo para la función serverless de Vercel';

    public function handle(): int
    {
        $snapshot = database_path('demo.sqlite');

        foreach (['', '-journal', '-wal', '-shm'] as $suffix) {
            if (is_file($snapshot.$suffix)) {
                unlink($snapshot.$suffix);
            }
        }

        touch($snapshot);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $snapshot,
        ]);

        DB::purge('sqlite');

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

        $this->info('Snapshot demo listo: '.$snapshot);

        return self::SUCCESS;
    }
}
