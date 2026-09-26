# Subagent report `ses_f55c9f090ffeb1j2AUufHEfs0A`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Full-history secret audit (@general subagent)
- started: 2026-09-16T12:34:24Z
- messages: 27
- tokens in/out/reasoning: 50461/34929/0

---

Audit complete. Everything verified against the object database (read-only); no changes made.

---

## Security Audit — git history of `pubg-sell.ir`

**Scope:** 556 reachable commits (`git rev-list --all`), ~70 local + 29 remote-tracking branch tips. Searched full diff history + per-tree `git grep` for credential patterns on every reachable commit.

---

### Inventory of distinct credentials found

| # | Secret (redacted) | Files / commits | Earliest sha | Still at main tip? | Severity |
|---|---|---|---|---|---|
| 1 | MySQL prod `admin_pubg5g7b4rt87r` / `rcIk***Vs2R` | `app/Http/Controllers/HomeController.php:242,283`, `adminController.php` (commented ×10+), `MadeLineProto.php:96`, `legacy/..., deploy-backups, env backups`, docs | `7594f351` (initial) | **YES** — full value in `docs/analysis/graphify/OPERATING_GAP_INVENTORY.md:432,468`; also live app-code at dev / sync/live-production / origin/production / legacy tips | **LIVE** (production MySQL, `admin_pubg`/`admin_madeline`) |
| 2 | Dev-clone MySQL `clone_pubg` / `clo***Zx2` | `docs/superpowers/plans/2026-09-02-ddd-*.md`, `docs/project_brain/HANDOFF-2026-09-10.md` | `c42614a9` | **No** (redacted at `c2febd40` on main) — **still full at stable, wave-*, wt-*, parity-* tips** | LIVE (real dev DB account) |
| 3 | SUDO admin `MeRezaRezaei` / `Rez@***678` | `.env.example` (119–121), `database/seeders/DatabaseSeeder.php`, `SESSION_STATE.md`, `CHANGELOG_AI.md`, `archive/*.pre-trim.md`, env backups (`proxy_iran_password`) | `f1d25d61` | **YES** (docs at every tip; `.env.example` cleaned 2026 in `40917883`) | LIVE (dashboard login + used as proxy auth) |
| 4 | Telegram bot `1308733859:AAGl***Q3TM` | `app/createinput.php`, `MadeLineProto.php`, `deploy-backups/*`, `.agent-data/*.jsonl` | `7594f351` (initial) | No (truncated refs only) | LIVE (real bot token) |
| 5 | Telegram bot `1537723067:AAGb***S8` | same as #4 | `7594f351` (initial) | No (truncated only) | LIVE |
| 6 | Typa MySQL `typa_kb` / `T37c8***Kq9z` | `typa_root/config.php` | `8d031ccb` | No | LIVE |
| 7 | Typa admin `tadmin_bf7dc025` / `tQsz***KBDG` | `typa_root/config.php` | `8d031ccb` | No | LIVE |
| 8 | Typa Bazaar `login_client_secret` `3pvI***ttYX` | `typa_root/config.php` | `8d031ccb` | No | LIVE |
| 9 | Typa `dynamic_discount_key` `g6EB***xjxI` | `typa_root/config.php` | `8d031ccb` | No | LIVE |
| 10 | Typa `app_secret` `9f6c***4763` | `typa_root/config.php` | `8d031ccb` | No | LIVE |
| 11 | EC private key `typa_root/keys/ec_private.pem` | `typa_root/keys/` | `8d031ccb` | No | **LIVE** private key (still at dev, sync/live-production, hybrid, origin/production tips) |
| 12 | SSH private key `ssh_config/id_ed25519` | `ssh_config/` | `8d031ccb` | No | **LIVE** (encrypted; same affected tips) |
| 13 | Laravel `APP_KEY` `base64:PLGE***QT10=` (prod) | `storage/deploy-backups/env-*.bak` (×2 files) | `8d031ccb` | No | LIVE |
| 14 | Facebook app secret+ID `1932***6761` / `189328793474549` | env backups | `8d031ccb`(value) | No | LIVE |
| 15 | Google `GOCSPX-9OQ***rN1` + client ID 1 | env backups | `8d031ccb` | No | LIVE |
| 16 | Google `GOCSPX-Cpo***6ciI` + client ID 2 | env backups | `8d031ccb` | No | LIVE |
| 17 | Telegram API hash `f79a***d04` + API ID `5528624` | env backups | `8d031ccb` | No | LIVE |
| 18 | Payeer merchant key `mM7Q***V4` + shop IDs | env backups | `8d031ccb` | No | LIVE |
| 19 | PayPal live secret `EDE4***W0-f` + client ID | env backups | `8d031ccb` | No | LIVE (OAuth pair) |
| 20 | PayPal live secret 2 `ECSL***NWA` + client ID 2 | env backups | `8d031ccb` | No | LIVE |
| 21 | Twitter client secret `fTnF***uIbY` + client ID | env backups | `8d031ccb` | No | LIVE |
| 22 | WEBPAY `webpay:11e9***0a40` (UUID pair) | env backups | `8d031ccb` | No | LIVE |
| 23 | Wise API token `93e4***9d9e` | env backups | `8d031ccb` | No | LIVE |

**Non-secrets found (excluded from count):**
- `NXPANEL_PREFIX=nxp-83Kq2Zr7Vd51mW9t`, `WC_ADMIN_ID`, PayPal/Google/FB client IDs — account identifiers (low).
- **TEST/placeholder cluster:** `.env.testing` (all `test_*`/mock values incl. `123456789:AA_TEST_*` tg tokens), `sk_live_abc123`, placeholder `AKIAAA…AKMA` pems, RSA `Kh9NV…` dotenv-doc example, `MYSQL_ROOT_PASSWORD: root` (docker-compose dev/live), `test_mcp_mysql.js` (`root:password`), seeder default `admin@pubgsell.ir / admin_secure_password` — TEST.

### Totals
- **Commits scanned:** 556 (all reachable on all branches).
- **Distinct live secrets:** **23** (plus ~6 test/placeholder sentinels).
- **Patterns matched:** DB password (PHP `mysqli_connect` literal / `DB_PASSWORD=` / plan docs), SUDO admin creds, Telegram bot-token format, OAuth client secrets (`GOCSPX-/PAYER-/PayPal/Twitter`), API-key UUIDs, `BEGIN EC/OPENSSH PRIVATE KEY` blocks, Laravel APP_KEY.

### Key observations
1. **All 23 live secrets pre-date the merge-audit:** earliest at `7594f351` (initial commit) for prod-MySQL + both bot tokens; `8d031ccb` for the whole live `.env` backup + Typa suite + private keys; `c42614a9` for the clone pw; `f1d25d61` for the SUDO creds.
2. **Not just old history:** full values are still *at live branch tips* — dev & origin/production carry the code-file creds + private keys + bot tokens; `stable` still has the full clone-password HANDOFF; `main` still carries two full live creds in docs (prod-MySQL in OPERATING_GAP_INVENTORY, SUDO in SESSION_STATE/CHANGELOG).
3. **Widest exposure surfaces:** `storage/deploy-backups/env-*.bak` (committed `.env` backups — 20+ live creds in 2 files) and `.agent-data/**/chats/*.jsonl` (AI-chat transcripts containing full bot token + SUDO pw). Tip redaction alone cannot help — the values are already in pre-merge history that a leak would expose.

### Recommendation
**yes-justified — full history rewrite required (git-filter-repo), plus mandatory credential rotation.**

A `pipx install git-filter-repo` pass replacing each of the 23 values (rules-FIR filter with `--replace-text`, one literal per secret + the two pem files + `ssh_config/`), rewriting all refs (local + origin), followed by force-push of every remote ref, is the only complete fix. The dev environment `git pull origin stable` at `/var/www/dev.pubg-sell.ir` and the production branch lineage mean the rewrite must be coordinated (all tips move). **Regardless of the rewrite, every value above must be considered compromised and rotated** — they already live in AI-chat transcripts (`sync/live-production`), historical diffs, and 40+ live branch tips, any of which may have been replicated.
