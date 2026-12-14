# Habits API — Postman коллекция

Коллекция покрывает **только реализованные** эндпоинты:

- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/profile`
- `PATCH /api/profile`
- `GET /api/categories`
- `POST /api/categories`
- `GET /api/categories/{id}`
- `PATCH /api/categories/{id}`
- `DELETE /api/categories/{id}`
- `GET /api/tasks`
- `POST /api/tasks`
- `GET /api/tasks/{id}`
- `PATCH /api/tasks/{id}`
- `DELETE /api/tasks/{id}`
- `POST /api/tasks/{id}/mark`
- `GET /api/habits`
- `POST /api/habits`
- `GET /api/habits/{id}`
- `PATCH /api/habits/{id}`
- `DELETE /api/habits/{id}`
- `POST /api/habits/{id}/mark`
- `GET /api/habits/{id}/stats`
- `GET /api/admin/users`
- `DELETE /api/admin/users/{id}`

## Файлы

- `habits-api.postman_collection.json` — коллекция запросов + тесты.
- `habits-api.postman_environment.json` — окружение (prod).

## Импорт в Postman

1. Postman → **Import** → перетащить оба JSON-файла.
2. В правом верхнем углу выбрать окружение **Habits API - prod**.
3. Проверить `baseUrl` (по умолчанию `https://opt1-belchenko.xn--80ahdri7a.site`).

## Запуск

### Вручную
Запускать запросы по порядку внутри коллекции:
1. `Auth / Register - success` (генерирует уникальные `username/email`, сохраняет их в переменные)
2. `Auth / Login - success` (сохраняет `token`)
3. Запросы `Profile/*`
4. `Auth - Logout / Logout - success`

### Collection Runner
1. Открыть коллекцию → **Run collection**.
2. Запустить папки в порядке: `Auth` → `Profile` → `Auth - Logout` (или всю коллекцию целиком — порядок уже правильный).
3. Убедиться, что выбрано окружение **Habits API - prod**.

## Переменные

| Переменная | Назначение |
|---|---|
| `baseUrl` | Базовый URL API |
| `token` | Bearer token (ставится при Login, очищается при Logout) |
| `userId` | ID текущего пользователя |
| `regUsername` / `regEmail` / `regPassword` | Данные тестового пользователя (генерируются в Register - success) |
| `categoryId` | ID созданной категории (ставится в Create category - success) |
| `taskId` | ID созданной задачи (ставится в Create task - success) |
| `habitId` | ID созданной привычки (ставится в Create habit - success) |
| `adminToken` | Токен администратора (ставится в Login as admin) |
| `adminUserId` | ID администратора (ставится в Login as admin) |
| `adminEmail` | Email администратора (по умолчанию `admin.belchenko@example.com`) |
| `adminPassword` | Пароль администратора (по умолчанию `Admin12345`) |

## Примечания

- Тестовые данные для регистрации генерируются динамически (`test<letters>` + timestamp), чтобы прогон был повторяемым без ручной очистки БД.
- Ожидаемые статус-коды соответствуют **текущему фактическому поведению** API: `201` для register/login, `204` для logout, `200` для profile. Если API будет приведён к таблице ответов из ТЗ (например `204` для register, `200` для login), нужно обновить assert'ы статусов в коллекции.
- Коллекция рассчитана на HTTPS (HTTP редиректит на HTTPS; POST через HTTP ломает метод).
