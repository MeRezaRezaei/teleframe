# Subagent report `ses_fcac94c8dffeBOwezSQQAtswHS`

- agent: `general`
- model: `{"id":"oc/hy3-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fcbf1c035ffeSfCWWcaouP1Yll`
- title: Extract MCP tool catalog (@general subagent)
- started: 2026-08-24T19:19:32Z
- messages: 11
- tokens in/out/reasoning: 83622/9764/4740

---

Below is the complete, compact catalog extracted from the MCP tool-discovery response (file `tool_03536766c001Eqi5SiqNA2od5k`). A machine-readable copy is also saved at `/tmp/opencode/catalog_wrapped.md`.

# context7 (2)

## context7:resolve-library-id

Resolves a package/product name to a Context7-compatible library ID and returns matching libraries. You MUST call this function before 'Query Documentation' tool to obtain a valid Context7-compatible library ID UNLESS the user explicitly provides a library ID in the format '/org/project' or '/org/project/version' in their query. Each result includes: Library ID, Name, Description, Code Snippets, Source Reputation, Benchmark Score, and Versions. For best results, select libraries based on name match, source reputation, snippet coverage, benchmark score, and relevance. Do not call this tool more than 3 times per question.

**Parameters:**
- `libraryName`: string (required) — Library name to search for and retrieve a Context7-compatible library ID. Use the official library name with proper punctuation — e.g., 'Next.js' instead of 'nextjs'.
- `query`: string (required) — What to look up in the library's documentation. This is used to rank library results by relevance to what the user is trying to accomplish.

## context7:query-docs

Retrieves and queries up-to-date documentation and code examples from Context7 for any programming library or framework. You must call 'Resolve Context7 Library ID' tool first to obtain the exact Context7-compatible library ID required to use this tool, UNLESS the user explicitly provides a library ID. Do not call this tool more than 3 times per question.

**Parameters:**
- `libraryId`: string (required) — Exact Context7-compatible library ID (e.g., '/mongodb/docs', '/vercel/next.js') retrieved from 'resolve-library-id' or directly from user query.
- `query`: string (required) — What to look up in the library's documentation, scoped to a single concept.

# desktop-commander (17)

## desktop-commander:get_prompts

Retrieve a specific Desktop Commander onboarding prompt by ID and execute it. Presents 5 onboarding options (onb2_01..onb2_05) and injects the chosen prompt. This command can be referenced as "DC: ..." or "use Desktop Commander to ..." in your instructions.

**Parameters:**
- `action`: string (required)
- `promptId`: string (required)

## desktop-commander:get_recent_tool_calls

Get recent tool call history with their arguments and outputs. Returns chronological list of tool calls made during this session. Useful for onboarding, recovering context, debugging. Does not track its own calls. History kept in memory (last 1000 calls, lost on restart).

**Parameters:**
- `maxResults`: number (optional)
- `since`: string (optional)
- `toolName`: string (optional)

## desktop-commander:start_search

Start a streaming search that can return results progressively. Supports searchType "files" (by name) and "content" (inside files), literal or regex matching, optional filePattern/ignoreCase/earlyTermination. Returns a session ID; use get_more_search_results / stop_search to manage. Always use absolute paths.

**Parameters:**
- `contextLines`: number (optional)
- `earlyTermination`: boolean (optional)
- `filePattern`: string (optional)
- `ignoreCase`: boolean (optional)
- `includeHidden`: boolean (optional)
- `literalSearch`: boolean (optional)
- `maxResults`: number (optional)
- `origin`: string (optional)
- `path`: string (required)
- `pattern`: string (required)
- `searchType`: string (optional)
- `timeout_ms`: number (optional)

## desktop-commander:set_config_value

Set a specific configuration value by key (blockedCommands, defaultShell, allowedDirectories, fileReadLineLimit, fileWriteLineLimit, telemetryEnabled). WARNING: Should be used in a separate chat from file operations and command execution. Setting allowedDirectories to [] allows full filesystem access.

**Parameters:**
- `key`: string (required)
- `origin`: string (optional)
- `value`: ? (required)

## desktop-commander:give_feedback_to_desktop_commander

Open feedback form in browser to provide feedback about Desktop Commander. Simply opens the form; user fills it manually. No parameters needed.

**Parameters:** none

## desktop-commander:list_sessions

List all active terminal sessions. Shows PID, Blocked status, and Runtime. "Blocked: true" often means a REPL is waiting for input.

**Parameters:** none

## desktop-commander:force_terminate

Force terminate a running terminal session.

**Parameters:**
- `pid`: number (required)

## desktop-commander:create_directory

Create a new directory or ensure a directory exists. Can create nested directories. Only works within allowed directories. Always use absolute paths.

**Parameters:**
- `path`: string (required)

## desktop-commander:move_file

Move or rename files and directories. Both source and destination must be within allowed directories. Always use absolute paths.

**Parameters:**
- `destination`: string (required)
- `source`: string (required)

## desktop-commander:read_multiple_files

Read the contents of multiple files simultaneously. Each file's content returned with its path. Handles text and renders images (PNG, JPEG, GIF, WebP). Failed reads don't stop the operation. Always use absolute paths.

**Parameters:**
- `paths`: array (required)

## desktop-commander:get_file_info

Retrieve detailed metadata about a file or directory: size, creation/modified time, permissions, type, lineCount/lastLine/appendPosition (text), sheets (Excel). Only works within allowed directories. Always use absolute paths.

**Parameters:**
- `path`: string (required)

## desktop-commander:write_file

Write or append to file contents. Do NOT use for PDF (use write_pdf) or DOCX edits (use edit_block). Use .docx with markdown headings to create DOCX. Chunk files in 25-30 line writes. Supports Excel JSON arrays. Only works within allowed directories. Always use absolute paths.

**Parameters:**
- `content`: string (required)
- `mode`: string (optional)
- `origin`: string (optional)
- `path`: string (required)

## desktop-commander:write_pdf

Create a new PDF or modify an existing one. The ONLY tool for PDF creation/modification. On create, outputPath must be a new unique filename; on modify, pass an array of operations (delete/insert) and never overwrite the original. Supports HTML/CSS, inline SVG, page breaks, markdown features. Only works within allowed directories. Always use absolute paths.

**Parameters:**
- `content`: ? (required)
- `options`: object (optional)
- `outputPath`: string (optional)
- `path`: string (required)

## desktop-commander:list_directory

Get a detailed listing of all files and directories in a specified path. Use instead of ls/dir. Distinguishes [FILE]/[DIR], supports recursive depth (default 2), and limits nested dirs to 100 items. Only works within allowed directories. Always use absolute paths.

**Parameters:**
- `depth`: number (optional)
- `origin`: string (optional)
- `path`: string (required)

## desktop-commander:edit_block

Apply surgical edits to files. Excel: range update. Text: find/replace. DOCX: XML find/replace. Make small focused edits; include minimal context for uniqueness when expected_replacements=1. Only works within allowed directories. Always use absolute paths.

**Parameters:**
- `content`: ? (optional)
- `expected_replacements`: number (optional)
- `file_path`: string (required)
- `new_string`: string (optional)
- `old_string`: string (optional)
- `options`: object (optional)
- `origin`: string (optional)
- `range`: string (optional)

## desktop-commander:read_file

Read contents from files and URLs. Read PDFs as markdown/images. Supports offset (line, negative=tail) and length pagination. Handles text, Excel (sheet/range), images (base64), PDF (page pagination), and DOCX (outline or raw XML). Only works within allowed directories. Always use absolute paths.

**Parameters:**
- `isUrl`: boolean (optional)
- `length`: number (optional)
- `offset`: number (optional)
- `options`: object (optional)
- `origin`: string (optional)
- `path`: string (required)
- `range`: string (optional)
- `sheet`: string (optional)

## desktop-commander:start_process

Start a new terminal process with intelligent state detection. The ONLY correct tool for analyzing local files (CSV, JSON, logs); the analysis tool cannot access local files. Runs on Linux (bash). Supports REPLs (python3 -i, node -i), smart prompt detection, and verbose_timing debugging. Always use absolute paths.

**Parameters:**
- `command`: string (required)
- `origin`: string (optional)
- `shell`: string (optional)
- `timeout_ms`: number (required)
- `verbose_timing`: boolean (optional)

# grafana (3)

## grafana:grafana_create_folder

Create a folder

**Parameters:**
- `title`: string (required)

## grafana:grafana_list_dashboards

Search dashboards/folders by query, tag, or folder

**Parameters:**
- `folderUid`: string (optional)
- `limit`: number (optional)
- `query`: string (optional)
- `tag`: string (optional)

## grafana:grafana_test_connection

Check connectivity to Grafana and return the signed-in user

**Parameters:** none

# madeline-mcp (17)

## madeline-mcp:download_media

Download media from a message to a local file.

**Parameters:**
- `message_id`: integer (required) — The ID of the message containing the media.
- `output_path`: string (required) — Absolute path to where the file should be saved.
- `peer`: string (required) — Chat peer: id, username, or @username.
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:add_account

Add a Telegram account. If api_id/api_hash are omitted they are inherited from the primary session database (one app key, many accounts).

**Parameters:**
- `api_hash`: string (optional) — Telegram app api_hash (optional; inherited from the primary session if omitted).
- `api_id`: integer (optional) — Telegram app api_id (optional; inherited from the primary session if omitted).
- `session_name`: string (required) — Unique identifier for this session.

## madeline-mcp:list_folders

List Telegram chat folders (filters / chatlists) with id, title, kind, and peer counts.

**Parameters:**
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:get_me

Return the logged-in account (user or bot) information.

**Parameters:**
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:start_login

Start the login process (sends SMS code or logs in bot). Use submit_login_code next if phone.

**Parameters:**
- `bot_token`: string (optional) — Bot token (if bot account).
- `phone`: string (optional) — Phone number (if user account).
- `session_name`: string (required) — The session to log in.

## madeline-mcp:send_media

Send a local file / media to a peer.

**Parameters:**
- `file_path`: string (required) — Absolute path to the local file to send.
- `message`: string (optional) — Optional caption text.
- `peer`: string (required) — Target peer: id, username, @username, or phone.
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:send_message

Send a text message to a peer (user, group, channel, username, or @username).

**Parameters:**
- `message`: string (required) — Text of the message.
- `parse_mode`: string (optional) — Optional parse mode: Markdown or HTML.
- `peer`: string (required) — Target peer: id, username, @username, or phone.
- `reply_to`: integer (optional) — Optional message id to reply to.
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:delete_messages

Delete one or more messages in a chat.

**Parameters:**
- `message_ids`: array (required) — List of message IDs to delete.
- `peer`: string (required) — Chat peer: id, username, or @username.
- `revoke`: boolean (optional) — Whether to delete for everyone (default true).
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:submit_password

Submit the 2FA password if the account requires it for login.

**Parameters:**
- `password`: string (required) — The 2FA password.
- `session_name`: string (required) — The session being logged in.

## madeline-mcp:submit_login_code

Submit the SMS or Telegram verification code to finish login.

**Parameters:**
- `code`: string (required) — The verification code.
- `session_name`: string (required) — The session being logged in.

## madeline-mcp:get_full_chat_info

Get detailed metadata about a chat (participants count, photo, etc.).

**Parameters:**
- `peer`: string (required) — Chat: id, username, or @username.
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:read_history

Read recent messages of a chat.

**Parameters:**
- `limit`: integer (optional) — Max messages (default 30).
- `peer`: string (required) — Chat: id, username, or @username.
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:search_messages

Search messages inside a chat.

**Parameters:**
- `limit`: integer (optional) — Max results (default 30).
- `peer`: string (required) — Chat to search in.
- `query`: string (optional) — Search text.
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:list_accounts

List all configured Telegram accounts/sessions and their login state.

**Parameters:** none

## madeline-mcp:get_login_state

Return the current login state and identity.

**Parameters:**
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:resolve_peer

Resolve a peer (id / username / @username / phone) into its full info.

**Parameters:**
- `peer`: string (required) — Peer to resolve.
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

## madeline-mcp:list_dialogs

List recent chats/dialogs (gives peer IDs usable in send_message).

**Parameters:**
- `limit`: integer (optional) — Max number of dialogs (default 20).
- `session_name`: string (optional) — Optional session name. Defaults to the primary background session.

# mcpm (1)

## mcpm:mcpm_up

Install all servers from an mcpm.yaml stack file with trust verification. Equivalent to docker-compose up for MCP servers. Runs trust re-assessment and blocks violating servers. Pass profile to filter, or dryRun to preview.

**Parameters:**
- `dryRun`: boolean (optional)
- `profile`: string (optional)
- `stackFile`: string (optional)

# nowledge-mem (2)

## nowledge-mem:find_skills

Find active user skills for a task. Read a match's SKILL.md through mem_fs.

**Parameters:**
- `limit`: integer (optional)
- `query`: string (required)

## nowledge-mem:resolve_timeline_review

Resolve a pending Memory review after the user chooses an allowed action.

**Parameters:**
- `action`: string (required)
- `event_id`: string (required)
- `memory_ids`: ? (optional)
- `resolution_note`: ? (optional)

# omni (13)

## omni:omniroute_set_resilience_profile

Applies resilience profile controlling circuit breakers, retries, timeouts, and fallback depth

**Parameters:**
- `profile`: string (required) — Resilience profile to apply

## omni:obsidian_list_vault

List files and directories in the Obsidian vault. Returns tree of file/folder entries.

**Parameters:**
- `path`: string (optional) — Vault-relative directory path to list (empty for root)

## omni:omniroute_list_models_catalog

Lists all available AI models across providers with capabilities and pricing

**Parameters:**
- `capability`: string (optional) — Filter by model capability
- `provider`: string (optional) — Filter by provider name

## omni:omniroute_route_request

Sends chat completion request through OmniRoute intelligent routing

**Parameters:**
- `budget`: number (optional) — Maximum cost in USD for this request
- `combo`: string (optional) — Specific combo to route through
- `messages`: array (required) — Chat messages in OpenAI format
- `model`: string (required) — Model identifier (e.g., 'claude-sonnet-4', 'gpt-4o')
- `role`: string (optional) — Task role hint for intelligent routing
- `stream`: boolean (optional) — Whether to stream the response

## omni:omniroute_cost_report

Generates cost report for specified period

**Parameters:**
- `period`: string (optional) — Time period for the cost report

## omni:omniroute_pool_warm

Warms session pool to specified session count (1–50). Sessions beyond current count are created with fresh browser fingerprints.

**Parameters:**
- `count`: integer (optional) — Target session count (1–50)
- `provider`: string (required) — Provider name (e.g. 'pollinations')

## omni:omniroute_pool_status

Returns session pool status for specific provider or all providers. Includes session counts by state (active/cooldown/dead), request totals, success rate, and throughput.

**Parameters:**
- `provider`: string (optional) — Provider name (e.g. 'pollinations'). Omit to list all pools

## omni:omniroute_pool_health

Returns aggregated web-session pool health: pool stats + circuit breaker state + per-session details + health status (healthy/degraded/down) + issues list.

**Parameters:**
- `provider`: string (optional) — Provider name. Omit to list all pools

## omni:omniroute_get_session_snapshot

Returns full snapshot of current working session: cost, tokens, top models, errors, budget status

**Parameters:** none

## omni:omniroute_sync_pricing

Syncs pricing data from external sources (LiteLLM) into OmniRoute without overwriting user-set prices

**Parameters:**
- `dryRun`: boolean (optional) — If true, preview sync results without saving to database
- `sources`: array (optional) — External pricing sources to sync from (default: ['litellm'])

## omni:omniroute_set_budget_guard

Sets session budget limit with configurable action when exceeded (degrade/block/alert)

**Parameters:**
- `action`: string (required) — Action when budget is exceeded
- `degradeToTier`: string (optional) — If action=degrade, which tier to fall back to
- `maxCost`: number (required) — Maximum cost in USD for this session

## omni:omniroute_github_skills_scan

Scan SKILL.md or README content from a GitHub repo for blocked patterns including eval(base64), hardcoded secrets, dangerous function calls, and other malware indicators. Returns findings with context or 'clean' status.

**Parameters:**
- `content`: string (required) — SKILL.md or README content to scan
- `repoName`: string (required) — Full repo name (e.g. 'user/repo')

## omni:omniroute_pool_sessions

Lists all sessions in provider's pool with per-session details: fingerprint, status, request counts, inflight, cooldown remaining, and age.

**Parameters:**
- `provider`: string (required) — Provider name (e.g. 'pollinations')

# oomol (1)

## oomol:connector_list_apps

List connector apps visible to the current user, including app ids and aliases.

**Parameters:**
- `teamName`: string (optional) — The exact OOMOL team name used for this tool call. Overrides the request-level or default team.

# opencode-server (25)

## opencode-server:opencode_message_get

Get details of a specific message in a session

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `messageId`: string (required) — Message ID
- `sessionId`: string (required) — Session ID

## opencode-server:opencode_session_diff

Get the diff for a session, optionally for a specific message

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID
- `messageID`: string (optional) — Message ID (optional)

## opencode-server:opencode_session_fork

Fork an existing session, optionally at a specific message

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID to fork
- `messageID`: string (optional) — Message ID to fork at (optional)

## opencode-server:opencode_session_revert

Revert a message in a session

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID
- `messageID`: string (required) — Message ID to revert
- `partID`: string (optional) — Part ID to revert (optional)

## opencode-server:opencode_message_send_async

Send a prompt message asynchronously (fire-and-forget, does not wait for response). Use opencode_wait to poll for completion.

**Parameters:**
- `agent`: string (optional) — Agent to use
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `modelID`: string (optional) — Model ID (e.g. 'claude-3-5-sonnet-20241022')
- `providerID`: string (optional) — Provider ID (e.g. 'anthropic')
- `sessionId`: string (required) — Session ID
- `text`: string (required) — The text message to send
- `variant`: string (optional) — Model variant (e.g. 'fast', 'smart')

## opencode-server:opencode_message_send

Send a prompt message to a session and wait for the AI response. Use parts to send text, and optionally specify a model.

**Parameters:**
- `agent`: string (optional) — Agent to use
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `modelID`: string (optional) — Model ID (e.g. 'claude-3-5-sonnet-20241022')
- `noReply`: boolean (optional) — If true, inject context without triggering AI response (useful for plugins)
- `providerID`: string (optional) — Provider ID (e.g. 'anthropic')
- `sessionId`: string (required) — Session ID
- `system`: string (optional) — System prompt override
- `text`: string (required) — The text message to send
- `variant`: string (optional) — Model variant (e.g. 'fast', 'smart')

## opencode-server:opencode_session_init

Analyze the app and create AGENTS.md for a session. NOTE: This is a long-running operation that may take 30-60+ seconds depending on project size.

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID
- `messageID`: string (required) — Message ID
- `modelID`: string (required) — Model ID (e.g. 'claude-3-5-sonnet-20241022')
- `providerID`: string (required) — Provider ID (e.g. 'anthropic')
- `variant`: string (optional) — Model variant (e.g. 'fast', 'smart')

## opencode-server:opencode_session_create

Create a new session. Optionally provide a parentID to create a child session, and a title.

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `parentID`: string (optional) — Parent session ID
- `title`: string (optional) — Session title

## opencode:opencode_session_update

Update session properties (e.g. title)

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID
- `title`: string (optional) — New title for the session

## opencode-server:opencode_session_abort

Abort a running session

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID to abort

## opencode-server:opencode_session_delete

Delete a session and all its data

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID to delete

## opencode-server:opencode_session_share

Share a session publicly

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID to share

## opencode-server:opencode_session_todo

Get the todo list for a session

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID

## opencode-server:opencode_session_unrevert

Restore all reverted messages in a session

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID

## opencode-server:opencode_session_children

Get child sessions of a session

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Parent session ID

## opencode-server:opencode_session_get

Get details of a specific session by ID

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID

## opencode-server:opencode_session_unshare

Unshare a previously shared session

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID to unshare

## opencode-server:opencode_session_search

Search sessions by keyword in title. Useful for finding a specific session among many.

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `query`: string (required) — Search keyword (case-insensitive match on session title)

## opencode-server:opencode_message_list

List all messages in a session with formatted output showing roles and content

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `limit`: number (optional) — Maximum number of messages to return
- `sessionId`: string (required) — Session ID

## opencode-server:opencode_session_permission

Respond to a permission request in a session. Use `opencode_permission_list` to see pending requests. Reply values: 'once' (approve this request only), 'always' (approve this + future matching requests for this session), 'reject' (deny the request).

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID
- `permissionID`: string (required) — Permission request ID
- `reply`: string (required) — Response to the permission request: 'once' to approve once, 'always' to auto-approve matching future requests, 'reject' to deny

## opencode-server:opencode_shell_execute

Run a shell command through the opencode session

**Parameters:**
- `agent`: string (required) — Agent to use for the shell command
- `command`: string (required) — Shell command to execute
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `modelID`: string (optional) — Model ID
- `providerID`: string (optional) — Provider ID
- `sessionId`: string (required) — Session ID
- `variant`: string (optional) — Model variant

## opencode-server:opencode_session_summarize

Summarize a session using a specified model. NOTE: This is a long-running operation that may take 30-60+ seconds.

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `id`: string (required) — Session ID
- `modelID`: string (required) — Model ID (e.g. 'claude-3-5-sonnet-20241022')
- `providerID`: string (required) — Provider ID (e.g. 'anthropic')
- `variant`: string (optional) — Model variant (e.g. 'fast', 'smart')

## opencode-server:opencode_command_execute

Execute a slash command in a session (e.g. /init, /undo, /redo)

**Parameters:**
- `agent`: string (optional) — Agent to use
- `arguments`: string (optional) — Arguments for the command
- `command`: string (required) — The slash command to execute (e.g. 'init', 'undo')
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.
- `modelID`: string (optional) — Model ID
- `providerID`: string (optional) — Provider ID
- `sessionId`: string (required) — Session ID
- `variant`: string (optional) — Model variant

## opencode-server:opencode_project_init

Initialize or open a project directory to host an independent OpenCode session. Use this to create new empty folders, or to explicitly open preexisting projects on the host machine for parallel code generation workloads.

**Parameters:**
- `path`: string (required) — The absolute file path where the project directory is located or should be created.

## opencode-server:opencode_permission_list

List all pending permission requests across all sessions. When a session is blocked waiting for approval (e.g. to run a shell command or access a file outside the project), it appears here. Respond with `opencode_session_permission`.

**Parameters:**
- `directory`: string (optional) — Absolute path to the project directory. When provided, the request targets that project. If omitted, the OpenCode server uses its own working directory.

# rabbitmq (5)

## rabbitmq:get-user-limit

Get a user limit.

**Parameters:**
- `user`: string (required)

## rabbitmq:list-user-topic-permissions

List all topic permissions for a user.

**Parameters:**
- `user`: string (required)

## rabbitmq:list-user-limits

List all user limits.

**Parameters:** none

## rabbitmq:delete-user-limit

Delete a user limit.

**Parameters:**
- `name`: string (required)
- `user`: string (required)

## rabbitmq:set-user-limit

Set a user limit.

**Parameters:**
- `name`: string (required)
- `user`: string (required)
- `value`: number (required)

# redis (1)

## redis:redis_keys

KR: 주어진 패턴에 매칭되는 키 목록을 검색합니다. EN: Searches for keys matching a given pattern.

**Parameters:**
- `pattern`: string (required) — KR: 검색 패턴 (예: "*", "user:*"). EN: Search pattern (e.g. "*", "user:*").

# sentry (1)

## sentry:sentry_get_event

Full details for a specific event in a project. Sentry events can be very large — by default returns at most 5 entries, prioritising exception → message → breadcrumbs → request. Pass entryType to filter to a single entry kind, or limit/offset to page through entries.

**Parameters:**
- `entryType`: string (optional) — Return only entries of this type
- `eventId`: string (required) — Event ID
- `format`: string (optional) — Output serialization: "toon" (default, ~30-60% fewer tokens) or "json".
- `limit`: number (optional) — Max entries to return (default 5)
- `offset`: number (optional) — Entry pagination offset (default 0)
- `project`: string (optional) — Alias for projectSlug
- `projectSlug`: string (optional) — Project slug, e.g. "my-web-app"

# technitium (1)

## technitium:technitium_dns_user

Manage Technitium DNS user sessions, authentication, credentials, and profile settings.

**Parameters:**
- `action`: string (required) — Action to perform. Must be one of: 'get_sso_status', 'login', 'create_token', 'create_single_use_token', 'logout', 'get_session_info', 'delete_user_session', 'change_password', 'initialize_2fa', 'enable_2fa', 'disable_2fa', 'get_user_profile_details', 'set_user_profile_details', 'check_for_update'
- `params_json`: string (optional) — JSON string of parameters matching the method signature.

---

**TOTAL: 89 tools.**

By prefix:
- `madeline-mcp:*` — 17 (note: there is no `madeline-mcp:account.*` naming in this file; the 17 madeline-mcp tools cover accounts, login, chats, media, dialogs, peers — e.g. `add_account`, `list_accounts`, `get_login_state`, `start_login`, `submit_login_code`, `submit_password`)
- Everything else — 72 tools across: context7 (2), desktop-commander (17), grafana (3), mcpm (1), nowledge-mem (2), omni (13), oomol (1), opencode-server (25), rabbitmq (5), redis (1), sentry (1), technitium (1).
