You are a READ-ONLY measurement lane in the repo /home/me/Documents/projects/teleframe (PHP/Laravel package, namespace MeRezaRezaei\Teleframe\*). Do NOT edit, create, or delete ANY file. Do NOT run the test suite. Every bash command MUST be wrapped: `timeout -k 5 <SECONDS> <cmd>`.

GOAL: measure whether the Telegram-limit handling and capability/premium obligations are really implemented in shipped code, with exact evidence.

The verbatim words (the specification):
"but its constraints must have been managed since telegram has limits for message length and files so the log or whatever it is in shape separates into two sections" ... "for this section you must do an enhanced check on what one can send or cannot also if they have premium or not since if they have premium the limit will be lost"

Measure these, separately:
(C1) MESSAGE LENGTH LIMIT managed — Telegram's hard cap is 4096 UTF-16 code units (NOT 4096 bytes/characters — code-unit counting is the trap). Find the segmenter (src/Teleframe/Notify/MessageSegmenter.php). PROVE by reading its code: does it count UTF-16 code units or bytes or mb_strlen? Is it correct for emoji/astral-plane characters? Is splitting applied on the real send path for every transport (Bot API transport AND the MTProto/user transport AND the queue replay path), or only in one? Cite file:line. If you can determine it counts bytes, that is a SILENT-WRONG defect — name it.
(C2) FILE SIZE LIMIT managed — Telegram's upload caps (50MB via Bot API upload, 2000MB via the MTProto/cloud path; also a per-file and a 4GB-ish ceiling for the backup use case). Find what the notify core enforces BEFORE sending (src/Teleframe/Notify/CapabilityCheck.php, CapabilityTable.php, AttachmentFile.php). Does exceeding the limit raise a clear typed exception, or silently truncate/drop? Cite file:line.
(C3) "ENHANCED CHECK ON WHAT ONE CAN OR CANNOT SEND" — a capability check that actually runs on the send path. Which call sites invoke CapabilityCheck, and which send paths SKIP it? A capability check that exists but is only called from a console command and not from NotificationSender is PARTIAL — name which is which, with file:line.
(C4) PREMIUM — "if they have premium the limit will be lost" (i.e. premium RAISES the limit). Find src/Teleframe/Notify/PremiumProbe.php and PremiumStatus.php. Is the raised-limit path real (does a premium account actually get a bigger limit computed into the send), or is premium detected and then logged/ignored? Is the probe a live MTProto call, a cached lookup, or a stub? Cite file:line. Does the premium probe work on the Bot API transport at all (a bot's own premium is meaningless — is that recognised)?

METHOD REQUIREMENTS:
- For every item: VERDICT (implemented / partial / missing / wrong), severity class (data-loss / silent-wrong / unreachable / cosmetic), exact `path/File.php:LINE` per material fact, and the install configuration that triggers it.
- Quote decisive lines. If a fact cannot be evidenced, say UNPROVEN.
- Check whether tests assert these, but do NOT run them — just name the test file:line that asserts it, and say whether the assertion would actually catch the defect.

RETURN (final message, this exact structure, no preamble):
## C1 message length — verdict + counting unit proved from code + file:line + severity
## C2 file size — verdict + what happens on exceeding + file:line
## C3 capability check on send path — verdict + call sites + skipped paths + file:line
## C4 premium — verdict + does premium change the computed limit + probe reality + file:line
## TEST COVERAGE NOTE — which test file:line asserts each, and whether it would catch the defect
## GAPS

I'll start by mapping the Notify subsystem.
