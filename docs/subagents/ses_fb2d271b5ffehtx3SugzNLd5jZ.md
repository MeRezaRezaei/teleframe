# Subagent report `ses_fb2d271b5ffehtx3SugzNLd5jZ`

- agent: `general`
- model: `{"id":"opencode-zen/hy3-free","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fb3791328ffeHE94phc9AdofDD`
- title: Research registry + plugin patterns (@general subagent)
- started: 2026-08-29T11:00:26Z
- messages: 2
- tokens in/out/reasoning: 38019/947/1676

---

## REGISTRY

- **Storage split (npmjs, Verdaccio):** metadata in a DB (npmjs → CouchDB with replication; Verdaccio → local FS/SQLite or S3 plugin) and tarballs in object storage (S3-compatible for npmjs). Verdaccio adds **uplinks** that proxy/mirror an upstream registry. For your case (tiny JSON + small TS/JS), collapse to one store: metadata in Postgres/DynamoDB + files as blobs in S3 (or even a `content` column). Content-address by hash to dedupe.
- **Publish flow:** client sends `Authorization: Bearer <token>` → `PUT /{name}` (npm) → server validates token, scope/name, semver, version uniqueness → writes metadata doc + uploads tarball to object store → updates index/search. Tokens are scoped per user/scope (npm tokens support `cidr_whitelist`, expiry). Verdaccio reproduces this in-process.
- **Resolve/download:** client `GET /{name}` (abbreviated metadata via `Accept: application/vnd.npm.install-v1+json`) → picks version → `GET /{name}/-/{name}-{version}.tgz`. For JSON modules, shortcut: `GET /{name}@version` returns resolved JSON directly, skipping tarball semantics (like unpkg/jsDelivr edge serving).
- **Minimal viable:** Postgres (`packages`, `versions`) + S3/file blob + thin HTTP API (publish PUT, metadata GET, file GET) + token auth. No search initially.

## PLUGIN CONTRACTS

- **Contract shape (Vite/Rollup, esbuild, MCP):**
  - Vite/Rollup: declarative hook bag `{ name, enforce?, apply?, config?, resolveId?, load?, transform?, buildStart? }`.
  - esbuild: `{ name, setup(build) }` where `build` is an **allow-listed API** (`onResolve`, `onLoad`, `initialOptions`, `esbuild`).
  - MCP tool server: JSON-RPC `tools/list` → `{name, description, inputSchema}` and `tools/call` → `{content}`. Server never imports host (inverted/capability model).
- **Host capability exposure:** the single typed **context object** pattern — Rollup/Vite `this` (PluginContext), esbuild `build`, webpack `compiler`. Host passes one object; its methods are the *only* surface a plugin may touch.
- **(a) register tools:** `ctx.registerTool(def, handler)` or return a `tools[]` array (MCP). **(b) pre/post:** ordered hook pipeline with `enforce: 'pre'|'post'` (Vite) / `buildStart`/`buildEnd`. **(c) constrain:** hand the plugin only the typed `PluginContext` (no raw `require`/host internals), allow-list methods, optionally gate via capability flags declared in the manifest.
- **Manifest:** package.json-style `{ name, version, author, description, capabilities?, peerDeps? }`; MCP uses a JSON doc with a `tools` schema; Rollup reads `plugins`.

## RECOMMENDED MINIMAL SHAPE

```ts
interface Plugin {
  name: string; version: string;
  enforce?: 'pre' | 'post';
  setup(ctx: PluginContext): void | { tools?: ToolDef[] };
  hooks?: {
    onRequest?(ctx: PluginContext, req: Req): Req | void;
    onResponse?(ctx: PluginContext, res: Res): Res | void;
  };
}
interface PluginContext {        // allow-listed only
  registerTool(def: ToolDef, h: ToolHandler): void;
  config: Readonly<AppConfig>;
  logger: Logger;
}
interface ToolDef { name: string; description: string; inputSchema: JSONSchema }

// Registry API
PUT  /packages/:name            // publish (Bearer token)
GET  /packages/:name            // metadata (or ?version=)
GET  /packages/:name/:version   // resolved JSON/module
```

Sources grounded in: npm registry architecture (CouchDB+S3), Verdaccio (uplinks/FS), Vite/Rollup plugin API, esbuild `setup(build)`, and the MCP `tools/list`+`tools/call` spec.
