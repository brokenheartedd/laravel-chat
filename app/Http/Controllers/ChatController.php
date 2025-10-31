<?php

namespace App\Http\Controllers;

use App\Services\AIChatService;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    private AIChatService $aiChatService;

    public function __construct(AIChatService $aiChatService)
    {
        $this->aiChatService = $aiChatService;
    }

    public function index()
    {
        // Просто получаем или создаем беседу без привязки к пользователю
        $conversation = Conversation::latest()->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'title' => 'Новый чат'
            ]);
        }

        return $this->show($conversation->id);
    }

    public function show($conversationId)
    {
        $conversation = Conversation::findOrFail($conversationId);
        $messages = $conversation->messages()->orderBy('created_at')->get();
        $conversations = Conversation::orderBy('created_at', 'desc')->get();

        return view('chat.index', compact('conversation', 'messages', 'conversations'));
    }

    public function sendMessage(Request $request)
{
    $request->validate([
        'message' => 'required|string|max:2000',
        'conversation_id' => 'required|exists:conversations,id'
    ]);

    try {
        \Log::info('=== НАЧАЛО ОБРАБОТКИ СООБЩЕНИЯ ===');
        
        $conversation = Conversation::findOrFail($request->conversation_id);
        
        // Явно указываем role для пользовательского сообщения
        $userMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user', // Явно указываем роль
            'content' => $request->message
        ]);

        \Log::info('Сообщение пользователя сохранено', ['id' => $userMessage->id, 'role' => $userMessage->role]);

        // Получаем историю сообщений
        $history = $conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(function ($message) {
                return [
                    'role' => $message->role,
                    'content' => $message->content
                ];
            })
            ->toArray();

        // Получаем ответ от AI
        $aiResponse = $this->aiChatService->sendMessage($request->message, $history);

        // Явно указываем role для сообщения ассистента
        $assistantMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant', // Явно указываем роль
            'content' => $aiResponse
        ]);

        \Log::info('Сообщение ассистента сохранено', ['id' => $assistantMessage->id, 'role' => $assistantMessage->role]);

        // Обновляем заголовок если это первый сообщение
        if ($conversation->title === 'Новый чат') {
            $conversation->update([
                'title' => Str::limit($request->message, 30)
            ]);
        }

        return response()->json([
            'success' => true,
            'user_message' => $userMessage,
            'ai_response' => $assistantMessage
        ]);

    } catch (\Exception $e) {
        \Log::error('Ошибка в чате: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'error' => 'Ошибка: ' . $e->getMessage()
        ], 500);
    }
}
}