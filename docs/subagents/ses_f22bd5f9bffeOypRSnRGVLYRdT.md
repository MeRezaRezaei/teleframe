# Subagent report `ses_f22bd5f9bffeOypRSnRGVLYRdT`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22be4651ffehtjpaevsQ5BeOE`
- title: Deps and boot-path audit (@explore subagent)
- started: 2026-09-26T10:28:46Z
- messages: 32
- tokens in/out/reasoning: 39192/6309/15677

---

STATUS: no-defect

TITLE: Dependency drift and boot/import-time surface are both clean; two provable candidates examined and rejected.

FILES (examined, all read in full)
- `requirements.txt` — all 48 `==` pins match installed exactly; `setuptools<81` (line 2) satisfied (80.10.2). `certifi==2024.07.04` vs installed `2024.7.4` is PEP 440 normalization, not drift.
- `app/__init__.py:4,46` apscheduler; `app/models/admin.py:12` passlib; `app/xray/config.py:9,40` commentjson→lark. All three are load-bearing; no version-vs-API break (`CryptContext(schemes=["bcrypt"]).hash/verify` → `$2b$12$… verify=True`; `BackgroundScheduler({...}, timezone="UTC")` with tzlocal 5.4.4/pytz 2026.3 → `<UTC>`).
- `config.py`, `main.py`, `app/db/__init__.py`, `app/db/base.py`, `app/xray/{__init__,config,core}.py` — no import-time DB access, no `cached_property` over mutable global state, no `os.environ` module-level read. `app/routers/core.py:122` `xray.config = config` is safe: all 20+ consumers bind `from app import xray` and read the attribute, never `from app.xray import config`.

DEFECT: none.

PROOF (rejected candidates)
1. `app/xray/core.py:20` `self.version = self.get_version()` → `:36` `subprocess.check_output(cmd, …)` runs the xray binary at `import app`. Proven: `XRAY_EXECUTABLE_PATH=/nonexistent/xray` ⇒ `FileNotFoundError: [Errno 2] … '/nonexistent/xray'`. Rejected — `Dockerfile:11,26,27` provisions the binary.
2. `PyMySQL==1.1.1` is pinned but `app/db/base.py:16` never rewrites the scheme. Proven: `create_engine('mysql://…')` ⇒ `ModuleNotFoundError: No module named 'MySQLdb'`; `mysql+pymysql://` ⇒ `OK`. Rejected — `.brain/TEST_GATE.md:38` prescribes the working form.

FIX-SHAPE: n/a

TEST: n/a

NON-GOALS: no dependency upgrade/bump, no warning suppression; migrations and config-vs-`.env.example` untouched; Goals 92/95/96 untouched; `tests_jwt_singleton_contract.py` and `tests_hosts_cache_atomicity.py` read and not re-proposed. No file edited; `db.sqlite3` never used (all probes set `SQLALCHEMY_DATABASE_URL=sqlite:////tmp/audit_probe.sqlite3`); no `importlib.reload(app.db)`.
