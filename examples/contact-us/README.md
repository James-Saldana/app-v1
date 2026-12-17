# Contact Us (Kite example)

A complete "Contact Us" application built on Kite with no Composer packages.
It exercises the framework's request lifecycle end to end:

- `web` middleware group: session start, shared validation errors, CSRF token
- server-side validation through `ContactRequest` (a `FormRequest`)
- `flash('status')` success message, aged out after one request
- redirect back with `$errors` and `old('field')` on failure
- `api` group with `ForceJsonResponse`, `auth:api` and a named throttle limiter
- file-based rate limiting keyed by Bearer token or IP
- error views for 404, 419, 429, 500 and a generic fallback

## Layout

```
bootstrap/app.php        Builds the application and binds the HTTP kernel
config/                  app, session, auth, http (CSRF exceptions), ratelimit
public/index.php         Front controller
routes/web.php           GET/POST /contact
routes/api.php           POST /api/contact
src/Http/Kernel.php      Global middleware plus the web and api groups
src/Http/Controllers/    Web and API controllers (no validation try/catch)
src/Http/Requests/       ContactRequest
src/Providers/           Routes, contact log binding, named "api" limiter
src/Support/ContactLog   Appends submissions to storage/logs/contact.log
views/contact.php        Form using $errors, old(), csrf_field(), flash status
views/errors/            404, 419, 429, 500 and generic error pages
storage/                 logs, ratelimit counters, session files
```

## Run

```bash
cp .env.example .env
php -S 127.0.0.1:8000 -t public public/index.php
```

Open <http://127.0.0.1:8000/contact>.

## Web flow

1. `GET /contact` starts a session, generates `_token`, shares the empty
   `errors` bag and renders the form.
2. `POST /contact` (throttled to 10 requests per minute) verifies the CSRF
   token. A `ContactRequest` type-hint makes the container validate the input
   before the controller runs.
3. Invalid input throws `ValidationException`; the handler redirects back with
   `errors` and `_old_input` flashed, so `$errors->first('email')` and
   `old('name')` work on the next GET.
4. Valid input logs the message and redirects with a flashed `status`, shown
   once.

```bash
curl -c /tmp/kite.cookies -o /tmp/kite.page http://127.0.0.1:8000/contact
TOKEN=$(grep -o 'name="_token" value="[^"]*"' /tmp/kite.page | sed 's/.*value="//;s/"//')
curl -b /tmp/kite.cookies -c /tmp/kite.cookies -d "_token=$TOKEN" \
  -d 'name=Ada Lovelace' -d 'email=ada@example.com' \
  -d 'message=A long enough message for the contact form.' \
  -i http://127.0.0.1:8000/contact
```

## API flow

`POST /api/contact` requires the Bearer token from `API_TOKEN`
(`local-api-token` in `.env.example`).

```bash
curl -i -X POST http://127.0.0.1:8000/api/contact \
  -H 'Authorization: Bearer local-api-token' \
  -H 'Content-Type: application/json' \
  -d '{"name":"Ada","email":"ada@example.com","message":"Hello from the API!"}'
```

| Request | Response |
| --- | --- |
| valid payload | `201 {"message":"Contact message received.","data":{...}}` |
| invalid payload | `422 {"message":"The given data was invalid.","errors":{...}}` |
| missing/wrong token | `401 {"message":"Unauthenticated."}` |
| over the throttle limit | `429` with `X-RateLimit-*` and `Retry-After` |

`API_TOKEN` falls back to `auth.guards.api.token` in `config/auth.php`, and the
named `api` limiter (60 requests per 60 seconds) is registered in
`AppServiceProvider`.
