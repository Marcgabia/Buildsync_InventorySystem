<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Local development only. On the live server (AWS) never run the full db:seed;
     * use: php artisan db:seed --class=MasterDataSeeder
     */
    public function run(): void
    {
        $this->call(MasterDataSeeder::class);
    }
}
