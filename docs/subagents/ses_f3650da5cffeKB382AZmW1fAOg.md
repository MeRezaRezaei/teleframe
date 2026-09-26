# Subagent report `ses_f3650da5cffeKB382AZmW1fAOg`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: Write go-to-market offer (@general subagent)
- started: 2026-09-22T15:14:53Z
- messages: 7
- tokens in/out/reasoning: 22925/5815/4280

---

Written to `.waves/w2/goto-market.md`.

**Best 3 channels**
1. **Stacker News** (Lightning topic) — highest buyer intent, sats-spam-tax keeps it clean
2. **HN Show HN** — largest reach; dev/self-hosted fit, discloses maker
3. **r/selfhosted** — ~1M members; post as discussion, obey 10% self-promo rule

**First post:** Variant A → Show HN (best reach-to-effort; Variant B follows day 6 on Stacker News).

**Must be live before posting**
1. Real public URL verified resolving now (quick tunnels rotate — recheck morning of)
2. `/buy` live end-to-end: tier → invoice → paid → visible change
3. Provisioning hook logging every settled payment (hash, tier, endpoints)

**Hard blocker:** LNbits is on a simulated funding backend — switch to a real Lightning source and prove one real invoice before accepting money. Also reconcile sat figures against live sats/USD.
