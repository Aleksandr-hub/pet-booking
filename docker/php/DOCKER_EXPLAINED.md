# Docker Multi-Stage Build - Детальне Пояснення

## 🎯 Що таке Multi-Stage Build?

Multi-stage build дозволяє використовувати кілька `FROM` інструкцій в одному Dockerfile. Кожен `FROM` починає новий "stage" (етап), який може використовувати попередній як базу.

**Головна ідея**: Використовуємо "жирний" образ для збірки, але копіюємо в фінальний образ тільки необхідні файли.

---

## 📊 Порівняння: До та Після

### ❌ Без Multi-Stage (поточний підхід)

```
Образ містить:
├── PHP 8.3-FPM (базовий образ ~200MB)
├── Git, curl, zip, unzip (dev інструменти ~50MB)
├── Composer (повний ~30MB)
├── Всі PHP extensions (компіляційні залежності)
├── vendor/ (з dev-залежностями)
└── Весь проект (включаючи .git, tests, docs)

Загальний розмір: ~800-1000 MB
```

### ✅ З Multi-Stage

```
STAGE 1 (builder - не попадає в фінальний образ):
├── PHP 8.3-FPM
├── Git, curl, zip (для збірки)
├── Composer
└── Встановлені vendor/

STAGE 2 (production - фінальний образ):
├── PHP 8.3-FPM (базовий ~200MB)
├── Тільки runtime бібліотеки (~20MB)
├── Скомпільовані PHP extensions (~10MB)
├── vendor/ (без dev-залежностей)
└── Тільки production код

Загальний розмір: ~350-400 MB (економія 50-60%!)
```

---

## 🔍 Детальний Розбір Multi-Stage Dockerfile

### STAGE 1: Builder

```dockerfile
FROM php:8.3-fpm AS builder
```

**Призначення**: Збірка та встановлення всіх залежностей.

**Що встановлюється**:
- Git, curl, zip - для завантаження та копіювання
- Всі компіляційні залежності (libpng-dev, libxml2-dev тощо)
- PHP extensions (компілюються тут)
- Composer (для встановлення vendor/)

**Чому важливо**:
- Тут компілюються extensions (потребують dev-пакетів)
- Тут встановлюються composer залежності
- Цей stage НЕ попадає в фінальний образ!

---

### STAGE 2: Production

```dockerfile
FROM php:8.3-fpm AS production
```

**Призначення**: Мінімальний production образ.

**Що копіюється з builder**:
```dockerfile
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
```
- Тільки скомпільовані extensions (не компілятори!)

```dockerfile
COPY --from=builder /var/www/vendor /var/www/vendor
```
- Тільки встановлені vendor пакети (без dev-залежностей, якщо використано `--no-dev`)

**Що встановлюється**:
- Тільки runtime бібліотеки (libpng16-16, libxml2 тощо)
- БЕЗ git, curl, zip, unzip (не потрібні в production)

**Результат**: Мінімальний, безпечний, швидкий образ.

---

### STAGE 3: Development

```dockerfile
FROM builder AS development
```

**Призначення**: Для локальної розробки.

**Що залишається**:
- Всі інструменти (git, curl, composer)
- Dev-залежності
- Можливість встановлювати нові пакети

**Коли використовувати**: Тільки для локальної розробки в Docker.

---

## 🚀 Як Використовувати

### Для Production:

```bash
docker build \
  --target production \
  --build-arg APP_ENV=prod \
  -t nutriplan-api:prod \
  -f docker/php/Dockerfile.multi-stage .
```

### Для Development:

```bash
docker build \
  --target development \
  --build-arg APP_ENV=dev \
  -t nutriplan-api:dev \
  -f docker/php/Dockerfile.multi-stage .
```

### В Docker Compose:

```yaml
php:
  build:
    context: .
    dockerfile: docker/php/Dockerfile.multi-stage
    target: production  # або development
    args:
      APP_ENV: ${APP_ENV:-prod}
```

---

## 💡 Ключові Концепції

### 1. `COPY --from=builder`

Копіює файли з попереднього stage:
```dockerfile
COPY --from=builder /var/www/vendor /var/www/vendor
```

**Важливо**: Копіюються тільки файли, не весь образ!

### 2. `AS builder` та `AS production`

Дають імена stages для посилань:
```dockerfile
FROM php:8.3-fpm AS builder
# ...
FROM php:8.3-fpm AS production
COPY --from=builder ...
```

### 3. Build Arguments

Дозволяють змінювати поведінку під час збірки:
```dockerfile
ARG APP_ENV=prod
RUN if [ "$APP_ENV" = "prod" ]; then \
        composer install --no-dev; \
    fi
```

---

## 🎯 Переваги Multi-Stage

### 1. Менший розмір образу
- **Без**: ~800-1000 MB
- **З multi-stage**: ~350-400 MB
- **Економія**: 50-60%

### 2. Більша безпека
- Менше поверхні атаки (немає git, curl, компіляторів)
- Менше вразливостей (менше пакетів)

### 3. Швидше розгортання
- Менший образ = швидше pull з registry
- Швидше старт контейнера

### 4. Чіткий поділ
- Builder stage - для збірки
- Production stage - для запуску
- Development stage - для розробки

---

## ⚠️ Важливі Моменти

### 1. .dockerignore

Обов'язково створіть `.dockerignore`:
```
.git
.gitignore
README.md
tests/
.dockerignore
Dockerfile
docker-compose.yml
.env
.idea
*.md
```

**Чому**: Щоб не копіювати непотрібні файли в образ.

### 2. Cache Layers

Docker кешує кожен `RUN` як окремий layer. Порядок важливий:

**Погано** (повільна збірка):
```dockerfile
COPY . .
RUN composer install
```

**Добре** (швидка збірка):
```dockerfile
COPY composer.json composer.lock ./
RUN composer install
COPY . .
```

**Чому**: Якщо код змінився, але `composer.json` не змінився, Docker використає кеш для `composer install`.

### 3. Composer --no-dev

Для production:
```bash
composer install --no-dev --optimize-autoloader
```

**Економія**: Dev-залежності (PHPUnit, PHPStan тощо) не потрапляють в production образ.

---

## 📝 Практичний Приклад

### Створення .dockerignore

```bash
# Створити файл
touch .dockerignore
```

```dockerignore
# Git
.git
.gitignore

# Documentation
*.md
docs/

# Tests
tests/
phpunit.xml
.phpunit.result.cache

# IDE
.idea/
.vscode/
*.swp
*.swo

# Environment
.env
.env.local
.env.*.local

# Docker
docker-compose.yml
Dockerfile
.dockerignore

# Cache
var/cache/*
var/log/*
!var/cache/.gitkeep
!var/log/.gitkeep

# Vendor (копіюється з builder stage)
vendor/
```

### Використання в CI/CD

```yaml
# .github/workflows/build.yml
- name: Build Docker image
  run: |
    docker build \
      --target production \
      --build-arg APP_ENV=prod \
      -t ${{ secrets.REGISTRY }}/nutriplan-api:${{ github.sha }} \
      -f docker/php/Dockerfile.multi-stage .
```

---

## 🔄 Коли Використовувати Multi-Stage?

> **💡 Важливо**: Детальне пояснення "Коли multi-stage дійсно потрібен?" дивись в [WHEN_MULTI_STAGE_NEEDED.md](./WHEN_MULTI_STAGE_NEEDED.md)

### ✅ Використовуй коли:
- Потрібен компілятор для збірки (Go, Rust, C extensions) - **ОБОВ'ЯЗКОВО**
- Потрібні dev-інструменти тільки для збірки
- Важливий розмір образу (production)
- Потрібен різний образ для dev/prod

### ❌ Не потрібен коли:
- Простий проект без компіляції
- Розмір образу не важливий
- Тільки один тип середовища
- Для PHP - може бути зайвим, якщо однаковий процес збірки на всіх середовищах

### 🤔 Для PHP:
- **Multi-stage не обов'язковий** (як для Go/Rust)
- **Корисний для оптимізації** (розмір, безпека)
- **Використовуй, якщо потрібна оптимізація production образу**

---

## 📚 Додаткові Ресурси

- [Docker Multi-Stage Builds Official Docs](https://docs.docker.com/build/building/multi-stage/)
- [Best Practices for Dockerfiles](https://docs.docker.com/develop/develop-images/dockerfile_best-practices/)
- [Docker Layer Caching](https://docs.docker.com/build/cache/)

---

## 🎓 Висновок

Multi-stage builds - це потужний інструмент для:
1. **Оптимізації** розміру образів
2. **Покращення безпеки** (менше поверхні атаки)
3. **Прискорення** розгортання
4. **Розділення** dev/prod середовищ

**Правило**: Використовуй builder для збірки, production для запуску!

