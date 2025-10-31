import requests
import json

def test_server():
    url = "http://localhost:8001/chat"
    test_data = {
        "message": "Привет! Ответь коротко - какая сегодня дата?",
        "history": []
    }
    
    print("Тестируем Python сервер...")
    
    try:
        response = requests.post(
            url,
            json=test_data,
            headers={'Content-Type': 'application/json'},
            timeout=30
        )
        
        print(f"Статус: {response.status_code}")
        
        if response.status_code == 200:
            result = response.json()
            if result.get('success'):
                print(f"УСПЕХ: {result['response']}")
            else:
                print(f"ОШИБКА: {result.get('error')}")
        else:
            print(f"HTTP Error: {response.text}")
            
    except Exception as e:
        print(f"Ошибка запроса: {e}")

if __name__ == "__main__":
    test_server()