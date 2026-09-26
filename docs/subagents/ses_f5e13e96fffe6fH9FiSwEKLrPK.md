# Subagent report `ses_f5e13e96fffe6fH9FiSwEKLrPK`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f644f15b1ffej1LL5ug8M4YGeW`
- title: Reverse-engineer media domain (@general subagent)
- started: 2026-09-14T21:56:39Z
- messages: 86
- tokens in/out/reasoning: 333225/95334/0

---

DONE — Media mirror surface committed on `domain/media` @ `ede5d86e` (20 files, +1261, worktree clean).

## Migrations (`src/Laravel/Migrations/`, hand-written, no auto-gen)
- `2026_09_14_200020_create_tf_documents_tables.php` — `tf_documents` + `tf_documents_attributes` (DocumentAttribute union), `tf_documents_thumbs` (PhotoSize union), `tf_documents_video_thumbs` (VideoSize union)
- `2026_09_14_200021_create_tf_photos_tables.php` — `tf_photos` (has_stickers) + `tf_photos_sizes`, `tf_photos_video_sizes`
- `2026_09_14_200022_create_tf_web_pages_tables.php` — `tf_web_pages` + `tf_web_pages_url`
- `2026_09_14_200023_create_tf_sticker_sets_tables.php` — `tf_sticker_sets` + `installed_date`, `thumbs`, `thumb_dc_id`, `thumb_version`, `thumb_document_id`
NF5-locked: composite `(account_id, id[, position])` PKs, zero nullable/json, `flags.?true → BOOLEAN DEFAULT FALSE`, multi-ctor unions carry `constructor`, children CASCADE, scalar facts 1:1. Parent tables expose required NOT-NULL cols (no defaults → `documentEmpty`/`webPageNotModified` legitimately clue). Optional union scalars carry `NOT NULL DEFAULT 0/''/false` so every resolver-written row inserts (write-path-proof). `file_reference` = hex TEXT; `access_hash` = BIGINT (TL `long`).

## Models (`src/Teleframe/Mirror/Models/`, namespace `MeRezaRezaei\Teleframe\Mirror\Models`)
15 classes: `TfDocument` (+`TfDocumentAttribute`/`TfDocumentThumb`/`TfDocumentVideoThumb`), `TfPhoto` (+`TfPhotoSize`/`TfPhotoVideoSize`), `TfWebPage` (+`TfWebPageUrl`), `TfStickerSet` (+`TfStickerSetThumb`/`InstalledDate`/`ThumbDcId`/`ThumbVersion`/`ThumbDocumentId`) — extend `TfMirrorModel`/`TfChildModel` (child `$primaryKey='id'`), `use AccountScoped`, `$timestamps=false`, casts, intra-domain hasMany/hasOne/belongsTo. No `messages()` relations (GOAL ban — `TfMessage` absent until messages worktree).

## Verify result (media worktree)
- `phpunit tests/Mirror/MediaMirrorTest.php` — **OK, 9 tests / 68 assertions** (dial migration, composite-PK uniqueness, MirrorFactWriter FK-clue contract: parent-first clean / orphan-child clue / missing-fact NOT NULL clue, hex round-trip, relations, account isolation, cascade).
- `phpstan` on `src/Teleframe/Mirror` — **No errors**.
- Full `composer verify` — **Tests 1131, Errors 168 (unchanged), Failures 7 (+1)**. The one new failure is `ShipDialGoldenTest::test_shipped_files_are_byte_identical_copies_of_generated`: my 4 migrations "have no generated counterpart" — expected, the generated set is purged by design; controller re-baselines. Full-repo phpstan: 27 errors, all pre-existing missing-machinery `class.notFound`, zero mention my files.
- `tests/Mirror/*` isn't in any phpunit testsuite (no Mirror suite in `phpunit.xml.dist` — Task 8 re-point adds it; all sibling worktrees follow this).

## Cross-domain FK clues (landed by other worktrees / Task 8)
- `tf_message_medias.photo → tf_photos`, `tf_message_medias.video → tf_documents` (messages, Task 3)
- `tf_wallpapers.document / tf_themes.document → tf_documents` (misc, Task 7)
- `tf_bot_apps.document → tf_documents`; `tf_bot_infos.description_document/description_photo → tf_documents/tf_photos` (stars–business, Task 6)
- `messages.StickerSet` envelope `documents:Vector<Document>` → `tf_documents` (namespaced wrapper; no `tf_sticker_sets_stickers` — `stickerSet` ctor has no stickers field; design-doc §14 omits it)

## Ledgered gaps
No `tf_geo_points` / `tf_web_documents` (GeoPoint/WebDocument facts exist in TL, catalog models neither); no 3rd-level nested vectors (`photoSizeProgressive.sizes`, `videoSize*Markup.background_colors`); `InputStickerSet`/`MaskCoords`/`inputFileLocation` not mirrored (input-only/ref objects). Untouched: `schema/sources/*.tl`, `src/Schema/Generated/**`, `docs/superpowers/*`, all 5 app-owned migrations.
