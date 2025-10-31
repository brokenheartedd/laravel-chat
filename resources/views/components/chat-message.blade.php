@props(['message'])

<div class="flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
    <div class="max-w-xs lg:max-w-md xl:max-w-lg 2xl:max-w-xl">
        <div class="{{ $message->role === 'user' ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800' }} rounded-lg p-3">
            <div class="message-content whitespace-pre-wrap">{{ $message->content }}</div>
            <div class="text-xs opacity-70 mt-1 {{ $message->role === 'user' ? 'text-blue-100' : 'text-gray-600' }}">
                {{ $message->created_at->format('H:i') }}
            </div>
        </div>
    </div>
</div>