# Horoshop test task

Тестове завдання — REST API для роботи з користувачами.

## Стек

- PHP 7.4
- Symfony 5.4
- MySQL 8
- Doctrine ORM
- Symfony Validator
- Symfony Security
- Nginx
- Docker / Docker Compose

## Запуск проєкту

Клонувати репозиторій:

```bash
git clone <repository-url>
cd horoshop
```
Створити локальний .env:
```bash
cp .env.example .env
```

Зібрати та запустити контейнери:

```bash
docker compose up -d --build
```

Встановити залежності:

```bash
docker compose exec php composer install
```

API буде доступне за адресою:

```text
http://localhost:8080
```

## База даних

Підключення до MySQL:

```dotenv
DATABASE_URL="mysql://horoshop:horoshop@mysql:3306/horoshop?serverVersion=8.0&charset=utf8mb4"
```

Для відновлення БД з дампу:

```bash
docker compose exec -T mysql mysql \
  -uhoroshop \
  -phoroshop \
  horoshop < database.sql
```

Також структуру БД можна створити через міграції:

```bash
docker compose exec php php bin/console doctrine:migrations:migrate
```

## Авторизація

Для API використовується Bearer Token.

Тестові токени:

```text
root-test-token
user-test-token
```

Приклад заголовка:

```text
Authorization: Bearer root-test-token
```

Токени задаються через змінні оточення:

```dotenv
API_ROOT_TOKEN=root-test-token
API_USER_TOKEN=user-test-token
API_USER_ID=2
```

`API_USER_ID` визначає користувача, до якого прив'язаний токен з роллю `user`.

### Права root

`root` може:

- GET — отримувати будь-якого користувача;
- POST — створювати користувачів;
- PUT — редагувати будь-якого користувача;
- DELETE — видаляти будь-якого користувача.

### Права user

`user` може:

- GET — отримувати тільки свого користувача;
- POST — створювати користувача;
- PUT — редагувати тільки свого користувача;
- DELETE — недоступний.

При спробі отримати або змінити чужого користувача повертається `403 Forbidden`.

## API

Усі операції виконуються через endpoint:

```text
/v1/api/users
```

### GET

Отримання користувача:

```bash
curl -X GET "http://localhost:8080/v1/api/users?id=2" \
  -H "Authorization: Bearer root-test-token"
```

Приклад відповіді:

```json
{
  "id": 2,
  "login": "dmytro",
  "phone": "11112222"
}
```

Якщо користувача не знайдено:

```json
{
  "error": "User not found."
}
```

### POST

Створення користувача:

```bash
curl -X POST "http://localhost:8080/v1/api/users" \
  -H "Authorization: Bearer root-test-token" \
  -H "Content-Type: application/json" \
  -d '{
    "login": "newuser",
    "phone": "12345678",
    "pass": "pass123"
  }'
```

При успішному створенні повертається статус:

```text
201 Created
```

Приклад відповіді:

```json
{
  "id": 6,
  "login": "newuser",
  "phone": "12345678"
}
```

Пароль у відповіді не повертається.

### PUT

Оновлення користувача:

```bash
curl -X PUT "http://localhost:8080/v1/api/users?id=2" \
  -H "Authorization: Bearer user-test-token" \
  -H "Content-Type: application/json" \
  -d '{
    "login": "dmytro",
    "phone": "87654321",
    "pass": "newpass"
  }'
```

Приклад відповіді:

```json
{
  "id": 2,
  "login": "dmytro",
  "phone": "87654321"
}
```

### DELETE

Видалення користувача:

```bash
curl -X DELETE "http://localhost:8080/v1/api/users?id=4" \
  -H "Authorization: Bearer root-test-token"
```

При успішному видаленні повертається:

```text
204 No Content
```

Для ролі `user` DELETE недоступний:

```text
403 Forbidden
```

## Валідація

Для вхідних даних використовуються Symfony Validator constraints.

Правила:

- `login` — обов'язкове поле, string, максимум 8 символів;
- `phone` — обов'язкове поле, string, максимум 8 символів;
- `pass` — обов'язкове поле, string, максимум 8 символів.

Приклад помилки валідації:

```json
{
  "errors": {
    "login": [
      "This value is too long. It should have 8 characters or less."
    ]
  }
}
```

## Робота з паролем

Пароль у відкритому вигляді в БД не зберігається.

Перед збереженням пароль хешується за допомогою bcrypt:

```php
password_hash($password, PASSWORD_BCRYPT);
```

У таблиці для `pass` використовується `VARCHAR(255)`, оскільки там зберігається вже хеш пароля.

Обмеження в 8 символів перевіряється для значення, яке приходить у запиті.

Пароль та його хеш не повертаються через API.

## Унікальний індекс

Згідно з умовами завдання для `login` та `pass` створений складовий унікальний індекс:

```text
UNIQUE(login, pass)
```

Оскільки пароль зберігається у вигляді bcrypt hash і кожен hash містить власний salt, однакові паролі можуть мати різні значення в БД.

Тому перевірка дубліката комбінації `login + пароль` додатково виконується на рівні застосунку через `password_verify()`.

## Обробка помилок

Помилки API повертаються у форматі JSON без stack trace.

Без Bearer Token:

```json
{
  "error": "Bearer token is required."
}
```

Невірний токен:

```json
{
  "error": "Invalid Bearer token."
}
```

Недостатньо прав:

```json
{
  "error": "Access denied."
}
```

Користувача не знайдено:

```json
{
  "error": "User not found."
}
```

Для непідтримуваного HTTP-методу повертається `405 Method Not Allowed` у форматі JSON.

Непередбачені помилки повертаються без технічного trace:

```json
{
  "error": "Internal server error."
}
```

## Додатково

У завданні для ролі `user` вказано доступ до POST, але одночасно зазначено, що користувач може працювати тільки в рамках свого користувача.

Для GET та PUT це перевіряється за `id`, пов'язаним з Bearer Token.

Для POST ще немає існуючого `id` користувача, з яким можна виконати таку перевірку, тому POST залишений доступним для ролі `user` відповідно до списку дозволених методів у завданні.

`id` користувача генерується базою даних автоматично.