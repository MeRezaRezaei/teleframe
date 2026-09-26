# Subagent report `ses_f2c577771ffevm2DqoYsxc5WQ3`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2c585f48ffeRu8xgNiqNZnIHP`
- title: Probe packaged chat profiles (@explore subagent)
- started: 2026-09-24T13:43:52Z
- messages: 13
- tokens in/out/reasoning: 99956/12700/0

---

All evidence gathered. Here is the classification.

blackbox | HONEST SCAFFOLD (manifest "UNVERIFIED transport", CAPABILITIES.md "chat app is fully login-gated") | composer: textarea[placeholder*="Ask"], div[contenteditable="true"][role="textbox"] (both flagged unverified) | answer: [class*="answer"], [class*="response"], [data-message-role="assistant"]... | HONEST-BLOCKED | "EVERY composer/send/answer/newChat/dismiss selector above is an UNVERIFIED candidate" (capabilities/blackbox/profile.json:42)

codex | UNVERIFIED (CAPABILITIES.md:106 "candidate, UNVERIFIED selectors"; manifest method "VERIFIED-ENDPOINT / LIVE-SHAPE-TO-VERIFY") | composer: [data-testid="composer"], [class*="codex-composer"], textarea[placeholder], #prompt-textarea | answer: [data-testid="task-message"], [data-message-author-role='assistant'], [class*="task-turn"], [class*="wham-turn"] | HONEST-BLOCKED | "Composer/answer/newChat selectors above are CANDIDATE placeholders inferred from the Codex task UX" (capabilities/codex/profile.json:20)

copilot-m365 | NOT OBSERVABLE pre-auth (manifest.json:9; CAPABILITIES.md:56 "blocked by Entra pre-auth") | composer: [data-testid="composer-input"], textarea[placeholder*="Message"], textarea | answer: [data-content="ai-message"], .ac-textBlock, .content-ai, [data-message-type="text"] | HONEST-BLOCKED | "ALL selectors UNVERIFIED (chat DOM is behind the Entra auth wall and was never observed; copied from consumer copilot profile as candidates only)" (capabilities/copilot-m365/profile.json:27)

duckduckgo | VERIFIED (CAPABILITIES.md:3 "ANONYMOUS — FULL SURFACE VERIFIED live"; metadata.json verified since 2026-09-23) | composer: textarea | answer: [id*="assistant-message"] | REAL | "VERIFIED live 2026-09-22 — assistant answer renders at [id*=\"assistant-message\"]" (capabilities/duckduckgo/profile.json:44)

grok | blocked (CAPABILITIES.md:6 "grok.com is bot-walled… 403 'Sorry, you have been blocked'"; manifest type "blocked-unknown") | composer: div[contenteditable="true"][role="textbox"], div[contenteditable="true"], [class*="composer"] textarea, [class*="chat-input"] textarea, textarea | answer: [class*="message"], [data-testid*="message"], [class*="markdown"], [class*="assistant"] [class*="markdown"], [class*="answer"] | HONEST-BLOCKED | "UNVERIFIED CANDIDATE selectors for grok.com — … tune each after the first live capture" (capabilities/grok/profile.json:30)

inner-ai | UNVERIFIED (CAPABILITIES.md:128 "profile.json selectors are UNVERIFIED"; CAPABILITIES.md:17 "inner-ai.com … Dead end") | composer: [contenteditable='true'], textarea, div[role='textbox'], [data-cy~='composer'], textarea[placeholder] | answer: [data-message-role='assistant'], [class*='message'][class*='assistant'], main p | HONEST-BLOCKED | "UNVERIFIED selectors — … Candidates above are generic role/generic-attribute patterns to confirm on first live capture" (capabilities/inner-ai/profile.json:19)

manus | awaiting capture (manifest.json:49 status "awaiting capture"; manifest chat cap "ui-path (unverified selectors)") | composer: [contenteditable='true'][data-placeholder], textarea[placeholder], div[contenteditable='true'] | answer: [class*='message'], [class*='assistant'], [class*='answer'] | HONEST-BLOCKED | "ALL selectors UNVERIFIED — structural guesses only, confirm on first live capture" (capabilities/manus/profile.json:19)

notion | ROUTE/FLAG-VERIFIED / LIVE-SHAPE-TO-VERIFY (CAPABILITIES.md:36; manifest:18) | composer: textarea, [contenteditable='true'] | answer: [data-block-id], [role='listitem'] | HONEST-BLOCKED | "NO BROWSER WAS LAUNCHED — selectors are best-effort tags … Placeholders above will suffice only for the first capture run" (capabilities/notion/profile.json:13)

poe | SCAFFOLD (profile.json:25; CAPABILITIES.md:3-8 "poe.com is bot-walled"; manifest:51 "selectors are unverified candidates") | composer: div[contenteditable="true"][role="textbox"], div[contenteditable="true"][data-testid*="chat"], textarea | answer: [data-testid*="response"], [class*="Message"], [class*="answer"] | HONEST-BLOCKED | "SCAFFOLD — selectors are UNVERIFIED candidate guesses (generic contenteditable[role=textbox] composer, common answer containers)" (capabilities/poe/profile.json:25)

t3chat | BOT-WALLED (CAPABILITIES.md:3 "Ground-truth status: BOT-WALLED — NO live bundles recovered"; manifest:10) | composer: ["UNVERIFIED-SCAFFOLD — every selector below is a guess; confirm all on first live capture", textarea, div[contenteditable="true"][role="textbox"], [data-testid*="chat-input"], form textarea, form [contenteditable]] | answer: ["UNVERIFIED-SCAFFOLD — no DOM class proven by bundles (none recovered); confirm on first live capture", [data-testid*="message"], [class*="markdown"], [class*="response"], [class*="answer"]] | PHANTOM | "Every DOM selector above is an unverified guess — the live site has not been accessed and no bundles were recoverable" (capabilities/t3chat/profile.json:50)

v0 | VERIFIED-ENDPOINT / LIVE-SHAPE-TO-VERIFY (manifest:11 WIRE-VERIFIED; CAPABILITIES.md:108 "behavior to-verify on live capture") | composer: .ProseMirror[contenteditable="true"], [contenteditable="true"] | answer: [data-testid="message"][role="listitem"] [data-message-content], [data-message-content] | HONEST-BLOCKED | "Selectors FLAGGED \"unverified — confirm on first live capture\". Derived from JS-bundle DOM evidence only (no browser launched)" (capabilities/v0/profile.json:13)

venice | SCAFFOLD (profile.json:26; manifest:26 "composer/send/answer selectors still unverified candidates") | composer: textarea[placeholder*="Message"], div[contenteditable="true"][role="textbox"], textarea | answer: [class*="message"], [class*="prose"], [class*="markdown"] | HONEST-BLOCKED | "SCAFFOLD — selectors are UNVERIFIED candidate guesses … Tune each against a real browser after the first live capture" (capabilities/venice/profile.json:26)

xiaomimimo | DEAD-END (CAPABILITIES.md:13 "DEAD-END — A record 127.0.0.1 (DNSPod, TTL 600)"; manifest:11 "NOT-ARRIVED: no live chat DOM or wire to ground on; all selectors UNVERIFIED") | composer: textarea[placeholder*="Ask"], div[contenteditable="true"][role="textbox"], [class*="composer"] textarea | answer: [class*="answer"], [class*="response"], [data-role="assistant"] | HONEST-BLOCKED | "DO NOT deploy this profile for chat until aistudio is routable and confirmed on a live capture" (capabilities/xiaomimimo/profile.json:44)

zenmux | DEAD-END (CAPABILITIES.md:3 "Verdict: DEAD-END — parked/empty domain, no application served"; manifest status "dormant") | composer: textarea[placeholder*="Send a message"], textarea[placeholder*="问"], textarea[placeholder*="询问"], [contenteditable="true"][role="textbox"] | answer: [class*="assistant"], [class*="message"], [data-message-author-role='assistant'] | HONEST-BLOCKED | "DORMANT SCAFFOLD (dead-end package) … will not match any live DOM today and should not be driven until a live capture exists" (capabilities/zenmux/profile.json:33)

Count summary: REAL=1 (duckduckgo). HONEST-BLOCKED=12 (blackbox, codex, copilot-m365, grok, inner-ai, manus, notion, poe, v0, venice, xiaomimimo, zenmux). PHANTOM=1 (t3chat).

PHANTOM finding (mission-relevant): t3chat. Its composer[0] (capabilities/t3chat/profile.json:8) and answer[0] (profile.json:16) are literal PROSE strings ("UNVERIFIED-SCAFFOLD — every selector below is a guess; confirm all on first live capture" / "UNVERIFIED-SCAFFOLD — no DOM class proven by bundles (none recovered); confirm on first live capture"), NOT CSS selectors. Chat-shape gate is arrays-only, so it passes isChatShapedProfile() (src/profile/profile.ts:436 — composer.length>0 && answer.length>0 && url non-empty) and merges into the chat surface (GET /sites, /v1/models, /registry chat.model, /capability/t3chat). At send time the driver joins answer with ", " (src/prompt/driver.ts:367) and runs document.querySelectorAll on it (src/runtime/dom-primitives.ts:170) — the em-dash/parentheses make it invalid CSS, so the answer read throws a DOMException SyntaxError; composer firstVisible (driver.ts:181) silently skips the prose candidate and would fall to textarea, so the site would still fail "no answer appeared" even on a live page. Only t3chat has empty/absent/placeholder-as-selector composer or answer entries; the other 12 all carry syntactically valid (if unverified/dummy-generic) CSS that fails at runtime with "no composer found"/"no answer appeared", never a selector-syntax throw.
