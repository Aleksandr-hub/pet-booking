# Getting Started with Pet Booking API

Цей гайд допоможе швидко підняти проект та почати працювати.

## 📋 Передумови

- Docker Desktop встановлений і запущений
- Git
- (Опціонально) PHP 8.3+ для локальної розробки

## 🚀 Швидкий старт

### 1. Запуск Docker контейнерів

```bash
# Перейти в директорію проекту
cd /Users/leleka/Projects/pet-booking

# Запустити всі сервіси
docker-compose up -d

# Перевірити, що всі контейнери запущені
docker-compose ps
```

### 2. Встановлення залежностей (якщо потрібно)

```bash
# Встановити залежності через Docker
docker-compose exec php composer install
```

### 3. Налаштування бази даних

```bash
# Створити базу даних
docker-compose exec php bin/console doctrine:database:create

# Запустити міграції (коли вони з'являться)
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

### 4. Налаштування JWT секретів

```bash
# Додати змінні у .env.local (або експортувати їх у контейнері)
echo "JWT_SECRET=ChangeMePlease" >> .env.local
echo "JWT_ACCESS_TTL=3600" >> .env.local        # 1 година
echo "JWT_REFRESH_TTL=2592000" >> .env.local    # 30 днів
echo "MAILER_DSN=null://null" >> .env.local     # У dev листи логуються

# Після зміни змінних перезапусти PHP-контейнер
docker-compose restart php
```

### 5. Перевірка роботи

Відкрийте в браузері або через curl:

```bash
# Health check
curl http://localhost:8080/api/health

# Readiness check
curl http://localhost:8080/api/health/ready

# Приклад реєстрації користувача
curl -X POST http://localhost:8080/api/auth/register \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@example.com","password":"StrongPass123","firstName":"Demo","lastName":"User"}'

# Логін та отримання JWT токенів
curl -X POST http://localhost:8080/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@example.com","password":"StrongPass123"}'

# Оновлення токенів (refresh)
curl -X POST http://localhost:8080/api/auth/refresh \
  -H 'Content-Type: application/json' \
  -d '{"refreshToken":"<refresh-token-from-login>"}'

# Отримання власного профілю
curl -X GET http://localhost:8080/api/users/me \
  -H 'Authorization: Bearer <access-token>'

# Оновлення профілю (імена та опціонально пароль)
curl -X PUT http://localhost:8080/api/users/me \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer <access-token>' \
  -d '{"firstName":"Jane","lastName":"Doe","currentPassword":"StrongPass123!","newPassword":"NewPass321!"}'

# Запит на скидання пароля
curl -X POST http://localhost:8080/api/auth/password/request-reset \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@example.com"}'

# Підтвердження скидання пароля
default_token="<token-from-email-or-logs>"
curl -X POST http://localhost:8080/api/auth/password/reset \
  -H 'Content-Type: application/json' \
  -d '{"token":"'"$default_token"'","newPassword":"NewStrong123"}'

# API Platform документація
open http://localhost:8080/api
```

### 6. Локалізація відповідей

- За замовчуванням API відповідає англійською (`en`)
- Для українських повідомлень додай заголовок `Accept-Language: uk` або `X-Locale: uk`
- Локалізуються як повідомлення помилок контролерів, так і валідаційні помилки форм
- Файли перекладів знаходяться у каталозі `translations/`

## 📊 Доступ до сервісів

| Сервіс | URL | Credentials |
|--------|-----|-------------|
| **API** | http://localhost:8080 | - |
| **API Docs (Swagger UI)** | http://localhost:8080/api/docs | - |
| **API Docs (ReDoc)** | http://localhost:8080/api/docs?spec_version=3 | - |
| **phpMyAdmin** | http://localhost:8081 | admin / secret |
| **RabbitMQ Management** | http://localhost:15672 | admin / secret |
| **Kafka UI** | http://localhost:8090 | - |
| **Elasticsearch** | http://localhost:9201 | - |
| **Centrifugo** | http://localhost:8001 | - |

## 🗄️ Підключення до баз даних

### MySQL

```bash
Host: localhost
Port: 3306
Database: pet_booking
User: pet_booking
Password: secret
```

### MongoDB

```bash
Host: localhost
Port: 27017
Database: pet_booking
User: pet_booking
Password: secret
```

### Redis

```bash
Host: localhost
Port: 6380  # Змінено з 6379 щоб уникнути конфлікту з іншими проектами
```

## 🔧 Корисні команди

### Docker

```bash
# Перезапустити всі контейнери
docker-compose restart

# Зупинити всі контейнери
docker-compose down

# Зупинити і видалити volumes (УВАГА: видалить дані з БД)
docker-compose down -v

# Подивитися логи
docker-compose logs -f php

# Подивитися логи конкретного сервісу
docker-compose logs -f mysql
```

### Symfony Console

```bash
# Виконати будь-яку Symfony команду
docker-compose exec php bin/console <command>

# Список всіх команд
docker-compose exec php bin/console list

# Очистити кеш
docker-compose exec php bin/console cache:clear
```

### Database

```bash
# Створити нову міграцію
docker-compose exec php bin/console make:migration

# Застосувати міграції
docker-compose exec php bin/console doctrine:migrations:migrate

# Скинути базу даних (УВАГА: видалить всі дані)
docker-compose exec php bin/console doctrine:database:drop --force
docker-compose exec php bin/console doctrine:database:create
```

### Testing

```bash
# Запустити всі тести
docker-compose exec php bin/phpunit

# Запустити тести з певної директорії
docker-compose exec php bin/phpunit tests/Unit

# Запустити конкретний тест
docker-compose exec php bin/phpunit tests/Unit/Domain/SomeTest.php

# Запустити з coverage
docker-compose exec php bin/phpunit --coverage-html var/coverage
```

### Code Quality

```bash
# PHP CS Fixer (коли буде встановлений)
docker-compose exec php vendor/bin/php-cs-fixer fix

# PHPStan (коли буде встановлений)
docker-compose exec php vendor/bin/phpstan analyse src
```

## 🎯 Наступні кроки

1. **Створити першу Entity**:
   ```bash
   docker-compose exec php bin/console make:entity User
   ```

2. **Створити API Resource**:
   ```bash
   docker-compose exec php bin/console make:entity --api-resource Recipe
   ```

3. **Створити Controller**:
   ```bash
   docker-compose exec php bin/console make:controller MyController
   ```

4. **Додати fixtures (тестові дані)**:
   ```bash
   docker-compose exec php bin/console make:fixtures
   docker-compose exec php bin/console doctrine:fixtures:load
   ```

## 🐛 Troubleshooting

### Порти зайняті

Якщо порти 8080, 3306, або інші вже зайняті:

1. Зупиніть сервіси, які використовують ці порти
2. Або змініть порти в `docker-compose.yml`

### Проблеми з правами доступу

```bash
# Надати права на запис
sudo chmod -R 777 var/
sudo chmod -R 777 config/jwt/
```

### Очистити Docker volumes

```bash
docker-compose down -v
docker volume prune -f
docker-compose up -d
```

## 📚 Корисні ресурси

- [Symfony Documentation](https://symfony.com/doc/current/index.html)
- [API Platform Documentation](https://api-platform.com/docs/)
- [Doctrine ORM Documentation](https://www.doctrine-project.org/projects/doctrine-orm/en/latest/)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)

## 💡 Проект демонструє

- ✅ REST API з API Platform
- ✅ JWT Authentication
- ✅ Docker & Docker Compose
- ✅ MySQL + MongoDB
- ✅ Redis для кешування
- ✅ RabbitMQ + Kafka для черг
- ✅ Elasticsearch для пошуку
- ✅ Centrifugo для WebSocket
- ✅ Clean Architecture
- ✅ SOLID Principles
- ✅ Design Patterns
- ✅ Unit & Integration Tests
- ✅ CI/CD готовність

---

**Щасливого кодингу! 🚀**

