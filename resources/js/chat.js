import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Initialize Echo
window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
    wsHost: window.location.hostname,
    wsPort: 6001,
    wssPort: 6001,
    forceTLS: false,
    enabledTransports: ['ws', 'wss'],
});

class ChatApp {
    constructor() {
        this.currentConversation = null;
        this.typingTimeout = null;
        this.init();
    }

    init() {
        this.loadConversations();
        this.bindEvents();
    }

    bindEvents() {
        // Message form
        document.getElementById('message-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.sendMessage();
        });

        // File upload
        document.getElementById('file-btn').addEventListener('click', () => {
            document.getElementById('file-input').click();
        });

        document.getElementById('file-input').addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                this.uploadFile(e.target.files[0]);
            }
        });

        // Typing indicator
        document.getElementById('message-input').addEventListener('input', () => {
            this.typing();
        });

        // New conversation
        document.getElementById('new-conversation-btn').addEventListener('click', () => {
            this.createNewConversation();
        });
    }

    async loadConversations() {
        try {
            const response = await axios.get('/api/conversations');
            this.renderConversations(response.data);
        } catch (error) {
            console.error('Error loading conversations:', error);
        }
    }

    renderConversations(conversations) {
        const container = document.getElementById('conversations-list');
        container.innerHTML = conversations.map(conv => `
            <div class="p-4 border-b border-gray-100 hover:bg-gray-50 cursor-pointer conversation-item" 
                 data-id="${conv.id}">
                <div class="flex justify-between items-center">
                    <h3 class="font-semibold">${conv.name || this.getOtherUsers(conv.users)}</h3>
                    ${conv.unread_count > 0 ? `
                        <span class="bg-red-500 text-white rounded-full px-2 py-1 text-xs">
                            ${conv.unread_count}
                        </span>
                    ` : ''}
                </div>
                <p class="text-sm text-gray-500 truncate">
                    ${conv.latest_message ? conv.latest_message.content : 'No messages yet'}
                </p>
            </div>
        `).join('');

        // Add click events
        document.querySelectorAll('.conversation-item').forEach(item => {
            item.addEventListener('click', () => {
                this.selectConversation(item.dataset.id);
            });
        });
    }

    getOtherUsers(users) {
        return users.filter(user => user.id !== currentUser.id)
                   .map(user => user.name)
                   .join(', ');
    }

    async selectConversation(conversationId) {
        try {
            const response = await axios.get(`/api/conversations/${conversationId}`);
            this.currentConversation = response.data.conversation;
            this.renderConversation(response.data);
            this.setupEchoListeners();
        } catch (error) {
            console.error('Error loading conversation:', error);
        }
    }

    renderConversation(data) {
        // Update UI
        document.getElementById('conversation-id').value = this.currentConversation.id;
        document.getElementById('conversation-name').textContent = 
            this.currentConversation.name || this.getOtherUsers(this.currentConversation.users);
        
        // Enable inputs
        document.getElementById('message-input').disabled = false;
        document.getElementById('file-btn').disabled = false;
        document.querySelector('button[type="submit"]').disabled = false;

        // Render messages
        this.renderMessages(data.messages.data);
    }

    renderMessages(messages) {
        const container = document.getElementById('chat-messages');
        container.innerHTML = messages.map(message => this.renderMessage(message)).join('');
        this.scrollToBottom();
    }

    renderMessage(message) {
        return `
            <div class="flex ${message.user_id === currentUser.id ? 'justify-end' : 'justify-start'} mb-4">
                <div class="max-w-xs lg:max-w-md rounded-lg p-3 ${message.user_id === currentUser.id ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800'}">
                    ${this.getMessageContent(message)}
                    <div class="flex justify-between items-center mt-1">
                        <span class="text-xs opacity-75">
                            ${new Date(message.created_at).toLocaleTimeString()}
                        </span>
                        ${message.user_id === currentUser.id ? `
                            <span class="text-xs opacity-75 ml-2">
                                ${message.read_at ? '✓✓' : '✓'}
                            </span>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    }

    getMessageContent(message) {
        switch (message.type) {
            case 'text':
                return `<p class="break-words">${message.content}</p>`;
            case 'image':
                return `<img src="/storage/${message.file_path}" 
                            alt="${message.file_name}" 
                            class="rounded max-w-full h-auto cursor-pointer"
                            onclick="this.classList.toggle('max-w-full')">`;
            case 'file':
                return `
                    <div class="flex items-center space-x-2">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <a href="/storage/${message.file_path}" 
                           download="${message.file_name}"
                           class="hover:underline">
                            ${message.file_name}
                        </a>
                    </div>
                `;
            default:
                return `<p>${message.content}</p>`;
        }
    }

    async sendMessage() {
        const input = document.getElementById('message-input');
        const content = input.value.trim();
        
        if (!content || !this.currentConversation) return;

        try {
            await axios.post('/api/messages', {
                conversation_id: this.currentConversation.id,
                content: content
            });
            
            input.value = '';
            this.stopTyping();
        } catch (error) {
            console.error('Error sending message:', error);
        }
    }

    async uploadFile(file) {
        if (!this.currentConversation) return;

        const formData = new FormData();
        formData.append('conversation_id', this.currentConversation.id);
        formData.append('file', file);

        try {
            await axios.post('/api/messages', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            });
        } catch (error) {
            console.error('Error uploading file:', error);
        }
    }

    typing() {
        if (!this.currentConversation) return;

        axios.post('/api/typing', {
            conversation_id: this.currentConversation.id,
            is_typing: true
        });

        clearTimeout(this.typingTimeout);
        this.typingTimeout = setTimeout(() => {
            this.stopTyping();
        }, 1000);
    }

    stopTyping() {
        if (!this.currentConversation) return;

        axios.post('/api/typing', {
            conversation_id: this.currentConversation.id,
            is_typing: false
        });
    }

    setupEchoListeners() {
        if (!this.currentConversation) return;

        // Clean up previous listeners
        if (this.messageListener) {
            window.Echo.leave(`chat.${this.currentConversation.id}`);
        }

        // Listen for new messages
        this.messageListener = window.Echo.private(`chat.${this.currentConversation.id}`)
            .listen('MessageSent', (e) => {
                this.appendMessage(e.message);
                this.scrollToBottom();
            })
            .listenForWhisper('typing', (e) => {
                this.showTypingIndicator(e.user, e.is_typing);
            });
    }

    appendMessage(message) {
        const container = document.getElementById('chat-messages');
        container.innerHTML += this.renderMessage(message);
    }

    showTypingIndicator(user, isTyping) {
        const indicator = document.getElementById('typing-indicator');
        
        if (isTyping && user.id !== currentUser.id) {
            indicator.textContent = `${user.name} is typing`;
            indicator.classList.remove('hidden');
        } else {
            indicator.classList.add('hidden');
        }
    }

    scrollToBottom() {
        const container = document.getElementById('chat-messages');
        container.scrollTop = container.scrollHeight;
    }

    async createNewConversation() {
        // Simple implementation - you might want a modal for this
        const userName = prompt('Enter username to start chat with:');
        if (userName) {
            try {
                const usersResponse = await axios.get('/api/users', {
                    params: { search: userName }
                });
                
                if (usersResponse.data.length > 0) {
                    const user = usersResponse.data[0];
                    await axios.post('/api/conversations', {
                        user_ids: [user.id],
                        is_group: false
                    });
                    
                    this.loadConversations();
                } else {
                    alert('User not found');
                }
            } catch (error) {
                console.error('Error creating conversation:', error);
            }
        }
    }
}

// Initialize chat app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new ChatApp();
});