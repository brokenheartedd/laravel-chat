<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Чат</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .message-user {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .message-assistant {
            background: white;
            border: 1px solid #e5e7eb;
            color: #374151;
        }
        .typing-indicator {
            display: inline-block;
            position: relative;
        }
        .typing-indicator span {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #9ca3af;
            margin: 0 2px;
            animation: typing 1.4s infinite ease-in-out;
        }
        .typing-indicator span:nth-child(1) { animation-delay: -0.32s; }
        .typing-indicator span:nth-child(2) { animation-delay: -0.16s; }
        @keyframes typing {
            0%, 80%, 100% { transform: scale(0.8); opacity: 0.5; }
            40% { transform: scale(1); opacity: 1; }
        }
        .conversation-item {
            transition: all 0.3s ease;
        }
        .conversation-item:hover {
            transform: translateX(4px);
        }
        .scrollbar-thin::-webkit-scrollbar {
            width: 4px;
        }
        .scrollbar-thin::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .scrollbar-thin::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="flex h-screen max-w-7xl mx-auto bg-white rounded-lg shadow-2xl my-4 overflow-hidden">
        <!-- Sidebar -->
        <div class="w-80 bg-gradient-to-b from-white to-blue-50 border-r border-blue-100 flex flex-col">
            <div class="p-6 border-b border-blue-100">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-robot text-white text-lg"></i>
                    </div>
                    <h1 class="text-2xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                        AI Чат
                    </h1>
                </div>
                <form action="{{ route('conversations.store') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white py-3 px-4 rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg flex items-center justify-center space-x-2">
                        <i class="fas fa-plus"></i>
                        <span>Новая беседа</span>
                    </button>
                </form>
            </div>
            
            <div class="flex-1 overflow-y-auto scrollbar-thin p-4">
                <h2 class="font-semibold text-gray-700 mb-4 text-sm uppercase tracking-wider flex items-center space-x-2">
                    <i class="fas fa-history text-gray-400"></i>
                    <span>История чатов</span>
                </h2>
                <div class="space-y-2">
                    @foreach($conversations as $conv)
                        <a href="{{ route('chat.show', $conv->id) }}" 
                           class="conversation-item block p-4 rounded-xl transition-all duration-200 {{ $conversation->id == $conv->id ? 'bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-blue-200 shadow-md' : 'hover:bg-gray-50 border border-transparent' }}">
                            <div class="flex items-start space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-r from-blue-400 to-purple-500 rounded-full flex items-center justify-center flex-shrink-0 mt-1">
                                    <i class="fas fa-comment text-white text-xs"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="font-medium text-gray-800 truncate text-sm">{{ $conv->title }}</div>
                                    <div class="text-xs text-gray-500 mt-1 flex items-center space-x-1">
                                        <i class="far fa-clock"></i>
                                        <span>{{ $conv->created_at->format('d.m.Y H:i') }}</span>
                                    </div>
                                    @if($conv->lastMessage)
                                        <div class="text-xs text-gray-400 mt-1 truncate">
                                            {{ Str::limit($conv->lastMessage->content, 25) }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="flex-1 flex flex-col bg-white">
            <!-- Header -->
            <div class="bg-gradient-to-r from-white to-blue-50 shadow-sm p-6 border-b border-blue-100">
                <div class="flex justify-between items-center">
                    <div class="flex items-center space-x-4">
                        <div class="w-12 h-12 bg-gradient-to-r from-green-400 to-blue-500 rounded-xl flex items-center justify-center shadow-lg">
                            <i class="fas fa-brain text-white text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">{{ $conversation->title }}</h2>
                            <p class="text-sm text-gray-500 flex items-center space-x-1">
                                <i class="fas fa-circle text-green-400 text-xs"></i>
                                <span>GigaChat AI подключен</span>
                            </p>
                        </div>
                    </div>
                    <div class="flex space-x-2">
                        <form action="{{ route('conversations.destroy', $conversation->id) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" 
                                    onclick="return confirm('Удалить эту беседу?')"
                                    class="bg-gradient-to-r from-red-500 to-pink-600 hover:from-red-600 hover:to-pink-700 text-white py-2 px-4 rounded-lg transition-all duration-200 transform hover:scale-105 shadow-md flex items-center space-x-2">
                                <i class="fas fa-trash"></i>
                                <span>Удалить</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div id="messages-container" class="flex-1 overflow-y-auto p-6 space-y-6 bg-gradient-to-b from-white to-gray-50 scrollbar-thin">
                @foreach($messages as $message)
                    <div class="flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-2xl">
                            <div class="flex items-start space-x-3 {{ $message->role === 'user' ? 'flex-row-reverse space-x-reverse' : '' }}">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 mt-1 {{ $message->role === 'user' ? 'bg-gradient-to-r from-blue-500 to-purple-600' : 'bg-gradient-to-r from-green-400 to-blue-500' }}">
                                    @if($message->role === 'user')
                                        <i class="fas fa-user text-white text-xs"></i>
                                    @else
                                        <i class="fas fa-robot text-white text-xs"></i>
                                    @endif
                                </div>
                                <div class="{{ $message->role === 'user' ? 'message-user' : 'message-assistant' }} rounded-2xl p-4 shadow-lg">
                                    <div class="message-content whitespace-pre-wrap text-sm leading-relaxed">{{ $message->content }}</div>
                                    <div class="text-xs opacity-70 mt-2 {{ $message->role === 'user' ? 'text-blue-100' : 'text-gray-500' }} flex items-center space-x-1">
                                        <i class="far fa-clock"></i>
                                        <span>{{ $message->created_at->format('H:i') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
                <div id="typing-indicator" class="flex justify-start hidden">
                    <div class="max-w-2xl">
                        <div class="flex items-start space-x-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 mt-1 bg-gradient-to-r from-green-400 to-blue-500">
                                <i class="fas fa-robot text-white text-xs"></i>
                            </div>
                            <div class="message-assistant rounded-2xl p-4 shadow-lg">
                                <div class="flex items-center space-x-2 text-gray-500">
                                    <span class="typing-indicator">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </span>
                                    <span class="text-sm">AI печатает...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Input Form -->
            <div class="bg-white border-t border-gray-200 p-6">
                <form id="chat-form" class="flex space-x-4">
                    @csrf
                    <input type="hidden" name="conversation_id" value="{{ $conversation->id }}">
                    <div class="flex-1 relative">
                        <input type="text" 
                               id="message-input"
                               name="message" 
                               placeholder="Напишите ваше сообщение..." 
                               class="w-full border border-gray-300 rounded-2xl px-6 py-4 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-50 text-gray-800 placeholder-gray-400 text-sm transition-all duration-200"
                               autocomplete="off"
                               maxlength="2000">
                        <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                    </div>
                    <button type="submit" 
                            id="send-button"
                            class="bg-gradient-to-r from-blue-500 to-purple-600 hover:from-blue-600 hover:to-purple-700 text-white px-8 py-4 rounded-2xl font-medium transition-all duration-200 transform hover:scale-105 shadow-lg flex items-center space-x-2 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <i class="fas fa-paper-plane"></i>
                        <span>Отправить</span>
                    </button>
                </form>
                <div class="text-center mt-3">
                    <p class="text-xs text-gray-400">
                        <i class="fas fa-info-circle mr-1"></i>
                        AI может иногда ошибаться. Проверяйте важную информацию.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        class Chat {
            constructor() {
                this.conversationId = {{ $conversation->id }};
                this.messagesContainer = document.getElementById('messages-container');
                this.messageInput = document.getElementById('message-input');
                this.sendButton = document.getElementById('send-button');
                this.chatForm = document.getElementById('chat-form');
                this.typingIndicator = document.getElementById('typing-indicator');
                
                this.initEvents();
                this.scrollToBottom();
            }

            initEvents() {
                this.chatForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.sendMessage();
                });
                
                this.messageInput.addEventListener('input', () => {
                    this.sendButton.disabled = !this.messageInput.value.trim();
                });

                this.messageInput.focus();
            }

            async sendMessage() {
                const message = this.messageInput.value.trim();
                if (!message) return;

                this.addMessage('user', message);
                this.messageInput.value = '';
                this.sendButton.disabled = true;
                
                // Показываем индикатор набора
                this.showTypingIndicator();

                try {
                    const response = await fetch('{{ route("chat.send") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            message: message,
                            conversation_id: this.conversationId
                        })
                    });

                    const data = await response.json();
                    
                    if (data.success) {
                        this.addMessage('assistant', data.ai_response.content);
                    } else {
                        throw new Error(data.error);
                    }
                } catch (error) {
                    this.addMessage('assistant', '⚠️ Извините, произошла ошибка. Пожалуйста, попробуйте еще раз.');
                    console.error('Chat error:', error);
                } finally {
                    this.sendButton.disabled = false;
                    this.hideTypingIndicator();
                    this.scrollToBottom();
                }
            }

            addMessage(role, content) {
                const messageElement = document.createElement('div');
                messageElement.className = `flex ${role === 'user' ? 'justify-end' : 'justify-start'}`;
                
                const time = new Date().toLocaleTimeString('ru-RU', { 
                    hour: '2-digit', 
                    minute: '2-digit' 
                });
                
                messageElement.innerHTML = `
                    <div class="max-w-2xl">
                        <div class="flex items-start space-x-3 ${role === 'user' ? 'flex-row-reverse space-x-reverse' : ''}">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 mt-1 ${role === 'user' ? 'bg-gradient-to-r from-blue-500 to-purple-600' : 'bg-gradient-to-r from-green-400 to-blue-500'}">
                                ${role === 'user' ? '<i class="fas fa-user text-white text-xs"></i>' : '<i class="fas fa-robot text-white text-xs"></i>'}
                            </div>
                            <div class="${role === 'user' ? 'message-user' : 'message-assistant'} rounded-2xl p-4 shadow-lg">
                                <div class="message-content whitespace-pre-wrap text-sm leading-relaxed">${this.escapeHtml(content)}</div>
                                <div class="text-xs opacity-70 mt-2 ${role === 'user' ? 'text-blue-100' : 'text-gray-500'} flex items-center space-x-1">
                                    <i class="far fa-clock"></i>
                                    <span>${time}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                this.messagesContainer.appendChild(messageElement);
                this.scrollToBottom();
            }

            showTypingIndicator() {
                this.typingIndicator.classList.remove('hidden');
                this.scrollToBottom();
            }

            hideTypingIndicator() {
                this.typingIndicator.classList.add('hidden');
            }

            scrollToBottom() {
                this.messagesContainer.scrollTop = this.messagesContainer.scrollHeight;
            }

            escapeHtml(unsafe) {
                return unsafe
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;")
                    .replace(/"/g, "&quot;")
                    .replace(/'/g, "&#039;")
                    .replace(/\n/g, '<br>');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            new Chat();
        });
    </script>
</body>
</html>