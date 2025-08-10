<?php

namespace Database\Seeders;

use DB;
use Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table("users")->insert([
            'id' => Str::uuid(),
            'name' => "Alex",
            'email' => "test@test.test",
            'password' => Hash::make('password'),
        ]);
    }
}
