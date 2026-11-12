READ-ONLY verification. Repo: /home/me/Documents/projects/teleframe, branch main. Report findings; change NOTHING.

HARD CONTRACTS (absolute, inherited):
1. Do NOT modify, create, or delete ANY file. No git write commands (no commit/add/checkout/restore/stash/reset). `git show`, `git diff`, `git log`, `git grep`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify` — another agent is working in this tree.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer by reading code, docs, or git history. Decide and state your reasoning.
5. You may spawn your own parallel subagents (depth <= 5) for independent sub-slices; they inherit this contract verbatim.
Do NOT write any report file — return your findings as your final message text only.

YOUR SLICE: verify commit 442be577's SCHEMA-DEFINITION citations and its causal story about the pre-fix source.

A knowledge graph exists at `graphify-out/`; you may run `graphify query "<question>"` for a scoped subgraph instead of blind grepping.

TASKS

(1) Check ALL of these claimed citations EXACTLY. For each: report whether the declaration exists at the cited line, with real file:line evidence, and correct any citation that is wrong or off-by-N. Quote the actual line.
  - `inputMediaDocument#a8763ab5 flags:# spoiler:flags.2?true id:InputDocument` claimed at `src/Schema/schema/sources/api.tl:37` and `api_full.tl:37`
  - the same constructor in the live runtime registry (the generated TLRegistry under `src/Core/MTProto/TL/` — find it, e.g. `TLRegistry.php`, and give file:line for inputMediaDocument)
  - `inputDocument` claimed at `src/Schema/schema/sources/api.tl:547`
  - `inputDocumentFileLocation` claimed at `api.tl:64`
  - `upload.saveBigFilePart#de7b673d` declaring `file_total_parts` claimed at `api.tl:2758`, `api_full.tl:2699`, and `src/Core/MTProto/TL/TLRegistry.php:135`
  Key questions: does `inputMediaDocument.id` really require type `InputDocument` (an interface union) and NOT `InputFileLocation`? Is `inputDocumentFileLocation` really an `InputFileLocation` belonging to `upload.getFile`? Do the api.tl and api_full.tl line numbers agree with each other where claimed? Is the constructor id hash a8763ab5 really inputMediaDocument?

(2) Read the PRE-FIX version of the channel with `timeout -k 5 30 git -C /home/me/Documents/projects/teleframe show 442be577^:src/Teleframe/Store/TelegramStoreChannel.php` and also the POST-FIX version at HEAD (`git show c536d77b:...`). Confirm the commit's claim that at pre-fix lines ~451-455 (identify the ACTUAL method and code path — the commit says "the by-reference path") the code sent keys `document` + `force_file` and a value of type `inputDocumentFileLocation`. Give the real pre-fix file:line of that code. Confirm the commit's "451-455" pointer.

(3) Verify the causal story: is `force_file` really the `inputMediaUploadedDocument` flags.4 field (check `inputMediaUploadedDocument` in api.tl), i.e. a copy-paste from the uploaded-document shape? Is the ADJACENT `sendDocument` at post-fix `:336` (find the real line) genuinely using the uploaded shape correctly? Is the path that was broken really the BY-REFERENCE path (vs some other path in the same file)?

(4) Also read the diff itself: `timeout -k 5 30 git -C /home/me/Documents/projects/teleframe show 442be577 -- src/Teleframe/Store/TelegramStoreChannel.php` and report exactly what changed, including the comment changes the commit mentions ("The comment now cites FUNCTION NAMES rather than line numbers").

REPORT BACK: terse bullets, real file:line for EVERY claim. State plainly where a citation does not hold. Do not manufacture findings; do not soften real ones. End with `CHECKS SKIPPED:` for anything unverifiable and why.

I'll start with the git diff and citations in parallel.
