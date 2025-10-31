<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laravel Chat</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
    <div class="text-center">
        <h1 class="text-4xl font-bold text-gray-800 mb-4">Welcome to Laravel Chat</h1>
        <p class="text-gray-600 mb-8">Real-time chat application built with Laravel</p>
        
        <div class="space-x-4">
            @auth
                <a href="/chat" 
                   class="bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition">
                    Go to Chat
                </a>
                <form method="POST" action="/logout" class="inline">
                    @csrf
                    <button type="submit" 
                            class="bg-gray-500 text-white px-6 py-3 rounded-lg hover:bg-gray-600 transition">
                        Logout
                    </button>
                </form>
            @else
                <a href="/login" 
                   class="bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600 transition">
                    Login
                </a>
                <a href="/register" 
                   class="bg-green-500 text-white px-6 py-3 rounded-lg hover:bg-green-600 transition">
                    Register
                </a>
            @endauth
        </div>
    </div>
</body>
</html>