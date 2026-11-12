Create QueryEngine components at src/Telegram/MultiSession/QueryEngine/

Files to create:
1. Query.php - The query condition (what to observe)
2. Action.php - The action to execute (what to do)
3. Policy.php - Execution policy (cooldown, dedup, cycle breaking)
4. QueryContract.php - Interface binding query→action with policy
5. BindingId.php - Value object for binding identifiers

Requirements:
- Query: type (string), params (array), correlationId (string|null)
- Action: handlerClass (string), payload (array), version (string|null)
- Policy: cooldownMs (int), dedupWindowMs (int), maxExecutions (int), breakCycles (bool), cycleBreakers (array)
- QueryContract: getQuery(), getAction(), getPolicy(), getVersion()
- BindingId: value object with UUID
- All use strict types, declare(strict_types=1)

Done. Created the five QueryEngine components under `src/Telegram/MultiSession/QueryEngine/` with strict types, added autoload mapping, and verified PHP syntax + phpstan.
