# Subagent report `ses_f60fa95a4ffeQqPlu2Z5dn6Ohw`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: SearXNG search prime-shiraz (@general subagent)
- started: 2026-09-14T08:25:27Z
- messages: 53
- tokens in/out/reasoning: 38267/23729/0

---

Done. **SearXNG was down** (its venv was corrupted — I rebuilt it with Python 3.14; now serving on `127.0.0.1:8095` with Brave/DDG/Mojeek/Wiby/Sepiasearch).

## URLs found

**Indexed by SearXNG** (all 4):
- `https://prime-shiraz.com/en/` — old "PRIME" English homepage
- `https://prime-shiraz.com/en/contact-us/` — old "Contact Us – PRIME"
- `https://prime-shiraz.com/en/fintech/` — old "Fintech – PRIME"
- `https://prime-shiraz.com/medical-document-management-and-electronic-filing-system/` — old product slug for the medical-document system

**Current app routes** (discovered by decoding the JS bundle + public API since the site is a client-side React SPA — no sitemap, no SSR):
- `/`, `/about`, `/products`, `/products/featured`, `/team`, `/contact`, `/events`
- 10 product pages `/products/{id}` (ids 16–25), 4 event pages `/events/{id}` (14–17)
- Admin (non-public): `/panel/...`, `/user/login`

## Content summary (per page)
- **Home** (`home.md`): PRIME = پردازش راز ایمن ارم, knowledge-based co. at Shiraz University Growth Center; founded ۱۴۰۱; AI + cryptography + smart systems; 6 services (AI solutions, LLM, automation, fintech, enterprise, security); growth timeline from ۱۳۹۸→۱۴۰۴; contact info@prime-shiraz.com / 09370653680; socials IG/X/LinkedIn/YouTube.
- **Products** (10, `products.md` + `product-*.md`): smart appointment system, credits management, **AccuPulse** (AI ECG cardiac-disease diagnosis), smart support/chatbot, **PDASH** (hospital e-archive), university internet assistant, centralized medical documents, physician-payment calculations, **Prime_Vote** (secure e-voting, in progress), infertility-clinic referrals.
- **Events** (4, `events.md` + `event-*.md`): AI cardiac product unveil (Dec 2025), Fars Research Week expo, Oman Future Tech. Expo (Prime_Vote), team statement.
- **Team** (12 members, `team.md`): CEO بهمن احمدی (Shiraz Univ. faculty, cryptography), board members, engineers, researchers.
- **Contact** (`contact.md`): Shiraz, Shiraz University Growth Center; Sat–Wed 8:00–17:00.

Saved as 24 markdown files + raw API JSON in `prime-shiraz-site/` (see `README.md` there). Note: the 4 indexed URLs now return the identical SPA shell — they belong to an older site version.
