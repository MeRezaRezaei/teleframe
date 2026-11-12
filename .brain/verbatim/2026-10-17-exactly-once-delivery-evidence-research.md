You are gathering PRIMARY EVIDENCE for a research report on update delivery semantics: exactly-once vs at-least-once. Your lane is ONE topic: WELL-ARGUED ENGINEERING WRITE-UPS ON BOTH SIDES, with real quotable claims.

Working directory: /home/codeh/Documents/projects/teleframe
You have the `firecrawl` CLI authenticated. Use it:
  mkdir -p .firecrawl
  firecrawl search "your query" --json -o .firecrawl/<slug>.json
  firecrawl scrape "<url>" -o .firecrawl/<slug>.md
Read the files. Exact quotes + URLs are the deliverable.

RULES
- ONLY modify files under .firecrawl/. Do not commit.
- Real sources only. Every claim carries a URL. Mark UNSOURCED rather than asserting.
- Prefer primary/authoritative: papers, official vendor engineering blogs with named authors, conference talks. Label general blogs as blogs.
- I need BOTH sides argued well. Do not give me only the "exactly-once is possible" side.

FIND, at minimum:
A. EXACTLY-ONCE IS ACHIEVABLE (argue this side):
   - Kafka's idempotent producer + exactly-once semantics via transactions (kafka.apache.org documentation, and the "What Does Exactly-Once Mean in Kafka?" blog by Neha Narkhede — 2019). Get exact wording on the guarantees and their LIMITS.
   - Any write-up on exactly-once being a valid end-to-end abstraction inside a system you control.
B. EXACTLY-ONCE IS A MYTH / UNACHIEVABLE (argue this side):
   - microservices.io's idempotent-consumer pattern
   - Any well-argued piece on "you cannot have exactly-once over a network" (e.g. Kleppmann's "Please Stop Calling Databases Distributed or Shared" / his data replication lecture, Pat Helland "Life Beyond Distributed Transactions", Marc Shapiro's "Inconsistency Models", Jepsen-style reasoning)
   - The specific failure mode: a duplicate arrives, the handler performs the effect, THEN the ack/offset-commit fails, and the update is redelivered — the effect cannot be un-done. Find a source that states this double-execution hazard explicitly.
C. THE ACCEPTED SUBSTITUTE — find explicit statements of this, with quotes:
   - idempotent handlers + a dedup key / inbox table / unique constraint
   - at-least-once delivery + idempotent consumer
   - inbox pattern / transactional outbox pattern (microservices.io has both — scrape them)
   - "marking AFTER success" vs "marking BEFORE" — find a source that discusses the ordering of the dedup-marker write relative to the side effect
D. Any source that explains WHY an ack/commit can fail after the effect succeeded (network partition, timeout without response, ack lost), which is the root cause of the double-execution hazard.

DELIVERABLE: write a Markdown file .firecrawl/LANE2-exactly-once.md with four sections A/B/C/D. Each substantive claim = 1–3 sentence summary + verbatim quote + URL. Then return that same content as your final answer text with every URL and quote intact. I cannot see your files — the URLs must be in your answer.

I'll start by searching for primary sources across both sides.

Authenticated. Running parallel searches across both sides.

Search backend needs short keyword queries; scrape works. Firing a parallel batch.

Old blog URLs now redirect. Locating current URLs via short-keyword search.

Found the real URLs. Continuing with parallel batch.

Rich material. Continuing batch — Kafka docs, Helland, Brooker, Shapiro, Flink paper.
