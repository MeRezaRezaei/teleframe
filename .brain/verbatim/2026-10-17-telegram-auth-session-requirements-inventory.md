REAL WEB RESEARCH with the Firecrawl CLI on the pain domain **authentication, sessions and multi-DC movement**. Professional industry research; produce a requirements inventory a library author can be measured against.

TOOLING — use the `firecrawl` CLI (already authenticated). Save raw captures under `.firecrawl/` with `-o` (e.g. `firecrawl search "q" -o .firecrawl/s.json --json`), then read them. `.firecrawl/` is gitignored. Quote URLs in shell. Use `firecrawl search` then `scrape` the best sources; `firecrawl developer` is useful for library-issue evidence. Generous credit budget — spend it on depth.

THE DOMAIN — what it actually costs to keep a Telegram session alive and correct:
- MTProto auth keys, DCs, and what "migrate to DC N" really means; the DcMigrationException class of problem.
- Session strings / session files: how they are derived, why they contain everything, what invalidates one, and how a library should store them. Risks of a leaked session.
- User accounts vs bot accounts vs business accounts: which API surface each gets, which MTProto features bots cannot reach at all, and what breaks when code assumes a bot can do a user action.
- 2FA / password (SRP), and the account-recovery and "session revoked from another device" failure modes.
- Bot tokens: revocation, the bot's numeric id vs @username, and the "bot cannot message a user who never started it" rule and its consequences.
- Privacy mode / privacy scope in groups: a bot cannot read messages it did not receive, and what a consuming app must do about messages it never sees.
- Multi-account and shared-host concerns; concurrency against one session.

DELIVERABLE — Markdown at `.brain/evidence/2026-10-17-research-auth-session.md` as a REQUIREMENTS INVENTORY. Each requirement: what it is, WHY it exists (the concrete failure it prevents), what correct behaviour looks like, and a source URL. End with **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only.

RULES:
- Real sources with URLs on every non-obvious claim; mark anything you cannot source as UNSOURCED rather than asserting it.
- Prefer primary sources (core.telegram.org, library maintainers' issue trackers/design docs, official Bot API and MTProto docs). Label blogs as such.
- Be explicit about which differences are Bot-API-vs-MTProto, because a library claiming to cover "any app" must cover both and they differ sharply.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: the number of requirements produced, the single most commonly-missed auth/session guarantee, and the 3 best source URLs.

I'll start by loading the firecrawl skill and probing the tool.

Note: there's a concurrent process writing to `.firecrawl/`. I'll use an isolated subdirectory.
