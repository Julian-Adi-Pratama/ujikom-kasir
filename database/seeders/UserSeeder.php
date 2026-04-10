<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->updateOrInsert(
            ['email' => 'julian@gmail.com'],
            [
                'name' => 'Julian Adi',
                'password' => Hash::make('julian123'),
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now()
            ]
        );

        DB::table('users')->updateOrInsert(
            ['email' => 'jule@gmail.com'],
            [
                'name' => 'Jule',
                'password' => Hash::make('jule123'),
                'role' => 'kasir',
                'created_at' => now(),
                'updated_at' => now()
            ]
        );

         DB::table('users')->updateOrInsert(
            ['email' => 'kijul@gmail.com'],
            [
                'name' => 'Juli',
                'password' => Hash::make('kijul123'),
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now()
            ]
        );
    }
}
