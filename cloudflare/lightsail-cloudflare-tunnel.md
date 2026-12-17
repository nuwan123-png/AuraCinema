# Optional: Hide Lightsail IP with Cloudflare Tunnel (100% Free, $0)

## Step 1: Create Tunnel in Cloudflare Dashboard
1. Go to **Zero Trust (one.dash.cloudflare.com) -> Networks -> Tunnels -> Create a tunnel**.
2. Choose **Cloudflared**, name it `auracinema-lightsail`, and copy the tunnel token.

## Step 2: Install on Lightsail Ubuntu 24.04 (SSH)
```bash
curl -L --output cloudflared.deb https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb
sudo dpkg -i cloudflared.deb && rm cloudflared.deb
sudo cloudflared service install YOUR_TUNNEL_TOKEN_HERE
sudo systemctl status cloudflared --no-pager
```

## Step 3: Add Public Hostnames in Cloudflare Tunnel Dashboard
1. Website (`yourdomain.com`) -> Type `HTTP` -> URL `127.0.0.1:8080`
2. .NET API (`api.yourdomain.com`) -> Type `HTTP` -> URL `127.0.0.1:5050`

## Step 4: Lock Lightsail Firewall (only after testing!)
In **AWS Lightsail -> Networking -> IPv4 Firewall**, keep **SSH (22)** and remove public **HTTP (80)** / **HTTPS (443)** so nobody can hit `52.77.13.48` directly.
