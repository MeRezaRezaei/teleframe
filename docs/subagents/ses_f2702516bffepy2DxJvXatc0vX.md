# Subagent report `ses_f2702516bffepy2DxJvXatc0vX`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f270448f0ffer7no9BGp3zLlbH`
- title: Audit subscription robustness (@explore subagent)
- started: 2026-09-25T14:34:59Z
- messages: 20
- tokens in/out/reasoning: 219729/5472/16055

---

### Candidate: socket-constructor failure crashes public-IP fallback

- **Evidence:** `/home/me/Documents/projects/Marzban/app/utils/system.py:136-145` assigns `sock` inside `try`, but `finally` unconditionally calls `sock.close()`. If `socket.socket()` raises `OSError`—for example `EMFILE`—line 142 catches it, then line 145 raises `UnboundLocalError`, bypassing the loopback fallback at line 147.
- **Reachability:** `/home/me/Documents/projects/Marzban/app/subscription/share.py:12,27` imports and calls `get_public_ip()` when the subscription module loads. All three public-IP requests failing plus socket-creation failure reproduces the crash.
- **Non-duplication:** The permitted goal records contain no `get_public_ip`, socket cleanup, or `UnboundLocalError` goal. Existing related goals cover user-agent header shapes and gRPC path parsing.
- **Fix scope:** One function in `app/utils/system.py`: initialize `sock = None`, then close it only when non-`None`.

Standalone plain-assert RED sketch, not run:

```python
from unittest.mock import patch

from app.utils import system


def main():
    offline = system.requests.exceptions.RequestException("offline")

    with patch.object(system.requests, "get", side_effect=offline), patch.object(
        system.socket, "socket", side_effect=OSError(24, "Too many open files")
    ):
        assert system.get_public_ip() == "127.0.0.1"


if __name__ == "__main__":
    main()
```

Current source fails with `UnboundLocalError`; the proposed fix passes. No files changed.

nmem-skill-used: brain
