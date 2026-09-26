# Subagent report `ses_f30b5230affeOBzYdy8iQkV666`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Fix validator symlink regression (@general subagent)
- started: 2026-09-23T17:23:05Z
- messages: 17
- tokens in/out/reasoning: 18067/10374/30

---

**Reproduction** (HEAD before fix):
```
FAIL: symlinks present in tree:
./.opencode/node_modules/.bin/node-gyp-build-optional-packages  (+ 6 more)
Validation FAILED
EXIT=1
```

**Root cause:** committed `find . -type l` scanned the untracked `.opencode/node_modules/.bin` toolchain symlinks → CL-3 FAILED. Note: a sibling committed the `.opencode` prune (`5afe0eb`) to HEAD mid-task; my diff adds the refactor + negative self-test.

**Exact diff** (my change, incl. prune already in HEAD):

```diff
-if find . -path './.opencode' -prune -o -type l -print | grep -q .; then
-  echo "FAIL: symlinks present in tree:"
-  find . -path './.opencode' -prune -o -type l -print
-  fail=1
-fi
+check_symlinks() {
+  local root="${1:-.}"
+  find "$root" -path "$root/.opencode" -prune -o -type l -print
+}
+if check_symlinks | grep -q .; then
+  echo "FAIL: symlinks present in tree:"
+  check_symlinks
+  fail=1
+fi
+
+if [ "${1:-}" = "--self-test" ]; then
+  self_test() {
+    local tmp; tmp="$(mktemp -d)"
+    mkdir -p "$tmp/skills-a" "$tmp/.opencode/node_modules/.bin"
+    ln -s "$tmp/does-not-exist" "$tmp/skills-a/broken-symlink"
+    ln -s "$tmp/does-not-exist-2" "$tmp/.opencode/node_modules/.bin/tool-bin"
+    if ! check_symlinks "$tmp" | grep -q .; then echo "SELF-TEST FAIL: broken symlink undetected"; rm -rf "$tmp"; return 1; fi
+    rm -rf "$tmp/skills-a"
+    if check_symlinks "$tmp" | grep -q .; then echo "SELF-TEST FAIL: .opencode still flagged"; rm -rf "$tmp"; return 1; fi
+    rm -rf "$tmp"; echo "SELF-TEST OK"
+  }
+  self_test; exit 0
+fi
```

**Verification:**
```
OK: 17 skills valid          EXIT=0
SELF-TEST OK                 EXIT=0
FAIL: symlinks present in tree: ./agent-orchestration/bk  → Validation FAILED  EXIT=1
OK after removal             EXIT=0
```

All suites (symlink, skill dirs, verbatim invariant) pass; no regressions. Files touched: `scripts/validate-skills.sh` only.
