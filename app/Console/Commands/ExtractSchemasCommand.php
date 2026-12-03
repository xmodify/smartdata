<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExtractSchemasCommand extends Command
{
    protected $signature = 'schema:extract
                            {--tables= : Comma-separated table names to refresh (default: sync all app tables)}';

    protected $description = 'Extract current MySQL table schemas into database/extracted_schemas.json for StructureController::upgrade()';

    /**
     * Laravel internal / framework tables excluded from extracted_schemas.json.
     */
    private const EXCLUDED_TABLES = [
        'migrations',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sessions',
        'password_reset_tokens',
        'personal_access_tokens',
    ];

    public function handle(): int
    {
        $schemaFile = database_path('extracted_schemas.json');
        $existing = file_exists($schemaFile)
            ? (json_decode(file_get_contents($schemaFile), true) ?: [])
            : [];

        $dbTables = array_map(
            fn ($row) => array_values((array) $row)[0],
            DB::select('SHOW TABLES')
        );

        $filterOption = trim((string) $this->option('tables'));
        if ($filterOption !== '') {
            $targets = array_filter(array_map('trim', explode(',', $filterOption)));
            $result = $existing;
            foreach ($targets as $table) {
                if (in_array($table, $dbTables, true)) {
                    $result[$table] = $this->extractTable($table);
                    $this->line("Updated schema: {$table}");
                } else {
                    unset($result[$table]);
                    $this->line("Removed missing table from JSON: {$table}");
                }
            }
        } else {
            // Preserve existing key ordering for unchanged tables, drop deleted tables, append new tables
            $appTables = array_values(array_diff($dbTables, self::EXCLUDED_TABLES));
            $ordered = [];

            foreach (array_keys($existing) as $table) {
                if (in_array($table, $appTables, true)) {
                    $ordered[] = $table;
                }
            }
            foreach ($appTables as $table) {
                if (!in_array($table, $ordered, true)) {
                    $ordered[] = $table;
                }
            }

            $result = [];
            foreach ($ordered as $table) {
                $result[$table] = $this->extractTable($table);
            }
        }

        file_put_contents(
            $schemaFile,
            json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n"
        );

        $this->info('Saved ' . count($result) . ' table schemas to database/extracted_schemas.json');

        return self::SUCCESS;
    }

    private function extractTable(string $tableName): array
    {
        $columns = [];
        foreach (DB::select("SHOW FULL COLUMNS FROM `{$tableName}`") as $col) {
            $rawType = $col->Type;
            $type = $rawType;
            $length = null;

            if (preg_match('/^(\w+)\((\d+)\)/', $rawType, $m)) {
                $type = $m[1];
                $length = (int) $m[2];
            } elseif (preg_match('/^(\w+)\((.+)\)/', $rawType, $m)) {
                $type = $m[1];
                $length = $m[2];
            } else {
                // Strip trailing modifiers like " unsigned" if no length parentheses
                $type = preg_split('/\s+/', trim($rawType))[0];
            }

            // MariaDB returns string "'value'" for some defaults; normalize to match StructureController
            $default = $col->Default;
            if (is_string($default) && strtoupper($default) === 'NULL') {
                $default = null;
            }

            $columns[$col->Field] = [
                'type' => $type,
                'length' => $length,
                'nullable' => ($col->Null === 'YES'),
                'default' => $default,
                'extra' => $col->Extra ?? '',
            ];
        }

        $indexes = [];
        foreach (DB::select("SHOW INDEX FROM `{$tableName}`") as $idx) {
            $keyName = $idx->Key_name;
            if (!isset($indexes[$keyName])) {
                $indexes[$keyName] = [
                    'columns' => [],
                    'unique' => ((int) $idx->Non_unique === 0),
                    'primary' => ($keyName === 'PRIMARY'),
                ];
            }
            $indexes[$keyName]['columns'][] = $idx->Column_name;
        }

        return [
            'columns' => $columns,
            'indexes' => $indexes,
        ];
    }
}
