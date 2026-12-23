<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Synthetic seeders are restricted to local/testing.');
        }
        User::firstOrCreate(['email' => 'demo@example.test'], [
            'name' => 'Cuenta sintética', 'password' => Str::password(24),
        ]);
    }
}
