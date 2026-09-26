# Subagent report `ses_fabe248fcffeOiF7OdeBkO6sn1`

- agent: `general`
- model: `{"id":"antigravity/gemini-3.1-pro-high","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fabee9562ffedZ04IB3J9Vr8GT`
- title: Test Search Tools Memory (@general subagent)
- started: 2026-08-30T19:20:28Z
- messages: 3
- tokens in/out/reasoning: 11157/371/412

---

Based on the server's procedural rules retrieved from memory, here is the summary of the search tools you are required to use, along with the explicit restrictions:

### 🚫 Explicit Rule (What NOT to use)
**DO NOT** use the standard `find` or `grep` utilities. They are considered slow on this server.

### ✅ Approved Fast CLI Search Tools

**1. File Discovery**
*   **`fd` (or `fdfind`)**: Use this as the fast, user-friendly replacement for `find` for all file path and extension searching (e.g., `fd -e php "Controller"`).
*   **`csearch`**: Use this (Google's Code Search tool) for indexed regex searches across the entire codebase, provided the index is up-to-date.

**2. Text & Content Search**
*   **`rg` (ripgrep)**: Use this as the extremely fast replacement for `grep`. It should be your default for all text searches within files, and it respects `.gitignore` by default (e.g., `rg "class AuthController"`).

**3. Structural & AST Search**
*   **`ast-grep` (or `sg`)**: Use this for fast and precise abstract syntax tree (AST) code search and rewriting. It is the preferred tool for finding specific code structures (like function calls or class definitions) without false positives, especially useful during complex refactoring.

**Summary Rule:** ALWAYS prefer `fd` over `find` and `rg` over `grep`. When looking for precise code patterns or refactoring, prefer `ast-grep` (`sg`).
