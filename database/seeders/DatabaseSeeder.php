<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        DB::table('tblgrupos_sistema')->insert([
            'cve_grupo_sistema' => 1,
            'descripcion_grupo' => 'Asesor de Ventas',
            'activo' => 1
        ]);

        DB::table('tblusuarios')->insert([
            'nombre' => 'Admin',
            'paterno' => 'Sistema',
            'materno' => 'Global',
            'login' => 'admin',
            'password' => '12345', // En un sistema real usa bcrypt()
            'activo' => 1,
            'cve_grupo' => 1
        ]);
    }

}
