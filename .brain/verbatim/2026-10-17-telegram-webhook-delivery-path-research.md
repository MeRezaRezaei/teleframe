You are gathering PRIMARY EVIDENCE for a research report on Telegram update delivery. Your lane is ONE topic: THE WEBHOOK DELIVERY PATH — what a webhook is and is not guaranteed, and what the network between Telegram and your app does to a POST.

Working directory: /home/codeh/Documents/projects/teleframe
You have the `firecrawl` CLI authenticated:
  mkdir -p .firecrawl
  firecrawl search "your query" --json -o .firecrawl/<slug>.json
  firecrawl scrape "<url>" -o .firecrawl/<slug>.md
Read files. Exact quotes + URLs are the deliverable.

RULES
- ONLY modify files under .firecrawl/. Do not commit.
- Real sources only. Every claim carries a URL. Mark UNSOURCED rather than asserting.
- PREFER primary: Telegram's own docs at core.telegram.org and api.telegram.org, then RFCs/HTTP specs, then vendor docs (nginx, Cloudflare, ngrok, Fly.io, Heroku), then Telegram forum maintainer posts. Label blogs.

COVER, at minimum:
1. api.telegram.org/bots/webhooks — Telegram's OWN stated webhook contract. Quote exactly: what response Telegram considers successful, what happens on a non-2xx response, whether it retries, for how long, how many times, and in what order. Look for the exact wording on dropped/unsent updates. Also scrape core.telegram.org/bots/webhooks.
2. setWebhook parameters: `allowed_updates` (exact semantics + what happens to updates NOT listed — are they DROPPED permanently? quote it), `drop_pending_updates`, `max_connections`, `ip_address`, `secret_token` (how it is sent, how you validate it, what Telegram says about it).
3. webhook vs getUpdates LONG POLLING mutual exclusion, max allowed updates, and the 409 CONFLICT error Telegram returns. Quote it.
4. The transport: what an intermediary (reverse proxy, CDN, load balancer, tunnel like ngrok/Cloudflare Tunnel/Fly) does to a POST — buffering, body-size limits, decompression, header stripping (`X-Telegram-Bot-Api-Secret-Token`), timeout/retry at the proxy, request smuggling / duplicate delivery by a retrying proxy. Find authoritative sources (nginx docs on proxy_request_buffering, Cloudflare docs on request limits, RFC 9110 on idempotent methods and retries, RFC 7231/9110 on POST non-idempotency).
5. Whether Telegram's webhook retry can deliver the SAME update MORE THAN ONCE — i.e. is webhook delivery at-least-once? Find evidence either way. If Telegram does not document it, say UNSOURCED and explain what is only inferable.

DELIVERABLE: write .firecrawl/LANE4-webhook-path.md, one subsection per numbered item, with verbatim quotes + URLs. Distinguish Telegram GUARANTEES from inference from observed practice. Then return that same content as your final answer with every URL and quote intact. I cannot see your files.

I'll start by scraping Telegram's own documentation, then work outward to transport-layer sources.

Got the guide page. Now the Bot API reference, which holds the actual contract wording.

Now the 409 CONFLICT wording and the "Getting updates" preamble.

Key find: the 24-hour retention bound. Now hunting the 409 text and older doc wording.

The 2019 wording differs materially. Let me pin down exactly when "we will repeat the request" appeared.
