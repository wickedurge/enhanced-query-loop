# Add to Calendar Block — Design Spec
_2026-06-26_

## Goal

Let visitors add an event to their calendar by clicking a link inside the Enhanced Query Loop. The block renders only when the post has a `_event_date` value; it renders nothing otherwise.

## Components

### 1. `modules/add-to-calendar/class-add-to-calendar.php`

Single class `EQL_Add_To_Calendar` with two responsibilities:

**Block registration** — `register_block_type( 'eql/add-to-calendar', [...] )` with a PHP render callback. The block uses `postId` from the query loop context (`usesContext: ["postId"]` in `block.json`). Render callback:

1. Reads `$post_id` from `$block->context['postId']`.
2. Fetches `get_post_meta( $post_id, '_event_date', true )`.
3. If empty, returns `''` — nothing renders.
4. Otherwise outputs: `<a class="eql-add-to-calendar" href="/wp-json/eql/v1/ics/{post_id}">Add to Calendar</a>`

**REST endpoint** — `register_rest_route( 'eql/v1', '/ics/(?P<id>\d+)', [...] )`. Public, GET only. Handler `serve_ics( WP_REST_Request $request )`:

1. Gets `$post_id` from route param.
2. Verifies `get_post( $post_id )` exists and is published — returns `WP_Error( 'not_found', ..., 404 )` otherwise.
3. Fetches `_event_date` — returns `WP_Error( 'no_date', ..., 404 )` if empty.
4. Parses the ISO-8601 datetime string into iCalendar `DTSTART` format (`Ymd\THis\Z` for UTC, or `Ymd\THis` for local).
5. Builds and returns a `WP_REST_Response` with:
   - `Content-Type: text/calendar; charset=utf-8`
   - `Content-Disposition: attachment; filename="event.ics"`
   - Body: a minimal VCALENDAR with one VEVENT containing UID, SUMMARY (post title, sanitized), and DTSTART.

```
BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//Enhanced Query Loop//EN
BEGIN:VEVENT
UID:{post_id}@{site_host}
SUMMARY:{post title}
DTSTART:{event date as iCalendar datetime}
END:VEVENT
END:VCALENDAR
```

### 2. `src/add-to-calendar/block.json`

Registers `eql/add-to-calendar`. Key fields:
- `"usesContext": ["postId"]` — pulls post ID from parent Query Loop.
- No `"render"` field — rendering is handled by the PHP class's `register_block_type` callback, consistent with the existing `EQL_Featured_Image` pattern.
- No custom attributes — nothing to configure.

### 3. `src/add-to-calendar/index.js`

Minimal — just imports `block.json` and registers the block for the editor. The editor preview shows a static non-interactive placeholder: a disabled-looking "Add to Calendar" button. No `edit.js` component needed beyond the placeholder.

### 4. Bootstrap

Add `require_once` + `new EQL_Add_To_Calendar()` to `enhanced-query-loop.php` alongside the other modules.

## Data Flow

1. Editor places `eql/add-to-calendar` in the Query Loop template.
2. On the front end, render callback fires per post, checks `_event_date`, and either renders the link or nothing.
3. Visitor clicks the link → browser hits `/wp-json/eql/v1/ics/{post_id}`.
4. Endpoint validates, builds `.ics`, responds with `text/calendar`.
5. Browser/OS hands the file to the user's calendar application.

## Edge Cases

- **No `_event_date`:** Render callback returns `''`. Endpoint returns 404.
- **Post not found or not published:** Endpoint returns 404.
- **Malformed `_event_date` string:** `date_create()` or `strtotime()` returns false — endpoint returns 404 rather than producing a broken `.ics`.
- **Post title contains special characters:** Sanitize with `esc_html()` and fold long lines per iCalendar spec (max 75 octets per line).

## Testing

Brain Monkey tests for `serve_ics`:
- Returns 404 when post does not exist.
- Returns 404 when post has no `_event_date`.
- Returns 404 when `_event_date` is unparseable.
- Returns 200 with `text/calendar` Content-Type on valid post + date.
- Response body contains correct SUMMARY (post title) and DTSTART.

Render callback output is verified manually by placing the block in a Query Loop in the editor and confirming:
- Button appears for posts with an event date.
- Nothing appears for posts without one.
- Clicking downloads a valid `.ics` file that imports correctly into Google Calendar / Apple Calendar.
