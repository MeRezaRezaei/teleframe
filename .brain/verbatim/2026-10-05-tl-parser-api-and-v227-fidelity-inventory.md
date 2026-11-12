READ-ONLY RESEARCH MISSION. Repo: /home/me/Documents/projects/teleframe (PHP 8.x, namespace MeRezaRezaei\Teleframe).

CHILD LEVEL: L2. You owe an accurate inventory of the TL parser API and the ACTUAL content of the Telegram TL file. You must NOT re-plan, NOT widen scope, NOT edit any file, NOT spawn further agents. You produce ONE report.

GOAL: I am writing `bin/audit-fidelity.php`. It must parse `schema/sources/TL_telegram_v227.tl` with the repo's own `TlParser` and read, for every TL type/constructor: its params, each param's declared type string and flags (`flags:#`, `?X` optional, `vector<...>`, `Type<flags>`). I need the exact API and the real measured statistics of that file.

Read (and only these + what they directly reference):
- src/Schema/Generator/TlParser.php (full)
- src/Schema/Generator/Model/** (all: TlScheme, TlType, TlParam, TlCtor and any siblings)
- tests/Schema/TlParserTest.php and tests/Schema/TlMetamodelTest.php (to see intended usage)
- schema/sources/TL_telegram_v227.tl — measure it, do not dump it whole.

Then WRITE AND RUN a throwaway PHP script (put it in /tmp/fidelity-tl-probe.php, NOT in the repo) that autoloads the repo's vendor/ and:
(a) parses TL_telegram_v227.tl via TlParser::parseFile();
(b) prints: total types, total constructors;
(c) prints EVERY distinct raw declared param TYPE STRING that appears anywhere (e.g. `int`, `long`, `int128`, `string`, `bytes`, `true`, `vector<Update>`, `flags:#`, `Peer`, `Message`, `optional<X>`, `X<flags>`, `!X`, `int[]`, `Object`, ...) — with a COUNT for each, sorted by count desc. This list is CRITICAL: it is my type-fidelity vocabulary. Be exhaustive — I need every spelling that occurs, including combinators like `vector<int>`, `vector<InputPeer>` and flag forms `MessageMedia#1234`, `flags.0?true`;
(d) for every param in the file, classify: how many are bare scalar (int/long/int128/double/true/false/string/bytes/Object/Date/...), how many are `vector<...>`, how many are type references, how many are `optional`-ish/flagged-optional (`?` marker), how many carry a generic-flag suffix `<...>`, how many are constructor-conditional (`flags.N?`);
(e) list the TL TYPES that are marked `%` or with any special marker, and any lines that are NOT `type X = Ctor { ... }` (i.e. functions, bare constructors) — report their count and 5 examples.

Give me the exact method/property names on TlScheme / TlType / TlParam / TlCtor that expose all of the above (e.g. how do you get a param's declared type string vs its baseType? how do you detect `vector<>`? how do you detect an optional-by-flag param `flags.0?true`? how do you detect the numeric constructor id?).

Every command carries a timeout: `timeout -k 5 60 php ...`. Clean up /tmp files you create. Never read .env. Never contact the network. Never run the test suite.

Return a dense technical report with the FULL distinct-type-string table (count + spelling) and the exact API names, with file:line references. No preamble.

I'll start by reading the parser and its model classes.

Note the classes are `TlConstructor`/`TlMethod`, not `TlCtor`. Reading all models plus locating the TL file.

Now the probe script. Writing it to `/tmp/fidelity-tl-probe.php`.

Section (c) was truncated at 400. Running a second probe for the full 760-spelling table plus the remaining questions.

Ternary with array-append isn't a valid expression. Fixing.

Cleanup done; no repo files touched (the `git status` entries are pre-existing from other lanes). Report:

---

# TL parser API + measured content of `schema/sources/TL_telegram_v227.tl`

## 0. Facts you must know before writing the audit

| Fact | Value |
|---|---|
| File path | `schema/sources/TL_telegram_v227.tl` (repo root — **not** `src/Schema/schema/sources/`, that dir has `api_full.tl`/`mtproto_full.tl`) |
| Lines | 3039; 2410 definition lines ending `;` |
| Structure | **no** `---types---` header (types is the default section); `---functions---` at line 2223; `// LAYER 227` at line **3039** (last line) → layer autodetect works |
| Parse result | `types: 632`, `constructors: 1620`, `methods: 790`, `crcMismatches: 5` |
| Total params | **7684** (5425 in constructors, 2259 in methods) |
| Distinct `TlParam::$raw` spellings | **900** (760 occur in constructors; methods add 140 more) |
| `<flags>` generic-flag suffix | **0 occurrences.** `vector<` lowercase: **0**. `%`: **0**. `int128`: **0**. bare `Object`: **0**. `(`: **0** |

`TlParser::parseFile()` on this file **succeeds** with `strict: false`. With `strict: true` it would throw on the 5 crc mismatches.

---

## 1. The API — exact names

### `MeRezaRezaei\Teleframe\Schema\Generator\TlParser` — `src/Schema/Generator/TlParser.php`

| Member | Line | Signature |
|---|---|---|
| `parseFile` | `:25` | `public static function parseFile(string $path, int $layer = 0, bool $strict = false): TlScheme` |
| `parseString` | `:33` | `public static function parseString(string $tl, int $layer = 0, string $file = '<string>', bool $strict = false): TlScheme` |
| `layerFromComment` | `:60` | private; regex-free `// LAYER N`, **first match wins** |
| `parseDefinition` | `:83` | private |
| `splitIdAndParams` | `:193` | private; hex ids may be **shorter than 8 digits** (leading zeros dropped) |
| `genericArgName` | `:253` | private; matches `{X:Type}` |

Grammar mechanics you depend on:
- Param tokenization: `explode(' ', $paramStr)` (`:123`) — **space-split only**. A colon splits `name:type` (`:134`). A token that is a generic arg `{X:Type}` becomes `kind=generic` (`:127`). Anything else after the first generic → `__generic__` filler (`:141`).
- A **standalone** `flags.0?true` token (no colon) would be **rejected** (`TlParseException`, `:146`). It never occurs in this file — always written `fieldname:flags.0?true`.
- `strrpos($body, ' = ')` splits LHS/RHS (`:90`), so only the **last** ` = ` counts.
- No `#id` → the name must be lowercase-only, and `$id = 0` (`:110`). **0 such lines in this file.**
- crc verification at `:156`; on mismatch it records and continues unless `strict` (`:167-173`). **Stated file ids are the wire truth** — use `$ctor->id`, never recompute.

### `Model\TlScheme` — `src/Schema/Generator/Model/TlScheme.php`

| Member | Line |
|---|---|
| `public readonly int $layer` | `:17` |
| `public array $crcMismatches` — `array<string, array{stated:string, computed:string}>`, hex strings, keyed by ctor name | `:15` |
| `types(): array<string,TlType>` — keyed by **full** type name | `:81` |
| `methods(): array<string,TlMethod>` — keyed by full method name | `:87` |
| `counts(): array{types:int,constructors:int,methods:int}` | `:93` |
| `ensureType(string): TlType` | `:21` |
| `addType`, `addConstructor`, `removeConstructor`, `addMethod` | `:26`, `:40`, `:59`, `:74` |

⚠️ `addMethod()` calls `ensureType($m->returnType)` (`:77`) — **this is why `types()` contains 30 phantom types** (`X` + 29 × `Vector<…>`) that have **zero constructors**. Filter them: `$type->isUnion() === false`.

### `Model\TlType` — `src/Schema/Generator/Model/TlType.php`

| Member | Line |
|---|---|
| `public readonly string $name` — full name (`User`, `messages.Dialogs`, `Vector<SecureValue>`, `Vector t`, `X`) | `:13` |
| `constructors(): array<string,TlConstructor>` — keyed by full ctor name | `:23` |
| `isUnion(): bool` | `:28` |
| `namespace(): ?string`, `shortName(): string` | `:33`, `:40` |

**There is no `TlCtor`.** The class is `TlConstructor`.

### `Model\TlConstructor` — `src/Schema/Generator/Model/TlConstructor.php`

| Member | Line |
|---|---|
| `public readonly string $name` | `:17` |
| **`public readonly int $id`** — the numeric crc32; hex via `sprintf('%08x', $id)` | `:18` |
| `public readonly string $resultType` | `:20` |
| `params(): array<string,TlParam>` — keyed by name, **generic fillers excluded** | `:54` |
| `allParams(): list<TlParam>` — declaration order, **fillers included** | `:66` |
| `canonical(): string` | `:72` |
| `namespace()`, `shortName()`, `resultNamespace()`, `resultShortName()` | `:25`,`:32`,`:39`,`:46` |

### `Model\TlMethod` — `src/Schema/Generator/Model/TlMethod.php`

`name` `:17`, **`id`** `:18`, **`returnType`** `:20`, `params()` `:26`, `allParams()` `:38`, `canonical()` `:72`, `namespace()` `:43`, `shortName()` `:50`, `returnNamespace()` `:57`, `returnShortName()` `:64`.

### `Model\TlParam` — `src/Schema/Generator/Model/TlParam.php` (the critical one)

Ctor: `__construct(string $name, string $rawType, ?string $token = null)` — `:31`

| Member | Line | Meaning |
|---|---|---|
| `public readonly string $name` | `:32` | field name (`flags`, `flags2`, `A`, `M1`, `X`, `__generic__`) |
| **`public readonly string $raw`** | `:22` | **the declared type string, verbatim** — your fidelity vocabulary key. Does **NOT** include the `name:` part. |
| `public readonly string $token` | `:121` | verbatim source token: `name:raw`, or a bare generic filler |
| `public readonly bool $isFiller` | `:23` | true only for `__generic__` |
| `kind(): 'scalar'\|'ref'\|'vector'\|'nat'\|'true'\|'generic'` | `:133` | |
| `baseType(): string` | `:139` | element/target/scalar name after stripping conditional, `%`, `!`, `Vector<>`, `{}` |
| **`conditional(): ?array{0:string,1:int}`** | `:145` | `['flags', 14]` for `flags.14?X` |
| `isBare(): bool` | `:150` | `%X` — **0 in this file** |
| `isAny(): bool` | `:155` | `!X` — **11, all methods** |
| `SCALARS` const | `:20` | `['int','long','double','string','bytes','int128','int256','#','true']` |

Recognition order in the ctor (this is exactly how to classify):
1. conditional prefix — split at **first `?`**; left must be `lowerName.DIGITS` and right non-empty (`:44-54`). Carrier charset is `[a-z][a-zA-Z0-9_]*` (`isLowerName`, `:124`) — **no dots**; `flags2` matches.
2. `%` then `!` prefix strip, in that order (`:59-66`)
3. `isFiller` → `generic` (`:70`)
4. `{X:Type}` → `generic`, base = `X` (`:77`)
5. `Vector<…>` / `vector<…>` → `vector`, base = inner (`:87`)
6. `{scalar}` brace-strip → then `#` → `nat` (`:102`), `true` → `true` (`:107`), `SCALARS` → `scalar` (`:112`), else `ref` (`:117`)

### Answers to your specific "how do I detect X" questions

| Question | Answer |
|---|---|
| declared type string vs baseType | `$p->raw` (verbatim, e.g. `flags.14?Vector<MessageEntity>`) vs `$p->baseType()` (`MessageEntity`). `raw` includes the conditional; `baseType` never does. |
| detect `vector<>` | `$p->kind() === 'vector'`; element = `$p->baseType()`. Lowercase `vector<` is supported by the parser but occurs **0×**. |
| detect optional-by-flag `flags.0?true` | `$p->conditional() !== null` → `['flags', 0]`; carrier name = `$c[0]`, bit = `$c[1]`. |
| detect the flags **carrier itself** | `$p->kind() === 'nat'` — `flags:#` parses to `name='flags'`, **`raw='#'`**, `baseType='#'`. There is **no** `flags:#` raw string. 710 named `flags`, 5 named `flags2`. |
| numeric constructor id | `$ctor->id` (int). Hex: `sprintf('%08x', $ctor->id)`. |
| bare/any markers | `$p->isBare()` (`%`), `$p->isAny()` (`!`). |
| generic arg vs filler | `$p->isFiller`, plus `kind()==='generic'`. |
| `<flags>` generic-flag suffix | **Not supported by `TlParam` and not needed** — 0 occurrences. |

---

## 2. Full distinct raw type-string table — **900 spellings / 7684 occurrences**, count desc

Format: `count | spelling`.

```
1019 | int                    763 | string                 716 | #                       600 | long
 298 | flags.0?true           235 | InputPeer              180 | flags.1?true 116 | bytes
 105 | flags.2?true           105 | Vector<User>            90 | flags.0?string 87 | flags.0?int
  85 | InputUser 84 | Peer                    78 | flags.3?true 72 | Vector<Chat>
  68 | flags.1?string          63 | Vector<int>             62 | Bool                    61 | flags.1?int
  56 | InputChannel            55 | flags.5?true            51 | flags.2?string          51 | RichText
  48 | flags.4?true            39 | InputGroupCall          38 | flags.2?int             34 | flags.7?true
  34 | flags.6?true            32 | Vector<long>            29 | flags.0?long            26 | flags.4?int
  26 | flags.3?string          26 | StatsGraph              24 | flags.3?int             24 | DataJSON
  24 | flags.8?true            22 | double                  21 | flags.2?ReplyMarkup     20 | TextWithEntities
  20 | Vector<string>          19 | flags.10?true           19 | flags.9?true            19 | Message
  18 | flags.11?true           18 | flags.10?KeyboardButtonStyle  17 | InputStickerSet     17 | flags.4?string
  16 | InputDocument 16 | flags.13?true           16 | Vector<Message>         16 | Vector<Document>
  14 | flags.12?true           14 | flags.14?true           14 | Vector<InputPeer>       13 | flags.1?Vector<MessageEntity>
  13 | flags.16?true           13 | flags.10?int            13 | SecureValueType         12 | flags.19?true
  12 | flags.5?int             12 | Document                11 | flags.15?true           11 | flags.1?long
  11 | StarGift                11 | StarsAmount             11 | flags.0?Bool            11 | StatsAbsValueAndPrev
  11 | flags.1?InputPeer       11 | {X:Type}                11 | !X                      10 | flags.4?long
  10 | flags.0?bytes           10 | ExportedChatInvite      10 | Reaction                10 | Vector<PageBlock>
  10 | flags.0?InputPeer        9 | InputGeoPoint            9 | flags.0?Vector<int>      9 | flags.6?int
   9 | Photo                    9 | GeoPoint 9 | flags.1?TextWithEntities  9 | Vector<Peer>
   9 | flags.1?Peer             9 | flags.2?long             9 | Vector<InputUser>        9 | PageCaption
   9 | InputMedia               9 | InputSavedStarGift       9 | MediaAreaCoordinates     9 | InputChatlist
   8 | flags.17?true            8 | flags.0?Peer             8 | flags.3?long             8 | flags.5?string
   8 | ChannelParticipant       8 | flags.3?Vector<MessageEntity>  8 | InputEncryptedChat   8 | InputPhoneCall
   7 | InputFile 7 | InputPhoto               7 | Invoice 7 | flags.18?true
   7 | flags.26?true            7 | flags.11?int             7 | flags.16?string          7 | flags.15?int
   7 | Vector<MessageEntity>    7 | PhoneCallProtocol        7 | InputStorePaymentPurpose  7 | InputCheckPasswordSRP
   7 | flags.13?InputPeer       6 | flags.7?int              6 | flags.24?true            6 | flags.27?true
   6 | flags.28?true            6 | flags.6?string           6 | PeerNotifySettings       6 | flags.3?Bool
   6 | flags.8?long             6 | flags.1?Bool             6 | ChatBannedRights         6 | Vector<bytes>
   6 | EmojiStatus              6 | MessagesFilter           6 | flags.2?InputPeer        6 | flags.0?InputReplyTo
   5 | Vector<DocumentAttribute>  5 | flags.20?true           5 | flags.21?true 5 | flags.23?true
   5 | flags.25?true            5 | flags.17?int             5 | flags.2?Photo            5 | flags.9?int
   5 | flags.7?Vector<MessageEntity>  5 | flags.25?int        5 | flags.0?Document        5 | flags.0?PaymentRequestedInfo
   5 | flags.2?Bool             5 | MessageMedia             5 | StoryItem                5 | Vector<Update>
   5 | flags.7?string           5 | flags.11?string          5 | flags.1?Document         5 | flags.8?string
   5 | StickerSet               5 | ChatAdminRights          5 | Vector<StickerSetCovered>  5 | AutoSaveSettings
   5 | flags.18?long            5 | flags.17?InputQuickReplyShortcut  5 | flags.21?long   5 | InputAiComposeTone
   4 | flags.2?InputDocument    4 | flags.0?InputFile        4 | flags.29?true            4 | flags2.1?true
   4 | flags2.16?true           4 | flags.14?int             4 | flags.22?true            4 | flags.20?int
   4 | flags.13?int             4 | flags.24?int             4 | flags.11?long            4 | flags.3?MessageReplyHeader
   4 | WebPage                  4 | flags.5?long             4 | flags.7?long             4 | flags.2?bytes
   4 | Vector<ForumTopic>       4 | SendMessageAction        4 | InputBotInlineMessageID  4 | Vector<Reaction>
   4 | Vector<Photo>            4 | Vector<StickerPack>      4 | InputBotInlineMessage    4 | flags.5?WebDocument
   4 | ForumTopic               4 | PeerColor                4 | flags.0?Vector<MessageEntity>  4 | AutoDownloadSettings
   4 | CodeSettings             4 | flags.0?InputUser        4 | InputInvoice 4 | Vector<InputSavedStarGift>
   3 | flags.0?TextWithEntities  3 | Vector<InputMedia>       3 | flags.1?InputFile        3 | flags.2?double
   3 | flags2.2?true            3 | flags2.3?true            3 | flags2.19?true           3 | flags2.14?long
   3 | flags.13?long            3 | flags.16?int             3 | flags.18?int             3 | flags.12?int
   3 | flags.8?Peer             3 | flags.2?MessageFwdHeader  3 | flags.0?Photo           3 | Vector<SecureValueType>
   3 | WallPaper                3 | flags.12?long            3 | flags.19?int             3 | Vector<TodoItem>
   3 | Birthday                 3 | PollAnswer               3 | User                     3 | flags.6?Bool
   3 | flags.9?string           3 | flags.2?WallPaperSettings  3 | PeerSettings            3 | Vector<Dialog>
   3 | flags.0?GeoPoint         3 | DialogPeer               3 | Vector<GroupCallParticipant>  3 | StoriesStealthMode
   3 | StarGiftAuctionState     3 | StarGiftAuctionUserState  3 | updates.State            3 | Chat
   3 | flags.0?InputDocument    3 | Updates 3 | flags.2?WebDocument      3 | GroupCallParticipant
   3 | ChatReactions            3 | JSONValue 3 | flags.3?Peer             3 | flags.4?Vector<InputUser>
   3 | flags.8?int              3 | Vector<StarGiftAttribute>  3 | StarGiftAttributeRarity  3 | Vector<InputPrivacyRule>
   3 | InputWallPaper           3 | WallPaperSettings        3 | InputTheme 3 | flags.23?InputRichMessage
   3 | Vector<InputDialogPeer>  3 | InputDialogPeer          3 | flags.0?DataJSON         3 | InputBotInlineResult
   3 | BotCommandScope
   2 | flags.0?Vector<InputDocument>  2 | flags.0?InputWebDocument  2 | flags.2?InputMedia    2 | Poll
   2 | TodoList                 2 | flags2.4?true            2 | flags2.10?true           2 | flags2.11?true
   2 | flags2.17?true           2 | flags2.20?true           2 | flags2.0?Vector<Username>  2 | flags2.8?PeerColor
   2 | flags.1?bytes            2 | ChatPhoto                2 | flags.14?ChatAdminRights  2 | flags.18?ChatBannedRights
   2 | flags.30?true            2 | flags2.12?true           2 | flags2.15?true           2 | flags2.10?int
   2 | ChatParticipants         2 | flags.14?long            2 | flags2.8?int            2 | flags2.18?int
   2 | flags.0?ChatParticipant  2 | flags2.9?true            2 | flags.28?Peer           2 | flags.9?MessageMedia
   2 | flags.20?MessageReactions  2 | flags2.6?long           2 | flags.0?WebDocument     2 | PollResults
   2 | flags.0?MessageMedia     2 | flags.0?StoryItem        2 | flags.1?Vector<string>   2 | Vector<MessageExtendedMedia>
   2 | PaymentCharge            2 | flags.0?PhoneCallDiscardReason  2 | Vector<SecureValue>    2 | SecureCredentialsEncrypted
   2 | flags.12?Peer            2 | flags.18?Peer            2 | flags.6?Peer             2 | flags.3?Vector<Peer>
   2 | flags.1?DraftMessage     2 | flags.1?Vector<VideoSize>  2 | auth.Authorization      2 | flags.3?NotificationSound
   2 | flags.7?Bool             2 | flags.8?NotificationSound  2 | UserStatus              2 | Vector<PeerBlocked>
   2 | Vector<DcOption>         2 | Vector<PrivacyRule>       2 | flags.0?Vector<DialogPeer>  2 | PhoneCall
   2 | flags.0?DialogFilter     2 | GroupCall                2 | flags.2?ExportedChatInvite  2 | Vector<BotCommand>
   2 | BotMenuButton            2 | Vector<ReactionCount>    2 | Vector<QuickReply>       2 | flags.0?Message
   2 | StarsRevenueStatus       2 | PaidReactionPrivacy      2 | auth.SentCode            2 | JoinChatBotResult
   2 | Vector<EncryptedMessage>  2 | storage.FileType         2 | flags.10?string          2 | flags.15?Reaction
   2 | EncryptedFile            2 | InputRichMessage         2 | RichMessage 2 | flags.0?MaskCoords
   2 | flags.4?Photo            2 | SecurePasswordKdfAlgo    2 | Vector<StickerKeyword>   2 | RequestPeerType
   2 | Vector<KeyboardButtonRow>  2 | BotInlineMessage        2 | flags.4?Peer             2 | TopPeerCategory
   2 | flags.4?InputReplyTo     2 | flags.5?InputMedia       2 | flags.8?SuggestedPost    2 | Vector<LabeledPrice>
   2 | flags.1?Vector<ShippingOption>  2 | ChannelLocation     2 | flags.0?SecureData       2 | flags.5?SecurePlainData
   2 | Vector<SecureRequiredType>  2 | Vector<SecureValueError>  2 | flags.0?InputMedia     2 | BaseTheme
   2 | flags.25?string          2 | flags.27?int 2 | DialogFilter             2 | StatsDateRangeDays
   2 | flags.0?double           2 | flags.3?InputPeer        2 | flags.1?Vector<InputPeer>  2 | flags.2?Vector<string>
   2 | flags.4?Bool             2 | flags.1?ChatAdminRights  2 | flags.2?ChatAdminRights  2 | Vector<StoryItem>
   2 | flags.7?bytes            2 | flags.6?long             2 | flags.2?Vector<int>      2 | flags.1?Vector<int>
   2 | Vector<SavedDialog>      2 | flags.4?Vector<long>     2 | InputBusinessRecipients  2 | BusinessRecipients
   2 | BusinessAwayMessageSchedule  2 | flags.23?int          2 | Vector<StarGift>        2 | Vector<StarGiftUpgradePrice>
   2 | Vector<WebDomainException>  2 | flags.2?Vector<InputRichFile>  2 | InputPasskeyCredential  2 | InputNotifyPeer
   2 | ReportReason             2 | InputPrivacyKey          2 | EmailVerifyPurpose       2 | flags.3?Vector<InputThemeSettings>
   2 | InputBusinessChatLink    2 | ProfileTab               2 | Vector<InputMessage>     2 | flags.22?SuggestedPost
   2 | InputChatPhoto           2 | InputEncryptedFile       2 | flags.14?InputMedia      2 | flags.0?Reaction
   2 | flags.2?DataJSON         2 | InputBotApp              2 | InputFileLocation        2 | flags.1?Vector<InputUser>
   2 | InputStickerSetItem      2 | flags.3?int256           2 | flags.3?bytes
```

Then the **452 single-occurrence spellings** (`count = 1` each), in the parser's own sort order:

```
{t:Type}   [   t   ]   flags.3?InputDocument   flags.2?InputFile   flags.6?InputPhoto   flags.3?InputPhoto
flags.2?InputPhoto   InputGame   flags.3?InputMedia   flags.3?VideoSize   flags2.13?true   flags2.18?true
flags.5?UserProfilePhoto   flags.6?UserStatus   flags.18?Vector<RestrictionReason>   flags.19?string
flags.22?string   flags.30?EmojiStatus   flags2.5?RecentStory   flags2.9?PeerColor   flags2.12?int
flags2.15?long   flags.6?InputChannel   flags.9?Vector<RestrictionReason>   flags.15?ChatBannedRights
flags2.4?RecentStory   flags2.7?PeerColor   flags2.9?EmojiStatus   flags2.11?int   flags2.13?long
flags2.18?long   flags.13?ExportedChatInvite   flags.3?Vector<BotInfo>   flags.12?InputGroupCall
flags.15?Peer   flags.17?Vector<long>   flags.18?ChatReactions   flags2.0?true   flags2.5?true
flags2.6?true   flags2.14?true   flags.23?ExportedChatInvite   Vector<BotInfo>   flags.8?StickerSet
flags.15?ChannelLocation   flags.21?InputGroupCall   flags.25?Vector<string>   flags.26?Peer
flags.27?string   flags.28?int   flags.28?Vector<long>   flags.29?Peer   flags.30?ChatReactions
flags2.13?int   flags2.4?PeerStories   flags2.7?WallPaper   flags2.9?int   flags2.10?StickerSet
flags2.17?BotVerification   flags2.21?long   flags2.22?ProfileTab   flags2.23?long   Vector<ChatParticipant>
flags2.8?true   flags.29?int   flags2.12?string   flags2.0?long   flags2.19?Peer   flags.6?ReplyMarkup
flags.23?MessageReplies   flags.17?long   flags.22?Vector<RestrictionReason>   flags.30?int
flags2.2?long   flags2.3?FactCheck   flags2.5?int   flags2.7?SuggestedPost   flags2.11?string
flags2.13?RichMessage   MessageAction   flags.4?Document   flags.5?Vector<Document>   flags.9?Photo   Game
flags.4?MessageExtendedMedia   flags.0?messages.EmojiGameOutcome   flags.0?Vector<TodoCompletion>
flags.2?BotApp   ChatTheme   flags.4?TextWithEntities   Vector<RequestedPeer>   flags.11?Peer
flags.14?string   flags.7?Peer   flags.8?StarsAmount   flags.4?StarsAmount   Folder   Vector<PhotoSize>
auth.SentCodeType   flags.1?auth.CodeType   flags.0?help.TermsOfService   flags.4?NotificationSound
flags.5?NotificationSound   flags.9?NotificationSound   flags.10?NotificationSound   flags.13?string
flags.15?string   flags2.7?true   flags2.23?true   flags2.24?true   flags2.26?true   flags.21?Photo
flags.22?Photo   flags.3?BotInfo   flags.15?ChatTheme   flags.17?ChatAdminRights   flags.18?ChatAdminRights
flags.24?WallPaper   flags.25?PeerStories   flags2.0?BusinessWorkHours   flags2.1?BusinessLocation
flags2.2?BusinessGreetingMessage   flags2.3?BusinessAwayMessage   flags2.4?BusinessIntro   flags2.5?Birthday
flags2.6?int   flags2.11?StarRefProgram   flags2.12?BotVerification   flags2.15?DisallowedGiftsSettings
flags2.17?StarsRating   flags2.18?StarsRating   flags2.20?ProfileTab   flags2.21?Document
flags2.22?TextWithEntities   flags2.25?long   Vector<Contact>   Vector<ImportedContact>   Vector<PopularContact>
flags.3?SearchPostsFlood   ChatFull   Vector<Username>   EncryptedMessage   EncryptedChat   NotifyPeer
PrivacyKey   messages.StickerSet   flags.1?InlineQueryPeerType   flags.1?InputBotInlineMessageID   DraftMessage
PostAddress   LangPackDifference   flags.0?Poll   Vector<FolderPeer>   Vector<PeerLocated>   Theme
flags.1?ChatParticipant   flags.0?ChannelParticipant   flags.1?ChannelParticipant   MessageReactions   Boost
flags.0?WallPaper   QuickReply   BotBusinessConnection   flags.2?Message   GroupCallMessage
messages.EmojiGameInfo   flags.0?Vector<Message>   WebDomainException   Update   Vector<FileHash>
flags.10?bytes   flags.12?string   flags.3?Document   flags.0?Vector<PhotoSize>   flags.4?double
Vector<StickerSet>   flags.9?Document   flags.10?Page   flags.12?Vector<WebPageAttribute>   Vector<Authorization>
flags.2?PasswordKdfAlgo   PasswordKdfAlgo   flags.1?SecureSecretSettings   flags.0?PasswordKdfAlgo
flags.2?SecureSecretSettings   flags.9?StarsSubscriptionPricing   flags.4?Vector<User>
flags.10?StarsSubscriptionPricing   flags.13?BotVerification   flags.4?Vector<PhotoSize>   flags.5?Document
flags.2?Vector<BotCommand>   flags.3?BotMenuButton   flags.8?BotAppSettings   flags.9?BotVerifierSettings
flags.1?Vector<InlineQueryPeerType>   Vector<KeyboardButton>   Dialog   Vector<MessageRange>
Vector<ChannelParticipant>   Vector<BotInlineResult>   Vector<TopPeer>   Vector<TopPeerCategoryPeers>
Vector<HighScore>   Vector<RichText>   Vector<PageListItem>   PageBlock   Vector<PageTableRow>
Vector<PageListOrderedItem>   Vector<PageRelatedArticle>   Vector<PaymentFormMethod>
flags.1?Vector<PaymentSavedCredentials>   flags.1?ShippingOption   Vector<PhoneConnection>
Vector<CdnPublicKey>   Vector<LangPackString>   flags.0?ForumTopic   flags.1?ForumTopic
ChannelAdminLogEventAction   Vector<ChannelAdminLogEvent>   ChatInvite   StickerSetCovered
Vector<RecentMeUrl>   Vector<WebAuthorization>   help.TermsOfService   flags.1?SecureFile
flags.2?SecureFile   flags.3?SecureFile   flags.6?Vector<SecureFile>   flags.4?Vector<SecureFile>
flags.1?InputSecureFile   flags.2?InputSecureFile   flags.3?InputSecureFile
flags.6?Vector<InputSecureFile>   flags.4?Vector<InputSecureFile>   Vector<JSONValue>
Vector<JSONObjectValue>   Vector<PageTableCell>   Vector<PollAnswer>   flags.12?Vector<string>
flags.2?Vector<Peer>   flags.1?Vector<PollAnswerVoters>   flags.4?Vector<MessageEntity>
flags.5?MessageMedia   Vector<WallPaper>   flags.6?Vector<bytes>   flags.8?Bool   Vector<EmojiKeyword>
flags.3?ChatPhoto   flags.3?Vector<string>   flags.2?Document   flags.3?Vector<ThemeSettings>   Vector<Theme>
flags.1?InputWallPaper   flags.1?WallPaperSettings   flags.1?WallPaper   flags.0?Vector<Document>
flags.1?ThemeSettings   Vector<MessagePeerVote>   Vector<BankCardOpenUrl>   StatsPercentValue
Vector<PostInteractionCounters>   flags.4?PendingSuggestion   Vector<StatsGroupTopPoster>
Vector<StatsGroupTopAdmin>   Vector<StatsGroupTopInviter>   flags.6?DisallowedGiftsSettings
flags.0?Vector<string>   Vector<help.CountryCode>   Vector<help.Country>   Vector<MessageViews>
flags.5?MessageFwdHeader   flags.8?MessageMedia   flags.12?bytes   flags.1?Vector<Peer>   flags.20?long
flags.21?Peer   flags.6?GroupCallParticipantVideo   flags.14?GroupCallParticipantVideo   flags.16?long
Vector<ExportedChatInvite>   Vector<ChatInviteImporter>   Vector<ChatAdminWithInvites>
Vector<GroupCallParticipantVideoSourceGroup>   Vector<ThemeSettings>   Vector<ChatTheme>   flags.6?Photo
flags.14?MessageMedia   flags.13?PeerColor   Vector<SponsoredMessage>   Vector<SearchResultsCalendarPeriod>
Vector<SearchResultsPosition>   Vector<SendAsPeer>   UserFull   flags.1?Vector<MessagePeerReaction>
flags.4?Vector<MessageReactor>   Vector<MessagePeerReaction>   Vector<AvailableReaction>
Vector<GroupCallStreamChannel>   flags.0?Vector<AttachMenuBotIconColor>   flags.3?Vector<AttachMenuPeerType>
Vector<AttachMenuBotIcon>   Vector<AttachMenuBot>   AttachMenuBot   flags.0?InputBotInlineMessageID
PremiumGiftCodeOption   Vector<PremiumSubscriptionOption>   Vector<EmojiStatus>   flags.1?PhotoSize
flags.4?DraftMessage   Vector<EmojiGroup>   Vector<TextWithEntities>   Vector<AutoSaveException>   BotApp
ExportedChatlistInvite   Vector<ExportedChatlistInvite>   flags.3?Vector<ReactionCount>
flags.0?Vector<long>   flags.17?StoryFwdHeader   flags.14?Vector<MediaArea>   flags.2?Vector<PrivacyRule>
flags.3?StoryViews   flags.19?Vector<int>   flags.20?Document   Vector<PeerStories>   flags.2?Reaction
Vector<StoryView>   Vector<StoryViews>   flags.5?InputPeer   flags.0?GeoPointAddress   PeerStories
Vector<Boost>   Vector<MyBoost>   flags.1?StatsPercentValue   flags.3?Vector<PrepaidGiveaway>
Vector<PublicForward>   flags.1?help.PeerColorSet   flags.2?help.PeerColorSet   Vector<help.PeerColorOption>
Vector<StoryReaction>   Vector<SavedReactionTag>   Vector<BusinessWeeklyOpen>   Vector<Timezone>
BusinessBotRecipients   BusinessBotRights   Vector<ConnectedBot>   flags.2?BusinessBotRights
flags.6?Vector<InputUser>   flags.6?Vector<long>   Vector<ContactBirthday>   Vector<MissingInvitee>
Vector<BusinessChatLink>   Vector<SponsoredMessageReportOption>   flags.0?ReactionNotificationsFrom
flags.1?ReactionNotificationsFrom   flags.2?ReactionNotificationsFrom   NotificationSound
Vector<AvailableEffect>   StarsTransactionPeer   flags.9?Vector<MessageMedia>   flags.14?StarGift
flags.17?Peer   flags.17?StarsAmount   flags.1?Vector<StarsSubscription>   flags.3?Vector<StarsTransaction>
Vector<FoundStory>   flags.0?StatsGraph   Vector<BotPreviewMedia>   StarsSubscriptionPricing
Vector<StarsGiveawayWinnersOption>   flags.13?StarGiftBackground   flags.4?Vector<StarsAmount>
flags.5?Peer   flags.10?Peer   flags.11?PeerColor   Vector<MessageReportOption>   BotInlineResult
Vector<InlineQueryPeerType>   flags.2?StarsAmount   Vector<ConnectedBotStarRef>   Vector<StarRefProgram>
flags.2?TextWithEntities   flags.15?Vector<int>   Vector<SavedStarGift>   Vector<SponsoredPeer>
StarGiftAttributeId   flags.1?Vector<StarGiftAttribute>   flags.2?Vector<StarGiftAttributeCounter>
flags.3?StarsAmount   Vector<StarGiftCollection>   Vector<StoryAlbum>   Vector<GroupCallDonor>
Vector<AuctionBidLevel>   Vector<StarGiftAuctionRound>   Vector<StarGiftAuctionAcquiredGift>
Vector<StarGiftActiveAuctionState>   Vector<Passkey>   InputPasskeyResponseflags.5?AiComposeToneExample   Vector<AiComposeTone>   flags.1?Vector<User>   WebViewResult
flags.2?Vector<InputPhoto>   flags.3?Vector<InputDocument>   flags.0?InputClientProxy   flags.1?JSONValue
MessageRange   flags.1?EmailVerification   flags.0?account.PasswordInputSettings   InputPeerNotifySettings
flags.0?InputCheckPasswordSRP   AccountDaysTTL   account.PasswordInputSettings   InputSecureValue
Vector<SecureValueHash>   EmailVerification   flags.0?InputNotifyPeer   flags.1?InputTheme   flags.3?BaseTheme
Vector<InputWallPaper>   GlobalPrivacySettings   flags.2?PeerColor   flags.0?BusinessWorkHours
flags.1?InputGeoPoint   flags.0?InputBusinessGreetingMessage   flags.0?InputBusinessAwayMessage
flags.0?BusinessBotRights   InputBusinessBotRecipients   flags.0?BusinessIntro   flags.0?Birthday
ReactionsNotifySettings   flags.1?InputDocument   Vector<InputDocument>   Vector<InputContact>
flags.3?Vector<Reaction>   flags.22?InputReplyTo   flags.23?SuggestedPost   flags.5?StarsSubscriptionPricing
flags.0?InputGeoPoint   Vector<InputBotInlineResult>   flags.3?InlineBotSwitchPM   flags.4?InlineBotWebView
flags.2?InputCheckPasswordSRP   flags.9?InputRichMessage   InputStickeredMedia   InputReplyTo
Vector<InputSingleMedia>   Vector<MessagesFilter>   Vector<InputStickerSet>   InputChatTheme
flags.0?Vector<Reaction>   flags.1?Vector<TextWithEntities>   flags.0?InputWallPaper
flags.0?PaidReactionPrivacy   flags.0?Vector<InlineQueryPeerType>   flags.2?InputAiComposeTone
Vector<InputMessageReadMetric>   ChannelMessagesFilter   flags.1?InputUser   flags.5?InputUser
flags.4?VideoSize   Vector<InputPhoto>   flags.5?VideoSize   InputWebFileLocation   Vector<InputAppEvent>
ChannelParticipantsFilter   Vector<InputChannel>   flags.2?InputGeoPoint   flags.0?ChannelAdminLogEventsFilter
flags.0?InputChannel   flags.2?InputUser   KeyboardButton   PaymentRequestedInfo InputPaymentCredentials
Vector<InputStarsTransaction>   flags.3?Vector<StarGiftAttributeId>   flags.1?Vector<InputSavedStarGift>
flags.2?Vector<InputSavedStarGift>   flags.3?Vector<InputSavedStarGift>   InputStarGiftAuction
Vector<InputStickerSetItem>   flags.1?MaskCoords   PhoneCallDiscardReason   flags.5?Bool flags.3?DataJSON
Vector<InputFolderPeer>   flags.2?Vector<InputPeer>   flags.5?Vector<MediaArea>   flags.6?InputPeer
flags.8?Vector<int>   flags.9?InputDocument   flags.3?Vector<MediaArea>   flags.2?Vector<InputPrivacyRule>
flags.4?InputDocument   flags.1?MediaArea   flags.3?Vector<int>   InputCollectible
```

### 2b. Split by shape (useful for a grammar)

| | distinct | occurrences |
|---|---|---|
| **Unconditional** spellings | **369** | **5119** |
| **Conditional** (`flags.N?…` / `flags2.N?…`) spellings | **531** | **2565** |
| total | 900 | 7684 ✓ |

Conditional carriers actually present: `flags.0`–`flags.30` (all of 0..30) and `flags2.0`–`flags2.26`. Max bit = **30**.

---

## 3. Classification of all 7684 params

| class | ctors (5425) | methods (2259) | total | how to detect |
|---|---|---|---|---|
| bare scalar | 2498 | 832 | **3330** | `kind()==='scalar'` |
| `true` | 831 | 275 | **1106** | `kind()==='true'` |
| `vector<…>` | 597 | 141 | **738** | `kind()==='vector'` |
| type reference | 1016 | 763 | **1779** | `kind()==='ref'` |
| flags carrier (`#`) | 478 | 237 | **715** | `kind()==='nat'` |
| generic arg / filler | 5 | 11 | **16** | `kind()==='generic'` |

Scalar inner spread (3330): `int` 1374 · `string` 1067 · `long` 721 · `bytes` 138 · `double` 28 · **`int256` 2** · `int128` **0**.

Other orthogonal flags:
- **constructor-conditional (`conditional() !== null`)** — ctor **1942**, method **623**, total **2565**.
  By inner kind: `true` 1106 (all), `scalar` 810, `ref` 508, `vector` 141.
  Unconditional: scalar 2520, ref 1271, vector 597.
- **generic-flag suffix `<…>`** — **0**.
- **bare `%`** — **0** (`isBare()` never true).
- **any `!`** — **11**, all `!X` in methods (`invokeAfterMsg`, `invokeAfterMsgs`, `initConnection`, `invokeWithLayer`, `invokeWithoutUpdates`, `invokeWithMessagesRange`, `invokeWithTakeout`, `invokeWithBusinessConnection`, `invokeWithGooglePlayIntegrity`, `invokeWithApnsSecret`, `invokeWithReCaptcha` — lines 2225-2235).
- **generic fillers (`isFiller`)** — **4**: `#`, `[`, `t`, `]` from line 6. `{t:Type}` is *not* a filler (its name is `t`).
- **`vector<…>` elements**: 192 distinct, 738 total. Top: `User` 107, `int` 80, `Chat` 72, `MessageEntity` 38, `long` 39, `string` 28, `Document` 18, `Message` 17, `InputPeer` 17, `InputUser` 15, `Peer` 13, `PageBlock` 10, `bytes` 7.

---

## 4. Special markers & non-conventional lines

**`%` markers: 0.** No type or param in this file carries one. `isBare()` is dead weight for v227.

**`crcMismatches: 5`** — and they are **exactly** the 5 constructors that declare `flags2:#`:

| ctor | line | stated id | computed |
|---|---|---|---|
| `user` | 89 | `31774388` | `f12f5add` |
| `channel` | 104 | `1c32b11c` | `c413f318` |
| `channelFull` | 108 | `a04e8d3a` | `1801a109` |
| `message` | 121 | `7600b9d3` | `fb13a06e` |
| `userFull` | 263 | `06cbe645` | `393b120f` |

**Lines that are not the plain `ctorName#id = Type;` shape:**

| count | shape | examples |
|---|---|---|
| **790** | functions (`---functions---`, line 2223 → end) | `account.getAllSecureValues#b288bc7d = Vector<SecureValue>;` (2294) · `account.getSecureValue#73665bc2 types:Vector<SecureValueType> = Vector<SecureValue>;` (2295) · `initConnection#c1cd5ea9 {X:Type} flags:# … query:!X = X;` (2227) |
| **1** | builtin generic constructor | `vector#1cb5c415 {t:Type} # [ t ] = Vector t;` (line 6) |
| **11** | generic RPC methods (`{X:Type}` + `!X` + result `X`) | `invokeAfterMsg#cb9f372d {X:Type} msg_id:long query:!X = X;` · `invokeWithLayer#da9b0d0d {X:Type} layer:int query:!X = X;` · `invokeWithoutUpdates#bf9459b7 {X:Type} query:!X = X;` |
| **0** | bare constructors (no `#id`) | — |
| **0** | lines with no ` = ` | — |
| **0** | `===N===` layer markers | — |

**30 phantom types with `isUnion() === false`** — auto-registered method return types (`X` + 29 × `Vector<…>`: `Vector<SecureValue>`, `Vector<WallPaper>`, `Vector<User>`, `Vector<int>`, `Vector<long>`, `Vector<ContactStatus>`, `Vector<SavedContact>`, `Vector<ReceivedNotifyMessage>`, `Vector<StickerSetCovered>`, `Vector<MessageRange>`, `Vector<DialogPeer>`, `Vector<EmojiLanguage>`, `Vector<messages.SearchCounter>`, `Vector<DialogFilterSuggested>`, `Vector<ReadParticipantDate>`, `Vector<Document>`, `Vector<FactCheck>`, `Vector<FileHash>`, `Vector<BotCommand>`, `Vector<BotPreviewMedia>`, `Vector<PremiumGiftCodeOption>`, `Vector<StarsTopupOption>`, `Vector<StarsGiftOption>`, `Vector<StarsGiveawayOption>`, `Vector<LangPackString>`, `Vector<LangPackLanguage>`, `Vector<Peer>`, `Vector<RecentStory>`, `Vector<RequirementToContact>`). **Filter these out** — a naive `count($scheme->types())` vs. distinct-result-type comparison will over-report by 30. (`X` is a real key at index 0 of the sorted list; the other 29 are `Vector<…>`.)

---

## 5. Traps for `bin/audit-fidelity.php`

1. **`raw` never contains `flags:`.** `flags:#` → `name='flags'`, `raw='#'`, `kind='nat'`. There is no `flags:#` spelling in the 900-table and there never will be.
2. **`baseType()` strips the conditional.** `flags.14?Vector<MessageEntity>` → `kind='vector'`, `baseType()='MessageEntity'`. You cannot get `Vector<MessageEntity>` back from `baseType()`; use `raw` for that.
3. **`Object`, `int128`, `<flags>`, `vector<` (lowercase), `Date`, `%` do not occur.** `Bool` (62), `True`, `DataJSON` (24), `JSONValue` (3) are **abstract types**, not scalars — do not fold them into the scalar vocabulary. `Object` only appears inside `JSONObjectValue`/`JSONObject`.
4. **`params()` ≠ `allParams()`.** Use `allParams()` for fidelity counting; `params()` drops the 4 fillers of the `vector#` builtin. For that ctor, `allParams()` = 5 entries: `t` (`{t:Type}`), then `__generic__` ×4 with raw `#`, `[`, `t`, `]`.
5. **Param names are not guaranteed lowercase-initial.** 14 offenders: `A` and `M1` (`inputCheckPasswordSRP`), `X` (×11 invoke methods), `__generic__` (×4). A `[a-z]`-prefix assertion on param names will false-positive.
6. **Method params must be included.** 2259 of 7684 params live in methods, and *all* 11 `!X` and all 11 `{X:Type}` are there. Ctor-only scanning misses the entire `!` and generic surface. Also note methods carry flags too (237 `flags:#` carriers, 623 conditional params).
7. **`TlParser` re-splits the RHS on the last `' = '`.** A fidelity tool that re-parses raw lines itself must match `strrpos($body, ' = ')`, not `explode('=')`.
8. **Hex ids may be <8 digits** (`splitIdAndParams`, `:193`) — `userStatusEmpty#9d05049`. Always compare `sprintf('%08x', $id)`.
9. **Use stated ids.** `TlParser.php:167-173` explicitly declares file ids authoritative; the 5 `flags2` ctors prove `TlCanon::normalize()` is not byte-faithful for them.
