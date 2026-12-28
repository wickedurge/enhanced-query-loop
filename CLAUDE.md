# Enhanced Query Loop — CLAUDE.md

This plugin is the primary home for custom blocks and query enhancements for this client. New modules, meta boxes, and blocks all live here.

---

## Plugin Structure

Each feature is a self-contained module in `modules/<name>/class-<name>.php`. The class registers its own WordPress hooks in `__construct()`. Bootstrap in `enhanced-query-loop.php` requires the file and instantiates the class inside `plugins_loaded`.

JavaScript for the block editor lives in `src/` and is compiled to `build/` via `@wordpress/scripts`. Tests use Brain Monkey (PHP) and Jest (JS). No test database needed.

---

## When to Plan

**Skip brainstorming and planning for:**
- Adding a new meta box — the pattern is established. State the field names, types, and any validation rules. That's the spec. Write the code.
- Adding a new module that follows the existing pattern with no novel design decisions.

**Do a light design pass for:**
- New block variations or custom blocks — there are real decisions about attributes, context, and rendering.
- New query filter logic — there are edge cases worth thinking through before writing.
- Anything that touches the JS build pipeline or adds new dependencies.

**Full brainstorm + spec for:**
- Features that span multiple modules or introduce architectural decisions.
- Anything where the right approach isn't obvious from the existing codebase.

---

## Testing Philosophy

### What to test

**Always test with Brain Monkey / Jest:**
- Security-critical logic: nonce verification, autosave bail, capability checks in `save_meta`
- Data transformation with branches: sanitization paths, fallback values (e.g. "Read More" default)
- Query filters: the `apply_*_filter` methods and their meta_query construction
- Conditional JavaScript logic that isn't trivially readable

**Skip unit tests for — verify manually in the editor instead:**
- Meta box registration (`add_meta_box` was called with correct args) — open the post editor and look
- Render output (`render_meta_box_html`) — open the post editor and look
- Script enqueue registration — load the admin page and check the browser console
- Block variation registration — insert the block and check the inserter

### Meta boxes that back a display block

When a meta box is being built as the storage half of a feature (with a display block as the other half), **defer end-to-end coverage to the block**. The block's tests — and a quick manual check — will confirm the meta data is being stored and read correctly. Only write unit tests for the parts of the meta box that can't be seen:

- `save_meta` security guards (nonce, autosave, capability)
- Any non-obvious data transformation (sanitization callbacks, fallback logic)

Do not write tests for registration calls or render output if the display block will make those observable.

### The rule of thumb

If you can verify a behavior in 30 seconds by loading the WordPress editor, it doesn't need a unit test. Test the logic that lives below the surface.

---

## Adding a New Meta Box

1. Create `modules/<name>/class-<name>.php` following `modules/expiration/class-expiration.php` as the pattern
2. Register fields with `register_post_meta()` — use `show_in_rest: true` if a block will read the data
3. Add `add_meta_box()` with context `'normal'` for multi-field boxes, `'side'` for single-field
4. Implement `save_meta()` with nonce → autosave → capability guards, then sanitize and save/delete each field
5. Add `require_once` and `new YourClass()` in `enhanced-query-loop.php`
6. Write Brain Monkey tests for `save_meta` security + transformation logic only
7. Manually verify the box appears and saves correctly in the post editor

---

## Adding a New Block

New blocks get their own directory under `src/` and a corresponding module under `modules/` if server-side rendering or REST endpoints are needed. Compile with `npm run build`. Follow the existing `query-variation` module as the pattern for enqueuing editor scripts.
