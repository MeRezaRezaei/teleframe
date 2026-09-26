# Subagent report `ses_fabdf67f5ffe99DPx5b6ahNd0A`

- agent: `general`
- model: `{"id":"antigravity/gemini-3.1-pro-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fabee9562ffedZ04IB3J9Vr8GT`
- title: Fetch search rules from memory (@general subagent)
- started: 2026-08-30T19:23:37Z
- messages: 3
- tokens in/out/reasoning: 10287/323/551

---

Based on the procedural rules for this server, here is the summary of the search tools you should use and what to avoid:

### 🚫 What NOT to use
**DO NOT** use the slow standard tools like `find` or `grep`. 

### ✅ What to use instead

1. **File Discovery: `fd` (or `fdfind`) and `csearch`**
   - **`fd`**: A fast alternative to `find` for all file path and extension searching (e.g., `fd -e php "Controller"`).
   - **`csearch`**: Google's indexed code search tool for extremely fast searches across the entire codebase.

2. **Text & Content Search: `rg` (ripgrep)**
   - An extremely fast alternative to `grep` for searching text within files. It respects `.gitignore` by default (e.g., `rg "class AuthController"`).

3. **Structural & AST Search: `ast-grep` (`sg`)**
   - A fast code search and rewriting tool based on Abstract Syntax Trees. Use this over simple text search when you need to find specific code structures (like function calls or class definitions) to prevent false positives.

**Usage Rule:** Always prefer `fd` over `find` and `rg` over `grep`. For complex refactoring or precise structural patterns, prefer `ast-grep` (`sg`).
