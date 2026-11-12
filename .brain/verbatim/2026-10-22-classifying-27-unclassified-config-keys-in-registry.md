You are a sub-agent lane in /home/codeh/Documents/projects/teleframe-leak-repair (branch fix/public-history-instrument-and-repair). DO NOT push/commit. Every command carries `timeout -k 5 <secs>`. RED-first: the CI red below is your pasted red; prove GREEN locally.

CI RED (run 39745162377, shard-3, verbatim): "config key(s) declared but never classified by the dead-config audit: teleframe.deduplication.prefix, teleframe.deduplication.scope, teleframe.deduplication.ttl, teleframe.handler.dedup_scope, teleframe.handler.dedup_ttl, teleframe.handler.deduplication.prefix, teleframe.handler.deduplication.scope, teleframe.handler.deduplication.ttl, teleframe.handler.deduplication_scope, teleframe.handler.deduplication_ttl, teleframe.multi_session.dedup_scope, teleframe.multi_session.dedup_ttl, teleframe.multi_session.deduplication_scope, teleframe.multi_session.deduplication_ttl, teleframe.passport.accept_family, teleframe.proxy.default, teleframe.proxy.web.bridge_derivation, teleframe.proxy.web.carrier, teleframe.proxy.web.chunk_size, teleframe.proxy.web.initial_window, teleframe.proxy.web.max_frame_size, teleframe.web_proxy_server.carrier, teleframe.web_proxy_server.enabled, teleframe.web_proxy_server.listen_host, teleframe.web_proxy_server.port, teleframe.web_proxy_server.sponsor_channel, teleframe.web_proxy_server.tls_cert_file, teleframe.web_proxy_server.tls_key_file ... Add each to ConfigKeyRegistry::READ / DEAD / READ_BUT_IGNORED / READ_CONDITIONAL, with the file:line that reads it (or the proof that nothing does)."

Task:
1. Locate the registry (`grep -rn "readonly class\|const READ\|READ_BUT_IGNORED" src | grep -i configkey | head`) — likely src/Laravel/**/ConfigKeyRegistry.php. Read it fully to learn the exact entry shape + docblock contract (file:line evidence required per key).
2. For EACH of the 27 keys above, find the reader in src/: grep for the dotted config path or its fragments (e.g. "proxy.web", "web_proxy_server", "dedup_", "deduplication", "multi_session", "passport", "accept_family"). config('teleframe...') patterns and arrow-nav arrays count. Classify: READ (real consumer with file:line), READ_CONDITIONAL, READ_BUT_IGNORED, or DEAD (proven no reader). Use the exact semantics the registry docblock prescribes. Delete-or-classify: do NOT delete any config key.
3. The proxy/web_proxy_server keys are Cycle 29 proxy-support work (real consumers in src/Core/MTProto/Transport/*, src/Teleframe/*, src/Laravel/Console/*, dashboard controllers). The dedup/multi_session keys belong to Cycle 17/18 singles work (src/Teleframe/Handler/*, src/Telegram/MultiSession/* if present, src/Laravel/Console/teleframe:daemon). VERIFY before classifying as READ — a key with no real consumer must be DEAD (with the proof that you searched; say what you grepped).
4. Prove GREEN: `timeout -k 5 120 vendor/bin/phpunit tests/Config/DeclaredKeyCoverageTest.php` (find exact path via glob if different) and `timeout -k 5 120 vendor/bin/phpunit tests/Laravel/ConfigKeyDeclarationGateTest.php` (same). If the file names differ, glob for the exact gate names from the failure text ("DeclaredKeyCoverageTest", "ConfigKeyDeclarationGateTest") under tests/.
5. Also confirm the OTHER shard-3 failure's neighbor gates still pass: `timeout -k 5 120 vendor/bin/phpunit tests/Laravel/ConfigPublishSurfaceTest.php` if it exists.

Constraints: edit ONLY the ConfigKeyRegistry file (+ its array/constants if entries live elsewhere — report path); zero-regex rule DOES NOT apply to src/Laravel/** but DOES apply to anything under src/Teleframe/Handler, src/Core — you are only READING there anyway (grep your tool is fine; the ban is on preg_* in the SHIPPED code, not in your search). Never full-suite, never tests/Config whole directory if huge — single files as named. Return COMPLETE with the diff + classification table (key → verdict → evidence file:line) + pasted green outputs. Nested subagents ok if collected before finishing.

COMPLETE

Classification (key → verdict → evidence):

READ (real consumer, file:line):
- teleframe.passport.accept_family → READ → src/Teleframe/Passport/PassportConfig.php:134 (parent block + leaf index)
- teleframe.web_proxy_server.carrier → READ → src/Laravel/Console/WebProxyServerCommand.php:53,63
- teleframe.web_proxy_server.enabled → READ → :53,55
- teleframe.web_proxy_server.listen_host → READ → :53,61
- teleframe.web_proxy_server.port → READ → :53,62
- teleframe.web_proxy_server.sponsor_channel → READ → :53,64
- teleframe.web_proxy_server.tls_cert_file → READ → :53,65
- teleframe.web_proxy_server.tls_key_file → READ → :53,66

DEAD (no reader; searched src/ + bin/ for config accessors and dotted literals; Deduplicator uses hardcoded tg:bus:dedup constant; proxy.web leaves never indexed):
- teleframe.deduplication.{prefix,scope,ttl}
- teleframe.handler.dedup_{scope,ttl}, deduplication.{prefix,scope,ttl}, deduplication_{scope,ttl} (10 keys)
- teleframe.multi_session.dedup_{scope,ttl}, deduplication_{scope,ttl} (4 keys)
- teleframe.proxy.default, teleframe.proxy.web.{bridge_derivation,carrier,chunk_size,initial_window,max_frame_size}

Green outputs:
- `tests/Config/DeclaredKeyCoverageTest.php`: OK (34 tests, 98 assertions)
- `tests/Laravel/Support/ConfigKeyDeclarationGateTest.php`: OK (4 tests, 16 assertions)
- `tests/Laravel/Support/ConfigPublishSurfaceTest.php`: OK (4 tests, 14 assertions)
- `tests/Config/DeadKeyRegressionTest.php`: OK (26 tests, 28 assertions)
