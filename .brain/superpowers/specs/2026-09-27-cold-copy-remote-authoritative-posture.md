# The cold copy: a remote-authoritative posture for the store (V1.2, 84/100 → the deduction)

**Verbatim this answers** (`docs/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:298`):

> "i need each channel and deal with it as a bucket storage of min io in fact this
> api lets the thing that is needed to fetched from telegram and sotes in min io
> for fast delivery but **uses a mechnism of removing those that are no longer is
> requesting but the api is intact** and its diffrent from the laravel storage i
> need it to be diffrent but still i need it"

**And the scored deduction it removes** (`docs/verbatim-goals.md`, the Version One
table, V1.2 row):

> "the deduction is that a *cold* copy still depends on the local index and the
> local file until the reclamation policy is switched (`ReferencePolicy`, Cycle
> 16, `retain-local` is the default, so the default posture does not yet free
> anything)."

## The gap, measured

A cold copy is a host whose database was rebuilt elsewhere: the local
`tf_store_*` rows are empty, the local files are gone, and Telegram still holds
every byte. Measured against the code as shipped:

| Fact | Where |
|---|---|
| `get()` re-resolved a missing row from the channel already (fresh-login rediscovery) — so the READ was never the worst of it | `StoreService::manifestSourceFor()` |
| `exists()` and `size()` answered "absent" from the local row alone, so a cold bucket listed as EMPTY | `StoreService::exists()/size()` |
| `publishByReference()` THREW without a `tf_store_media` row — the hash-addressed half of the API needed a local database | `StoreService::publishByReference()` |
| `delete()` returned early without an object row, so a cold object could not be removed: "remove what is no longer requested" was unreachable | `StoreService::delete()` |
| `reclaimLocal()` concluded from a missing local row that "the local file is the only copy" and refused — a false inference in a bucket whose remote tier is the authority | `StoreService::reclaimLocal()` |
| A message id could not be addressed at all: `messages.search` takes a query, and a message id is not a query | `TelegramStoreChannel` had no id-addressed read |

The theme: **every one of those conclusions was drawn from the local index, and
the local index is the thing a cold copy does not have.**

## The ruling

### 1. The default does NOT move. `retain-local` ships.

The obvious way to make the goal read 100 is to flip the default. That would be a
package that silently deletes a host's local files on install, with nobody having
asked: `reclaimLocal()` is reachable from a facade, a scheduled command and a
reclaim loop, and a mis-scoped path in any of them becomes silent data loss on a
machine whose owner never chose bucket-storage semantics. So the shipped default
stays inert, and the cold behaviour is a NAMED, opt-in posture:

```
retain-local                 (DEFAULT) never frees, never treats a miss as licence to go remote
drop-local-after-index       frees once a LOCAL row is proven durable
cold-remote-authoritative    the cold posture: remote tier is the authority, local index is a cache
```

`trustsRemote()` and `reclaims()` are separate predicates on purpose: the two
facts are different decisions, and collapsing them is how a posture quietly
becomes "trust remote AND delete" without a name saying so. The cost of this
decision is stated rather than buried: **out of the box the store still retains
local files**, which is why V1.2 is not 100. That is the honest price of not
deleting a stranger's disk.

### 2. A local row still WINS a read. "Authoritative" is not "remote overrides local".

The cold posture does NOT make the channel's manifest override the local truth
table. A local row is not attacker-writable; a TFSTORE1 message in a bucket other
people can post in IS. Preferring the editable copy over the trusted one would
hand anyone who can post in a bucket the right to decide what a raw object reads
as — a strictly wider attack surface than before, which the brief forbids
outright. So the remote tier is consulted **only when there is nothing local**,
which is also the only situation in which a cold copy is in trouble. The posture
means *the local index is not a precondition*, not *the local index is
untrustworthy*.

### 3. Absence is never a reason to try the next candidate.

If the newest message carrying the marker does not parse as a manifest for that
name, the read is REFUSED loudly. Skipping to an older candidate until one
verifies is a plant-and-probe oracle — exactly how a planted message wins. The
consequence is documented instead of hidden: a foreign message can make a name
unreadable until it is removed, which grants channel writers strictly less than
the delete access they already have. The one place absence IS skipped is the
inventory (`listRemoteObjects`): one unparseable message must not hide every
other object in the channel, and nothing is ever served from an inventory.

### 4. The reclaim proof follows the posture; the ORDER does not change.

`drop-local-after-index` is satisfied by a durable local row; the cold posture is
satisfied by a durable REMOTE document, resolved from the message id and written
back as a cache. In both, the reference is proven BEFORE the deleter is
reachable, the deleter is still injected (`src/Teleframe/` never reaches a disk),
and a refusal has still touched nothing. The only thing removed is the false
inference "no local row ⇒ the local file is the only copy".

### 5. The remote tier is an interface, so no test is decided by the machine.

`RemoteTierContract` + `TelegramTier`, both injected into `StoreService`, and
every wire call behind an injected api map. A cold test binds a fake channel and
a fake resolver; the branch is chosen by the injection, never by whether this
host has a network, an extension, or a session string. That is the shape commits
`ee21e334` and `97413884` were written about, applied to this slice:
`test_the_cold_branch_is_decided_by_the_injected_tier_and_not_by_the_wire` runs
against an EMPTY wire and still resolves a reference.

## Shipped

- `src/Teleframe/Store/RemoteTierContract.php` — the seam (manifest / media /
  inventory), absence as `null`.
- `src/Teleframe/Store/TelegramTier.php` — the resolver. Decides only WHICH
  message is the candidate; every trust rule stays in `MetadataMessage` /
  `ObjectManifest` / `ManifestMac`.
- `TelegramStoreChannel::findMessageById()` — the id-addressed read, bounded
  twice (stops on a hit, stops a peer once a page is older than the id) with the
  no-forward-progress guard.
- `StoreService` — `referencePolicy` + `tier` constructor args;
  `exists()`, `size()`, `publishByReference()`, `delete()`,
  `reclaimLocal()` and `listRemoteObjects()` gained the cold arm, all gated on
  `trustsRemote()`. `objects()` deliberately stays the local projection (a page
  render must not become a history walk); `listRemoteObjects()` is its explicit
  cold twin.
- `ReferencePolicy` — the third mode, `trustsRemote()`, `durabilityProof()`.

## The honest limits

- **The fixtures prove OUR code, not Telegram's behaviour.** Every test here
  runs against `FakeStoreApi`, a closure map. That proves the store asks the
  right questions of an injected tier and refuses what it should. It proves
  nothing about a real `messages.search`, a real history page, or a real
  `file_reference` lifetime — Telegram expires file references, and no test here
  can see that. **No live run exists.** The first thing to do with a real account
  is reclaim one real file, then re-publish it by hash.
- **The Laravel wiring is not in this slice.** `src/Laravel/` was not mine to
  touch, so the posture is reachable only by constructing `StoreService` with
  it. The provider must read `teleframe.tstore.reference_policy` (env
  `TELEFRAME_REFERENCE_POLICY`) through `ReferencePolicy::fromString()` — which
  already exists and refuses a typo loudly. Until that lands, no host can turn
  this on from config, and the default retains local files.
- **A cold reclaim trusts a file_reference that Telegram may later expire.** The
  reclaim proves the document is addressable NOW, which is the same guarantee the
  shipped `drop-local-after-index` gives for a local row. Re-indexing a bucket
  whose references have expired is an operational job this design does not solve.
- **`findMessageById` pages history.** Id-addressing is a walk, not a lookup. It
  stops early, but a message id near the top of a huge channel is cheap and one
  near the bottom is not. Caching the resolved row locally is what keeps the
  cost to once.
- **Raw-object substitution remains a documented limit**, unchanged: a raw
  manifest carries no MAC, and an attacker who can post in a bucket can plant a
  complete, internally-consistent alternative object. Sealed objects are MAC'd
  and were not made weaker. See `assertManifestAuthenticated()`.
