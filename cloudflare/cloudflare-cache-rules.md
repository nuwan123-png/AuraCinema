# AuraCinema — Exact Cloudflare Free Tier Cache & Rate Limit Rules ($0)

These expressions are matched to your exact routes in `routes/web.php` and `routes/api.php`.

## Step 1: DNS Proxy (Orange Cloud)
1. Cloudflare Dashboard -> your domain -> **DNS -> Records**.
2. Turn **Proxied (Orange Cloud ON)** for your website domain and `api.yourdomain.com`.
3. Under **SSL/TLS -> Overview**, select **Full (strict)**.

## Step 2: Cache Rule 1 (TOP / Priority 1) — NEVER Cache Checkout, Auth, User, Admin
Go to **Caching -> Cache Rules -> Create rule**:
- **Rule name:** `Bypass Checkout Payments Auth Admin`
- **Custom filter expression** (click **Edit expression**):
  ```text
  contains(http.request.uri.path, "/checkout") or
  contains(http.request.uri.path, "/submit-receipt") or
  starts_with(http.request.uri.path, "/admin") or
  starts_with(http.request.uri.path, "/user") or
  starts_with(http.request.uri.path, "/api/v1/user") or
  starts_with(http.request.uri.path, "/api/v1/auth") or
  starts_with(http.request.uri.path, "/api/v1/admin") or
  starts_with(http.request.uri.path, "/api/v1/watch-history") or
  starts_with(http.request.uri.path, "/api/v1/watchlist") or
  starts_with(http.request.uri.path, "/api/v1/app-update-status")
  ```
- **Cache eligibility:** `Bypass cache`
- Click **Deploy**.

## Step 3: Cache Rule 2 (Below Rule 1) — Cache Public GET APIs at Colombo Edge
Go to **Caching -> Cache Rules -> Create rule**:
- **Rule name:** `Cache Public AuraCinema API`
- **Custom filter expression** (click **Edit expression**):
  ```text
  (http.request.method eq "GET") and
  (
    starts_with(http.request.uri.path, "/api/v1/ad-free") or
    starts_with(http.request.uri.path, "/api/v1/movies/") or
    starts_with(http.request.uri.path, "/api/v1/incomplete") or
    starts_with(http.request.uri.path, "/api/v1/app-config")
  ) and
  (not any(http.request.headers["authorization"][*] ne ""))
  ```
- **Cache eligibility:** `Eligible for cache`
- **Edge TTL:** `Use cache-control header if present, bypass cache if not`
- **Browser TTL:** `Respect origin TTL`
- Click **Deploy**.

## Step 4: Free Rate Limiting Rule for Checkout
Go to **Security -> WAF -> Rate limiting rules -> Create rule**:
- **Rule name:** `Limit AuraCinema Checkout`
- **Custom filter expression:**
  ```text
  ends_with(http.request.uri.path, "/checkout") or ends_with(http.request.uri.path, "/submit-receipt")
  ```
- **Characteristics:** `IP`
- **When rate exceeds:** `10 requests` per `10 seconds` (Laravel `throttle:10,1` enforces the per-minute limit!)
- **Action:** `Block` for `10 seconds`.
- Click **Deploy**.

## Step 5: Verify Cache Status (PowerShell)
Run twice:
```powershell
curl.exe -I https://yourdomain.com/api/v1/ad-free
```
- 1st time: `cf-cache-status: MISS`
- 2nd time: `cf-cache-status: HIT`

And check checkout is NEVER cached:
```powershell
curl.exe -I https://yourdomain.com/plans/monthly/checkout
```
- Must show `cf-cache-status: BYPASS` (or `DYNAMIC`) and `cache-control: no-store, ...`.
