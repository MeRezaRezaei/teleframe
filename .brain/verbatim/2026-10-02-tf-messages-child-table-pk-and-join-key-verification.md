READ-ONLY TASK (you own NO file; do not edit or create anything; do not run migrations; do not connect to a database). Repo: /home/me/Documents/projects/teleframe. Working dir for commands: that path.

You are a verification child at level L3. You must not widen scope, must not spawn further agents, must not modify any file.

GOAL: verify, from migration TEXT only, the exact table name, primary-key columns, and presence of `account_id` + `id` columns for these 18 message-domain tables, so that a `hasOne(Class::class, 'id', 'id')` or `hasMany(Class::class, 'id', 'id')` relation from a parent bound to `tf_messages` is honest.

TABLES (the primary migration is src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php unless noted):
tf_messages_reply_markup_rows
tf_messages_guestchat_via_from
tf_messages_restriction_reason
tf_messages_reply_markup_rows_buttons
tf_messages_rich_message  (in src/Laravel/Migrations/2026_09_29_000200_create_tf_messages_rich_message_table.php)
tf_messages_edit_date
tf_messages_effect
tf_messages_from_boosts_applied
tf_messages_from_rank
tf_messages_grouped_id
tf_messages_paid_message_stars
tf_messages_post_author
tf_messages_quick_reply_shortcut_id
tf_messages_report_delivery_until_date
tf_messages_schedule_repeat_period
tf_messages_summary_from_language
tf_messages_ttl_period
tf_messages_via_bot_id
tf_messages_via_business_bot_id

FOR EACH TABLE report:
(a) the migration file and the line number of its `Schema::create('<table>'` (use grep -n, print the real line number);
(b) the primary key declaration verbatim, with line number (look for `->primary([...])` inside that create block). If there is NO primary() call inside the block, say "NO PK DECLARED" explicitly rather than guessing;
(c) whether the block declares `account_id` and an `id` column (line numbers);
(d) whether `position` is in the PK (this distinguishes the two hasMany-shaped tables from the hasOne-shaped ones).

Then answer ONE explicit question with evidence: for each of these tables, is the join key `id` alone sufficient to link it to a `tf_messages` row, or does it use a DIFFERENT id column (e.g. message_media_id, saved_reaction_tag_id)? Print the actual column list of any table whose key is NOT plain `id`.

CONSTRAINTS: every command wrapped in `timeout -k 5 <secs> <cmd>` (grep over migrations: 60s; sed on one file: 20s). Read-only. Do not write code. Note: you may use sed -n / grep / awk to READ migration text; that is fine.

RETURN: a per-table block with the real quoted lines and real line numbers, then a one-paragraph verdict on which tables are hasOne-shaped (plain id) vs hasMany-shaped (id + position in PK) vs NOT plain-id. Flag any table where you could not verify something as UNVERIFIED with the reason.

I'll verify from migration text only.

## Per-table verification

Parent context (for the relation premise), `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`:
- `tf_messages` create at line **88**; PK at line **112**: `$table->primary(['account_id', 'id']);`

No later migration `Schema::table(...)`/`dropIfExists(...)` touches any of the 18 tables (verified by grep across `src/Laravel/Migrations/` — "NONE"), so these create-blocks are the final shape.

---

**1. tf_messages_reply_markup_rows** — file `2026_09_14_200010_create_tf_messages_tables.php`, create at **386**
```
386:        Schema::create('tf_messages_reply_markup_rows', function (Blueprint $table) {
387:            $table->unsignedBigInteger('account_id');
388:            $table->integer('id');
389:            $table->integer('position');
390:            $table->text('constructor');
391:            $table->primary(['account_id', 'id', 'position']);
```
(c) account_id L387, id L388. (d) **position IS in PK** → hasMany-shaped.

**2. tf_messages_reply_markup_rows_buttons** — same file, create at **394**
```
394:        Schema::create('tf_messages_reply_markup_rows_buttons', function (Blueprint $table) {
395:            $table->unsignedBigInteger('account_id');
396:            $table->integer('id');
397:            $table->integer('position');
398:            $table->integer('parent_position');
...
412:            $table->primary(['account_id', 'id', 'position']);
```
(c) account_id L395, id L396. (d) **position IS in PK** → hasMany-shaped. Note: it also has `parent_position` (L398) → nesting key into `tf_messages_reply_markup_rows`, not `tf_messages`.

**3. tf_messages_guestchat_via_from** — same file, create at **193**
```
193:        Schema::create('tf_messages_guestchat_via_from', function (Blueprint $table) {
194:            $table->unsignedBigInteger('account_id');
195:            $table->integer('id');
196:            $table->tinyInteger('guestchat_via_from_type')->default(0);
197:            $table->bigInteger('guestchat_via_from_id')->default(0);
198:            $table->primary(['account_id', 'id']);
```
(c) account_id L194, id L195. (d) no position → hasOne-shaped, key plain `id`.

**4. tf_messages_via_bot_id** — same file, create at **179**
```
179:        Schema::create('tf_messages_via_bot_id', function (Blueprint $table) {
180:            $table->unsignedBigInteger('account_id');
181:            $table->integer('id');
182:            $table->bigInteger('via_bot_id');
183:            $table->primary(['account_id', 'id']);
```
(c) account_id L180, id L181. (d) no position → hasOne-shaped.

**5. tf_messages_via_business_bot_id** — same file, create at **186**
```
186:        Schema::create('tf_messages_via_business_bot_id', function (Blueprint $table) {
187:            $table->unsignedBigInteger('account_id');
188:            $table->integer('id');
189:            $table->bigInteger('via_business_bot_id');
190:            $table->primary(['account_id', 'id']);
```
(c) account_id L187, id L188. (d) no position → hasOne-shaped.

**6. tf_messages_from_boosts_applied** — same file, create at **134**
```
134:        Schema::create('tf_messages_from_boosts_applied', function (Blueprint $table) {
135:            $table->unsignedBigInteger('account_id');
136:            $table->integer('id');
137:            $table->integer('from_boosts_applied');
138:            $table->primary(['account_id', 'id']);
```
(c) account_id L135, id L136. (d) hasOne-shaped.

**7. tf_messages_from_rank** — same file, create at **141**
```
141:        Schema::create('tf_messages_from_rank', function (Blueprint $table) {
142:            $table->unsignedBigInteger('account_id');
143:            $table->integer('id');
144:            $table->text('from_rank');
145:            $table->primary(['account_id', 'id']);
```
(c) account_id L142, id L143. (d) hasOne-shaped.

**8. tf_messages_edit_date** — same file, create at **255**
```
255:        Schema::create('tf_messages_edit_date', function (Blueprint $table) {
256:            $table->unsignedBigInteger('account_id');
257:            $table->integer('id');
258:            $table->integer('edit_date');
259:            $table->primary(['account_id', 'id']);
```
(c) account_id L256, id L257. (d) hasOne-shaped.

**9. tf_messages_post_author** — same file, create at **262**
```
262:        Schema::create('tf_messages_post_author', function (Blueprint $table) {
263:            $table->unsignedBigInteger('account_id');
264:            $table->integer('id');
265:            $table->text('post_author');
266:            $table->primary(['account_id', 'id']);
```
(c) account_id L263, id L264. (d) hasOne-shaped.

**10. tf_messages_grouped_id** — same file, create at **269**
```
269:        Schema::create('tf_messages_grouped_id', function (Blueprint $table) {
270:            $table->unsignedBigInteger('account_id');
271:            $table->integer('id');
272:            $table->bigInteger('grouped_id');
273:            $table->primary(['account_id', 'id']);
```
(c) account_id L270, id L271. (d) hasOne-shaped.

**11. tf_messages_ttl_period** — same file, create at **276**
```
276:        Schema::create('tf_messages_ttl_period', function (Blueprint $table) {
277:            $table->unsignedBigInteger('account_id');
278:            $table->integer('id');
279:            $table->integer('ttl_period');
280:            $table->primary(['account_id', 'id']);
```
(c) account_id L277, id L278. (d) hasOne-shaped.

**12. tf_messages_quick_reply_shortcut_id** — same file, create at **283**
```
283:        Schema::create('tf_messages_quick_reply_shortcut_id', function (Blueprint $table) {
284:            $table->unsignedBigInteger('account_id');
285:            $table->integer('id');
286:            $table->integer('quick_reply_shortcut_id');
287:            $table->primary(['account_id', 'id']);
```
(c) account_id L284, id L285. (d) hasOne-shaped.

**13. tf_messages_effect** — same file, create at **290**
```
290:        Schema::create('tf_messages_effect', function (Blueprint $table) {
291:            $table->unsignedBigInteger('account_id');
292:            $table->integer('id');
293:            $table->bigInteger('effect');
294:            $table->primary(['account_id', 'id']);
```
(c) account_id L291, id L292. (d) hasOne-shaped.

**14. tf_messages_report_delivery_until_date** — same file, create at **297**
```
297:        Schema::create('tf_messages_report_delivery_until_date', function (Blueprint $table) {
298:            $table->unsignedBigInteger('account_id');
299:            $table->integer('id');
300:            $table->integer('report_delivery_until_date');
301:            $table->primary(['account_id', 'id']);
```
(c) account_id L298, id L299. (d) hasOne-shaped.

**15. tf_messages_paid_message_stars** — same file, create at **304**
```
304:        Schema::create('tf_messages_paid_message_stars', function (Blueprint $table) {
305:            $table->unsignedBigInteger('account_id');
306:            $table->integer('id');
307:            $table->bigInteger('paid_message_stars');
308:            $table->primary(['account_id', 'id']);
```
(c) account_id L305, id L306. (d) hasOne-shaped.

**16. tf_messages_schedule_repeat_period** — same file, create at **311**
```
311:        Schema::create('tf_messages_schedule_repeat_period', function (Blueprint $table) {
312:            $table->unsignedBigInteger('account_id');
313:            $table->integer('id');
314:            $table->integer('schedule_repeat_period');
315:            $table->primary(['account_id', 'id']);
```
(c) account_id L312, id L313. (d) hasOne-shaped.

**17. tf_messages_summary_from_language** — same file, create at **318**
```
318:        Schema::create('tf_messages_summary_from_language', function (Blueprint $table) {
319:            $table->unsignedBigInteger('account_id');
320:            $table->integer('id');
321:            $table->text('summary_from_language');
322:            $table->primary(['account_id', 'id']);
```
(c) account_id L319, id L320. (d) hasOne-shaped.

**18. tf_messages_restriction_reason** — same file, create at **326**
```
325:        // restriction_reason — Vector<RestrictionReason> (1:N, positioned).
326:        Schema::create('tf_messages_restriction_reason', function (Blueprint $table) {
327:            $table->unsignedBigInteger('account_id');
328:            $table->integer('id');
329:            $table->integer('position');
330:            $table->text('platform');
331:            $table->text('reason');
332:            $table->text('text');
333:            $table->primary(['account_id', 'id', 'position']);
```
(c) account_id L327, id L328. (d) **position IS in PK** → hasMany-shaped. Migration comment at L325 explicitly says "1:N, positioned".

**19. tf_messages_rich_message** — file `src/Laravel/Migrations/2026_09_29_000200_create_tf_messages_rich_message_table.php`, create at **74**
```
74:        Schema::create('tf_messages_rich_message', function (Blueprint $table) {
75:            $table->unsignedBigInteger('account_id');
76:            $table->integer('id');
77:            $table->boolean('rtl')->default(false);
78:            $table->boolean('part')->default(false);
79:
80:            $table->primary(['account_id', 'id']);
```
(c) account_id L75, id L76. (d) no position → hasOne-shaped.

---

## Verdict

**15 hasOne-shaped tables** (PK exactly `['account_id','id']`, join key `id` alone is sufficient and honest for `hasOne(Model::class, 'id', 'id')` from a parent bound to `tf_messages`): `tf_messages_rich_message`, `tf_messages_edit_date`, `tf_messages_effect`, `tf_messages_from_boosts_applied`, `tf_messages_from_rank`, `tf_messages_grouped_id`, `tf_messages_paid_message_stars`, `tf_messages_post_author`, `tf_messages_quick_reply_shortcut_id`, `tf_messages_report_delivery_until_date`, `tf_messages_schedule_repeat_period`, `tf_messages_summary_from_language`, `tf_messages_ttl_period`, `tf_messages_via_bot_id`, `tf_messages_via_business_bot_id` — plus `tf_messages_guestchat_via_from`, making **16**.

**3 hasMany-shaped tables** (PK includes `position`, so `id` is NOT unique per parent row and a `hasOne` would be dishonest): `tf_messages_restriction_reason` (PK `['account_id','id','position']`, L333), `tf_messages_reply_markup_rows` (PK `['account_id','id','position']`, L391), `tf_messages_reply_markup_rows_buttons` (PK `['account_id','id','position']`, L412). These require `hasMany(Model::class, 'id', 'id')`.

**NOT plain-id: none.** Every one of the 18 declares a literal `integer('id')` as its only id-bearing column and links to `tf_messages` via plain `id` (plus the tenant `account_id`). No table among these 18 uses a `message_media_id`, `saved_reaction_tag_id`, or any other surrogate parent key — the columns like `guestchat_via_from_id`, `via_bot_id`, `grouped_id`, `paid_message_stars`, `parent_position` are payload columns, not parent join keys. One caveat outside the asked set: `tf_messages_reply_markup_rows_buttons` joins to its parent `tf_messages_reply_markup_rows` via `id` + `parent_position` → `position`, not to `tf_messages` directly by `position`.

**UNVERIFIED: nothing.** All 18 table names, create-block line numbers, PK declarations, and `account_id`/`id` column lines were read directly from the migration text; every block was confirmed to contain a `->primary([...])` call (no "NO PK DECLARED" case arose), and no later migration alters any of these tables.
