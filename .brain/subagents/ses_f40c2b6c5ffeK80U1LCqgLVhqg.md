# Subagent report `ses_f40c2b6c5ffeK80U1LCqgLVhqg`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f40ceb396ffe1QlBIzARhNIHVU`
- title: Recon queue/temporal/minio infra (@general subagent)
- started: 2026-09-20T14:34:19Z
- messages: 12
- tokens in/out/reasoning: 38742/17497/0

---

# Infra research report — pubgsell baremetal host (teleframe project)

## 1. RabbitMQ — UP, healthy

```
rabbitmqctl version → 4.0.5   (Erlang/OTP erts-15.2.7, uptime ~2.2 days)
Listeners: [::]:5672 (amqp 0-9-1/1.0), [::]:15672 (mgmt HTTP), [::]:25672 (clustering)
Config files: none (no /etc/rabbitmq/rabbitmq.conf → all defaults, internal auth, PLAIN, no TLS)
```
- `rabbitmqctl` required sudo ("Only root or rabbitmq…"); all outputs below via `sudo -n`.
- **vhosts**: `/`, `openclaw`, `brain_dev`, `ai_brain`, `brain_production`
- **queues** (`name messages state`):
  - `/`: `default 1 running`, `email_high 1 running`
  - `ai_brain`: `default 1 running`; `brain_production`: `default 0 running`; `openclaw`/`brain_dev`: empty
- **users**: `guest [administrator]`, plus `openclaw`, `brain_dev`, `ai_brain`, `brain_production` (all `[management]`). Per-user/per-vhost pairing is the established pattern here — follow it (`teleframe` vhost + user) rather than touching `guest`.

**PHP amqp extension**: loaded for the default CLI PHP **8.3.33** via `/etc/php/8.3/cli/conf.d/20-amqp.ini`:
```
amqp module version 2.2.0, librabbitmq 0.15.0, protocol 0-9-1
IN defaults: host=localhost port=5672 vhost=/ login=guest sasl=PLAIN
```
⚠️ Host reality vs "PHP 8.2": there is **no php8.2 binary** (`php`=8.3.33, plus 7.4/8.4/8.5; 8.4/8.5 do *not* have amqp loaded). Project requires `php:^8.2`, so anything ≥8.2 satisfies it — on this box the runtime is 8.3 and that's where the ext lives.

**Composer**: `composer.lock` exists on disk (gitignored, as stated) and `vendor/` is installed. **No AMQP package** (no php-amqplib, no perevoshchikov/amqp etc.), no temporal, no AWS SDK. Redis seam is `predis/predis` — confirming the thin-client convention.

**Cleanest integration (recommended)**: no composer package at all — the `amqp` ext natively provides `AMQPConnection/AMQPChannel/AMQPExchange/AMQPQueue`. Pattern:

```php
$c = new AMQPConnection(['host'=>'127.0.0.1','port'=>5672,'vhost'=>'/','login'=>'…','password'=>'…','read_timeout'=>…,'heartbeat'=>…]);
$c->connect(); $ch = new AMQPChannel($c);
$q = new AMQPQueue($ch); $q->setName('tf:x'); $q->declareQueue();
$ex = new AMQPExchange($ch); $ex->publish($body, 'tf.x');
```
Notes: ext 2.2.0/librabbitmq 0.15.0 is fully compatible with RabbitMQ 4.x; prefer a dedicated vhost+user (brain_* pattern); `guest` is default loopback-restricted; no TLS on the wire (plaintext PLAIN — fine on localhost, but 5672/15672 bind all interfaces, worth tightening). A thin `Teleframe\Bus`-style wrapper class mirrors the Predis seam; don't pull in laravel/horizon or vluzrmos/laravel-amqp style glue.

## 2. Temporal — production server, UP, no auth

```
temporal version 1.8.0 (Server 1.31.2, UI 2.50.1)
pid 4285: /opt/temporal/temporal-server --config-file /etc/temporal/production.yaml --allow-no-auth start
ss: 127.0.0.1:7233 (loopback only)
```
- It's the **production server** (not `temporal server start-dev`) — confirmed by binary, MySQL persistence, systemd unit.
- `/etc/temporal/production.yaml`: MySQL8 at `127.0.0.1:3306`, DBs `temporal` + `temporal_visibility`, user `temporal`, password **<redacted — plaintext in yaml>**; `numHistoryShards: 32`; frontend gRPC 7233 / HTTP 7243, all services bindOnLocalHost; `--allow-no-auth` → **no mTLS/TLS, no auth on 7233**; filestore archival enabled globally but disabled by default per-namespace; dynamicconfig at `/etc/temporal/dynamicconfig.yaml`.
- **Namespaces** (`temporal operator namespace list`): `temporal-system`, `default`, `brain_production`, `brain-production` (near-duplicate, owner "brain.pubg-sell.ir prod"), all `Registered`, retention 72h (system 168h), single cluster `active`.
- **PHP SDK**: nothing temporal-related in composer.json/lock/vendor. **Minimal package: `temporal/sdk` — latest v2.19.0, requires `php >=8.1`** → fine for ^8.2. Schedules API exists since v2.4, so `^2.19` is the clean pin. Hard deps `ext-grpc` + `ext/protobuf` are **already installed** (grpc 1.83.1).
- **Schedules**: `Temporal\Client\WorkflowClient::createSchedule(string $scheduleId, Schedule $schedule, ?WorkflowStub $stub = null): ScheduleHandle` with the fluent DSL:

```php
$handle = $workflowClient->createSchedule('tf-digest',
    Schedule::new()
        ->withAction(StartWorkflowAction::new('DigestWorkflow'))
        ->withSpec(ScheduleSpec::new()->withIntervals(Interval::new(1, 'hour'))));
```
(CRON-style also available via `ScheduleSpec` cron strings; handle supports `->trigger()`, `->pause()`, `->delete()`.) Connect with `WorkflowClient::create('127.0.0.1:7233')` — no TLS/auth needed. Note: running *workers* additionally wants a RoadRunner runtime; client+schedule creation alone does not.

## 3. MinIO — configured but currently DOWN (crash-loop)

- `/usr/local/bin/minio --version` → `RELEASE.2025-09-07T16-13-09Z`.
- ⚠️ **Port 9000 is NOT MinIO** — it's `lemond` (Lemonade LLM server). The `minio-local` mc alias pointing at :9000 is stale/wrong.
- **Real endpoint** (from the running ExecStart): `--address 127.0.0.1:9010 --console-address 127.0.0.1:9012`, data at `/ott/minio-data`, user `minio-user`, env `/etc/minio/minio.env` (root:minio-user 0640; not readable to me — credentials exist there, not printed). `/etc/default/minio` **does not exist**. **TLS: none** (plain http).
- **Failure chain**: `minio.service` FATAL "Failed to connect to KMS … dial 127.0.0.1:7373 refused" → `kes.service` exits "Vault is sealed" (Vault at 127.0.0.1:8202, approle) → KES restart counter **27,740**, MinIO restart loop → `mc admin info local` / `mc ls local` → connection refused. **MinIO will not come back until Vault is unsealed** at :8202. Data dir persists; nothing was lost, the service is just gated on unseal.
- **mc aliases** (`~/.mc/config.json` exists, 13 aliases): `local`, `minio`, `minioadmin`, `aibrain`, `brainscoped`, `oclprobe`, `ocltest` → `http://127.0.0.1:9010`; `brains3` → `https://s3.pubg-sell.ir` (external, TLS); `minio-local` → `:9000` (stale); `gcs`, `s3`, `play` (placeholder/public). AccessKey/SecretKey pairs are stored **in plaintext** in `~/.mc/config.json` — discoverable but **<redacted>** here. Root-style key is reused across local/minio/minioadmin aliases; scoped svc keys exist for other apps — good model to copy for teleframe.
- **S3 SDK**: repo requires **none** (lock only has `league/flysystem` + `flysystem-local`). **`aws/aws-sdk-php` latest 3.395.6 requires `php >=8.1`** → compatible. Thin-seam options: raw `S3Client` with `endpoint => 'http://127.0.0.1:9010'`, `use_path_style_endpoint => true`, region dummy — no framework disk layer needed. Lighter alternative matching the Predis-style preference: `async-aws/s3` (small dependency tree). Either way, create a dedicated MinIO user/policy like the `ocl*` keys rather than reusing the root key.

## 4. systemd units

| unit | state | enabled | Restart= | user |
|---|---|---|---|---|
| `rabbitmq-server` | active (running) | enabled | on-failure | `rabbitmq` |
| `temporal-server` | active (running) | enabled | always | `temporal` (unit is `temporal-server`, `temporal` is not-found) |
| `minio` | **activating/start, crash-loop** | enabled (override adds `Requires=kes.service`) | on-failure loop | `minio-user` |
| `kes` | activating (auto-restart), exit-code | enabled | immediate loop (27,740+) | — (Vault sealed) |
| `lemond` | active (unrelated, owns :9000) | enabled | — | `lemonade` |

Persistence: all four survive reboot (enabled). RabbitMQ/Temporal restart automatically and are healthy; **MinIO will not survive a reboot into a working state until Vault (:8202) is unsealed** — that's the single action item on this host.

## 5. Summary table

| Service | Version | Endpoint | Auth | Running-as | Persistence |
|---|---|---|---|---|---|
| RabbitMQ | 4.0.5 (Erlang 26/erts-15.2.7.4) | `amqp://127.0.0.1:5672` + mgmt `:15672` (both bind all-ifaces, **no TLS**) | AMQP PLAIN, internal DB; per-app user+vhost pattern | `rabbitmq` | enabled, on-failure, disk-backed mnesia |
| Temporal | Server 1.31.2 (CLI 1.8.0) | gRPC `127.0.0.1:7233`, HTTP `:7243` (loopback) | **none** (`--allow-no-auth`) | `temporal` | enabled, always-restart; MySQL `127.0.0.1:3306` (creds in plaintext yaml — redacted) |
| MinIO | RELEASE.2025-09-07T16-13-09Z | `http://127.0.0.1:9010` API, `:9012` console, **no TLS** — currently refused | S3v4 sig; root + scoped keys in `/etc/minio/minio.env` (root-only) & `~/.mc/config.json` (plaintext) | `minio-user` | enabled but **down**: KES→Vault(:8202) sealed; data intact in `/ott/minio-data` |
| PHP runtime | 8.3.33 default CLI (no 8.2 binary; ext-amqp 2.2.0 + grpc 1.83.1 + protobuf on 8.3) | — | — | — | composer `^8.2` OK |

**Gaps the project would hit**: AMQP usable today via ext (zero composer deps); temporal/sdk `^2.19` needs only `composer require` (grpc already present); any S3 use blocks on unsealing Vault → KES → MinIO.
