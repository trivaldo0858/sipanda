<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Contracts\Console\Kernel;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $environment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'DB_URL' => '',
            'SESSION_DRIVER' => 'array',
            'CACHE_STORE' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ];

        // Tetapkan environment sebelum Laravel bootstrap.
        foreach ($environment as $key => $value) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        // Load aplikasi Laravel.
        $app = require __DIR__ . '/../bootstrap/app.php';

        // Gunakan environment khusus testing.
        $app->loadEnvironmentFrom('.env.testing');

        // Bootstrap Laravel.
        $app->make(Kernel::class)->bootstrap();

        // Pemeriksaan konfigurasi aktual.
        $config = $app['config'];

        $diagnostics = [
            'environment' => $app->environment(),
            'running_unit_tests' => $app->runningUnitTests(),
            'database_driver' => $config->get('database.default'),
            'sqlite_database' => $config->get(
                'database.connections.sqlite.database'
            ),
            'database_url_exists' => !empty(
                $config->get('database.connections.sqlite.url')
            ),
            'session_driver' => $config->get('session.driver'),
            'configuration_cached' => $app->configurationIsCached(),
            'environment_file' => $app->environmentFile(),
        ];

        // Pengamanan database sebelum RefreshDatabase.
        if (
            !$app->environment('testing') ||
            !$app->runningUnitTests() ||
            $diagnostics['database_driver'] !== 'sqlite' ||
            $diagnostics['sqlite_database'] !== ':memory:' ||
            $diagnostics['database_url_exists'] ||
            $diagnostics['session_driver'] !== 'array'
        ) {
            dump($diagnostics);

            throw new RuntimeException(
                'Unsafe testing environment. Testing dihentikan.'
            );
        }

        return $app;
    }
}
