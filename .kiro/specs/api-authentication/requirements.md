# Requirements Document

## Introduction

This feature adds a token-based authentication API to the EMR application, enabling mobile and external clients to authenticate securely using Laravel Sanctum. The API exposes three endpoints: login (issue a token), logout (revoke the current token), and a profile endpoint to retrieve the authenticated user's details. All endpoints return JSON responses and are served under the `/api` prefix via a dedicated `routes/api.php` file.

## Glossary

- **API**: The HTTP JSON interface consumed by mobile and external clients.
- **Auth_Controller**: The controller responsible for handling login, logout, and profile requests at `App\Http\Controllers\Api\AuthController`.
- **Client**: A mobile app or external system that communicates with the API.
- **Sanctum**: Laravel Sanctum ^4.2, the token-based authentication package already installed in the application.
- **Token**: A plain-text bearer token issued by Sanctum upon successful login, used to authenticate subsequent requests.
- **User**: An instance of `App\Models\User`, identified by email and password, with roles managed by Spatie Laravel Permission.

## Requirements

### Requirement 1: Login

**User Story:** As a Client, I want to authenticate with my email and password, so that I receive a token I can use for subsequent API requests.

#### Acceptance Criteria

1. WHEN a POST request is made to `/api/login` with a valid `email` and `password`, THE Auth_Controller SHALL return a JSON response containing a `token` (plain-text bearer token), the authenticated `user` object (id, firstname, lastname, email, roles), and an HTTP 200 status code.
2. WHEN a POST request is made to `/api/login` with an invalid `email` or incorrect `password`, THE Auth_Controller SHALL return a JSON response with an `errors` field describing the failure and an HTTP 422 status code.
3. WHEN a POST request is made to `/api/login` with a missing `email` or missing `password` field, THE Auth_Controller SHALL return a JSON response with a `message` field and an `errors` field listing the missing fields, and an HTTP 422 status code.
4. THE Auth_Controller SHALL name the issued Sanctum token using the value of the `User-Agent` request header, falling back to the string `"api-token"` when the header is absent.
5. WHEN a POST request is made to `/api/login` with a valid `email` and `password`, THE Auth_Controller SHALL issue exactly one new Sanctum token per request without revoking existing tokens.

---

### Requirement 2: Logout

**User Story:** As a Client, I want to revoke my current token, so that my session is terminated and the token can no longer be used.

#### Acceptance Criteria

1. WHEN an authenticated DELETE request is made to `/api/logout`, THE Auth_Controller SHALL delete the current access token used to authenticate the request and return a JSON response with a `message` field and an HTTP 200 status code.
2. IF an unauthenticated request is made to `/api/logout`, THEN THE API SHALL return a JSON response with a `message` field and an HTTP 401 status code.
3. THE Auth_Controller SHALL only revoke the specific token used in the current request, leaving any other active tokens for the same User intact.

---

### Requirement 3: Authenticated User Profile

**User Story:** As a Client, I want to retrieve the profile of the currently authenticated user, so that I can display user information and enforce role-based access in the mobile app.

#### Acceptance Criteria

1. WHEN an authenticated GET request is made to `/api/me`, THE Auth_Controller SHALL return a JSON response containing the authenticated User's `id`, `firstname`, `lastname`, `email`, `phone`, and `roles` (as an array of role name strings), with an HTTP 200 status code.
2. IF an unauthenticated request is made to `/api/me`, THEN THE API SHALL return a JSON response with a `message` field and an HTTP 401 status code.
3. THE Auth_Controller SHALL exclude the `password`, `remember_token`, and any other hidden attributes from the `/api/me` response.

---

### Requirement 4: API Routes Registration

**User Story:** As a developer, I want a dedicated `routes/api.php` file registered with the application, so that all API routes are isolated from web routes and served under the `/api` prefix with the correct middleware.

#### Acceptance Criteria

1. THE Application SHALL register a `routes/api.php` file that maps the login, logout, and profile endpoints.
2. THE `routes/api.php` file SHALL apply the `api` middleware group to all routes defined within it.
3. WHILE a request is authenticated via a Sanctum token, THE Application SHALL resolve the authenticated User through the `sanctum` guard.
4. THE login endpoint SHALL be accessible without authentication middleware.
5. THE logout and profile endpoints SHALL be protected by the `auth:sanctum` middleware.

---

### Requirement 5: JSON Error Responses

**User Story:** As a Client, I want all error responses to be in JSON format, so that my application can parse and handle errors consistently.

#### Acceptance Criteria

1. WHEN any request to an API route results in an authentication failure, THE API SHALL return a JSON response with a `message` field and an HTTP 401 status code.
2. WHEN any request to an API route results in a validation failure, THE API SHALL return a JSON response with a `message` field, an `errors` field, and an HTTP 422 status code.
3. THE API SHALL include a `Content-Type: application/json` header in all responses from the `/api/*` routes.
