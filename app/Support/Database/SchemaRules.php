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

    public static function appendOnly(string $table): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (['DELETE' => 'deleted', 'UPDATE' => 'changed'] as $event => $verb) {
            $name = "{$table}_no_".strtolower($event);

            DB::unprepared(
                "CREATE TRIGGER {$name} BEFORE {$event} ON {$table} FOR EACH ROW ".
                "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table}: rows cannot be {$verb}'",
            );
        }
    }
}
