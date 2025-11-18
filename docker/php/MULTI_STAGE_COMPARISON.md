# Порівняння Multi-Stage Build Варіантів

## 📊 Огляд Варіантів

У нас є **3 варіанти** Dockerfile:

1. **Dockerfile** (оригінальний) - без multi-stage
2. **Dockerfile.multi-stage** - повний multi-stage з копіюванням extensions
3. **Dockerfile.multi-stage-simple** - спрощений multi-stage

---

## 1️⃣ Оригінальний Dockerfile

### Структура:
```
FROM php:8.3-fpm
├── Встановлення всіх залежностей
├── Компіляція extensions
├── Встановлення Composer
└── Копіювання коду
```

### Плюси:
- ✅ Простота
- ✅ Легко зрозуміти
- ✅ Працює завжди

### Мінуси:
- ❌ Великий образ (~800-1000 MB)
- ❌ Містить dev-інструменти (git, curl, zip)
- ❌ Composer залишається в образі
- ❌ Dev-залежності в vendor/

### Коли використовувати:
- Для швидкого прототипування
- Для локальної розробки (якщо не важливий розмір)
- Якщо потрібен Composer в runtime

---

## 2️⃣ Dockerfile.multi-stage (повний)

### Структура:
```
STAGE 1 (builder):
├── Всі інструменти для збірки
├── Компіляція extensions
├── Встановлення Composer
└── Встановлення vendor/

STAGE 2 (production):
├── Тільки runtime бібліотеки
├── Копіювання extensions з builder
├── Копіювання vendor/ (без dev)
└── Копіювання коду
```

### Плюси:
- ✅ Найменший образ (~350-400 MB)
- ✅ Немає dev-інструментів
- ✅ Немає Composer в production
- ✅ Немає dev-залежностей

### Мінуси:
- ⚠️ Складніше налаштувати
- ⚠️ Копіювання extensions може бути проблематичним
- ⚠️ Потрібно перевірити, що все працює

### Коли використовувати:
- Для production deployment
- Коли важливий розмір образу
- Коли потрібна максимальна безпека

### Потенційні проблеми:
1. **Extensions залежності**: Extensions можуть залежати від певних версій PHP
2. **Бібліотеки**: Runtime бібліотеки повинні відповідати компіляційним
3. **Конфігурація**: PHP конфігурація може відрізнятися

---

## 3️⃣ Dockerfile.multi-stage-simple (спрощений)

### Структура:
```
STAGE 1 (composer):
├── Тільки Composer
└── Встановлення vendor/

STAGE 2 (production):
├── Компіляція extensions (в production stage)
├── Видалення dev-пакетів після компіляції
├── Копіювання vendor/ з composer stage
└── Копіювання коду
```

### Плюси:
- ✅ Менший образ (~400-500 MB)
- ✅ Простіше налаштувати
- ✅ Немає проблем з копіюванням extensions
- ✅ Немає Composer в production
- ✅ Немає dev-залежностей

### Мінуси:
- ⚠️ Трохи більший образ, ніж повний multi-stage
- ⚠️ Компіляція extensions в production stage (але видаляємо dev-пакети)

### Коли використовувати:
- **Рекомендований варіант** для більшості випадків
- Коли потрібен баланс між простотою та оптимізацією
- Для production deployment

---

## 📊 Порівняння Розмірів Образів

| Варіант | Розмір | Dev-інструменти | Composer | Dev-залежності |
|---------|--------|-----------------|----------|----------------|
| Оригінальний | ~800-1000 MB | ✅ Так | ✅ Так | ✅ Так |
| Multi-stage (повний) | ~350-400 MB | ❌ Ні | ❌ Ні | ❌ Ні |
| Multi-stage (спрощений) | ~400-500 MB | ❌ Ні | ❌ Ні | ❌ Ні |

---

## 🎯 Який Варіант Вибрати?

### Для Development:
```yaml
# docker-compose.yml
php:
  build:
    dockerfile: docker/php/Dockerfile  # Оригінальний або development target
  volumes:
    - ./:/var/www  # Hot reload
```

### Для Production (рекомендовано):
```yaml
# docker-compose.prod.yml
php:
  build:
    dockerfile: docker/php/Dockerfile.multi-stage-simple
    target: production
  # volumes:
  #   - ./:/var/www  # НЕ монтуємо!
```

### Для Production (максимальна оптимізація):
```yaml
# docker-compose.prod.yml
php:
  build:
    dockerfile: docker/php/Dockerfile.multi-stage
    target: production
```

---

## 🔧 Як Тестувати Multi-Stage Build

### 1. Збірка production образу:
```bash
docker build \
  --target production \
  --build-arg APP_ENV=prod \
  -t nutriplan-api:prod \
  -f docker/php/Dockerfile.multi-stage-simple .
```

### 2. Перевірка розміру:
```bash
docker images nutriplan-api:prod
```

### 3. Перевірка вмісту:
```bash
# Запустити контейнер
docker run -it --rm nutriplan-api:prod bash

# Перевірити, що немає git
which git  # Повинно бути порожньо

# Перевірити, що немає composer
which composer  # Повинно бути порожньо

# Перевірити extensions
php -m | grep -E "redis|mongodb|memcached"

# Перевірити vendor
ls vendor/ | wc -l  # Кількість пакетів (без dev)
```

### 4. Тест функціональності:
```bash
# Запустити через docker-compose
docker-compose -f docker-compose.prod.yml up -d

# Перевірити health check
curl http://localhost:8080/api/health
```

---

## 💡 Best Practices

### 1. Використовуй .dockerignore

Обов'язково створіть `.dockerignore`:
```
.git
.gitignore
*.md
tests/
.env
```

### 2. Оптимізуй порядок інструкцій

**Погано**:
```dockerfile
COPY . .
RUN composer install
```

**Добре**:
```dockerfile
COPY composer.json composer.lock ./
RUN composer install
COPY . .
```

**Чому**: Docker кешує layers. Якщо код змінився, але `composer.json` не змінився, Docker використає кеш для `composer install`.

### 3. Використовуй build arguments

```dockerfile
ARG APP_ENV=prod
RUN if [ "$APP_ENV" = "prod" ]; then \
        composer install --no-dev; \
    fi
```

### 4. Мінімізуй кількість RUN команд

**Погано**:
```dockerfile
RUN apt-get update
RUN apt-get install -y package1
RUN apt-get install -y package2
```

**Добре**:
```dockerfile
RUN apt-get update && \
    apt-get install -y package1 package2 && \
    rm -rf /var/lib/apt/lists/*
```

**Чому**: Менше layers = менший образ.

---

## 🐛 Troubleshooting

### Проблема: Extensions не працюють після копіювання

**Причина**: Extensions можуть залежати від певних версій PHP або бібліотек.

**Рішення**: Використовуй `Dockerfile.multi-stage-simple` замість повного multi-stage.

### Проблема: Образ все ще великий

**Перевір**:
1. Чи є `.dockerignore`?
2. Чи використовується `--no-dev` для composer?
3. Чи видаляються dev-пакети після компіляції?

### Проблема: Build занадто довгий

**Причина**: Docker перебудовує всі layers.

**Рішення**: 
1. Оптимізуй порядок інструкцій
2. Використовуй build cache
3. Використовуй `--cache-from` в CI/CD

---

## 📚 Висновок

**Для навчального проекту**:
- Використовуй `Dockerfile.multi-stage-simple` для production
- Використовуй звичайний `Dockerfile` для development

**Для реального проекту**:
- Почни з `Dockerfile.multi-stage-simple`
- Якщо потрібна максимальна оптимізація - перейди на повний multi-stage
- Завжди тестуй обидва варіанти!

**Головне правило**: 
> Multi-stage build - це інструмент оптимізації. Використовуй його, коли це справді потрібно!

