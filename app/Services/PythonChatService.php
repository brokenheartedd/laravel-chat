<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class PythonChatService
{
    private string $serverUrl;

    public function __construct()
    {
        $host = env('PYTHON_SERVER_HOST', 'localhost');
        $port = env('PYTHON_SERVER_PORT', 8001);
        $this->serverUrl = "http://{$host}:{$port}";
    }

    public function sendMessage(string $message, array $history = []): string
    {
        $payload = [
            'message' => $message,
            'history' => $history
        ];

        Log::info('Sending request to Python server', [
            'message_length' => strlen($message),
            'history_count' => count($history)
        ]);

        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->serverUrl . '/chat',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 60,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        Log::info('Python server response', [
            'http_code' => $httpCode,
            'response_length' => strlen($response),
            'error' => $error
        ]);

        if ($httpCode !== 200) {
            throw new Exception("Python server error: {$httpCode} - {$error}");
        }

        if (empty($response)) {
            throw new Exception("Empty response from Python server");
        }

        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Invalid JSON from Python server', ['response' => $response]);
            throw new Exception("Invalid JSON response from Python server");
        }

        if (isset($data['success']) && $data['success'] && isset($data['response'])) {
            return $data['response'];
        }

        $errorMsg = $data['error'] ?? 'Unknown error from Python server';
        throw new Exception($errorMsg);
    }
}