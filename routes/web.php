<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConversationController;
use Illuminate\Support\Facades\Route;

// Главная страница - сразу на чат
Route::get('/', function () {
    return redirect('/chat');
});

// Все маршруты чата
Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
Route::get('/chat/{conversationId}', [ChatController::class, 'show'])->name('chat.show');
Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');
Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');
Route::delete('/conversations/{conversationId}', [ConversationController::class, 'destroy'])->name('conversations.destroy');