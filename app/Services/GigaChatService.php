<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Exception;

class GigaChatService
{
    private string $authorizationKey;
    private string $scope;
    private string $baseUrl;
    private string $authUrl;

    public function __construct()
    {
        $this->authorizationKey = config('services.gigachat.authorization_key');
        $this->scope = config('services.gigachat.scope');
        $this->baseUrl = config('services.gigachat.base_url');
        $this->authUrl = config('services.gigachat.auth_url');
    }

    public function getAccessToken(): string
    {
        return Cache::remember('gigachat_access_token', 3500, function () {
            $response = Http::withOptions([
                'verify' => false, // Отключаем проверку SSL
            ])->withHeaders([
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'application/json',
                'RqUID' => (string) Str::uuid(),
                'Authorization' => 'Basic ' . $this->authorizationKey,
            ])->timeout(30)->asForm()->post($this->authUrl, [
                'scope' => $this->scope,
            ]);

            if (!$response->successful()) {
                throw new Exception('Failed to get access token. Status: ' . $response->status() . '. Response: ' . $response->body());
            }

            $data = $response->json();
            
            if (!isset($data['access_token'])) {
                throw new Exception('Access token not found in response: ' . json_encode($data));
            }

            return $data['access_token'];
        });
    }

    public function sendMessage(string $message, array $history = []): string
    {
        $accessToken = $this->getAccessToken();

        $messages = [];
        
        foreach ($history as $chatMessage) {
            $messages[] = [
                'role' => $chatMessage['role'],
                'content' => $chatMessage['content']
            ];
        }
        
        $messages[] = [
            'role' => 'user',
            'content' => $message
        ];

        $response = Http::withOptions([
            'verify' => false, // Отключаем проверку SSL
        ])->withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $accessToken,
        ])->timeout(60)->post($this->baseUrl . '/chat/completions', [
            'model' => 'GigaChat',
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 512,
        ]);

        if (!$response->successful()) {
            throw new Exception('GigaChat API error. Status: ' . $response->status() . '. Response: ' . $response->body());
        }

        $data = $response->json();
        
        if (!isset($data['choices'][0]['message']['content'])) {
            throw new Exception('Invalid response format: ' . json_encode($data));
        }

        return $data['choices'][0]['message']['content'];
    }

    public function getModels(): array
    {
        $accessToken = $this->getAccessToken();

        $response = Http::withOptions([
            'verify' => false, // Отключаем проверку SSL
        ])->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $accessToken,
        ])->timeout(30)->get($this->baseUrl . '/models');

        if (!$response->successful()) {
            throw new Exception('Failed to get models. Status: ' . $response->status() . '. Response: ' . $response->body());
        }

        return $response->json();
    }
}