<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['suami' => 'Suami', 'istri' => 'Istri'] as $username => $name) {
            User::updateOrCreate(['username' => $username], ['name' => $name, 'password' => 'belanja123']);
        }
    }
}
