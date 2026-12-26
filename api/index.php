<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Punto de entrada serverless para Vercel (runtime vercel-php@0.9.0).
 *
 * En Vercel el código se monta en un sistema de archivos de solo lectura: solo
 * /tmp se puede escribir y es efímero (se reinicia en cada arranque en frío).
 * Antes de arrancar Laravel preparamos:
 *   - El storage de Laravel en /tmp/nutridesk/storage.
 *   - La base SQLite demo en /tmp/nutridesk/database.sqlite, copiando el
 *     snapshot database/demo.sqlite que genera `composer run vercel` en el build.
 *   - Valores por defecto de entorno (APP_KEY demo, sesiones en cookie, etc.).
 *
 * Cualquier variable definida en Vercel Project Settings tiene prioridad sobre
 * estos valores por defecto.
 */
define('LARAVEL_START', microtime(true));

$root = dirname(__DIR__);
$tmpRoot = rtrim(sys_get_temp_dir(), '/\\').'/nutridesk';
$configuredStoragePath = getenv('APP_STORAGE_PATH');
$storagePath = is_string($configuredStoragePath) && $configuredStoragePath !== ''
    ? rtrim($configuredStoragePath, '/\\')
    : $tmpRoot.'/storage';
$defaultDatabasePath = $tmpRoot.'/database.sqlite';
$snapshotPath = $root.'/database/demo.sqlite';

foreach ([
    $storagePath.'/app/private',
    $storagePath.'/app/public',
    $storagePath.'/framework/cache/data',
    $storagePath.'/framework/sessions',
    $storagePath.'/framework/views',
    $storagePath.'/logs',
] as $directory) {
    if (! is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
}

$hasEnv = static function (string $key): bool {
    $value = getenv($key);

    return $value !== false && $value !== '';
};

$setEnv = static function (string $key, string $value): void {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
};

$defaults = [
    'APP_NAME' => 'NutriDesk',
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_KEY' => 'base64:Rgbro1VeQnnJEEsT+DjtMOHbIFm8LHlQyzbHZti1mJk=',
    'APP_LOCALE' => 'es',
    'APP_FALLBACK_LOCALE' => 'es',
    'APP_FAKER_LOCALE' => 'es_MX',
    'LOG_CHANNEL' => 'stderr',
    'LOG_LEVEL' => 'warning',
    'SESSION_DRIVER' => 'cookie',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'NUTRICION_PDF_DISK' => 'local',
    'APP_STORAGE_PATH' => $storagePath,
    'VIEW_COMPILED_PATH' => $storagePath.'/framework/views',
];

foreach ($defaults as $key => $value) {
    if (! $hasEnv($key)) {
        $setEnv($key, $value);
    }
}

$connection = getenv('DB_CONNECTION');
$database = getenv('DB_DATABASE');

$usesDemoDatabase = ($connection === false || $connection === '' || $connection === 'sqlite')
    && ($database === false || $database === '' || str_starts_with($database, '/tmp/'));

$databasePath = null;
$needsSeed = false;

if ($usesDemoDatabase) {
    $databasePath = ($database === false || $database === '') ? $defaultDatabasePath : $database;

    $setEnv('DB_CONNECTION', 'sqlite');
    $setEnv('DB_DATABASE', $databasePath);

    if (! is_file($databasePath) || filesize($databasePath) === 0) {
        $databaseDirectory = dirname($databasePath);

        if (! is_dir($databaseDirectory)) {
            mkdir($databaseDirectory, 0755, true);
        }

        $copied = false;

        if (is_file($snapshotPath) && filesize($snapshotPath) > 0) {
            $temporaryPath = $databasePath.'.'.getmypid().'.tmp';

            if (copy($snapshotPath, $temporaryPath) && rename($temporaryPath, $databasePath)) {
                $copied = true;
            } else {
                @unlink($temporaryPath);
            }
        }

        $needsSeed = ! $copied;
    }
}

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';

/*
 * Respaldo: si el snapshot no existe (por ejemplo, al ejecutar api/index.php sin
 * haber corrido `composer run vercel`), migramos y sembramos en el arranque.
 */
if ($needsSeed && $databasePath !== null) {
    $lock = fopen($databasePath.'.lock', 'c');

    if ($lock !== false && flock($lock, LOCK_EX)) {
        clearstatcache(true, $databasePath);

        if (! is_file($databasePath) || filesize($databasePath) === 0) {
            if (! is_file($databasePath)) {
                touch($databasePath);
            }

            /** @var Kernel $kernel */
            $kernel = $app->make(Kernel::class);
            $output = new BufferedOutput;

            $status = $kernel->call('migrate', [
                '--seed' => true,
                '--force' => true,
                '--no-interaction' => true,
            ], $output);

            if ($status !== 0) {
                error_log('[nutridesk] No se pudo preparar la base demo: '.$output->fetch());
                @unlink($databasePath);
            }
        }

        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

$app->handleRequest(Request::capture());
