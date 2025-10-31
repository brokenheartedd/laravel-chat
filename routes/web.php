<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConversationController;
use Illuminate\Support\Facades\Route;

// Главная страница - сразу на чат
Route::get('/', function () {
    return redirect('/chat');
});

// Все маршруты чата без аутентификации
Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
Route::get('/chat/{conversationId}', [ChatController::class, 'show'])->name('chat.show');
Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');
Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
Route::delete('/conversations/{conversationId}', [ConversationController::class, 'destroy'])->name('conversations.destroy');
Route::get('/test-gigachat', function () {
    try {
        $gigaChatService = new \App\Services\GigaChatService();
        
        // Тест получения токена
        $token = $gigaChatService->getAccessToken();
        echo "Токен получен: " . substr($token, 0, 20) . "...<br>";
        
        // Тест получения моделей
        $models = $gigaChatService->getModels();
        echo "Модели получены успешно!<br>";
        echo "Доступные модели: " . json_encode($models);
        
    } catch (\Exception $e) {
        echo "Ошибка: " . $e->getMessage();
        \Log::error('GigaChat Test Error: ' . $e->getMessage());
    }
});
Route::get('/test-simple', function () {
    try {
        echo "1. Проверяем конфигурацию...<br>";
        echo "GIGACHAT_AUTHORIZATION_KEY: " . (config('services.gigachat.authorization_key') ? 'есть' : 'нет') . "<br>";
        echo "GIGACHAT_BASE_URL: " . config('services.gigachat.base_url') . "<br>";
        echo "<br>";

        echo "2. Пытаемся получить токен...<br>";
        $gigaChatService = new \App\Services\GigaChatService();
        $token = $gigaChatService->getAccessToken();
        echo "Токен получен успешно!<br>";
        echo "<br>";

        echo "3. Пытаемся получить модели...<br>";
        $models = $gigaChatService->getModels();
        echo "Модели получены успешно!<br>";
        echo "Количество моделей: " . count($models['data'] ?? []) . "<br>";
        echo "<br>";

        echo "4. Пытаемся отправить тестовое сообщение...<br>";
        $response = $gigaChatService->sendMessage("Привет!");
        echo "Ответ от GigaChat: " . $response . "<br>";

    } catch (\Exception $e) {
        echo "<strong>Ошибка:</strong> " . $e->getMessage() . "<br>";
        echo "<strong>Файл:</strong> " . $e->getFile() . "<br>";
        echo "<strong>Строка:</strong> " . $e->getLine() . "<br>";
        
        // Логируем полный trace для детального анализа
        \Log::error('Test Simple Error: ', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
});
Route::get('/check-db-structure', function () {
    try {
        // Проверяем структуру таблицы messages
        $columns = \Schema::getColumnListing('messages');
        echo "Столбцы таблицы messages: " . implode(', ', $columns) . "<br>";
        
        // Проверяем, можно ли создать сообщение
        $conversation = \App\Models\Conversation::first();
        if (!$conversation) {
            $conversation = \App\Models\Conversation::create(['title' => 'Test']);
        }
        
        $message = \App\Models\Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Test message'
        ]);
        
        echo "✅ Тестовое сообщение создано успешно! ID: " . $message->id;
        
    } catch (\Exception $e) {
        echo "❌ Ошибка: " . $e->getMessage();
    }
});