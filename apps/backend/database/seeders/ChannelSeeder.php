<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ChannelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();

        if (!$user) {
            $user = User::create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'password' => bcrypt('password'),
            ]);
        }

        Channel::create([
            'user_id' => $user->id,
            'name' => 'Sports Channel',
            'description' => 'Live sports coverage',
            'category' => 'Sports',
            'language' => 'English',
            'target_audience' => 'General',
            'status' => 'active',
        ]);

        Channel::create([
            'user_id' => $user->id,
            'name' => 'News Channel',
            'description' => '24/7 news coverage',
            'category' => 'News',
            'language' => 'English',
            'target_audience' => 'General',
            'status' => 'active',
        ]);

        Channel::create([
            'user_id' => $user->id,
            'name' => 'Entertainment Channel',
            'description' => 'Movies and entertainment',
            'category' => 'Entertainment',
            'language' => 'English',
            'target_audience' => 'General',
            'status' => 'active',
        ]);
    }
}
