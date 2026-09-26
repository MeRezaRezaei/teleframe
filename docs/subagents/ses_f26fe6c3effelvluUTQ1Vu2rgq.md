# Subagent report `ses_f26fe6c3effelvluUTQ1Vu2rgq`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27004d9bffevldb1bbhLCtscD`
- title: Compare models migrations (@explore subagent)
- started: 2026-09-25T14:39:14Z
- messages: 34
- tokens in/out/reasoning: 115528/5101/9988

---

Audit complete. I read every model in `app/db/models.py` (15 mapped classes + 2 association tables), all 65 migration files, the reachable call sites, the Alembic/SQLAlchemy library semantics that decide the question, and the brain report pool / goals ledger for dedup.

## Candidate: `users.sub_last_user_agent` is `VARCHAR(64)` on MySQL, but the model + write path contract it as 512

**Absolute location (the defect itself)**
- `/home/me/Documents/projects/Marzban/app/db/migrations/versions/025d427831dd_sub_last_user_agent_length.py:23-25`

```python
if bind.engine.name == 'mysql':
    op.alter_column('users', 'sub_last_user_agent',
                    existing_type=sa.String(length=512),
                    nullable=True)
```

**Triggering state**
Any MySQL-backed Marzban instance migrated to head `b4d7e91f3a2c`. The column is created `String(64)` in `015cf1dc6eca_sub_updated_at_and_sub_last_user_agent.py:22` and the only migration that claims to widen it is a **no-op**.

**Violated contract**
1. Model: `/home/me/Documents/projects/Marzban/app/db/models.py:94` — `sub_last_user_agent = Column(String(512), nullable=True, default=None)`
2. Pydantic: `/home/me/Documents/projects/Marzban/app/models/user.py:79-81` — `Optional[str]`, no max length
3. Write path: `/home/me/Documents/projects/Marzban/app/db/crud.py:703` assigns the raw header, `crud.py:705` `db.commit()`
4. Migration intent: the file is literally named `sub_last_user_agent_length`, and its own `downgrade` uses `existing_type=sa.String(length=64)` (line 33) — the author encoded the real 64 as the current width, proving the upgrade never moved it.

**Certain vs. observed evidence**
- **Certain (read, not inferred):** the migration passes `existing_type` but never `type_`. Confirmed against library source, not memory: `alembic/operations/base.py:726-731` — *"only that aspect of the column which is being changed, i.e. name, **type**, nullability, default, needs to be specified"*, and `:733-738` — *"`existing_type` … is recommended … if not being altered"*. And `.venv/lib/python3.12/site-packages/alembic/operations/toimpl.py:28` `type_ = operation.modify_type` is `None` here, forwarded separately as `existing_type` at `:61`. The emitted MySQL `MODIFY` therefore restates `VARCHAR(64)`.
- **Certain:** the write is unguarded. `app/routers/subscription.py:94` and `:264` are `user_agent: str = Header(default="")` — the raw, unbounded `User-Agent` header — feeding `crud.update_user_sub` at `:103` and `:269` with no `try/except`, and the only registered exception handler in the whole app is `RequestValidationError` (`app/__init__.py:73-74`), so a `pymysql.err.DataError (1406)` becomes a bare 500.
- **Certain:** MySQL is the
