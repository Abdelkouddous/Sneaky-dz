# ADR-001: Guest Checkout, Modular Monolith Boundaries, and Anti-Spam Rate Limiting

- **Status**: Accepted
- **Date**: 2026-10-25
- **Deciders**: Architect Agent, Core Engineering Team
- **Consulted**: Requirements Agent, Security Officer
- **Informed**: Code Agent, Test Agent

---

## 1. Context and Problem Statement

Sneaky DZ is an e-commerce platform offering premium streetwear and sneakers. To maximize conversion rates, customers must be able to complete purchases without mandatory account registration (Guest Checkout). 

However, introducing unauthenticated endpoints presents substantial architectural and operational challenges:
1. **Spam & Denial-of-Service Risk**: Public order creation endpoints (`POST /api/v1/orders`) can be exploited by automated bots for order spamming, ghost reservations, inventory depletion, or SMS/email gateway resource exhaustion.
2. **Order Lookup Privacy**: Guest users need to verify and track order status without authentication credentials, requiring secure access delegation that prevents order enumeration or unauthorized access.
3. **Modular Monolith Integrity**: The system must prevent architectural erosion (spaghetti dependencies) across domain boundaries (`Order`, `Identity`, `Catalog`, `Payment`). Cross-domain communication must strictly traverse public contract interfaces and Data Transfer Objects (DTOs).
4. **Zero-Day Security Vulnerabilities**: Recent CVE advisories (CVE-2026-109618 and CVE-2026-109619) require strict runtime constraints: PHP runtime must be `>= 8.3.36` or `>= 8.4.27` to prevent remote query injection and hash-collision resource exhaustion.

---

## 2. Decision Drivers

- **Conversion Optimization**: Eliminate sign-up friction for checkout.
- **Architectural Isolation**: Strict Modular Monolith domain boundaries enforced by architectural fitness functions (Deptrac).
- **Abuse Prevention**: Strict rate-limiting on unauthenticated order submissions without penalizing legitimate human shoppers.
- **Data Security**: Secure tokenized access to guest orders (`order_token`) avoiding sequential database ID exposure.
- **Security Compliance**: Runtime compatibility enforcing PHP `>= 8.3.36` / `>= 8.4.27` to mitigate CVE-2026-109618 and CVE-2026-109619.
- **A-SDLC Governance**: Adhere to Learning Mode (contracts, signatures, and type definitions only) and maintain WIP limit $\le$ 2 active tickets.

---

## 3. Considered Options

1. **Option A: Monolithic Active-Record Flow**
   - Controllers directly query Eloquent models across modules; guest validation inline.
   - *Rejected*: Leads to severe domain entanglement, untestable business logic, and broken modular boundaries.

2. **Option B: Distributed Microservices Architecture**
   - Separate Order Service microservice with dedicated database and event bus.
   - *Rejected*: Premature operational complexity, distributed transaction overhead (Saga pattern), and unnecessary infrastructure cost for current product scale.

3. **Option C: Contract-Driven Modular Monolith with Throttling & Tokenized Access (Selected)**
   - Domain logic encapsulated within `backend/src/Modules/{Domain}`.
   - Explicit service and repository contracts (`OrderServiceInterface`, `OrderRepositoryInterface`).
   - Strongly-typed DTO (`StoreOrderDTO`) decoupling HTTP requests from domain processing.
   - Rate limiting via dedicated `throttle:orders` limiter (5 requests/minute/IP).
   - Opaque UUID/hash `order_token` for safe guest retrieval.
   - Architectural verification via Deptrac rules.

---

## 4. Decision Outcome

### 4.1 Modular Monolith Directory Structure
The Order module is organized under `backend/src/Modules/Order/` following clean architecture principles within the modular monolith:

```text
backend/src/Modules/Order/
├── Controllers/
│   └── OrderController.php
├── DTOs/
│   └── StoreOrderDTO.php
├── Enums/
│   └── OrderStatus.php
├── Models/
│   ├── Order.php
│   └── OrderItem.php
├── Providers/
│   └── OrderServiceProvider.php
├── Repositories/
│   ├── Contracts/
│   │   └── OrderRepositoryInterface.php
│   └── OrderRepository.php
├── Requests/
│   └── StoreOrderRequest.php
├── Resources/
│   └── OrderResource.php
├── Routes/
│   └── api.php
└── Services/
    ├── Contracts/
    │   └── OrderServiceInterface.php
    └── OrderService.php
```

### 4.2 Contract Signatures

#### A. Service Contract (`Modules\Order\Services\Contracts\OrderServiceInterface`)
```php
namespace Modules\Order\Services\Contracts;

use Modules\Order\DTOs\StoreOrderDTO;
use Modules\Order\Models\Order;

interface OrderServiceInterface
{
    public function placeGuestOrder(StoreOrderDTO $dto): Order;

    public function getByToken(string $token): ?Order;
}
```

#### B. Repository Contract (`Modules\Order\Repositories\Contracts\OrderRepositoryInterface`)
```php
namespace Modules\Order\Repositories\Contracts;

use Modules\Order\Models\Order;

interface OrderRepositoryInterface
{
    public function create(array $orderData, array $items): Order;

    public function findByToken(string $token): ?Order;
}
```

#### C. Data Transfer Object (`Modules\Order\DTOs\StoreOrderDTO`)
Encapsulates sanitized, strongly-typed guest order attributes and line items.

```php
namespace Modules\Order\DTOs;

readonly class StoreOrderDTO
{
    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function __construct(
        public string $customerFirstName,
        public string $customerLastName,
        public string $customerEmail,
        public string $customerPhone,
        public string $shippingAddress,
        public string $shippingCity,
        public string $shippingZip,
        public string $paymentMethod,
        public array $items = [],
    ) {}

    public static function fromArray(array $data): self;

    public function toArray(): array;
}
```

### 4.3 Anti-Spam Rate Limiting Strategy

1. **Order Creation (`POST /api/v1/orders`)**:
   - Throttled using named rate limiter: `throttle:orders`.
   - Threshold: **5 requests per minute per IP address**.
   - HTTP 429 response on threshold breach with standard `Retry-After` header.
   - Configured in `OrderServiceProvider` using Laravel's `RateLimiter::for('orders', ...)`.

2. **Order Tracking Lookup (`GET /api/v1/orders/{token}`)**:
   - Protected by `throttle:api` (60 requests/minute/IP) to thwart brute-force order token harvesting.

```mermaid
sequenceDiagram
    autonumber
    actor Guest as Guest Customer
    participant Gateway as RateLimiter (throttle:orders)
    participant Ctrl as OrderController
    participant Req as StoreOrderRequest
    participant Svc as OrderServiceInterface
    participant Repo as OrderRepositoryInterface
    participant DB as Database (Orders / Items)

    Guest->>Gateway: POST /api/v1/orders (IP)
    alt Rate Limit Exceeded (> 5 req/min)
        Gateway-->>Guest: 429 Too Many Requests (Retry-After)
    else Rate Limit OK
        Gateway->>Ctrl: Dispatch Request
        Ctrl->>Req: validate()
        Req-->>Ctrl: StoreOrderDTO
        Ctrl->>Svc: placeGuestOrder(StoreOrderDTO)
        Svc->>Repo: create(orderData, items)
        Repo->>DB: INSERT orders & order_items
        DB-->>Repo: Order entity
        Repo-->>Svc: Order
        Svc-->>Ctrl: Order (with order_token)
        Ctrl-->>Guest: 201 Created (OrderResource JSON)
    end
```

### 4.4 Guest Security & Tracking via Cryptographic Token
- Direct access to sequential IDs (`id` or `order_number`) is barred for public read endpoints.
- Each guest checkout transaction automatically generates a cryptographically secure, unguessable `order_token` (UUID v4 / CSPRNG string).
- Tracking endpoint resolves strictly via `findByToken(string $token)`.

### 4.5 Security Vulnerability Constraints (PHP Runtime)
- `composer.json` enforces:
  ```json
  "require": {
      "php": "^8.3.36|^8.4.27"
  }
  ```
- **CVE-2026-109618**: Remote command/query injection vulnerability in legacy PHP CGI/SAPI handlers.
- **CVE-2026-109619**: Algorithmic complexity hash-collision DoS vulnerability in request parameter hashing.
- Mitigated by requiring patched patch-levels `>= 8.3.36` or `>= 8.4.27`.

### 4.6 Deptrac Boundary Isolation Rules
Cross-module communication must not breach encapsulation:
- Module `Order` internals (Models, Services, Repositories) cannot be directly instantiated or queried by other modules.
- Other modules (e.g., `Identity`, `Catalog`, `Payment`) may ONLY communicate through `Modules\Order\Services\Contracts\` and `Modules\Order\DTOs\`.

---

## 5. Consequences & Trade-offs

### Positive
- **Maximized Conversion**: Guests can purchase in seconds without account registration friction.
- **Spam Resilience**: 5 req/min/IP restriction blocks automated checkout script assaults and inventory locks.
- **Maintainable & Decoupled**: Clean interfaces allow mockability in Pest/PHPUnit tests and seamless refactoring.
- **CVE Hardening**: Eliminates risks from CVE-2026-109618 and CVE-2026-109619.

### Negative & Mitigations
- *Shared IP False Positives*: Large NAT gateways (e.g. shared university or corporate IP) could theoretically exhaust 5 req/min if multiple guests order simultaneously.
  - *Mitigation*: 5 orders/minute is sufficiently high for burst human checkouts from a single IP. An adaptive or captcha fallback can be appended in future iterations if telemetry shows false positives.
- *Lost Tracking Token*: If a guest loses their `order_token` and closes their browser, they cannot self-serve status tracking.
  - *Mitigation*: The `order_token` is included in transactional order confirmation emails and SMS receipts.

---

## 6. Governance & Learning Mode Compliance
- **WIP Limits**: Conforms to maximum 2 active Jira tickets.
- **Learning Mode**: Delivers type signatures, contracts, and architectural specs only. Business logic implementation is strictly deferred to the Code Agent.
