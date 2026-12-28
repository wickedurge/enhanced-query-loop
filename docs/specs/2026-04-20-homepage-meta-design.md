# Homepage Meta — Design Spec

**Date:** 2026-04-20
**Status:** Approved

---

## Overview

A new module for the Enhanced Query Loop plugin that registers a meta box on the WordPress post edit screen, allowing editors to capture homepage-specific content for a post: a rich-text excerpt, a button label, and a button URL. This data is stored as post meta and exposed via the REST API for use by a future display block.

---

## Goals

- Store three homepage-specific meta fields on `post` type: excerpt, button text, button URL
- Provide a usable meta box UI with a TinyMCE rich-text editor for the excerpt field
- Enforce the rule: button URL requires button text (both frontend and backend)
- Expose all three fields via the REST API for use by a future display block
- Follow the existing module pattern in the Enhanced Query Loop plugin

## Non-Goals

- Displaying these fields on the frontend (that is a separate future task)
- Support for post types other than `post`
- Building any block UI for these fields

---

## Module Structure

```
modules/homepage-meta/
└── class-homepage-meta.php     # Meta registration, meta box, save handler, inline JS
```

Registered in `enhanced-query-loop.php` alongside `EQL_Expiration` and `EQL_Query_Variation`:

```php
require_once EQL_PLUGIN_DIR . 'modules/homepage-meta/class-homepage-meta.php';

add_action( 'plugins_loaded', function () {
    new EQL_Expiration();
    new EQL_Query_Variation();
    new EQL_Homepage_Meta();
} );
```

No JavaScript build step. The validation script is small enough to enqueue inline.

---

## Meta Fields

All three fields are registered on `post` type only, with `show_in_rest: true` so they are immediately available via the WordPress REST API.

| Key | Type | Sanitize | REST |
|---|---|---|---|
| `_eql_homepage_excerpt` | string (HTML) | `wp_kses_post` | ✓ |
| `_eql_homepage_button_text` | string (plain text) | `sanitize_text_field` | ✓ |
| `_eql_homepage_button_url` | string (URL) | `esc_url_raw` | ✓ |

- The `_` prefix hides fields from the Custom Fields UI
- All fields are `single: true`
- `auth_callback` checks `current_user_can( 'edit_posts' )`
- `_eql_homepage_excerpt` uses `'show_in_rest' => [ 'schema' => [ 'type' => 'string' ] ]` to allow HTML content through the REST API

---

## Meta Box UI

- **ID:** `eql_homepage_meta`
- **Title:** "Homepage Display"
- **Screen:** `post`
- **Context:** `normal` (full-width area below the editor, not the sidebar — gives the TinyMCE editor adequate room)
- **Priority:** `default`

### Fields

**Homepage Excerpt**
- `wp_editor()` with the following settings:
  - `media_buttons => false` — removes the "Add Media" button
  - `textarea_name => 'eql_homepage_excerpt'`
  - `textarea_rows => 6`
  - `tinymce => [ 'toolbar1' => 'bold,italic,underline,separator,link,unlink,separator,undo,redo' ]` — restricts to basic formatting and links only; no images, headings, or embeds
  - `quicktags => [ 'buttons' => 'strong,em,link,ul,ol,li,close' ]`
- Label: "Homepage Excerpt"
- Description: "Optional. Used in place of the standard excerpt on the homepage."

**Button Text**
- `<input type="text">` with `name="eql_homepage_button_text"`
- Label: "Button Text"
- Description: "Optional. If set, a button URL must also be provided."

**Button URL**
- `<input type="url">` with `name="eql_homepage_button_url"`
- Rendered with `disabled` attribute by default; JavaScript removes `disabled` when Button Text has a value
- Label: "Button URL"
- Description: "Required when Button Text is set."

---

## Validation

### Frontend (JavaScript)

A small inline script enqueued on post edit screens only (hooked to `admin_enqueue_scripts`, checks `$screen->id === 'post'`).

Behaviour:
- On page load: if Button Text is empty, Button URL field is disabled; if Button Text already has a saved value, Button URL is enabled
- On Button Text `input` event: if value is non-empty, enable Button URL; if value becomes empty, disable and clear Button URL

### Backend (PHP)

On `save_post_post`, after nonce verification, autosave check, and capability check:

1. Sanitize all three fields from `$_POST`
2. If `_eql_homepage_button_url` is non-empty but `_eql_homepage_button_text` is empty, set button text to `"Read More"`
3. Save each field: `delete_post_meta` if empty, `update_post_meta` if non-empty

---

## Data Flow

1. Editor fills in the Homepage Display meta box on the post edit screen
2. On save, PHP validates and stores the three values as post meta
3. The REST API exposes all three fields at `/wp-json/wp/v2/posts/<id>` under `meta`
4. A future display block reads these fields via the REST API or `get_post_meta()` to render the excerpt and button on the frontend

---

## Tests

PHP tests (Brain Monkey) covering:

- Meta registration (3 fields registered with correct args, `show_in_rest: true`)
- `save_meta`: nonce missing → bail; nonce invalid → bail; autosave → bail; no capability → bail
- `save_meta`: all three fields empty → all deleted
- `save_meta`: excerpt and button text set, URL empty → excerpt and text saved, URL deleted
- `save_meta`: button URL set, button text empty → text saved as "Read More", URL saved
- `save_meta`: all three set → all saved with correct sanitization

No JavaScript tests needed for the inline validation script (it is too simple to warrant a Jest test suite — a single event listener with an enable/disable toggle).

---

## WordPress Version Requirement

Inherits the plugin's existing requirement: WordPress 6.1+.
