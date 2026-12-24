<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $verifiedAt = now();

        $users = [
            [
                'name'              => 'Suami (Admin)',
                'email'             => 'admin@gmail.com',
                'password'          => Hash::make('password123'),
                'role'              => 'admin',
                'position'          => 'husband',
                'email_verified_at' => $verifiedAt,
            ],
            [
                'name'              => 'Istri (Wife)',
                'email'             => 'wife@gmail.com',
                'password'          => Hash::make('password123'),
                'role'              => 'user',
                'position'          => 'wife',
                'email_verified_at' => $verifiedAt,
            ],
            [
                'name'              => 'Anak Pertama (Child 1)',
                'email'             => 'child1@gmail.com',
                'password'          => Hash::make('password123'),
                'role'              => 'user',
                'position'          => 'child',
                'email_verified_at' => $verifiedAt,
            ],
            [
                'name'              => 'Anak Kedua (Child 2)',
                'email'             => 'child2@gmail.com',
                'password'          => Hash::make('password123'),
                'role'              => 'user',
                'position'          => 'child',
                'email_verified_at' => $verifiedAt,
            ],
        ];

        foreach ($users as $user) {
            $record = User::firstOrCreate(
                ['email' => $user['email']],
                $user
            );

            if (! $record->hasVerifiedEmail()) {
                $record->markEmailAsVerified();
            }
        }
    }
}
