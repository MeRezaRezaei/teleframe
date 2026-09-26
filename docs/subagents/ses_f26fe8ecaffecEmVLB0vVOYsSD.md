# Subagent report `ses_f26fe8ecaffecEmVLB0vVOYsSD`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27045b52ffetQCG1aYiOuZHUB`
- title: Sweep config defaults drift (@explore subagent)
- started: 2026-09-25T14:39:05Z
- messages: 28
- tokens in/out/reasoning: 186037/7959/7998

---

## Strongest fresh defect

**The Clash customization README documents `http-opts` as a YAML list, but runtime requires a mapping. Following the documented example causes Clash subscription generation to fail.**

### Evidence

- `/home/me/Documents/projects/Marzban/app/templates/clash/README.md:14-19` documents:
  ```yaml
  http-opts:
    - ip-version: dual
      method: "GET"
  ```
- The shipped configuration at `/home/me/Documents/projects/Marzban/app/templates/clash/settings.yml:1-6` correctly uses a mapping without the leading `-`.
- `/home/me/Documents/projects/Marzban/app/subscription/clash.py:38` loads the operator’s template without validating or normalizing its shape.
- `/home/me/Documents/projects/Marzban/app/subscription/clash.py:84-91` treats `http-opts` as a dictionary:
  ```python
  config = copy.deepcopy(self.settings.get("http-opts", ...))
  config["path"] = [path]
  config["Host"] = host
  ```
  With the README shape, `config` is a list, so the first non-empty path/host raises `TypeError: list indices must be integers or slices, not str`.
- `/home/me/Documents/projects/Marzban/app/subscription/clash.py:217-222` invokes this path for HTTP nodes, and `/home/me/Documents/projects/Marzban/app/routers/subscription.py:119-128` does not catch the resulting exception.
- Custom templates are a documented supported path: `/home/me/Documents/projects/Marzban/.env.example:34-35` and `/home/me/Documents/projects/Marzban/config.py:64-75`.

### Standalone RED sketch

```python
import yaml
from app.subscription.clash import ClashConfiguration

DOCUMENTED_HTTP_OPTS = """
http-opts:
  - ip-version: dual
    method: "GET"
    headers:
      Connection:
        - keep-alive
"""


def main():
    conf = ClashConfiguration.__new__(ClashConfiguration)
    conf.settings = yaml.safe_load(DOCUMENTED_HTTP_OPTS)
    conf.user_agent_list = []

    result = conf.http_config(
        path="/",
        host="node.example.com",
    )

    assert isinstance(result, dict)
    assert result["path"] == ["/"]
    assert result["Host"] == "node.example.com"


if __name__ == "__main__":
    main()
```

On current code, this reaches `/home/me/Documents/projects/Marzban/app/subscription/clash.py:89` and errors before the first assertion. Targeted searches found no coverage in G1–G74 or the documented report-pool exclusions; the only nearby `http-opts` goal is G56’s unrelated random-User-Agent defect. No files or tests were changed/run.

nmem-skill-used: brain
