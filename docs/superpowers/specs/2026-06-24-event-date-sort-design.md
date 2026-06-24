# Event Date Field, Expiration Scoping, and Sort-by-Event-Date — Design Spec
_2026-06-24_

## Goal

Let editors add an event date/time to posts in the `event` category, and sort the `enhanced-query-loop` block by that date (soonest first). Also scope the existing post expiration field to `event`-category posts only, since expiration is only meaningful for events.

## Components

### 1. New module: `modules/event-date/class-event-date.php`

- `register_post_meta( 'post', '_event_date', [ 'type' => 'string', 'single' => true, 'show_in_rest' => false, 'sanitize_callback' => 'sanitize_text_field', 'auth_callback' => fn() => current_user_can( 'edit_posts' ) ] )` — same shape as `_expiration_date`.
- `add_meta_box()`, side context, on `post`. Render callback bails (returns nothing) unless a private `is_event_post( \WP_Post $post ): bool` method returns true. That method checks `has_category( 'event', $post )` — a static check at page-load time, not live JS.
- Field markup: single `<input type="datetime-local">` storing an ISO-8601 string (consistent with the theme's `mcct_screening_date` pattern).
- `save_meta()`: nonce → autosave → capability guard (mirrors `EQL_Expiration::save_meta()`), then sanitize and `update_post_meta()` / `delete_post_meta()`.

### 2. Modify `modules/expiration/class-expiration.php`

- Reuse the existing `_expiration_date` meta key and box as-is — no change to storage or the `hideExpired` filter logic.
- Gate the box's visibility with the same `is_event_post( \WP_Post $post ): bool` check (`has_category( 'event', $post )`), added as a private method on `EQL_Expiration`, so the box only appears on event posts. `save_meta()` is unchanged — it already no-ops when the nonce field isn't present, which naturally happens when the box isn't rendered.

### 3. Modify `src/query-variation/index.js`

- Add a second `ToggleControl`, "Sort by event date (soonest first)," in the existing "Enhanced Options" panel, next to "Hide expired posts."
- Sets `query.sortByEventDate` (boolean) on the block's query attribute, same pattern as `hideExpired`.

### 4. Query filter (in the event-date module)

- Hooks `query_loop_block_query_vars` (same hook `EQL_Expiration` already uses).
- When `block->context['query']['sortByEventDate']` is true, sets a marker query var (e.g. `eql_sort_by_event_date = true`) rather than setting `orderby`/`meta_key` directly — those don't reliably push dateless posts to the end.
- Scoped `posts_join` and `posts_orderby` filters check that marker var and bail immediately (return input unchanged) when it isn't set, so they're a no-op everywhere else on the site.
  - `posts_join` adds `LEFT JOIN {$wpdb->postmeta} eql_event_date ON (wp_posts.ID = eql_event_date.post_id AND eql_event_date.meta_key = '_event_date')`.
  - `posts_orderby` replaces ORDER BY with `eql_event_date.meta_value IS NULL ASC, eql_event_date.meta_value ASC`.
- `hideExpired` and `sortByEventDate` are independent toggles with no interaction — both can be on at once.

## Data Flow

1. Editor checks `event` category on a post, sees both meta boxes appear, fills in event date and/or expiration date. Each box's `save_meta()` runs its own guard chain independently.
2. In the block editor, author inserts the `enhanced-query-loop` variation and toggles "Sort by event date."
3. On render (front-end or editor preview via ServerSideRender), `query_loop_block_query_vars` sets the marker var; the scoped `posts_join`/`posts_orderby` filters reshape the SQL only for that query.

## Edge Cases

- Post in `event` category with no `_event_date` yet → sorts last, not excluded.
- Non-event post mixed into the loop (no category filter applied) → also has no `_event_date`, sorts last — same handling, no special-casing needed.
- Malformed datetime value from a non-UI source (e.g. direct DB edit) → cast to `DATETIME` for ordering; not adding extra defensive sanitization since the native `datetime-local` picker can't produce invalid input through the UI.
- Expiration box scoping change is visibility-only — existing `_expiration_date` data and the `hideExpired` filter logic are untouched.

## Testing

- Brain Monkey: `save_meta` guards (nonce/autosave/capability) for the new event-date module, mirroring `tests/ExpirationTest.php`.
- Skip: query-filter/sort-logic tests, category-gate decision tests, JS toggle test, meta box registration/render — verify manually in the editor.
- Prerequisite: `vendor/` has uncommitted local deletions (Brain Monkey, PHPUnit binary). Restore via `composer install` (lockfile is intact) before running any tests.
