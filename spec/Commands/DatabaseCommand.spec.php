<?php

use BlitzPHP\Database\Commands\DatabaseCommand;
use BlitzPHP\Container\Services;
use BlitzPHP\Config\Config;

describe("Database / Commands : Migration connection", function() {

    beforeEach(function() {
        if (! function_exists('config')) {
            require_once dirname(__DIR__, 2) . '/vendor/blitz-php/framework/src/Helpers/common.php';
        }

        $this->config = new class extends Config {
            public array $values = [];

            public function __construct()
            {
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->values[$key] ?? $default;
            }
        };

        Services::injectMock('config', $this->config);
    });

    afterEach(function() {
        Services::resetSingle('config');
    });

    it("uses the configured migration connection", function() {
        $this->config->values = [
            'database.connection'  => 'application',
            'migrations.connection' => 'migration',
        ];

        $command = new class extends DatabaseCommand {
            public function __construct()
            {
            }

            public function handle()
            {
            }

            public function resolvedMigrationConnection(): string
            {
                return $this->migrationConnection();
            }
        };

        expect($command->resolvedMigrationConnection())->toBe('migration');
    });

    it("falls back to the application connection", function() {
        $this->config->values = [
            'database.connection' => 'application',
        ];

        $command = new class extends DatabaseCommand {
            public function __construct()
            {
            }

            public function handle()
            {
            }

            public function resolvedMigrationConnection(): string
            {
                return $this->migrationConnection();
            }
        };

        expect($command->resolvedMigrationConnection())->toBe('application');
    });
});
