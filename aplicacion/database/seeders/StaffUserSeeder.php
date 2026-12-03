<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class StaffUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $establishmentId = DB::table('establishments')
            ->where('slug', 'hotel-restaurante-las-vegas')
            ->value('id');

        if ($establishmentId === null) {
            throw new \RuntimeException('No se encontró el establecimiento.');
        }

        $usuario = User::firstOrNew(['email' => 'recepcion@hostalmanager.test']);

        $usuario->name = 'Recepción Las Vegas';
        $usuario->role = 'staff';
        $usuario->establishment_id = $establishmentId;

        if (! $usuario->exists) {
            $password = $this->command->secret('Introduce la contraseña de prueba para recepción');

            if ($password === null || trim($password) === '') {
                throw new \RuntimeException('La contraseña de recepción es obligatoria.');
            }

            $usuario->password = $password;
        }

        $usuario->save();
    }
}
