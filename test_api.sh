#!/bin/bash

echo "=== Тестування REST API для керування Nginx ==="
echo ""

BASE_URL="http://localhost:8080/api"

# Кольори для виводу
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Функція для тестування endpoint
test_endpoint() {
    local method=$1
    local endpoint=$2
    local data=$3
    local description=$4
    
    echo -e "${YELLOW}Тест: $description${NC}"
    echo "  $method $endpoint"
    
    if [ -z "$data" ]; then
        response=$(curl -s -w "\n%{http_code}" -X $method "$BASE_URL$endpoint" 2>&1)
    else
        response=$(curl -s -w "\n%{http_code}" -X $method "$BASE_URL$endpoint" \
            -H "Content-Type: application/json" \
            -d "$data" 2>&1)
    fi
    
    http_code=$(echo "$response" | tail -n1)
    body=$(echo "$response" | sed '$d')
    
    if [ "$http_code" -ge 200 ] && [ "$http_code" -lt 300 ]; then
        echo -e "  ${GREEN}✓ Успіх (HTTP $http_code)${NC}"
        echo "  Відповідь: $body" | head -c 300
        echo ""
        
        # Якщо це створення хоста, витягнути порт
        if [[ "$endpoint" == "/virtual-hosts" && "$method" == "POST" ]]; then
            port=$(echo "$body" | grep -o '"port":[0-9]*' | grep -o '[0-9]*')
            if [ ! -z "$port" ]; then
                echo -e "  ${BLUE}→ Хост доступний на порту: $port${NC}"
                echo -e "  ${BLUE}→ URL: http://localhost:$port${NC}"
            fi
        fi
    else
        echo -e "  ${RED}✗ Помилка (HTTP $http_code)${NC}"
        echo "  Відповідь: $body"
    fi
    echo ""
}

# Перевірка чи працює сервер
echo "Перевірка доступності сервера..."
if curl -s -f "$BASE_URL/../" > /dev/null 2>&1; then
    echo -e "${GREEN}✓ Сервер доступний${NC}"
else
    echo -e "${RED}✗ Сервер недоступний${NC}"
    echo ""
    echo "Переконайтеся, що:"
    echo "  1. Docker контейнери запущені: docker-compose ps"
    echo "  2. Контейнери працюють: docker-compose up -d"
    echo "  3. Залежності встановлені: docker-compose exec app composer install"
    exit 1
fi
echo ""

# Тести Nginx endpoints
echo "=== Тестування керування Nginx ==="
test_endpoint "GET" "/nginx/status" "" "Отримати статус Nginx"
test_endpoint "POST" "/nginx/reload" "" "Перезавантажити конфігурацію Nginx"

# Тести Virtual Hosts
echo "=== Тестування віртуальних хостів ==="
test_endpoint "GET" "/virtual-hosts" "" "Отримати список віртуальних хостів"
test_endpoint "POST" "/virtual-hosts" '{"domain":"test.local"}' "Створити віртуальний хост test.local"

# Отримати порт для тестування доступу
echo -e "${BLUE}Перевірка доступу до створеного хоста...${NC}"
response=$(curl -s -X POST "$BASE_URL/virtual-hosts" \
    -H "Content-Type: application/json" \
    -d '{"domain":"test.local"}' 2>&1)
port=$(echo "$response" | grep -o '"port":[0-9]*' | grep -o '[0-9]*' | head -1)

if [ ! -z "$port" ]; then
    echo -e "${YELLOW}Тест доступу до хоста на порту $port:${NC}"
    host_response=$(curl -s -o /dev/null -w "%{http_code}" "http://localhost:$port" 2>&1)
    if [ "$host_response" == "200" ]; then
        echo -e "  ${GREEN}✓ Хост доступний (HTTP $host_response)${NC}"
        echo -e "  ${BLUE}→ Відкрийте в браузері: http://localhost:$port${NC}"
    else
        echo -e "  ${RED}✗ Хост недоступний (HTTP $host_response)${NC}"
        echo "  Можливо потрібно перезавантажити Nginx"
    fi
    echo ""
fi

test_endpoint "GET" "/virtual-hosts" "" "Отримати список після створення"
test_endpoint "GET" "/virtual-hosts/test.local" "" "Отримати інформацію про test.local"
test_endpoint "DELETE" "/virtual-hosts/test.local" "" "Видалити віртуальний хост test.local"
test_endpoint "GET" "/virtual-hosts" "" "Отримати список після видалення"

echo "=== Тестування завершено ==="
echo ""
echo -e "${GREEN}Всі тести виконано!${NC}"
echo ""
echo "Корисні команди:"
echo "  - Переглянути логи: docker-compose logs -f"
echo "  - Перезапустити: docker-compose restart"
echo "  - Зупинити: docker-compose down"


