---
name: haber-backend
description: >-
  Haber backend architecture and coding standards for Service, Handler, Command,
  Messenger, Payment, Repository, and module boundaries. Complements api-controller
  (HTTP layer). Use when adding or changing business logic, integrations, async
  processing, or cross-cutting infrastructure — not for controllers/Request/Response.
globs:
  - "src/**/Service/**/*.php"
  - "src/**/Handler/**/*.php"
  - "src/**/Command/**/*.php"
  - "src/**/Message/**/*.php"
  - "src/**/MessageHandler/**/*.php"
  - "src/**/Repository/**/*.php"
  - "src/**/Entity/**/*.php"
  - "src/Payment/**/*.php"
  - "src/**/Builder/**/*.php"
  - "src/**/EventSubscriber/**/*.php"
  - "src/External/**/*.php"
---

# Haber Backend Architecture

## When to apply

Use this skill for **business logic and infrastructure** under `src/`:

- `Service/`, `Controller/Handler/`, `Command/`, `Message/`, `MessageHandler/`
- `Repository/`, `Entity/`, `Builder/`, `DTO/`
- `Payment/`, `External/{Vendor}/`
- Refactoring module boundaries, async flows, payment logic

**Do not use for HTTP endpoints.** For controllers, Request, Response, Factory, OpenAPI — use **`api-controller`** skill. That skill owns the request flow; this skill owns everything below Handler.

## Relationship with api-controller

```
HTTP layer (api-controller)          Application layer (this skill)
─────────────────────────           ──────────────────────────────
Controller                          Handler (orchestration, auth)
Request / Response / Factory   →    Service (business rules)
                                    Repository / Entity
                                    Command / MessageHandler
```

| Layer | Responsibility | Skill |
|-------|----------------|-------|
| Controller | Route, delegate, return JSON | `api-controller` |
| Handler | Auth, orchestrate Services, return Entity\|array | both |
| Service | Business logic, transactions | this |
| Repository | Queries, persistence | this |
| Factory | Entity\|array → Response DTO | `api-controller` |

**Handler** is the use-case entry point (Application layer). **Service** holds domain rules. Do not skip Handler to call Service from Controller in new code.

---

## Architecture model

Haber is a **modular monolith**: bounded contexts as top-level `src/{Module}/` packages, not a full Clean Architecture split.

### Principles (pragmatic, not dogmatic)

1. **Dependency direction**: `Controller → Handler → Service → Repository`. Never import Controller/Request/Response into Service.
2. **Module cohesion**: business rules live in the module that owns the data (`Debt`, `Product`, `User`). Shared utilities go to `Infrastructure`, not business logic.
3. **Extend via interfaces + DI tags** where behavior varies (see Payment `DiscountApplierInterface`). Do not introduce repository interfaces “for purity” without a second implementation.
4. **Doctrine Entity = persistence model**. Plain PHP Value Objects and Domain Events are introduced **only when they reduce complexity** — not by default on every field.
5. **Legacy is tolerated**: old `Api/Payload`, flat `Controller/`, auth in controllers exist. New code follows target layout; migrate old code when touching it.

### Target module layout

Aligned with `api-controller`:

```
src/{Module}/
├── Controller/Api/V1/     # HTTP controllers only — see api-controller
├── Controller/Handler/    # use-case orchestration (auth → Service)
├── Api/
│   ├── Request/            # input DTO + validation + OA\Schema
│   ├── Response/          # output DTO + OA\Schema
│   └── Factory/           # Entity|array → Response (*ResponseFactory)
├── Service/               # business logic
├── Command/               # CLI (Symfony Console)
├── Message/               # Messenger messages
├── MessageHandler/        # async consumers
├── Entity/                # Doctrine entities
├── Repository/            # custom Doctrine repositories
├── DTO/                   # internal data shapes (not API Request/Response)
├── Enum/
└── EventSubscriber/       # side-effects on Symfony events
```

**Do not** introduce a `Database/` wrapper folder (`Database/Entity/`, `Database/Repository/`). Entities and repositories live at module root: `{Module}/Entity/`, `{Module}/Repository/`.

**API DTOs live in `{Module}/Api/`** (`Request/`, `Response/`, `Factory/`), not under `Controller/Api/V1/`.

**Handlers live in `{Module}/Controller/Handler/`**, alongside HTTP controllers — not at module root `Handler/`.

**Legacy** (migrate on touch): module-root `Handler/`, `Controller/Api/V1/Payload|Response|Factory`, flat `Controller/`, `Api/Payload` → prefer the layout above.

### Modules

| Module | Owns | Notes |
|--------|------|-------|
| `User` | Auth, registration, profile, signatures | Keycloak integration |
| `Debt` | Debt, DebtHistory, registers, claims | Core domain |
| `Debtor` | Person contact/job/document data | CRM edits |
| `Product` | Product, Schedule, matrices | Tied to Debt |
| `Payment` | Payment building, discount strategies | Cross-cutting; prefer extending here |
| `CrmUser` | CRM employees, roles, person catalog | Large; avoid adding unrelated features |
| `Document` | Agreements, certificates, verification | PDF generation |
| `Wb` | Refinance (WebBankir) | Uses `AuthTrait` patterns |
| `Communication` | Touchpoints, templates, sequences | Grow from CrmUser comms |
| `Infrastructure` | Shared kernel: payments rail, messaging, Dadata, short links | **No new business rules** — extract to domain modules |
| `External/{Vendor}` | Third-party integrations (Mango, Nbki, Mindbox) | One vendor = one sub-module |

New integrations → `src/External/{Vendor}/`, never buried in `Infrastructure` or `CrmUser`.

---

## Layer rules

### Handler

- Orchestrates: auth check → call one or more Services → return `Entity`, `Entity[]`, or `array`.
- **No** Response building, **no** business rules beyond coordination.
- **No** direct HTTP types (`Request`, `JsonResponse`).
- Auth patterns (from `api-controller`):
  - LK user: `Security::getUser()` → `UnauthorizedException`
  - CRM: `CrmUserRoleService::hasAnyRole(...)` → `ForbiddenException`
  - Service token: `AuthTrait::requireServiceToken(...)`
  - Wb: `AuthTrait::requireAnyAuth(...)`

```php
// Handler returns domain/persistence object — never Response DTO
public function handle(CreateProductRequest $request): Product
{
    $user = $this->security->getUser();
    if (!$user instanceof User) {
        throw new UnauthorizedException();
    }
    return $this->createProductService->create($debt, $request->paymentCount);
}
```

### Service

- Business rules, invariants, transaction boundaries (`EntityManager::flush()` orchestration).
- May use multiple Repositories and other Services within the same bounded context.
- **Does not** import: `Request` (API), `Response`, `Factory`, `AbstractController`, OpenAPI attributes.
- **Never returns API Response DTOs.** Responses are assembled **only** in Factory (`{Module}/Api/Factory/`). Service returns `Entity`, `Entity[]`, internal `DTO`, or `void`/`scalar` when that is the use-case result.
- **One use-case = one Service class**, named by the action: `{Action}{Entity}Service` — e.g. `CreateResultCommunicationService`, `GetCommunicationsHistoryService`, `RemoveProductService`. Not a god-class like `ResultCommunicationService` with many public methods.
- **Prefer exactly one public method**, named briefly after the verb already in the class: `create()`, `get()`, `remove()`, `handle()` — never `createResultCommunication()` on a class already called `CreateResultCommunicationService`.
- Rare exceptions: closely related lifecycle of the same aggregate (e.g. `create` + `deactivate`) when splitting would be artificial — still no Response building, still no unrelated methods.
- Prefer **small, focused services** over god-services. Extract when a class has more than one reason to change.
- Long operations (>1 s, exports, bulk XML, external API batch) → dispatch a `Message`, return immediately.

```php
// ✅ Class = action; method = short verb
readonly class CreateCommunicationTouchService
{
    public function create(CreateCommunicationTouchDto $dto): CommunicationTouch { /* ... */ }
}

readonly class GetCommunicationsHistoryService
{
    public function get(?string $personId, ?string $debtId, int $limit, int $offset): CommunicationsHistoryResult { /* ... */ }
}

// ❌ Entity-named god service + redundant method name
class CommunicationTouchService
{
    public function createTouch(...): ... {}
    public function updateTouch(...): ... {}
}
```

### Repository

- Data access only: QueryBuilder, DQL, custom finders.
- **No** business rules (no “if status X then throw” — that belongs in Service).
- Prevent N+1: `JOIN FETCH` / explicit eager loading in query methods used by Services.
- Avoid `fetch=EAGER` on entity mappings; fetch in repository queries instead.
- Review generated migration SQL before applying.

### DTO

- Internal shapes between layers (`Payment/DTO/`, `{Module}/DTO/`).
- Distinct from API `Request`/`Response` (those live under `{Module}/Api/` per api-controller).
- Use `readonly` classes where the DTO is immutable.

---

## Extensibility patterns

Use these when adding **variant behavior** — the project already follows them in Payment.

### Strategy + tagged services

For interchangeable algorithms (discount types, payment detectors, import parsers):

```php
// Interface in {Module}/Contract/ or {Module}/
interface DiscountApplierInterface
{
    public function supports(DiscountStrategy $strategy): bool;
    public function apply(...): ?DiscountResult;
}

// Implementation tagged for collection injection
#[AutoconfigureTag('payment.discount_applier')]
final class ProductDiscountApplier implements DiscountApplierInterface { ... }

// Consumer resolves at runtime
public function __construct(
    #[TaggedIterator('payment.discount_applier')]
    private readonly iterable $appliers,
) {}
```

**When to add a new strategy**: new `PaymentType` or discount rule → new Applier class + tag. Do not extend a switch in `PaymentBuilder` if a strategy class is cleaner.

### Builder (fluent configuration)

`PaymentBuilder` — reference for complex multi-step object creation. Use when:
- many optional parameters
- immutable build result
- strategy resolution at build time (`resolveStrategyFor()`)

### Symfony EventSubscriber (side-effects)

For reactions to framework or application events (anomaly logging, webhooks, cache):

```php
#[AsEventListener(event: SomeEvent::class)]
// or implements EventSubscriberInterface
```

Use for **decoupled side-effects** (email, logging, notifications). Do not replace Service business logic with event chains for the happy path.

### Command (CLI)

`{Module}/Command/` — batch jobs, imports, sync with external systems. Reuse Service layer; Commands are thin entry points like Controllers.

---

## Payment module

Central point for payment creation and discount application. **Do not duplicate** payment/discount logic in other modules.

| Component | Role |
|-----------|------|
| `PaymentBuilder` | Builds and completes transactions; `resolveStrategyFor()` for auto strategy |
| `DiscountApplierInterface` | Strategy implementations (Product, Tools, WbRefinance) |
| `DiscountStrategy` | Enum of strategies |
| `PaymentResult` / `DiscountResult` | Internal DTOs |

Flows:
- **Callbacks / recurrent** → `PaymentBuilder::completePayment()` (auto strategy)
- **Manual bank / court** → `PaymentBuilder::build()` with explicit `withDiscount()`

When adding a new `PaymentType`: extend enum → applier or `resolveStrategyFor()` branch → update `CollectorTransactionHistoryService`, certificates if needed. See `.cursor/rules/payment-types-roadmap.mdc`.

---

## Symfony Messenger

Used for async: Kvell callbacks, NBKI XML generation, CRM exports, lifecycle messaging.

Rules:
- **>1 s or unreliable external I/O** → `Message` + `MessageHandler` with `#[AsMessageHandler]`
- Handlers call **Service** layer; keep handlers thin (like Controllers).
- Messages are simple DTOs in `{Module}/Message/`.
- Configure **separate transports** for critical vs non-critical workloads.
- Handlers must be **idempotent** (safe to retry).
- Use retry strategy with backoff; handle failures (DLQ / logging to Sentry).

`Infrastructure/Messaging/` — shared envelope builders and producers. Domain-specific handlers stay in their module.

---

## External integrations

Pattern for `src/External/{Vendor}/`:

```
External/{Vendor}/
├── Http/              # HTTP client (thin wrapper)
├── Service/           # vendor API orchestration
├── Controller/Api/V1/ # if exposed via API — follow api-controller
├── Controller/Handler/ # if exposed via API
├── Api/               # Request / Response / Factory
├── Command/           # sync jobs
├── Message/           # async jobs
├── Entity/            # vendor-specific persistence
├── Repository/        # when needed
└── DTO/               # internal shapes
```

- HTTP clients: no business rules; retry/timeout config only.
- Map vendor responses to internal DTOs/entities in Service, not in Controller.
- Webhook controllers: verify auth in Handler, process in Service.

---

## Security

| Concern | Approach |
|---------|----------|
| LK JWT | `Security::getUser()` in **Handler** |
| CRM JWT | `AuthorizationCrm` header + `CrmUserRoleService` in **Handler** |
| Service token | `AuthTrait` in Handler |
| SQL injection | Always `setParameter()`; never concatenate user input into DQL |
| Sensitive data | `#[SensitiveParameter]` on passwords/tokens; never log PII |
| Password hashing | `PasswordHasherInterface` |

**Voters** — preferred for new complex CRM permissions; existing `hasAnyRole()` in Handler is acceptable until refactored. Never put authorization logic in Controller (api-controller rule).

---

## PHP & code style

- **`declare(strict_types=1)`** — required in every new file; add when editing a file substantially.
- **PHP 8.2+**: `readonly` properties/classes, backed enums, constructor promotion, `match`.
- **Named arguments**: when a call has **more than 2 arguments**, use named args (all of them). Prefer `name: $value` on separate lines.

```php
// ✅ >2 args — named
$page = $this->repository->findHistoryPage(
    personId: $personId,
    debtId: $debtId,
    limit: $limit,
    offset: $offset,
);

// ✅ ≤2 args — positional is fine
$this->service->create($dto, $collector);
```

- **Typing**: explicit parameter and return types. Avoid `mixed`. For arrays, use `array` shapes in PHPDoc (`@param Product[]`, `@return array<string, int>`).
- **PSR-12** via PHP-CS-Fixer (`.php-cs-fixer.dist.php`) — after changes run `./app.sh php-fixer`, then `./app.sh psalm`.
- **Line wrapping**: prefer a **single line** when the result stays within **~150 characters** (method signatures, short calls like `$this->handler->handle(...)`, `return $this->createJsonResponse(...)`). Break to multiple lines only when the one-liner would exceed ~150 chars or hurt readability (many named args, nested arrays). Do not mechanically wrap every `__invoke` / `handle` call.
- **Naming**: reveal intent — `calculateOutstandingDebt()`, not `calc()`. One class, one responsibility.
- **Comments**: only for non-obvious business rules; code should be self-documenting.
- **Constructor injection only** — no setter injection. Dependencies `private readonly`.

---

## Doctrine

- Entities in `{Module}/Entity/`. Repositories in `{Module}/Repository/`.
- Repositories extend `ServiceEntityRepository`; custom queries as explicit methods (`findActiveByPersonId()`), not generic “do everything” repos.
- Transactions: flush at Service level when a use-case spans multiple writes.
- Migrations: always review SQL. Add indexes for columns used in WHERE/JOIN of frequent queries.
- **Migration filename timestamp**: use the **current** date-time in `VersionYYYYMMDDHHMMSS` (e.g. `Version20260715142230.php`). Do **not** invent placeholders with zeros (`…000000`, `…120000`) — Doctrine / `doctrine:migrations:diff` (or `generate`) already stamps real time; when creating a file manually, take `date +%Y%m%d%H%M%S` (or equivalent) so order matches reality.
- No soft-delete trait unless the module already uses it — do not introduce globally.

---

## Code quality

### After implementation (mandatory)

Always run and fix issues before finishing:

```bash
./app.sh php-fixer
./app.sh psalm
```

### Now (enforced / expected)

- PHP-CS-Fixer on `src/` via `./app.sh php-fixer`
- Psalm via `./app.sh psalm`
- Sentry for production errors
- Manual review of migrations

### New critical code (Payment, Debt calculations, Product lifecycle)

- Add **unit test** for the business rule when introducing non-trivial logic.
- Prefer testing Services and Appliers directly (fast, no HTTP).

### Roadmap (do not block features; adopt incrementally)

- PHPStan level 6+ in CI
- Functional tests for key API flows (via `api-controller` test plan)
- Security Voters for CRM role matrix
- Deptrac for module boundary enforcement

Do **not** require TDD or 80% coverage on every change — focus tests on payment, debt, and product invariants first.

---

## Anti-patterns

- Business logic in Controller or Handler (beyond orchestration and auth).
- Service importing API Request/Response/Factory/OpenAPI.
- Service returning API `Response` DTOs — mapping to Response belongs only in Factory.
- God-service named `{Entity}Service` with many public methods — split into `{Action}{Entity}Service` with one short public verb (`create`, `get`, `remove`) each (except rare related lifecycle pairs).
- New features in `Infrastructure/` that belong to `Debt`, `Payment`, `Product`, etc.
- New external integrations outside `External/{Vendor}/`.
- Duplicating discount/payment logic outside `Payment/`.
- `switch` on enum growing past ~3 cases for pluggable behavior — use Strategy + tag.
- Repository throwing domain exceptions or applying business filters beyond data scope.
- Introducing `App\Domain\` layer, repository interfaces, or Value Objects without a concrete pain point.
- Big-bang refactor of legacy `Api/Payload` → only migrate files you touch.

---

## Legacy migration

When editing an existing endpoint or service:

1. If controller lacks Handler → extract Handler, move auth there.
2. If controller builds Response inline → extract Factory under `Api/Factory/` (api-controller).
3. If `Api/Payload` → rename to `Api/Request/` with `#[Assert]` + `#[OA\Schema]`.
4. If Request/Response/Factory live under `Controller/Api/V1/` → move to `{Module}/Api/{Request,Response,Factory}/`.

One endpoint per PR when migrating; do not mix mass moves with feature work. Do **not** relocate `Entity/`/`Repository/` under `Database/`.

---

## Future evolution (opt-in)

Apply only when explicitly requested or when complexity justifies it:

| Pattern | When |
|---------|------|
| Value Objects (`Email`, `Money`) | Repeated validation logic across modules |
| Domain Events + async listeners | Multiple subscribers to the same business fact |
| Repository interfaces | Second implementation needed (cache, read replica adapter) |
| CQRS read models | Read path genuinely too heavy for entities |
| Clock interface (PSR-20) | Time-dependent logic needs testability |

Until then, keep the modular monolith shape: **Handler + Service + Repository + Strategy** is the default extension path.
