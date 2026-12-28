# Peto Dashboard Charts

Live RAM / disk / CPU cards and history charts on the admin home. Client dashboard and Admin → Servers get per-server and bulk power controls.

History samples (while Overview is open) are kept under `/app/var/petocharts` or `PETOCHARTS_HISTORY` (7 days).

## API

`GET /api/application/extensions/petocharts/stats` returns live RAM (MiB), CPU (%), disk (MiB) and server totals plus recent samples. Pass `?live=1` to skip history. Requires an application API key owned by a root admin with server read access.

## Background sampling

Run `cron.php` as the web server user to keep history continuous:

```cron
*/5 * * * * www-data /usr/bin/php /usr/local/lib/petocharts/cron.php >/dev/null 2>&1
```

## Install

```bash
blueprint -install petocharts
```
