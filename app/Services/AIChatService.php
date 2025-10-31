<?php

namespace App\Services;

use Exception;

class AIChatService
{
    private GigaChatService $gigaChatService;

    public function __construct(GigaChatService $gigaChatService)
    {
        $this->gigaChatService = $gigaChatService;
    }

    public function sendMessage(string $message, array $history = []): string
    {
        return $this->gigaChatService->sendMessage($message, $history);
    }
}