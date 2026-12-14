# Habits API

REST API «Система планирования задач и формирования привычек» (учебный проект, ПКГХ 09.02.07).

- **Базовый URL:** `https://opt1-belchenko.xn--80ahdri7a.site`
- **Формат обмена:** JSON (`Content-Type: application/json; charset=utf-8`)
- **Авторизация:** `Authorization: Bearer <token>` (токен выдаётся при входе, действует 30 дней; при повторном входе токен обновляется)
- **Кодировка/язык сообщений:** `ru-RU`

## Структура проекта

```text
config/                 конфигурация приложения (web, db, params, console)
models/                 модели и формы (User, AuthToken, SignupForm, LoginForm, ...)
modules/
  api/
    controllers/        API-контроллеры (AuthController, ProfileController, HealthController)
    components/         общие компоненты (JsonErrorHandler, RoleGuardTrait, CookieAuth)
    exceptions/         ApiException
sql/                    SQL-схема БД (create_tables.sql)
postman/                Postman-коллекция и окружение
utils/                  вспомогательные функции (Helpers)
web/                    публичная точка входа (index.php, .htaccess)
```

## Формат ошибок

Все ошибки API возвращаются в JSON:

```json
{
  "error": {
    "code": 422,
    "message": "Ошибка валидации",
    "errors": {
      "field": ["Текст ошибки"]
    }
  }
}
```

Поля:
- `code` — HTTP-код ошибки;
- `message` — сообщение;
- `errors` — детали валидации/ошибки (объект; может быть пустым).

## Реализованные эндпоинты

| Метод | URL | Авторизация | Успех | Назначение |
|---|---|---|---:|---|
| `POST` | `/api/register` | нет | 201 | Регистрация пользователя |
| `POST` | `/api/login` | нет | 201 | Вход, выдача токена |
| `POST` | `/api/logout` | Bearer | 204 | Выход, инвалидация токена |
| `GET` | `/api/profile` | Bearer | 200 | Профиль текущего пользователя |
| `PATCH` | `/api/profile` | Bearer | 200 | Обновление профиля |

> Примечание: статусы успешных ответов указаны по текущей реализации API (`201` для register/login).

---

### POST `/api/register`

Регистрация нового пользователя.

**Тело запроса**
```json
{
  "username": "john",
  "email": "john@example.com",
  "password": "Test12345"
}
```

**Правила валидации**
- `username` — обязательное, строка, только латинские буквы (`A-Z`, `a-z`), уникальное.
- `email` — обязательное, корректный email, уникальное.
- `password` — обязательное, строка не менее 6 символов, только латинские буквы и цифры, должна содержать хотя бы одну букву и одну цифру.

**Успешный ответ** — `201 Created`
```json
{
  "message": "Пользователь зарегистрирован",
  "user": {
    "id": 1,
    "username": "john",
    "email": "john@example.com"
  }
}
```

**Ошибки**
- `422` — ошибка валидации (`errors.username`, `errors.email`, `errors.password`).

---

### POST `/api/login`

Аутентификация пользователя. При успешном входе создаётся/обновляется токен доступа.

**Тело запроса**
```json
{
  "email": "john@example.com",
  "password": "Test12345"
}
```

**Успешный ответ** — `201 Created`
```json
{
  "token": "<token>",
  "expiresAt": "2027-01-13 13:08:12",
  "user": {
    "id": 1,
    "username": "john",
    "email": "john@example.com"
  }
}
```

**Ошибки**
- `401` — неверный email или пароль.
- `422` — ошибка валидации входных данных.

---

### POST `/api/logout`

Выход текущего пользователя. Токен из заголовка `Authorization` удаляется.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Тело запроса:** пустое.

**Успешный ответ** — `204 No Content` (тело отсутствует).

**Ошибки**
- `401` — отсутствует/некорректный заголовок авторизации.

---

### GET `/api/profile`

Возвращает профиль текущего авторизованного пользователя.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Успешный ответ** — `200 OK`
```json
{
  "id": 1,
  "username": "john",
  "email": "john@example.com",
  "is_admin": 0,
  "created_at": "2026-12-14 13:08:12"
}
```

Поля `password_hash` и токен в ответ не включаются.

**Ошибки**
- `401` — пользователь не авторизован (нет токена, токен недействителен или истёк).

---

### PATCH `/api/profile`

Обновление профиля текущего пользователя. Для любого изменения требуется `currentPassword`.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Тело запроса** (передаются только изменяемые поля)
```json
{
  "username": "newname",
  "email": "new@example.com",
  "currentPassword": "OldPass123",
  "newPassword": "NewPass123"
}
```

**Правила валидации**
- `currentPassword` — обязательное при любом изменении, должен совпадать с текущим паролем.
- `username` — только латинские буквы (`A-Z`, `a-z`), уникальное.
- `email` — корректный email, уникальный.
- `newPassword` — не менее 6 символов, только латинские буквы и цифры, минимум 1 буква и 1 цифра.

Если не передано ни одного поля для изменения — ошибка валидации.

**Успешный ответ** — `200 OK`
```json
{
  "id": 1,
  "username": "newname",
  "email": "new@example.com",
  "is_admin": 0,
  "created_at": "2026-12-14 13:08:12"
}
```

**Ошибки**
- `401` — пользователь не авторизован.
- `422` — ошибка валидации (`errors.username`, `errors.email`, `errors.currentPassword`, `errors.newPassword`, `errors.request`).

## Postman

Коллекция для реализованных эндпоинтов находится в каталоге [`postman/`](postman/):

- `postman/habits-api.postman_collection.json`
- `postman/habits-api.postman_environment.json`

Инструкция по импорту и запуску: [`postman/README.md`](postman/README.md).
