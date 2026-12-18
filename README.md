# CBVH Device Check-in (Telegram Mini App)

**Goal:** know **whose device** each phone or PC on the office Wi-Fi is, so IT can limit or block devices that pull internet from the wrong department **without cutting off top management or VIPs**.

Staff open the bot on office Wi-Fi once per device. The app saves their real name with the device's **MAC address**, which it looks up from the Wi-Fi system by IP. The MAC stays the same when the IP changes, so the device is recognised on later days.

## How it works

1. A staff member opens **@cbvh_checkin_bot** (suggested name), and the Mini App opens.
2. **First time:** they type their full name and an optional department, then tap **Save**. The person is linked to their Telegram account.
3. **Every other device:** open the bot on that device and tap **Register this device**. That's one tap.
4. **Device without Telegram** (a laptop, for example): tap **Get a code** in the Mini App, then on the laptop open `https://checkin.cbvh66.com/pair` and type the 6-character code. The code is valid for 15 minutes and works once.
5. The server takes the request IP and asks **Cisco Meraki** "which MAC has this IP?". It saves the MAC and writes **"Real name (@username) - Department"** as the client name in the **Meraki Dashboard**. The device's existing policy (Allow list, Blocked, Group policy) is kept, and if the policy is unusual the name is not written at all.
6. If the MAC isn't found yet (Meraki can lag, or the device is on Ruijie Wi-Fi), the device is saved as **MAC pending**. A background job tries again every 5 minutes.
7. Anyone who isn't on the office network gets "Please connect to the office Wi-Fi".

One person can have many devices. If a MAC is registered by someone else later, the device moves to the new owner.

**Admin list:** `/admin` lets you search by name, @username, department, MAC or IP, and export to CSV. For now it is open to anyone on the office network.

**Note on phones:** iPhone and Android use a "private Wi-Fi address", which is a fake MAC for each Wi-Fi network. It normally stays the same for the office network. If a phone's MAC keeps changing, turn off *Private Wi-Fi Address* or *Rotate* for the company Wi-Fi.

## Hosting

- `checkin.cbvh66.com` points to the server's **private** IP on internal DNS, so the app is reachable only inside the office.
- HTTPS uses the company **Sectigo wildcard certificate `*.cbvh66.com`**. It is a real CA certificate, checked on 2026-12-18, and it **expires on 12 Feb 2027**.
- No Telegram webhook is needed. The bot only opens the Mini App, which you set in @BotFather, so Telegram never has to reach the server. The server needs outbound HTTPS to `api.meraki.com`.
- Server spec, if needed: Ubuntu 24.04 VM, 2 vCPU, 2–4 GB RAM, 30 GB disk, fixed private IP reachable from the Wi-Fi VLANs on port 443. Software: Nginx, PHP 8.4+, Composer, SQLite.

## Setup (local test on the developer PC)

```
composer install
copy .env.example .env      (then fill in TELEGRAM_BOT_TOKEN, MERAKI_API_KEY, MERAKI_NETWORK_IDS yourself)
php artisan key:generate
php artisan migrate
php artisan serve --host=0.0.0.0 --port=8000
php artisan schedule:work   (in a second window: retries "MAC pending")
```

Telegram only opens Mini Apps over **HTTPS**, so the phone test needs `checkin.cbvh66.com` pointing at this PC and served with the wildcard certificate, for example through IIS, Caddy or Nginx in front of `php artisan serve`.

**BotFather:** run `/newbot`, then use *Bot Settings → Configure Mini App → Enable* (or *Menu Button*) and set the URL to `https://checkin.cbvh66.com`.

**Meraki:** an org admin turns on *Organization → API & Webhooks → API access*, then creates a key under *My Profile → API keys*. Naming clients needs write access. The network ID comes from `GET /organizations/{orgId}/networks`.

## Tests

`php artisan test` covers the Telegram signature check, the office-network check, registering, adding a second device, a new IP on the same MAC, MAC pending and retry, Meraki being down, naming with the policy kept, the pairing code, and the admin list and CSV export. Tests never call the real Meraki or Telegram.

## Not done yet

- **Ruijie RG-AP840-L lookup** (`app/Services/MacLookup/RuijieLookup.php`): this depends on whether the APs are managed by Ruijie Cloud, an on-site controller or EG gateway, or are standalone (in which case we'd use the DHCP lease table).
- Admin login (the list is open for now, as agreed).
- `deploy.sh` for the server.
