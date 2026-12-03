# wassimo-identity

Authentication and authorization service for the Wassimo food-delivery platform.

**Stack:** Laravel 13 · PHP 8.3 · MySQL 8.4 · Redis 7 · Spatie Permission 6 · lcobucci/jwt (EdDSA)

## Responsibility

- User accounts (`users`, optional `restaurant_id` affiliation)
- Access JWTs (Ed25519, short-lived; carries roles, permissions and `restaurant_id`)
- Auth sessions and refresh tokens (`auth_sessions`, `refresh_tokens`, SHA-256 hashed, rotated, reuse detection)
- Roles and permissions (Spatie)

## Ports

| Service | Host port | Container port |
|---|---:|---:|
| Identity API (dev) | 9075 | 8000 |
| Identity API (prod) | 9076 | 8000 |
| MySQL | 3306 | 3306 |
| Redis | 6380 | 6379 |

## Quick start

```bash
docker network create wassimo-network
docker compose up -d
docker compose exec identity php artisan migrate --force
docker compose exec identity php artisan db:seed
curl localhost:9075/health
curl localhost:9075/v1/ready
```

## Environment

Copy `.env.example` to `.env` and configure DB/Redis/JWT. JWT keys are base64url raw Ed25519 bytes:

```bash
php artisan jwt:keys
```

Set `JWT_PRIVATE_KEY_PATH`, `JWT_PUBLIC_KEY_PATH`, `JWT_ISSUER`, `JWT_AUDIENCE`, `JWT_KID`, `JWT_TTL_MINUTES`, and `REFRESH_TOKEN_EXPIRATION`. Identity and gateway both allow 30 seconds of clock skew.

## API (v1)

Errors use RFC 7807 `application/problem+json`.

### Public

```http
POST /v1/auth/register
POST /v1/auth/login
POST /v1/auth/refresh
```

### Protected (Bearer token)

```http
GET    /v1/auth/me
POST   /v1/auth/logout
POST   /v1/auth/logout-all
GET    /v1/auth/tokens
DELETE /v1/auth/tokens/{id}
POST   /v1/auth/password/change
```

### Admin (Bearer token + permission)

```http
GET    /v1/roles
GET    /v1/permissions
GET    /v1/users
POST   /v1/users
GET    /v1/users/{id}
DELETE /v1/users/{id}
PUT    /v1/users/{id}/roles
PUT    /v1/users/{id}/permissions
PUT    /v1/users/{id}/restaurant
```

### Probes

```http
GET /health
GET /v1/ready
```

## Notes

- Access tokens include `sid` and `nbf`; refresh tokens are opaque, rotated, and session-bound.
- Rate limits: login 5/min per email + 20/min per IP, register 5/min per IP, refresh 30/min per IP.
- Contract: see `../wassimo-gateway/docs/contract.md`.

## Ops

- Run migrations as a release step: `php artisan migrate --force`.
- Generate/rotate JWT keys with `php artisan jwt:keys`; keep old verification keys configured until old access tokens expire.
- Scheduler prunes expired/revoked auth sessions (`routes/console.php`).
- Production runtime is FrankenPHP/Octane (`Dockerfile`); restart workers on deploy/config change.
