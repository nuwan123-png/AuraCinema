# Load balancer notes

## Honest options
- **AWS ALB**: ~US$16–22/month plus traffic. Not free. It has no fixed IP, so it needs a real domain (CNAME/ALIAS). DuckDNS only does A records, so buy the `.lk` domain first.
- **Cloudflare (free)**: proxy + CDN + DDoS protection in front of the single server. Recommended before paying for an ALB. Add a second server later only when one server is really too busy.

## Already multi-server ready
Sessions and cache are in the database (`SESSION_DRIVER=database`, `CACHE_STORE=database`), so login locks and download limits are shared across servers. `trustProxies(at: '*')` is set. Health check: `GET /up`.

## Checklist before adding a second instance
1. `MEDIA_DISK=r2` — uploads must not live on one server's local disk.
2. `RUN_MIGRATIONS=false` on every instance except one.
3. Run the queue worker (trailer optimizer) on one instance only.
4. Security group: allow port 80 only from the ALB security group.
5. Target group health check path `/up`, success code 200.
6. Swap nginx config: `cp deploy/nginx.alb.conf docker/nginx.conf` and rebuild. It reads `X-Forwarded-Proto` from the ALB and exempts `/up` from the IP/host HTTPS redirect (otherwise health checks get 301 and targets show unhealthy). This file is untested — check `nginx -t` (the Docker build runs it) and the health check after deploying.
7. HTTPS: ACM certificate on the ALB listener 443; listener 80 redirects to 443.
