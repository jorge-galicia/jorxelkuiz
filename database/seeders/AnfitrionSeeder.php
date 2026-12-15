<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Crea o actualiza al anfitrión con los datos de KUIZ_HOST_* del .env.
 * Las credenciales nunca se escriben en el código.
 */
class AnfitrionSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('KUIZ_HOST_USERNAME');
        $email = env('KUIZ_HOST_EMAIL');
        $password = env('KUIZ_HOST_PASSWORD');

        if (! $username || ! $email || ! $password) {
            throw new RuntimeException('Faltan KUIZ_HOST_USERNAME, KUIZ_HOST_EMAIL o KUIZ_HOST_PASSWORD en el .env');
        }

        User::updateOrCreate(
            ['username' => $username],
            ['name' => $username, 'email' => $email, 'password' => $password],
        );
    }
}
