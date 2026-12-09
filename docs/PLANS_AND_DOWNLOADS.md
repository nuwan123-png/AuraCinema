# Plans, download limits and login lock

## Plans
| Plan | Downloads | How |
|---|---|---|
| Free | `FREE_DOWNLOAD_LIMIT` (2) different movies/episodes per `FREE_DOWNLOAD_PERIOD` (month) | default for every account |
| Premium | Unlimited | `users.premium_until` is in the future |

Re-downloading an item already counted in the period is free. Guests cannot download (login required).

## Granting Premium
Admin → **Users** (`/admin/users`): search the user, Grant N days (extends from the current end date), Revoke, or Unlock a locked account.

## How the gate works
Pages and the API only expose keys (`1080p`, `720p`, `480p`, `stream`, `embed`, `telegram`, `ep-{id}`, `ep-{id}-tg`).
The real URL is resolved server-side after login + quota check:
- Web: `GET /movies/{movie}/download/{key}` (redirects)
- API: `POST /api/v1/movies/{movie}/download` `{key}` → `{url, downloads}` or 403 `limit_reached`
- Plan info: `GET /api/v1/user/plan`

Limits: the player/stream URL itself cannot be hidden from a determined user; the gate controls download buttons and counts.

## Login lock
3 wrong passwords → account locked 15 min (HTTP 429 `login_locked` with `retry_after` on the API). Unknown emails are tracked by cache so they cannot be probed. Admin Basic-auth locks per IP after 3 bad attempts. Note: anyone can lock a victim's account for 15 min by guessing wrong; keep the lock short.

## Deploy order
1. Ship the Shorebird patch (app falls back to legacy links if `download_options` is missing).
2. Deploy the website (runs migrations).
3. Deploy the .NET API (`dotnet publish`, restart `auracinema-api`).
4. Grant yourself Premium at `/admin/users`.
5. Once old app versions are gone, keep `LEGACY_DOWNLOAD_URLS=false`.
