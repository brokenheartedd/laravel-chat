import os
import json
import requests
import time
import uuid
from http.server import HTTPServer, BaseHTTPRequestHandler
from dotenv import load_dotenv

# Загружаем настройки из .env
load_dotenv()

class GigaChatAPI:
    
    def __init__(self):
        self.auth_key = os.getenv('GIGACHAT_AUTHORIZATION_KEY')
        self.base_url = "https://gigachat.devices.sberbank.ru/api/v1"
        self.auth_url = "https://ngw.devices.sberbank.ru:9443/api/v2/oauth"
        self.access_token = None
        self.token_expires = 0
        
        if not self.auth_key:
            raise Exception("GIGACHAT_AUTHORIZATION_KEY not found in .env")
        
        print(f"🔑 Используется ключ: {self.auth_key[:20]}...{self.auth_key[-10:]}")
    
    def get_token(self):
        try:
            rq_uid = str(uuid.uuid4())
            
            headers = {
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json',
                'RqUID': rq_uid,
                'Authorization': f'Basic {self.auth_key}'
            }
            
            payload = {
                'scope': 'GIGACHAT_API_PERS'
            }
            
            print(f"Запрос токена с RqUID: {rq_uid}")
            
            response = requests.request(
                "POST", 
                self.auth_url, 
                headers=headers, 
                data=payload,
                verify=False,
                timeout=30
            )
            
            print(f"Статус получения токена: {response.status_code}")
            
            if response.status_code == 200:
                data = response.json()
                self.access_token = data['access_token']
                self.token_expires = time.time() + 1800  # 30 минут как в документации
                print(f"Токен получен: {self.access_token[:50]}...")
                return True
            else:
                print(f"Ошибка получения токена: {response.status_code} - {response.text}")
                return False
                
        except Exception as e:
            print(f"Исключение при получении токена: {e}")
            return False
    
    def send_message(self, message, history=None):
        try:
            if not self.access_token or time.time() > self.token_expires:
                print("Токен истек или отсутствует, запрашиваем новый...")
                if not self.get_token():
                    return {"success": False, "error": "Не удалось получить токен доступа"}
            
            messages = []
            
            if history:
                for msg in history:
                    messages.append({
                        "role": msg["role"],
                        "content": msg["content"]
                    })

            messages.append({
                "role": "user", 
                "content": message
            })
            
            headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Authorization': f'Bearer {self.access_token}'
            }
            
            data = {
                "model": "GigaChat",
                "messages": messages,
                "temperature": 0.7,
                "max_tokens": 1024
            }
            
            print(f"Отправка сообщения в GigaChat: {message[:50]}...")
            
            response = requests.post(
                f"{self.base_url}/chat/completions",
                headers=headers,
                json=data,
                verify=False,
                timeout=60
            )
            
            print(f"Статус ответа GigaChat: {response.status_code}")
            
            if response.status_code == 200:
                result = response.json()
                answer = result['choices'][0]['message']['content']
                print(f"Ответ получен ({len(answer)} символов)")
                return {
                    "success": True,
                    "response": answer
                }
            elif response.status_code == 401:
                print("Токен невалиден, пробуем обновить...")
                self.access_token = None
                return self.send_message(message, history)
            else:
                print(f"Ошибка GigaChat API: {response.status_code} - {response.text}")
                return {
                    "success": False,
                    "error": f"Ошибка API: {response.status_code}"
                }
                
        except Exception as e:
            print(f"Исключение при отправке сообщения: {e}")
            return {
                "success": False,
                "error": f"Исключение: {str(e)}"
            }

class GigaChatHandler(BaseHTTPRequestHandler):
    
    def __init__(self, *args, **kwargs):
        self.giga = GigaChatAPI()
        super().__init__(*args, **kwargs)
    
    def _send_response(self, status, data):
        """Отправляем JSON ответ"""
        self.send_response(status)
        self.send_header('Content-Type', 'application/json; charset=utf-8')
        self.send_header('Access-Control-Allow-Origin', '*')
        self.send_header('Access-Control-Allow-Methods', 'POST, OPTIONS')
        self.send_header('Access-Control-Allow-Headers', 'Content-Type')
        self.end_headers()
        
        response_data = json.dumps(data, ensure_ascii=False).encode('utf-8')
        self.wfile.write(response_data)
    
    def do_OPTIONS(self):
        """Обрабатываем CORS preflight запросы"""
        self._send_response(200, {})
    
    def do_POST(self):
        """Обрабатываем POST запросы"""
        if self.path == '/chat':
            self._handle_chat_request()
        else:
            self._send_response(404, {"success": False, "error": "Endpoint not found"})
    
    def _handle_chat_request(self):
        """Обрабатываем запрос к чату"""
        try:
            content_length = int(self.headers['Content-Length'])
            post_data = self.rfile.read(content_length)
            
            data = json.loads(post_data.decode('utf-8'))
            
            message = data.get('message', '').strip()
            history = data.get('history', [])
            
            if not message:
                self._send_response(400, {"success": False, "error": "Message is required"})
                return
            
            print(f"Получен запрос от PHP: '{message[:50]}...'")
            print(f"История: {len(history)} сообщений")
            
            result = self.giga.send_message(message, history)

            self._send_response(200, result)
            
        except json.JSONDecodeError:
            self._send_response(400, {"success": False, "error": "Invalid JSON"})
        except Exception as e:
            print(f"Ошибка обработки запроса: {e}")
            self._send_response(500, {"success": False, "error": f"Server error: {str(e)}"})
    
    def log_message(self, format, *args):
        """Кастомное логирование с временными метками"""
        timestamp = time.strftime('%Y-%m-%d %H:%M:%S')
        print(f"[{timestamp}] {format % args}")

def run_server():
    """Запускаем сервер"""
    host = os.getenv('PYTHON_SERVER_HOST', 'localhost')
    port = int(os.getenv('PYTHON_SERVER_PORT', 8001))
    
    server = HTTPServer((host, port), GigaChatHandler)
    
    print(f"Python GigaChat Server запущен!")
    print(f"Адрес: http://{host}:{port}")
    print("Endpoint: POST /chat")
    print("Используется точный формат запросов как в документации Сбера")
    print("⏹ Для остановки нажмите Ctrl+C")
    print("=" * 50)
    
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print("\nСервер остановлен")
    except Exception as e:
        print(f"Ошибка запуска сервера: {e}")

if __name__ == "__main__":
    run_server()