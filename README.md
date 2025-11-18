# Pet Booking API

**Modern Pet Booking Platform API** built with Symfony 7.3 and full production-ready stack.

This project is designed to demonstrate comprehensive knowledge of:
- Backend Architecture & Design Patterns
- REST API Development
- Database Management (SQL & NoSQL)
- Caching Strategies
- Message Queues & Event-Driven Architecture
- Real-time Communications
- Docker & CI/CD
- Testing & Quality Assurance

---

## 🛠 Technology Stack

### Core Framework
- **PHP 8.4** - Latest PHP with all modern features
- **Symfony 7.3** - Modern, enterprise-grade PHP framework

### Databases
- **MySQL 8.0** - Primary relational database
- **MongoDB 7** - Document storage for analytics & flexible data

### Caching
- **Redis 7** - Primary cache, sessions, rate limiting
- **Memcached** - Additional caching layer

### Message Brokers & Queues
- **RabbitMQ 3** - Task queues, async processing
- **Apache Kafka** - Event streaming, high-throughput messaging

### Search & Analytics
- **Elasticsearch 8** - Full-text search, complex queries

### Real-time Communication
- **Centrifugo 5** - WebSocket server for real-time notifications

### Infrastructure
- **Docker & Docker Compose** - Containerization
- **Nginx** - Web server & reverse proxy

---

## 🏗 Architecture & Design Patterns

### Architectural Patterns
- **Hexagonal Architecture (Ports & Adapters)**
- **Domain-Driven Design (DDD)** principles
- **CQRS** (Command Query Responsibility Segregation)
- **Event-Driven Architecture**

### Design Patterns Implemented
- **Repository Pattern** - Data access abstraction
- **Factory Pattern** - Object creation
- **Strategy Pattern** - Algorithm selection
- **Observer Pattern** - Event handling
- **Decorator Pattern** - Request/Response enhancement
- **Adapter Pattern** - External service integration
- **Builder Pattern** - Complex object construction
- **Singleton Pattern** - Service management

### SOLID Principles
- ✅ Single Responsibility Principle
- ✅ Open/Closed Principle
- ✅ Liskov Substitution Principle
- ✅ Interface Segregation Principle
- ✅ Dependency Inversion Principle

---

## 📦 Project Structure

```
pet-booking/
├── config/                    # Application configuration
│   ├── packages/             # Bundle configurations
│   ├── routes/               # Routing definitions
│   └── services.yaml         # Dependency injection
├── docker/                   # Docker configurations
│   ├── php/                 # PHP-FPM setup
│   ├── nginx/               # Nginx configuration
│   ├── mysql/               # MySQL settings
│   └── centrifugo/          # WebSocket server config
├── src/
│   ├── Application/         # Application layer (DTOs, Services)
│   ├── Domain/              # Domain layer (Entities, Value Objects)
│   ├── Infrastructure/      # Infrastructure (Repositories, Adapters)
│   ├── Presentation/        # Presentation layer (Controllers, API)
│   └── Kernel.php
├── tests/                   # Unit, Integration, Functional tests
├── migrations/              # Database migrations
└── docker-compose.yml       # Docker orchestration
```

---

## 🚀 Getting Started

### Prerequisites
- Docker Desktop installed
- Docker Compose v2+
- Git

### Installation

1. **Clone the repository** (or create it from scratch)
```bash
cd /Users/leleka/Projects/pet-booking
```

2. **Start Docker services**
```bash
docker-compose up -d
```

3. **Install dependencies**
```bash
docker-compose exec php composer install
```

4. **Run database migrations**
```bash
docker-compose exec php bin/console doctrine:migrations:migrate
```

5. **Configure JWT secrets** (for authentication)
   - Add the following variables to your `.env.local` (or export them in the container):
     ```bash
     echo "JWT_SECRET=ChangeMePlease" >> .env.local
     echo "JWT_ACCESS_TTL=3600" >> .env.local        # 1 hour
     echo "JWT_REFRESH_TTL=2592000" >> .env.local    # 30 days
     echo "MAILER_DSN=null://null" >> .env.local     # Logs emails in dev
     ```
   - Restart the PHP container if values were added after it was running.

### Verify Installation
```bash
curl http://localhost:8080/api/health
```

---

## 🔗 Service Endpoints

| Service | URL | Purpose |
|---------|-----|---------|
| API | http://localhost:8080 | Main application |
| RabbitMQ UI | http://localhost:15672 | Queue management (admin/secret) |
| Kafka UI | http://localhost:8090 | Kafka monitoring |
| Elasticsearch | http://localhost:9200 | Search engine |
| Centrifugo | http://localhost:8001 | WebSocket API |

---

## 🌐 Localization

- Supported locales: `en` (default) and `uk`
- Error and validation messages are translated through Symfony's Translator component
- Send `Accept-Language: uk` or `X-Locale: uk` to receive Ukrainian responses; falls back to English otherwise
- Translation resources live in `translations/` (`messages.*.yaml`, `validators.*.yaml`)

---

## 📚 API Documentation

### Authentication

| Method | Path | Status | Notes |
|--------|------|--------|-------|
| POST | `/api/auth/register` | ✅ Implemented | Create a new user |
| POST | `/api/auth/login` | ✅ Implemented | Returns JWT access & refresh tokens |
| POST | `/api/auth/refresh` | ✅ Implemented | Rotate refresh token, issue new pair |
| POST | `/api/auth/logout` | ✅ Implemented | Invalidate current refresh token |
| POST | `/api/auth/password/request-reset` | ✅ Implemented | Send password reset token (15 min TTL) |
| POST | `/api/auth/password/reset` | ✅ Implemented | Reset password with one-time token |

### Users
- **GET** `/api/users/me` - ✅ Returns authenticated user profile
- **PUT** `/api/users/me` - ✅ Update profile (names, optional password rotation)
- **GET** `/api/users/{id}` - Get specific user

### Recipes
- **GET** `/api/recipes` - List recipes (paginated, filtered)
- **POST** `/api/recipes` - Create recipe
- **GET** `/api/recipes/{id}` - Get recipe details
- **PUT** `/api/recipes/{id}` - Update recipe
- **DELETE** `/api/recipes/{id}` - Delete recipe
- **GET** `/api/recipes/search` - Full-text search

### Meal Plans
- **POST** `/api/meal-plans/generate` - Generate personalized plan
- **GET** `/api/meal-plans` - List user's plans
- **GET** `/api/meal-plans/{id}` - Get plan details
- **PUT** `/api/meal-plans/{id}` - Modify plan
- **DELETE** `/api/meal-plans/{id}` - Delete plan

### Notifications (Real-time via WebSocket)
- **WS** `/connection/websocket` - WebSocket connection
- Events: `notification.created`, `meal-plan.ready`, `recipe.updated`

---

## 🧪 Testing

### Run All Tests
```bash
docker-compose exec php bin/phpunit
```

### Unit Tests
```bash
docker-compose exec php bin/phpunit tests/Unit
```

### Integration Tests
```bash
docker-compose exec php bin/phpunit tests/Integration
```

### Functional Tests (API)
```bash
docker-compose exec php bin/phpunit tests/Functional
```

### Code Coverage
```bash
docker-compose exec php bin/phpunit --coverage-html var/coverage
```

---

## 🔍 Key Topics Covered

### 1. **API Design**
- RESTful principles
- Resource naming conventions
- HTTP methods & status codes
- API versioning
- Rate limiting
- Pagination & filtering
- HATEOAS principles

### 2. **Authentication & Authorization**
- JWT (JSON Web Tokens)
- OAuth2 flow
- Refresh tokens
- Role-based access control (RBAC)
- API key authentication
- Security best practices

### 3. **Database**
- **MySQL**: Relations, indexes, query optimization
- **MongoDB**: Document structure, aggregation pipeline
- Transactions & ACID
- Database normalization
- N+1 query problem & solutions

### 4. **Caching**
- Cache-aside pattern
- Write-through cache
- Cache invalidation strategies
- Redis data structures (Strings, Hashes, Lists, Sets, Sorted Sets)
- Cache stampede prevention

### 5. **Message Queues**
- **RabbitMQ**: Exchange types, routing, dead letter queues
- **Kafka**: Topics, partitions, consumer groups
- At-least-once vs exactly-once delivery
- Event sourcing patterns
- Saga pattern for distributed transactions

### 6. **Real-time Features**
- WebSocket protocol
- Pub/Sub pattern
- Connection management
- Broadcasting to channels

### 7. **Search**
- Full-text search with Elasticsearch
- Analyzers & tokenizers
- Relevance scoring
- Faceted search
- Autocomplete

### 8. **Docker**
- Multi-container applications
- Dockerfile best practices
- Docker Compose orchestration
- Volumes & networking
- Container optimization

### 9. **CI/CD**
- Automated testing
- Code quality checks (PHPStan, PHP CS Fixer)
- Deployment strategies
- GitHub Actions workflows

---

## 🎯 Common Questions & Solutions

### Q: How do you handle concurrency in meal plan generation?

**A:** We use distributed locks with Redis to prevent race conditions:
```php
$lock = $redisClient->acquire('meal-plan:generate:' . $userId, 30);
try {
    // Generate meal plan
} finally {
    $lock->release();
}
```

### Q: How do you optimize database queries?

**A:** 
1. Database indexes on frequently queried columns
2. Eager loading to avoid N+1 problems
3. Query result caching with Redis
4. Database query profiling with Symfony Profiler
5. Read replicas for read-heavy operations

### Q: Explain your caching strategy

**A:**
- **L1 Cache**: APCu (in-memory, per-process)
- **L2 Cache**: Redis (shared, persistent)
- **L3 Cache**: Memcached (shared, volatile)
- TTL strategy based on data volatility
- Cache tags for efficient invalidation

### Q: How do you ensure API security?

**A:**
- JWT authentication with short expiry
- HTTPS only in production
- Rate limiting per endpoint
- Input validation & sanitization
- CORS configuration
- SQL injection prevention (prepared statements)
- XSS protection
- CSRF tokens for state-changing operations

### Q: How would you scale this application?

**A:**
1. **Horizontal Scaling**: Multiple PHP-FPM containers behind load balancer
2. **Database**: Read replicas, sharding by user ID
3. **Caching**: Redis Cluster for distributed cache
4. **Queues**: Kafka partitioning for parallel processing
5. **CDN**: Static assets & API responses
6. **Microservices**: Split into Recipe Service, User Service, MealPlan Service

---

## 🔧 Development Tools

### Code Quality
```bash
# Run PHPStan (static analysis)
docker-compose exec php vendor/bin/phpstan analyse src

# Fix code style
docker-compose exec php vendor/bin/php-cs-fixer fix
```

### Database Migrations
```bash
# Create new migration
docker-compose exec php bin/console make:migration

# Run migrations
docker-compose exec php bin/console doctrine:migrations:migrate

# Rollback
docker-compose exec php bin/console doctrine:migrations:migrate prev
```

### Debugging
```bash
# View logs
docker-compose logs -f php

# Clear cache
docker-compose exec php bin/console cache:clear
```

---

## 📊 Performance Benchmarks

Target metrics:
- API response time: < 100ms (p95)
- Database queries: < 50ms
- Cache hit ratio: > 90%
- Concurrent users: 10,000+
- Meal plan generation: < 3s

---

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

---

## 📝 License

MIT License - Feel free to use for learning and development purposes.

---

## 👨‍💻 Author

Created as a comprehensive project demonstrating:
- Modern PHP & Symfony development
- Production-ready architecture
- Full technology stack integration
- Best practices & design patterns

