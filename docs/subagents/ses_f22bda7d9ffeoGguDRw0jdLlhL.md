# Subagent report `ses_f22bda7d9ffeoGguDRw0jdLlhL`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22be4651ffehtjpaevsQ5BeOE`
- title: Migrations lane audit (@explore subagent)
- started: 2026-09-26T10:28:27Z
- messages: 37
- tokens in/out/reasoning: 84287/9466/12153

---

STATUS: defect

TITLE: `947ebbd8debe`'s SQLite batch-table rebuild silently destroys the `COLLATE "NOCASE"` that `fad8b1997c3a` installed on `users.username`, voiding that migration's entire purpose.

FILES
- `app/db/models.py:72` `username = Column(String(34, collation="NOCASE"), unique=True, index=True)`
- `.../fad8b1997c3a_case_insensitive_username.py:66` `batch_op.alter_column('username', type_=sa.String(length=34, collation='NOCASE'))`
- `.../947ebbd8debe_add_on_hold.py:49-56` `with op.batch_alter_table(table_name) as batch_op:` / `batch_op.alter_column(column_name, existing_type=old_type, type_=temp_type, ...)`
- `app/db/crud.py:225` `return get_user_queryset(db).filter(User.username == username).first()`

DEFECT
SQLAlchemy cannot reflect SQLite column collation (`.collation` → `None`). `947ebbd8debe` rebuilds `users` twice via `batch_alter_table`, re-emitting `CREATE TABLE` from the reflected table, so `COLLATE "NOCASE"` is dropped and never restored. `ix_users_username` survives as a UNIQUE index on a BINARY column ⇒ case-SENSITIVE, contradicting `models.py:72` and the migration named "case insensitive username".

PROOF (real output)
`SQLALCHEMY_DATABASE_URL="sqlite:////tmp/mig_probe/probe.db" .venv/bin/python -m alembic upgrade head` → `alembic_version: [('c7a1d9e4b2f8',)]`
Stepwise `upgrade <rev>`:
- `08b381fc1bc7` → `username VARCHAR(34) COLLATE "NOCASE"` / COLLATE present: **True**
- `947ebbd8debe` → `username VARCHAR(34)` / COLLATE present: **False**
- `714f227201a7`, `e56f1c781e46`, head → **False**
Reflection: `type = VARCHAR(34)`, `.collation = None` (even for a model-created table).
On head schema: `INSERT 'Ali' ACCEPTED`, `INSERT 'ali' ACCEPTED`; `WHERE username='Ali' -> [(1,'Ali')]`, `='ali' -> [(2,'ali')]`. Model's own `create_all` REJECTS the second.

FIX-SHAPE
New head migration re-applying `type_=sa.String(length=34, collation='NOCASE')` (batch), plus a dedup pass mirroring `fad8b1997c3a:42-62`; then purge any existing case-variant duplicates. Model/DB must also agree with `dd725e4d3628:38`'s `utf8mb4_bin`.

TEST
Assert `PRAGMA table_xinfo`/`sqlalchemy` collation on `users.username` equals `NOCASE` after `upgrade head`, and that inserting a case-variant username raises `IntegrityError`.

NON-GOALS
Goal 92 (`714f227201a7`), Goal 96 parity test, `users.sub_last_user_agent` VARCHAR(64) (re-checked: `025d427831dd:23` *does* widen on MySQL — `ALTER TABLE users MODIFY sub_last_user_agent VARCHAR(512) NULL` — latent-only on SQLite, prior judgement correct), `2ea33513efc0` (genuine no-op but idempotent/harmless), config.py, dependency pins. Single HEAD `c7a1d9e4b2f8`, no cycles, no `NotImplementedError` paths. Repo `db.sqlite3` untouched (mtime Aug 29 21:54); all writes confined to `/tmp/mig_probe/`.
