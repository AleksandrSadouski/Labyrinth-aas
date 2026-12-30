<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Profile;

class SystemBotSeeder extends Seeder
{
    public function run(): void
    {
        Profile::UpdateOrCreate(['name' => 'SYSTEM_BOT'],
        [
            'password' => Hash::make(bin2hex(random_bytes(32))),
            'pvp_rating' => 0
        ]);
    }
}
