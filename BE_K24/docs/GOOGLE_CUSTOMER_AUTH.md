# Google sign-in for customers

This integration is for the customer area only. Admin login is unchanged.

## Configuration

Create a Google OAuth **Web application** client in Google Auth Platform. Add the frontend's exact origin (scheme, hostname and port, without a path) to Authorized JavaScript origins. This integration uses a GIS popup callback, so it does not require an OAuth redirect URI or client secret.

Set these values in the backend environment:

```dotenv
GOOGLE_CLIENT_ID=your-web-client-id.apps.googleusercontent.com
GOOGLE_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
GOOGLE_COOKIE_SECURE=false
GOOGLE_COOKIE_SAME_SITE=lax
```

Set the same public client ID as `VITE_GOOGLE_CLIENT_ID` in the frontend. Add the real HTTPS frontend origin to `GOOGLE_ALLOWED_ORIGINS` before deployment. Use `GOOGLE_COOKIE_SECURE=true` in production. Frontend and API should be on the same site (for example two subdomains of one registrable domain). Cross-site development requires `SameSite=None; Secure`; browsers may still block third-party cookies, so prefer a same-site setup.

After backing up the target database, apply the new migration that adds nullable unique `khach_hangs.google_id`. No existing user data is rewritten. This implementation does not run migrations or deploy automatically.

## API contract

All calls below use `withCredentials: true`, `X-Requested-With: XMLHttpRequest`, and the browser's configured Origin.

- `GET /api/client/auth/google/challenge`: returns `{status:true,nonce,expires_in}` and sets a 10-minute HttpOnly challenge cookie. Pass the nonce to GIS `initialize`.
- `POST /api/client/auth/google` with `{credential}`: verifies the Google ID token. A linked active customer receives the session result. A new customer receives HTTP 202 with `{status:false,next:"register",code:"registration_required",flow_token,profile:{ho_va_ten,email}}`. An unlinked existing email receives HTTP 409 with `next:"link"`, `code:"link_required"`, and the same flow/profile structure.
- `POST /api/client/auth/google/register` with `{flow_token,ho_va_ten,so_dien_thoai,cccd,ngay_sinh,dong_y_dieu_khoan:true}`: validates the required profile and minimum age of 16, creates the customer, then signs in.
- `POST /api/client/auth/google/link` with `{flow_token,password}`: verifies the existing customer's password before linking. It never links accounts by email alone.

Successful sign-in returns `{status:true,session:"cookie",message,user:{id,ho_va_ten,email}}` and a 7-day HttpOnly `cinema_client_session` cookie. The token is never returned in JSON. The frontend stores only a nonsecret session marker. Pending flows expire after 10 minutes, are bound to the browser's challenge cookie, and cannot be completed twice. Invalid/expired Google credentials return 401; expired profile/link flows return 410.

The client-cookie middleware forwards only the customer cookie to Sanctum on `/api/client/*`. Cookie-authenticated mutations require an allowed Origin and the AJAX header. Google auth endpoints require those checks even before login. Password-login success and logout clear the Google session cookie; Admin endpoints never use it. Legacy bearer-token clients remain supported.

Google-only accounts receive an unknown cryptographically random password to satisfy the existing non-null schema. Users may set a known password through the existing verified password-reset flow. No default/shared password is created.

## Validation

Run the isolated tests from `BE_K24`:

```powershell
php vendor/bin/phpunit tests/Feature/GoogleCustomerAuthTest.php tests/Feature/GoogleIdTokenVerifierTest.php tests/Feature/AccountQaValidationTest.php
```

The API tests mock Google at the verification boundary; verifier tests use a real RSA signature and local JWKS response without accessing Google. A real browser/account sign-in still needs the project's actual Client ID and authorized origins.

References: [Google setup](https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid), [ID token verification](https://developers.google.com/identity/gsi/web/guides/verify-google-id-token), [GIS JavaScript reference](https://developers.google.com/identity/gsi/web/reference/js-reference).
