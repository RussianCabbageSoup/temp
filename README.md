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
| `GET` | `/api/categories` | Bearer | 200 | Список категорий текущего пользователя |
| `POST` | `/api/categories` | Bearer | 201 | Создание категории |
| `GET` | `/api/categories/{id}` | Bearer | 200 | Получение категории по ID |
| `PATCH` | `/api/categories/{id}` | Bearer | 200 | Изменение категории |
| `DELETE` | `/api/categories/{id}` | Bearer | 200 | Удаление категории |
| `GET` | `/api/tasks` | Bearer | 200 | Список задач (фильтры `status`, `category_id`, `priority`, `due_date`) |
| `POST` | `/api/tasks` | Bearer | 201 | Создание задачи |
| `GET` | `/api/tasks/{id}` | Bearer | 200 | Получение задачи по ID |
| `PATCH` | `/api/tasks/{id}` | Bearer | 200 | Изменение задачи |
| `DELETE` | `/api/tasks/{id}` | Bearer | 200 | Удаление задачи |
| `POST` | `/api/tasks/{id}/mark` | Bearer | 200 | Отметка задачи выполненной |
| `GET` | `/api/habits` | Bearer | 200 | Список привычек текущего пользователя |
| `POST` | `/api/habits` | Bearer | 201 | Создание привычки |
| `GET` | `/api/habits/{id}` | Bearer | 200 | Получение привычки по ID |
| `PATCH` | `/api/habits/{id}` | Bearer | 200 | Изменение привычки |
| `DELETE` | `/api/habits/{id}` | Bearer | 200 | Удаление привычки |
| `POST` | `/api/habits/{id}/mark` | Bearer | 201 | Отметка привычки выполненной |
| `GET` | `/api/habits/{id}/stats` | Bearer | 200 | Статистика привычки за месяц |
| `GET` | `/api/admin/users` | Bearer (admin) | 200 | Список всех пользователей |
| `DELETE` | `/api/admin/users/{id}` | Bearer (admin) | 200 | Удаление пользователя |
| `GET` | `/api/admin/users` | Bearer (admin) | 200 | Список всех пользователей |
| `DELETE` | `/api/admin/users/{id}` | Bearer (admin) | 200 | Удаление пользователя |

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
- `username` — обязательное, строка, только латинские буквы и цифры (`A-Z`, `a-z`, `0-9`), уникальное.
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
- `username` — только латинские буквы и цифры (`A-Z`, `a-z`, `0-9`), уникальное.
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

---

### POST `/api/categories`

Создание категории для текущего пользователя.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Тело запроса**
```json
{
  "name": "Учёба"
}
```

**Правила валидации**
- `name` — обязательное, строка (1..255).

**Успешный ответ** — `201 Created`
```json
{
  "id": 1,
  "name": "Учёба",
  "created_at": "2026-12-14 17:32:41"
}
```

**Ошибки**
- `401` — пользователь не авторизован.
- `422` — ошибка валидации (`errors.name`).

---

### GET `/api/categories`

Список категорий текущего пользователя.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Успешный ответ** — `200 OK`
```json
[
  {
    "id": 1,
    "name": "Учёба",
    "created_at": "2026-12-14 17:32:41"
  }
]
```

Если категорий нет — возвращается пустой массив `[]`.

**Ошибки**
- `401` — пользователь не авторизован.

---

### GET `/api/categories/{id}`

Получение категории по ID.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Успешный ответ** — `200 OK`
```json
{
  "id": 1,
  "name": "Учёба",
  "created_at": "2026-12-14 17:32:41"
}
```

**Ошибки**
- `401` — пользователь не авторизован.
- `403` — категория принадлежит другому пользователю.
- `404` — категория не найдена.

---

### PATCH `/api/categories/{id}`

Изменение названия категории. Доступно владельцу категории или администратору.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Тело запроса**
```json
{
  "name": "Новое название"
}
```

**Успешный ответ** — `200 OK`
```json
{
  "id": 1,
  "name": "Новое название",
  "created_at": "2026-12-14 17:32:41"
}
```

**Ошибки**
- `401` — пользователь не авторизован.
- `403` — категория принадлежит другому пользователю.
- `404` — категория не найдена.
- `422` — ошибка валидации (`errors.name`).

---

### DELETE `/api/categories/{id}`

Удаление категории. Доступно владельцу категории или администратору.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Успешный ответ** — `200 OK`
```json
{
  "message": "Категория удалена"
}
```

**Ошибки**
- `401` — пользователь не авторизован.
- `403` — категория принадлежит другому пользователю.
- `404` — категория не найдена.

---

### POST `/api/tasks`

Создание задачи.

**Тело запроса**
```json
{
  "title": "Сдать отчёт",
  "description": "Подготовить PDF",
  "due_date": "2026-12-20 18:00:00",
  "priority": "high",
  "category_id": 1
}
```

**Поля**
- `title` — обязательное, строка.
- `description` — обязательное, строка.
- `due_date` — обязательное, дата/время.
- `priority` — необязательное, `low|medium|high` (по умолчанию `low`).
- `category_id` — необязательное, ID своей категории или `null`.

**Успешный ответ** — `201 Created` (объект задачи).

**Ошибки**
- `401` — не авторизован.
- `422` — ошибка валидации (`errors.title`, `errors.description`, `errors.due_date`, `errors.priority`, `errors.category_id`).

---

### GET `/api/tasks`

Список задач текущего пользователя.

**Query-параметры (опционально)**
- `status` — `active` или `completed`
- `category_id` — ID категории
- `priority` — `low`, `medium` или `high`
- `due_date` — точная дата в формате `YYYY-MM-DD`

Параметры можно комбинировать.

Пример: `/api/tasks?status=active&category_id=1&priority=high&due_date=2026-12-20`

**Успешный ответ** — `200 OK` (массив задач).

**Ошибки**
- `401` — пользователь не авторизован.
- `422` — ошибка валидации фильтров (`errors.status`, `errors.category_id`, `errors.priority`, `errors.due_date`).

---

### GET `/api/tasks/{id}`

Получение задачи по ID. Доступ: владелец или админ.

**Ошибки:** `401`, `403`, `404`.

---

### PATCH `/api/tasks/{id}`

Частичное обновление задачи. Доступ: владелец или админ.

Можно передавать: `title`, `description`, `due_date`, `priority`, `category_id`, `status`.

При `status=completed` устанавливается `completed_at`; при `status=active` — `completed_at=null`.

**Успешный ответ** — `200 OK` (объект задачи).

**Ошибки:** `401`, `403`, `404`, `422` (в т.ч. `errors.request`, если нет данных для обновления).

---

### DELETE `/api/tasks/{id}`

Удаление задачи. Доступ: владелец или админ.

**Успешный ответ** — `200 OK`
```json
{
  "message": "Задача удалена"
}
```

**Ошибки:** `401`, `403`, `404`.

---

### POST `/api/tasks/{id}/mark`

Отмечает задачу выполненной (`status = completed`, устанавливается `completed_at`). Повторный вызов идемпотентен. Доступ: владелец или админ.

**Заголовки**
```text
Authorization: Bearer <token>
```

**Успешный ответ** — `200 OK` (объект задачи)

```json
{
  "id": 6,
  "category_id": null,
  "title": "Задача на отметку",
  "description": "Проверка mark",
  "due_date": "2026-12-25 10:00:00",
  "priority": "medium",
  "status": "completed",
  "created_at": "2026-12-14 18:30:33",
  "completed_at": "2026-12-14 15:30:33"
}
```

**Ошибки:** `401`, `403`, `404`.

---

### POST `/api/habits`

Создание привычки.

**Тело запроса**
```json
{
  "title": "Пить воду",
  "description": "2 литра в день",
  "frequency": "daily",
  "days_of_week": null,
  "category_id": 1
}
```

**Поля**
- `title` — обязательное, строка.
- `description` — обязательное, строка.
- `frequency` — необязательное, `daily|weekly|specific_days` (по умолчанию `daily`).
- `days_of_week` — необязательное, строка или `null` (для `specific_days` должно быть заполнено).
- `category_id` — необязательное, ID своей категории или `null`.

**Успешный ответ** — `201 Created` (объект привычки).

**Ошибки:** `401`, `422`.

---

### GET `/api/habits`

Список привычек текущего пользователя. Ответ `200 OK` — массив привычек.

---

### GET `/api/habits/{id}`

Получение привычки по ID. Доступ: владелец или админ. Ошибки: `401`, `403`, `404`.

---

### PATCH `/api/habits/{id}`

Частичное обновление привычки. Можно передавать: `title`, `description`, `frequency`, `days_of_week`, `category_id`.

**Успешный ответ** — `200 OK` (объект привычки).

**Ошибки:** `401`, `403`, `404`, `422` (в т.ч. `errors.request`, если нет данных для обновления).

---

### DELETE `/api/habits/{id}`

Удаление привычки. Доступ: владелец или админ.

**Успешный ответ** — `200 OK`
```json
{
  "message": "Привычка удалена"
}
```

**Ошибки:** `401`, `403`, `404`.

---

### POST `/api/habits/{id}/mark`

Отметка выполнения привычки за текущую дату. Тело запроса не требуется. Если отметка за сегодня уже есть — возвращается существующая (идемпотентно).

**Успешный ответ (новая отметка)** — `201 Created`
```json
{
  "message": "Привычка отмечена",
  "mark": {
    "id": 1,
    "habit_id": 3,
    "mark_date": "2026-12-14",
    "created_at": "2026-12-14 18:45:53"
  }
}
```

**Успешный ответ (уже отмечено)** — `200 OK`
```json
{
  "message": "Привычка уже отмечена за эту дату",
  "mark": {
    "id": 1,
    "habit_id": 3,
    "mark_date": "2026-12-14",
    "created_at": "2026-12-14 18:45:53"
  }
}
```

**Ошибки:** `401`, `403`, `404`.

---

### GET `/api/habits/{id}/stats`

Статистика выполнения привычки за месяц.

**Query-параметры**
- `month` — необязательный, формат `YYYY-MM` (по умолчанию текущий месяц).

Пример: `/api/habits/3/stats?month=2026-12`

**Успешный ответ** — `200 OK`
```json
{
  "habit_id": 3,
  "month": "2026-12",
  "frequency": "daily",
  "days_in_month": 31,
  "marked_count": 3,
  "completion_percent": 9.68
}
```

`completion_percent` считается как `marked_count / days_in_month * 100` (округление до 2 знаков).

**Ошибки:** `401`, `403`, `404`, `422` (некорректный `month`).


---

### GET `/api/admin/users`

Список всех пользователей. Доступ только для администратора (`is_admin = 1`).

**Заголовки**
```text
Authorization: Bearer <token>
```

**Успешный ответ** — `200 OK`
```json
[
  {
    "id": 26,
    "username": "adminbel",
    "email": "admin.belchenko@example.com",
    "is_admin": 1,
    "created_at": "2026-12-14 15:56:16"
  }
]
```

**Ошибки**
- `401` — пользователь не авторизован.
- `403` — недостаточно прав (пользователь не администратор).

---

### DELETE `/api/admin/users/{id}`

Удаление пользователя. Доступ только для администратора (`is_admin = 1`).

**Успешный ответ** — `200 OK`
```json
{
  "message": "Пользователь удалён"
}
```

**Ошибки**
- `401` — пользователь не авторизован.
- `403` — недостаточно прав (пользователь не администратор).
- `404` — пользователь не найден.
- `422` — нельзя удалить самого себя.

## Postman

Коллекция для реализованных эндпоинтов находится в каталоге [`postman/`](postman/):

- `postman/habits-api.postman_collection.json`
- `postman/habits-api.postman_environment.json`

Инструкция по импорту и запуску: [`postman/README.md`](postman/README.md).
