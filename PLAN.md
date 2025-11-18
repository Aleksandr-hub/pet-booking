# Pet Booking API – Development Plan

## ✅ Completed
- Infrastructure: Docker stack, PHP 8.4, services
- Domain layer: User entity, value objects (`Email`, `PasswordHash`, `UserId`)
- Repository pattern: `UserRepositoryInterface` + Doctrine implementation
- Application layer: Register user use case
- Presentation layer: REST endpoint `POST /api/auth/register`
- Authentication: login endpoint issuing JWT access/refresh tokens
- Authentication: refresh endpoint with rotation & token persistence
- Authentication: logout endpoint (refresh token invalidation)
- Authentication: password reset flow (request + confirm)
- Database: migration for `users` table
- Testing foundation: unit (value objects, use case), integration (Doctrine repository), functional (`/api/auth/register`, `/api/auth/login`)
- Localization: Translator enabled with English/Ukrainian responses and locale negotiation
- User profile endpoints: GET `/api/users/me`, PUT `/api/users/me` (names & password rotation)

## 🚧 In Progress
- Documentation & cleanup (readme endpoints, usage examples)
- Verification of migration execution on all environments

## 🧭 Next Steps
1. Booking domain deep dive  
   - Проаналізувати модулі booking у `backend-hf` (бронювання номерів, тарифи, оплати)  
   - Виділити ключові сервіси, схеми БД, черги/кеші  
   - Вибрати першу фічу для рефакторингу/покриття тестами  
   - Підготувати нотатки/cheat sheet по архітектурі

2. GraphQL module  
   - Introduce GraphQL stack (API Platform GraphQL or webonyx/graphql-php)  
   - Expose sample query (e.g., user profile)  
   - Mutation example (register user via GraphQL)

3. Observability & tooling  
   - Logging/monitoring setup  
   - API docs refinement (OpenAPI descriptions)

4. Microservices evolution strategy  
   - Фіксуємо bounded contexts після завершення booking/інші домени  
   - Визначаємо сервіси-кандидати (наприклад, `Booking`, `Availability`, `Payments`)  
   - Плануємо контрактну взаємодію (REST/GraphQL, події, Kafka/RabbitMQ)  
   - Готуємо інфраструктуру деплою (окремі репо або mono-repo з автономними сервісами)

## 📝 Later / Nice to Have
- Domain events & async processing (welcome email, notifications)
- Caching (query results, Redis integration)
- Rate limiting & security hardening
- Performance tests and profiling

> План оновлюється в міру просування: додаємо нові деталізовані задачі та відмічаємо завершені блоки.

