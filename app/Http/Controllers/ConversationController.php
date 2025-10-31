<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function store(Request $request)
    {
        $conversation = Conversation::create([
            'title' => 'Новый чат'
        ]);

        return redirect()->route('chat.show', $conversation->id);
    }

    public function destroy($conversationId)
    {
        $conversation = Conversation::findOrFail($conversationId);
        $conversation->delete();

        return redirect()->route('chat.index');
    }
}