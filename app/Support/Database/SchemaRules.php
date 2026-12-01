<?php

namespace App\Support\Database;

use Illuminate\Support\Facades\DB;

/**
 * Integrity rules the schema builder cannot express. They are the last barrier: the application
 * validates the same rules first. SQLite (used only by the test run) gets none of them.
 */
class SchemaRules
{
    public static function check(string $table, string $name, string $expression): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$name} CHECK ({$expression})");
        }
    }

    /**
     * Removes a rule added by check(), to replace it.
     */
    public static function dropCheck(string $table, string $name): void
    {
        match (DB::getDriverName()) {
            'mysql', 'mariadb' => DB::statement("ALTER TABLE {$table} DROP CHECK {$table}_{$name}"),
            'pgsql' => DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_{$name}"),
            default => null,
        };
    }

    public static function forbidDelete(string $table): void
    {
        self::forbid('DELETE', $table, 'deleted');
    }

    /**
     * Undoes forbidDelete(), for a table whose rows other rules protect.
     */
    public static function allowDelete(string $table): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_no_delete");
        }
    }

    public static function appendOnly(string $table): void
    {
        self::forbidDelete($table);
        self::forbid('UPDATE', $table, 'changed');
    }

    private static function forbid(string $event, string $table, string $verb): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $name = "{$table}_no_".strtolower($event);

        DB::unprepared(
            "CREATE TRIGGER {$name} BEFORE {$event} ON {$table} FOR EACH ROW ".
            "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table}: rows cannot be {$verb}'",
        );
    }
}
