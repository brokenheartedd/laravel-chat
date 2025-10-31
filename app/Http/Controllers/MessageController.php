<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\GigaChatService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller
{
    protected $aiService;

    public function __construct()
    {
        $this->aiService = new GigaChatService();
    }

    public function store(Request $request): JsonResponse
    {
        try {
            Log::info('Message store request', ['conversation_id' => $request->conversation_id]);

            $request->validate([
                'conversation_id' => 'required|exists:conversations,id',
                'content' => 'required|string|min:1',
            ]);

            $conversation = Conversation::findOrFail($request->conversation_id);

            if (!$conversation->users->contains(Auth::id())) {
                return response()->json(['error' => 'Not a member of this conversation'], 403);
            }

            // Создаем сообщение пользователя
            $message = Message::create([
                'conversation_id' => $conversation->id,
                'user_id' => Auth::id(),
                'content' => $request->content,
                'type' => 'text',
            ]);

            $message->load('user');

            // Проверяем, является ли беседа чатом с ИИ
            if ($this->isAIConversation($conversation)) {
                // Отправляем запрос к AI (синхронно для простоты)
                $this->sendAIResponse($conversation, $request->content);
            } else {
                // Для обычных чатов тоже отправляем событие
                broadcast(new MessageSent($message, $conversation))->toOthers();
            }

            return response()->json($message);

        } catch (\Exception $e) {
            Log::error('MessageController store error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Failed to send message'
            ], 500);
        }
    }

    private function isAIConversation(Conversation $conversation): bool
    {
        return $conversation->users()
            ->where('email', 'ai@example.com')
            ->exists();
    }

    private function sendAIResponse(Conversation $conversation, string $userMessage): void
    {
        try {
            // Получаем историю сообщений для контекста
            $recentMessages = Message::where('conversation_id', $conversation->id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->reverse();

            $conversationHistory = [];
            foreach ($recentMessages as $msg) {
                $conversationHistory[] = [
                    'content' => $msg->content,
                    'is_ai' => $msg->user->email === 'ai@example.com',
                ];
            }

            // Отправляем запрос к AI
            $aiResponse = $this->aiService->getResponse($userMessage, $conversationHistory);

            // Находим пользователя ИИ
            $aiUser = User::where('email', 'ai@example.com')->first();

            if ($aiUser) {
                // Создаем сообщение от ИИ
                $aiMessage = Message::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $aiUser->id,
                    'content' => $aiResponse,
                    'type' => 'text',
                ]);

                $aiMessage->load('user');

                // Отправляем событие о новом сообщении от ИИ
                broadcast(new MessageSent($aiMessage, $conversation))->toOthers();
            }

        } catch (\Exception $e) {
            Log::error('Error in sendAIResponse', [
                'error' => $e->getMessage()
            ]);
        }
    }

    public function markAsRead(Message $message): JsonResponse
    {
        if ($message->user_id !== Auth::id() && $message->conversation->users->contains(Auth::id())) {
            $message->update(['read_at' => now()]);
        }

        return response()->json(['status' => 'success']);
    }

    public function typing(Request $request): JsonResponse
    {
        $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'is_typing' => 'required|boolean',
        ]);

        $conversation = Conversation::findOrFail($request->conversation_id);

        if (!$conversation->users->contains(Auth::id())) {
            abort(403);
        }

        return response()->json(['status' => 'success']);
    }
}