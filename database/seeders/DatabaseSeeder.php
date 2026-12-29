<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AnfitrionSeeder::class,
            NavidadMexicanaSeeder::class,
            HarryPotterSeeder::class,
            DisneySeeder::class,
            StarWarsSeeder::class,
            MarvelSeeder::class,
            DinosauriosSeeder::class,
        ]);
    }
}
