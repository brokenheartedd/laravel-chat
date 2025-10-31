<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAIUser extends Command
{
    protected $signature = 'ai:create-user';
    protected $description = 'Create AI Assistant user';

    public function handle()
    {
        // Проверяем, существует ли уже пользователь AI
        $aiUser = User::where('email', 'ai@example.com')->first();

        if ($aiUser) {
            $this->info('AI Assistant user already exists.');
            return;
        }

        // Создаем пользователя AI
        User::create([
            'name' => 'AI Assistant 🤖',
            'email' => 'ai@example.com',
            'password' => Hash::make('ai_password'),
            'is_online' => true,
            'last_seen_at' => now(),
            'email_verified_at' => now(),
        ]);

        $this->info('AI Assistant user created successfully!');
        $this->info('Email: ai@example.com');
        $this->info('Password: ai_password');
    }
}