<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class BuyerUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $buyers = [
            [
                'name' => 'Ethan Allen',
                'buyer_name' => 'ETHAN ALLEN OPERATIONS, INC.',
                'email' => 'ethanallen@buyer.com',
                'password' => Hash::make('buyer123'),
            ],
            [
                'name' => 'Vanguard',
                'buyer_name' => 'VANGUARD FURNITURE',
                'email' => 'vanguard@buyer.com',
                'password' => Hash::make('buyer123'),
            ],
            [
                'name' => 'Arhaus',
                'buyer_name' => 'ARHAUS',
                'email' => 'arhaus@buyer.com',
                'password' => Hash::make('buyer123'),
            ],
            [
                'name' => 'Brunswick',
                'buyer_name' => 'BRUNSWICK BILLIARDS-LIFE FITNESS',
                'email' => 'brunswick@buyer.com',
                'password' => Hash::make('buyer123'),
            ],
            [
                'name' => 'Hickory Chair',
                'buyer_name' => 'HICKORY CHAIR, LL',
                'email' => 'hickory@buyer.com',
                'password' => Hash::make('buyer123'),
            ],
        ];

        foreach ($buyers as $buyer) {
            User::firstOrCreate(
                ['email' => $buyer['email']],
                [
                    'name' => $buyer['name'],
                    'buyer_name' => $buyer['buyer_name'],
                    'password' => $buyer['password'],
                    'role' => 'buyer',
                    'email_verified_at' => now(),
                ]
            );
        }

        $this->command->info('✓ 5 Buyer users created successfully!');
    }
}