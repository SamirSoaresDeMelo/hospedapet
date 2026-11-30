<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The fictitious data of the demonstration (RNF-03). The other demo seeders can still be run
     * alone with db:seed --class.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
