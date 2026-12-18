# CBVH Device Check-in — project context (read this first)

This file gives any AI or developer the whole picture. Keep it up to date when decisions change.
No secrets here: keys and tokens live only in `.env`.

## 1. Goal (why this exists)
CBVH (Cambodia) has office Wi-Fi on **Cisco Meraki** (HQ: CW9164I, MR46, MR56, MR36, MR76; one old MR52 out of support) plus some **Ruijie RG-AP840-L** APs.
Some devices connect to the wrong department's router/Wi-Fi and slow the internet down. IT can see devices by IP, often just "iPhone", but **not who owns them**.
They must **never cut off top management or VIP customers by mistake**.
**Goal:** put an owner name on every Wi-Fi device, keyed by **MAC address**, so IT can safely limit or block the right devices.

## 2. Key design decisions (and why)
| Decision | Why |
|---|---|
| A Telegram Mini App, where staff register once and then tap once per device | Everyone already uses Telegram, and it works on iOS, Android and PC. Telegram gives a verified identity (id, name, @username). |
| **MAC is the device's identity**, not IP | IPs change every day through DHCP. The MAC stays the same. |
| The MAC comes from the **Meraki Dashboard API** (look up the request IP and get the MAC) | Browsers, Telegram and any web page can never read a MAC. Only the network gear knows it. |
| The app must be reached **directly on the office LAN** (internal DNS to a private IP + HTTPS) | Only then does the server see the device's **private IP**, which Meraki can match. |
| Cloudflare Tunnel is **for UI testing only** | Through Cloudflare, every device shows the office's single public IP, so there is no private IP and no MAC. |
| HTTPS uses the company **Sectigo wildcard `*.cbvh66.com`** (CA-issued, the key is in a passwordless PFX) | Telegram on phones refuses self-signed certificates. **The certificate expires on 12 Feb 2027.** |
| The owner name is written into Meraki (`clients/provision`) **keeping the existing policy** | Renaming must never remove a VIP **Allow list**, a block or a group policy. If the policy is unusual (e.g. "Different policies by SSID"), the name is skipped. |
| There is no Telegram webhook | The bot only opens the Mini App (BotFather menu button), so Telegram never needs to reach the LAN server. |
| A check-in is a **log**, and one person can have **many devices** | Agreed with the user (2026-12-18). There is no "one device per person" rule. |
| `/admin` is **open** to anyone on the office network | Agreed for now. Add a login later if needed. |

## 3. Flow
1. A user opens the bot, which is the Mini App at `https://checkin.cbvh66.com`.
2. **First time:** they enter their real name and an optional department (`POST /api/register`). **Later devices:** one tap (`POST /api/checkin`).
3. The server verifies Telegram `initData` (HMAC with the bot token, max age 24h) and checks that the IP is in `OFFICE_CIDRS`.
4. `DeviceRegistrar` asks the MAC lookup chain (Meraki first, then Ruijie) for that IP's MAC. Meraki answers from the **local copy** `meraki_clients` (refreshed every minute by `meraki:sync-clients`) when it was synced within `MERAKI_CACHE_MAX_AGE`; only if nothing fresh matches does it call the Meraki API live (and stores the result). It upserts the device by MAC and logs a check-in.
5. If a MAC is found, a **queued job** `NameDeviceInMeraki` writes the owner name into Meraki (throttled to 2 jobs/s by the `meraki-writes` limiter; on HTTP 429 it waits for Retry-After); `naming_note` shows `queued` until it runs. If not, the device is saved as **"MAC pending"** and `devices:resolve-macs` retries every 5 min.
6. **Devices without Telegram:** the Mini App's "Get a code" gives a 6-character code (valid 15 min, single use), which is typed at `/pair` on that device.
7. If the same MAC is later registered by someone else, the device moves to the new owner.

## 4. Code map
- `app/Support/TelegramInitData.php`: verify and sign initData
- `app/Http/Middleware/OfficeNetworkOnly.php`: office CIDR check, with a message that shows the caller's IP
- `app/Http/Controllers/Api/MiniAppController.php`: session, register, checkin, pairing-code
- `app/Http/Controllers/PairController.php` (`/pair`), `AdminController.php` (`/admin`, `/admin/export` CSV)
- `app/Services/DeviceRegistrar.php`: record a device and check-in, resolve pending devices, queue the naming job
- `app/Jobs/NameDeviceInMeraki.php`: background name write (RateLimited `meraki-writes`, defined in `AppServiceProvider`; releases on 429; `retryUntil` 2h, `maxExceptions` 5)
- `app/Models/MerakiClient.php`: local copy of Meraki's client list (IP -> MAC)
- `app/Services/MacLookup/`: `MacLookup` interface, `MerakiLookup` (local copy first, then live GET clients?ip= with exact match; `syncNetwork` with Link-header paging; GET policy; POST provision; 429 -> `RateLimitedException`), `RuijieLookup` (**placeholder**), `ChainLookup`
- `app/Console/Commands/`: `meraki:sync-clients` (scheduled every minute), `devices:resolve-macs` (scheduled every 5 min), `meraki:lookup {ip}` (read-only live diagnostic, writes nothing)
- `config/checkin.php`: all settings. Tables: `people`, `devices` (MAC is unique), `checkins`, `pairing_codes`, `meraki_clients` (unique network_id+mac; rows not synced for a day are removed), `jobs` (queue)
- Views: `miniapp`, `pair`, `admin`, `not-office` (plain CSS, using Telegram theme colours; no npm build needed)

## 5. Settings (.env names only)
`TELEGRAM_BOT_TOKEN`, `TELEGRAM_INIT_DATA_MAX_AGE`, `OFFICE_CIDRS`, `DISPLAY_TIMEZONE` (Asia/Phnom_Penh), `PAIRING_CODE_TTL_MINUTES`, `MAC_LOOKUP_DRIVERS` (meraki,ruijie), `MERAKI_API_KEY`, `MERAKI_NETWORK_IDS`, `MERAKI_TIMESPAN`, `MERAKI_SYNC_TIMESPAN` (300), `MERAKI_CACHE_MAX_AGE` (180), `MERAKI_WRITE_NAMES`, `QUEUE_CONNECTION` (database), `RUIJIE_ENABLED`, `APP_URL`.

## 6. Commands
```
php artisan test                        # sqlite :memory:, fake tokens, Http::preventStrayRequests (never hits Meraki/Telegram)
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
php artisan schedule:work               # runs meraki:sync-clients every minute + devices:resolve-macs every 5 min
php artisan queue:work --tries=5        # runs the Meraki naming jobs (must be running, or names stay "queued")
php artisan meraki:sync-clients         # copy Meraki clients now (prints counts per network)
php artisan meraki:lookup <ip>          # does Meraki know this IP? (read-only)
caddy run --config C:\caddy\Caddyfile   # HTTPS on the dev PC with the cbvh66 cert -> 127.0.0.1:8000
```
**Scale:** about 600 users x 2-4 devices (~2,400 devices). Meraki allows ~10 API calls/s per org. Reads cost about 4-8 Meraki calls per minute (one sync per network, plus pages) no matter how many people check in; live calls only happen when the local copy has no fresh match. Writes (2 calls per device) go through the queue at most 2 jobs/s. First sync on 2026-12-18 copied 927 clients in about 2 s. The server itself is light: 4 GB RAM is plenty.

Behind a proxy, only 127.0.0.1 is trusted, so the client IP comes from X-Forwarded-For (this works for Caddy and cloudflared).

## 7. Testing
Full guide: https://claude.ai/artifact/WqBuHm6DaoQMub9snhh3ok
- **A:** Telegram Desktop on the dev PC, hosts entry, no Meraki.
- **A+:** prove the PC's own MAC is found: the PC is on Meraki Wi-Fi, the hosts entry points to its Wi-Fi IP, and `meraki:lookup` is run.
- **B:** a phone on office Wi-Fi via a DNS A record to the PC.
- **C:** Meraki naming, and checking that a VIP's Allow list policy is kept.
- **Shortcut:** Cloudflare Tunnel, for screens only.

## 8. Status (2026-12-18)
- The app is built and all tests pass (33). Local git on `main` (f10abbc, 69a428a, 3d4b1c3, 2e81095, 9c56d7a, ...). Not pushed anywhere (no remote).
- **Meraki works:** `meraki:lookup 172.16.230.39` returned the dev PC's real MAC (e0:e2:58:cd:bd:88, SSID CBVH-IT, AP CBVH-PP-F2-AP03). Org "Cheang Bak Vanhong" has 4 wireless networks, all in `MERAKI_NETWORK_IDS`: N_667095694804406317 CBVH-PNH-Meraki-AP (HQ, SSIDs CBVH-Guest/IT/Staff/VIP), N_667095694804457716 SRE, N_667095694804477627 BTB, N_667095694804539078 BTK.
- Dev PC PHP note: php.ini had no CA bundle, so HTTPS calls failed. Fixed with `curl.cainfo`/`openssl.cafile` = C:\php-8.5.12\extras\ssl\cacert.pem (backup php.ini.bak-20261218). A server needs a CA bundle too.
- Meraki can list several clients with the same IP (old leases), so the lookup picks the most recently seen one.
- The dev PC is on Wi-Fi with a real (non-random) MAC, so it is a good first test device.
- Local HTTPS on the dev PC is half done: DB migrated, `APP_URL=https://checkin.cbvh66.com`, `C:\caddy\Caddyfile` written, `php artisan serve`, `schedule:work` and `queue:work` run in their own windows. Still to do: convert the PFX to `C:\certs\cbvh66.crt/.key` and install Caddy (both waited for the owner's approval), and add `172.16.230.39 checkin.cbvh66.com` to the hosts file (needs admin). `checkin.cbvh66.com` has no DNS record yet; ports 443 and 8000 were free.
- Hosting is not decided: the dev PC first, then an internal server. Spec: Ubuntu 24.04, 2 vCPU, 2–4 GB RAM, 30 GB, fixed private IP reachable from the Wi-Fi VLANs on 443, outbound to api.meraki.com.

## 9. Open items
- [ ] Create the bot (suggested `@cbvh_checkin_bot`), put the token in .env, and set the menu button to the app URL
- [ ] Real DNS record `checkin.cbvh66.com` pointing to the server's private IP (for phones)
- [ ] **Ruijie RG-AP840-L lookup:** depends on how those APs are managed (Ruijie Cloud API / on-site controller or EG / standalone, which would mean using the DHCP leases). DHCP server seen: 192.168.11.102.
- [ ] Production server + `deploy.sh`: cron for `schedule:run` every minute (as in Booking_System) **and** a queue worker kept alive by supervisor/systemd (`php artisan queue:work --tries=5`), plus a CA bundle for PHP
- [ ] Renew the `*.cbvh66.com` certificate before **12 Feb 2027**
- [ ] Rotate the Meraki API key before production (the owner will do this)
- [ ] Optional: admin login, a "VIP" flag that sets the Meraki Allow list policy, a Telegram alert for unknown devices

## 10. How the owner likes to work
- Explain in plain words, with an honest recommendation (worth doing / nice to have / can wait).
- Keep it simple and fast. Don't ask about things you can check yourself on the PC.
- "Fix it" means fix, run the tests, commit locally, and report briefly (files, test totals, commit hash). **Ask before pushing.**
- Put server setup in `deploy.sh` rather than asking which server.
- For UI steps, start with an annotated screenshot (red boxes, numbered steps).
- Never print secret values (.env, keys, the certificate key).
