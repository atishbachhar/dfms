# DFMS License Activation

## Configuration

Set these values in the deployment `.env`; do not commit credentials:

- `LICENSE_SERVER_URL`: API base URL, default `http://localhost/license/api/v1` for local development.
- `LICENSE_PRODUCT_CODE`: product code registered with the license server, default `DFMS`.
- `LICENSE_API_KEY`: product-specific API key. The server uses this to authenticate requests and verify HS256 activation tokens.
- `LICENSE_TOKEN_SECRET`: private random value used to encrypt the locally stored license key and activation token. Alternatively configure `encryption.key`.
- `LICENSE_TOKEN_PUBLIC_KEY`: optional public key when the server issues RS256 tokens.
- `LICENSE_OFFLINE_GRACE_HOURS`: offline grace period, default 72.
- `LICENSE_VERIFICATION_INTERVAL`: online verification interval, default 24 hours.
- `LICENSE_SUPPORT_EMAIL` and `LICENSE_SUPPORT_URL`: optional activation support details.

Generate a secret with:

```sh
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Keep the configured encryption secret stable. Changing or losing it prevents decryption of credentials already stored for this installation. The license key is encrypted at rest; a keyed hash is stored for lookup.

Production license-server URLs must use HTTPS. HTTP is allowed only for localhost development.

## Database setup

Run the new migrations:

```sh
php spark migrate
```

They create `app_license` and `app_license_logs`. The installation UUID is created once in `writable/license-installation.json`; keep this per-installation file local and do not commit it.

## Activation and management

Open `/activate` to enter the license. Until a license is active, the license filter sends every browser page, including login and registration, to `/activate`, and API routes return HTTP 402. Only activation, the license pages, language switching and logout stay available.

Users with the `settings.manage` permission can open **Settings → License status** to recheck or deactivate the installation.
