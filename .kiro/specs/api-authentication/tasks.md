# Tasks

## Implementation Tasks

- [x] 1. Add HasApiTokens to User model
  - [x] 1.1 Import `Laravel\Sanctum\HasApiTokens` in `app/Models/User.php`
  - [x] 1.2 Add `HasApiTokens` to the `use` trait list alongside `HasFactory`, `Notifiable`, `HasRoles`

- [x] 2. Register routes/api.php in bootstrap/app.php
  - [x] 2.1 Create `routes/api.php` with the three route definitions (login public, logout and me behind `auth:sanctum`)
  - [x] 2.2 Add `api: __DIR__.'/../routes/api.php'` to the `withRouting()` call in `bootstrap/app.php`
  - [x] 2.3 Add the `AuthenticationException` handler inside `withExceptions()` in `bootstrap/app.php` to return a JSON 401 for `/api/*` routes

- [x] 3. Create App\Http\Controllers\Api\AuthController
  - [x] 3.1 Create the directory `app/Http/Controllers/Api/`
  - [x] 3.2 Create `app/Http/Controllers/Api/AuthController.php` with `login()`, `logout()`, and `me()` methods
  - [x] 3.3 Implement `login()`: validate email + password, attempt auth, create Sanctum token named after `User-Agent` (fallback `"api-token"`), return 200 with token and user payload (id, firstname, lastname, email, roles)
  - [x] 3.4 Implement `logout()`: delete `currentAccessToken()`, return 200 with message
  - [x] 3.5 Implement `me()`: return authenticated user's id, firstname, lastname, email, phone, and roles as array of strings with HTTP 200

- [x] 4. Write example-based unit tests
  - [x] 4.1 Create `tests/Feature/Api/AuthLoginTest.php` — test missing email returns 422, missing password returns 422, absent User-Agent falls back to "api-token" token name
  - [x] 4.2 Create `tests/Feature/Api/AuthLogoutTest.php` — test unauthenticated DELETE /api/logout returns 401 with message
  - [x] 4.3 Create `tests/Feature/Api/AuthMeTest.php` — test unauthenticated GET /api/me returns 401 with message, authenticated GET /api/me returns correct user fields

- [x] 5. Write property-based tests (100 iterations each)
  - [x] 5.1 Property 1 — random valid users login and receive token + user payload (id, firstname, lastname, email, roles array)
  - [x] 5.2 Property 2 — random invalid credential pairs return HTTP 422 with errors field
  - [x] 5.3 Property 3 — random User-Agent strings become the Sanctum token name on login
  - [x] 5.4 Property 4 — login with N pre-existing tokens yields exactly N+1 tokens, originals intact
  - [x] 5.5 Property 5 — logout with M tokens (M ≥ 2) deletes exactly the used token, leaving M-1 tokens
  - [x] 5.6 Property 6 — /api/me for random users with random roles returns all required fields and excludes password and remember_token
  - [x] 5.7 Property 7 — all API endpoints return Content-Type: application/json regardless of auth state or input
  - [x] 5.8 Property 8 — unauthenticated requests to /api/logout and /api/me return HTTP 401 with a message field

- [x] 6. Run the full test suite and verify all tests pass
  - [x] 6.1 Run `php artisan test --filter Api` and confirm all new tests pass with no failures
