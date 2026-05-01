# Design Document

## API Authentication

### Overview

This design adds a token-based authentication API to the Laravel 12 EMR application using the already-installed Laravel Sanctum ^4.2. The feature exposes three JSON endpoints under the `/api` prefix:

- `POST /api/login` — issue a Sanctum bearer token
- `DELETE /api/logout` — revoke the current token
- `GET /api/me` — return the authenticated user's profile

The implementation requires creating `routes/api.php`, registering it in `bootstrap/app.php`, adding `HasApiTokens` to the `User` model, and writing a dedicated `App\Http\Controllers\Api\AuthController`. No new packages are needed.

---

### Architecture

The feature follows the standard Laravel API pattern:

```
Client (mobile / external)
        │
        │  HTTP + Bearer Token
        ▼
┌─────────────────────────────────────────┐
│  routes/api.php  (api middleware group) │
│                                         │
│  POST   /api/login    (public)          │
│  DELETE /api/logout   (auth:sanctum)    │
│  GET    /api/me       (auth:sanctum)    │
└──────────────┬──────────────────────────┘
               │
               ▼
┌──────────────────────────────────────────┐
│  App\Http\Controllers\Api\AuthController │
│  - login()                               │
│  - logout()                              │
│  - me()                                  │
└──────────┬───────────────────────────────┘
           │
           ▼
┌──────────────────────────────────────────┐
│  App\Models\User                         │
│  (HasApiTokens + HasRoles)               │
│                                          │
│  personal_access_tokens table (Sanctum)  │
└──────────────────────────────────────────┘
```

**Key architectural decisions:**

- A dedicated `routes/api.php` isolates API routes from web routes and avoids polluting `routes/web.php`, which already has ad-hoc `/api/*` webhook routes.
- `bootstrap/app.php` is updated to register `routes/api.php` via the `api:` key in `withRouting()`. Laravel 12 automatically applies the `api` middleware group (throttle, `SubstituteBindings`) and prefixes all routes with `/api`.
- The `sanctum` guard is used for protected routes via `auth:sanctum` middleware. No changes to `config/auth.php` are needed — Sanctum registers its own guard automatically.
- Token names are set to the `User-Agent` header value (falling back to `"api-token"`) to aid in identifying which client issued a token.
- The `User` model gains `HasApiTokens` from Sanctum. The existing `HasRoles` trait from Spatie is already present.

---

### Components and Interfaces

#### 1. `routes/api.php`

```php
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('logout', [AuthController::class, 'logout']);
    Route::get('me',        [AuthController::class, 'me']);
});
```

All routes are automatically prefixed with `/api` by Laravel's routing configuration.

#### 2. `bootstrap/app.php` — route registration

Add the `api` key to `withRouting()`:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',   // <-- add this
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

#### 3. `App\Models\User` — add `HasApiTokens`

```php
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;
    // ...
}
```

#### 4. `App\Http\Controllers\Api\AuthController`

**`login(Request $request): JsonResponse`**
- Validates `email` (required, email) and `password` (required, string).
- Attempts credential check via `Auth::attempt()`.
- On failure: returns `422` with `errors` field.
- On success: creates a Sanctum token named after `User-Agent` (fallback `"api-token"`), returns `200` with `token` and `user` payload.

**`logout(Request $request): JsonResponse`**
- Calls `$request->user()->currentAccessToken()->delete()`.
- Returns `200` with `message`.

**`me(Request $request): JsonResponse`**
- Returns `200` with the authenticated user's `id`, `firstname`, `lastname`, `email`, `phone`, and `roles` (array of role name strings).
- Sensitive fields (`password`, `remember_token`) are already excluded by the `$hidden` array on the `User` model.

#### 5. Exception handler — JSON 401 for API routes

Laravel 12's exception handler must be configured to return JSON for unauthenticated requests on `/api/*` routes. This is done in `bootstrap/app.php` inside `withExceptions()`:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->render(function (AuthenticationException $e, Request $request) {
        if ($request->is('api/*')) {
            return response()->json(['message' => $e->getMessage()], 401);
        }
    });
})
```

---

### Data Models

No new database tables are required. Sanctum's `personal_access_tokens` table is already present (installed with `laravel/sanctum ^4.2`).

#### `personal_access_tokens` (Sanctum — existing)

| Column        | Type         | Notes                              |
|---------------|--------------|------------------------------------|
| id            | bigint PK    |                                    |
| tokenable_type| varchar      | `App\Models\User`                  |
| tokenable_id  | bigint       | FK → users.id                      |
| name          | varchar      | Set to `User-Agent` or `api-token` |
| token         | varchar(64)  | SHA-256 hash of the plain token    |
| abilities     | text         | JSON array, defaults to `["*"]`    |
| last_used_at  | timestamp    | Updated on each authenticated req  |
| expires_at    | timestamp    | null = non-expiring                |
| created_at    | timestamp    |                                    |
| updated_at    | timestamp    |                                    |

#### Login response payload

```json
{
  "token": "<plain-text-bearer-token>",
  "user": {
    "id": 1,
    "firstname": "Jane",
    "lastname": "Doe",
    "email": "jane@example.com",
    "roles": ["doctor"]
  }
}
```

#### Profile (`/api/me`) response payload

```json
{
  "id": 1,
  "firstname": "Jane",
  "lastname": "Doe",
  "email": "jane@example.com",
  "phone": "+2348012345678",
  "roles": ["doctor"]
}
```

---

### Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

#### Property 1: Successful login returns required fields for any valid user

*For any* user with valid credentials, a POST to `/api/login` SHALL return HTTP 200 with a non-empty `token` string and a `user` object containing `id`, `firstname`, `lastname`, `email`, and `roles` as an array.

**Validates: Requirements 1.1**

---

#### Property 2: Invalid credentials always produce a 422 with errors

*For any* credential pair where the email does not match a user or the password is incorrect, a POST to `/api/login` SHALL return HTTP 422 with an `errors` field present in the JSON body.

**Validates: Requirements 1.2**

---

#### Property 3: Token name matches User-Agent for any header value

*For any* non-empty `User-Agent` string sent with a valid login request, the newly created Sanctum token's `name` SHALL equal that `User-Agent` string. When the header is absent, the token name SHALL be `"api-token"`.

**Validates: Requirements 1.4**

---

#### Property 4: Each login issues exactly one new token without revoking existing ones

*For any* user with N pre-existing Sanctum tokens, a successful login SHALL result in exactly N+1 tokens in the database, with all N original tokens still present and valid.

**Validates: Requirements 1.5**

---

#### Property 5: Logout deletes only the current token, leaving others intact

*For any* user with M active tokens (M ≥ 2), calling DELETE `/api/logout` with one of those tokens SHALL delete exactly that token, leaving M-1 tokens in the database, all of which remain valid.

**Validates: Requirements 2.1, 2.3**

---

#### Property 6: Profile response contains all required fields and excludes sensitive ones

*For any* authenticated user with any combination of roles, a GET to `/api/me` SHALL return HTTP 200 with `id`, `firstname`, `lastname`, `email`, `phone`, and `roles` (array of strings) present, and SHALL NOT contain `password` or `remember_token` keys anywhere in the response body.

**Validates: Requirements 3.1, 3.3**

---

#### Property 7: All API responses carry Content-Type: application/json

*For any* request to any `/api/*` endpoint (login, logout, me) — regardless of authentication state or input validity — the response SHALL include a `Content-Type` header containing `application/json`.

**Validates: Requirements 5.3**

---

#### Property 8: Unauthenticated requests to protected routes always return 401 with a message

*For any* request to `/api/logout` or `/api/me` made without a valid Sanctum bearer token, the API SHALL return HTTP 401 with a JSON body containing a `message` field.

**Validates: Requirements 2.2, 3.2, 5.1**

---

### Error Handling

| Scenario | HTTP Status | Response Shape |
|---|---|---|
| Valid login | 200 | `{ token, user }` |
| Invalid credentials | 422 | `{ message, errors: { email: [...] } }` |
| Missing required fields | 422 | `{ message, errors: { field: [...] } }` |
| Unauthenticated on protected route | 401 | `{ message }` |
| Validation failure (general) | 422 | `{ message, errors }` |

**Validation errors** are returned automatically by Laravel's `FormRequest` / `Validator` when the request expects JSON (detected via `Accept: application/json` or the `api` middleware group's `ForceJsonResponse` behavior).

**Authentication errors** on `/api/*` routes are intercepted in `bootstrap/app.php`'s exception handler to ensure a JSON `401` is returned instead of a redirect.

**No try/catch blocks** are needed in the controller — Laravel's exception handler manages all unhandled exceptions. The controller stays thin.

---

### Testing Strategy

The project uses PHPUnit with `RefreshDatabase`. Tests live in `tests/Feature/`. The existing test suite follows the pattern of creating models, acting as a user, and asserting HTTP responses.

**Property-based testing library:** This project uses PHPUnit directly (no PBT library like Hypothesis). Property tests are implemented as loops over randomly generated inputs (100 iterations minimum), following the pattern already established in the existing test suite (e.g., `RisReportCreationTest`).

#### Unit tests (example-based)

- `POST /api/login` with missing `email` → 422 with `errors.email`
- `POST /api/login` with missing `password` → 422 with `errors.password`
- `DELETE /api/logout` without auth → 401 with `message`
- `GET /api/me` without auth → 401 with `message`
- `GET /api/me` with valid token → 200 with correct user fields
- `POST /api/login` with absent `User-Agent` → token name is `"api-token"`

#### Property tests (100 iterations each)

Each test is tagged with a comment referencing the design property.

| Test | Property | Iterations |
|---|---|---|
| Random valid users can login and receive token + user payload | Property 1 | 100 |
| Random invalid credential pairs return 422 with errors | Property 2 | 100 |
| Random User-Agent strings become the token name | Property 3 | 100 |
| Login with N pre-existing tokens yields N+1 total | Property 4 | 100 |
| Logout with M tokens leaves M-1 tokens intact | Property 5 | 100 |
| Random users with random roles: /api/me returns all fields, no sensitive data | Property 6 | 100 |
| All endpoints return Content-Type: application/json | Property 7 | 100 |
| Unauthenticated requests to protected routes return 401 + message | Property 8 | 100 |

**Tag format:** `// Feature: api-authentication, Property {N}: {property_text}`
