<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Local lang. Sa LIVE (AWS), huwag patakbuhin ang buong db:seed:
     * gamitin ang php artisan db:seed --class=MasterDataSeeder
     */
    public function run(): void
    {
        $this->call(MasterDataSeeder::class);
    }
}
