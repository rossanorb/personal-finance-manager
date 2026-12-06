<?php

namespace Database\Seeders;

use App\Infrastructure\Database\Eloquent\UserModel;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // UserModel::factory(10)->create();

        UserModel::factory()->create([
            'name' => 'master',
            'email' => 'master@master.com',
            'password' => '102030',
        ]);
    }
}
