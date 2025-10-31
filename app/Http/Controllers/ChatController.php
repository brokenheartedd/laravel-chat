<?php

namespace App\Http\Controllers;

use App\Services\PythonChatService;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatController extends Controller
{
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
            $conversation = Conversation::findOrFail($request->conversation_id);
            
            // Сохраняем сообщение пользователя
            $userMessage = Message::create([
                'conversation_id' => $conversation->id,
                'role' => 'user',
                'content' => $request->message
            ]);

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

            // Используем Python сервис для обращения к GigaChat
            $pythonService = new PythonChatService();
            $aiResponse = $pythonService->sendMessage($request->message, $history);

            // Сохраняем ответ AI
            $assistantMessage = Message::create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $aiResponse
            ]);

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
            \Log::error('Chat error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}