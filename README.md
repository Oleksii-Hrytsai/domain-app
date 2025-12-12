# REST API для керування Nginx

REST API на базі Laravel для керування веб-сервером Nginx та створення віртуальних хостів.

## Вимоги

- Docker
- Docker Compose
- PHP 8.2+ (для локальної розробки)

## Встановлення

1. Клонуйте репозиторій:
```bash
git clone <repository-url>
cd "domain-app"
```

2. Створіть файл `.env` з налаштуваннями:
```bash
cp .env.example .env
```

3. Згенеруйте ключ додатку:
```bash
docker-compose run --rm app php artisan key:generate
```

4. Запустіть контейнери:
```bash
docker-compose up -d
```

5. Встановіть залежності Composer:
```bash
docker-compose exec app composer install
```

## Використання

### API Endpoints

#### Керування Nginx

- **POST** `/api/nginx/start` - Запустити Nginx
- **POST** `/api/nginx/stop` - Зупинити Nginx
- **POST** `/api/nginx/restart` - Перезапустити Nginx
- **POST** `/api/nginx/reload` - Перезавантажити конфігурацію Nginx
- **GET** `/api/nginx/status` - Отримати статус Nginx

#### Керування віртуальними хостами

- **POST** `/api/virtual-hosts` - Створити віртуальний хост
  ```json
  {
    "domain": "example.local",
    "port": 8081
  }
  ```
  Примітка: Якщо порт не вказано, буде автоматично призначено вільний порт з діапазону 8081-8100

- **GET** `/api/virtual-hosts` - Список всіх віртуальних хостів

- **GET** `/api/virtual-hosts/{domain}` - Отримати інформацію про віртуальний хост

- **DELETE** `/api/virtual-hosts/{domain}` - Видалити віртуальний хост

### Приклади використання

#### Створити віртуальний хост:
```bash
curl -X POST http://localhost:8080/api/virtual-hosts \
  -H "Content-Type: application/json" \
  -d '{"domain": "test.local"}'
```

#### Перезавантажити конфігурацію Nginx:
```bash
curl -X POST http://localhost:8080/api/nginx/reload
```

#### Отримати список віртуальних хостів:
```bash
curl http://localhost:8080/api/virtual-hosts
```

#### Видалити віртуальний хост:
```bash
curl -X DELETE http://localhost:8080/api/virtual-hosts/test.local
```

### Доступ до віртуальних хостів

Кожен віртуальний хост доступний на своєму унікальному порту (8081-8100). Після створення хоста API поверне номер порту у відповіді.

**Примітка:** Використовується `host` network mode для nginx контейнера, що дозволяє всім портам (8081-8100) бути доступними безпосередньо з хоста.

**Приклад використання:**
```bash
# Створити хост (порт буде автоматично призначено)
curl -X POST http://localhost:8080/api/virtual-hosts \
  -H "Content-Type: application/json" \
  -d '{"domain": "test.local"}'

# Відповідь містить порт, наприклад:
# {"port": 8081, "url": "http://localhost:8081"}

# Доступ до хоста через призначений порт
curl http://localhost:8081
# або в браузері: http://localhost:8081
```

Альтернативно, можна вказати порт явно:
```json
{
  "domain": "test.local",
  "port": 8082
}
```

## Структура проекту

```
.
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── NginxController.php
│   │   │   └── VirtualHostController.php
│   │   └── Middleware/
│   └── Services/
│       ├── NginxService.php
│       └── VirtualHostService.php
├── nginx/
│   ├── sites-available/    # Конфігурації віртуальних хостів
│   ├── sites-enabled/      # Активні конфігурації (симлінки)
│   ├── html/               # HTML сторінки для віртуальних хостів
│   └── nginx.conf          # Основна конфігурація Nginx
├── routes/
│   ├── api.php            # API маршрути
│   └── web.php            # Web маршрути
├── docker-compose.yml
└── Dockerfile
```

## Технології

- Laravel 10
- PHP 8.2
- Nginx (Alpine)
- Docker & Docker Compose

## Примітки

- Кожен віртуальний хост працює на своєму унікальному порту (8081-8100)
- Порт 8080 зарезервовано для API
- HTML сторінки генеруються автоматично з текстом "HELLO {DOMAIN_NAME}"
- Конфігурації Nginx створюються автоматично при створенні віртуального хоста
- При видаленні віртуального хоста автоматично видаляються конфігурація та HTML файли
- Порти призначаються автоматично, якщо не вказано явно

## Розробка

Для локальної розробки без Docker:

1. Встановіть залежності:
```bash
composer install
```

2. Налаштуйте `.env` файл

3. Запустіть сервер розробки:
```bash
php artisan serve
```

## Логування

Логи Laravel зберігаються в `storage/logs/laravel.log`

Логи Nginx доступні в контейнері:
```bash
docker-compose exec nginx cat /var/log/nginx/error.log
```

## Час виконання та труднощі

### Час виконання
Приблизно 4-5 годин на повну реалізацію проекту.

### Труднощі, з якими зіткнувся:

1. **Доступ до Docker з контейнера Laravel**: 
   - Проблема: Потрібно було виконувати команди Docker з контейнера Laravel для керування Nginx контейнером
   - Рішення: Використання Docker socket (`/var/run/docker.sock`) та встановлення docker.io в контейнері

2. **Створення symlink в Docker**:
   - Проблема: Symlink між sites-available та sites-enabled не завжди працював коректно
   - Рішення: Використання абсолютних шляхів та перевірка на існування симлінків перед створенням

3. **Доступ до віртуальних хостів на окремому порту**:
   - Проблема: Завдання вимагає доступ до віртуальних хостів на окремому порту, але динамічне додавання портів в docker-compose складно
   - Рішення: Використання host network mode для nginx контейнера, що дозволяє всім портам (8081-8100) бути доступними безпосередньо з хоста

4. **Конфігурація Nginx для Laravel API та віртуальних хостів**:
   - Проблема: Потрібно обробляти і API запити до Laravel, і статичні HTML сторінки віртуальних хостів
   - Рішення: Використання default server для API та окремих server блоків для кожного віртуального хоста

5. **Валідація доменних імен**:
   - Проблема: Потрібно перевіряти коректність доменних імен перед створенням конфігурації
   - Рішення: Використання регулярних виразів для валідації доменних імен

