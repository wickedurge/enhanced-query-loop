# Event Date Field, Expiration Scoping, and Sort-by-Event-Date Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let editors add an event date/time to posts in the `event` category, sort the `enhanced-query-loop` block by that date (soonest first, dateless posts last), and scope the existing post-expiration field to `event`-category posts only.

**Architecture:** New `EQL_Event_Date` module (mirrors the existing `EQL_Expiration` module's meta-box pattern), category-gated via a private `is_event_post()` check added independently to both classes. Sorting is implemented via a marker query var set in the `query_loop_block_query_vars` filter, consumed by scoped `posts_join`/`posts_orderby` filters that LEFT JOIN postmeta so dateless posts aren't excluded. The block UI gets a second `ToggleControl` next to the existing "Hide expired posts" toggle.

**Tech Stack:** PHP 7.4+ (no `declare(strict_types=1)` — not used elsewhere in this plugin), WordPress hooks API, Brain Monkey + PHPUnit 9.5 for PHP tests, `@wordpress/scripts`/React for the block UI.

## Global Constraints

- New PHP meta keys are private (`_`-prefixed), `show_in_rest: false`, `single: true`, sanitized with `sanitize_text_field`, gated with `auth_callback: fn() => current_user_can( 'edit_posts' )` — exact shape of the existing `_expiration_date` registration in `modules/expiration/class-expiration.php:17-27`.
- Category check is `has_category( 'event', $post )`, duplicated as a private method in each class that needs it (no shared base class introduced).
- Category gating is a static check at meta-box-registration time (no live JS toggling as categories are checked/unchecked in the editor).
- No automated tests for: query-filter/sort-logic, category-gate decision logic, the new JS toggle, meta box registration/render. These are verified manually in the editor. Only `save_meta` security guards (nonce/autosave/capability) get Brain Monkey tests, mirroring `tests/ExpirationTest.php`.
- `vendor/` has uncommitted local deletions (Brain Monkey, PHPUnit binary) that must be restored via `composer install` before any PHP tests can run.

---

### Task 1: Restore PHP test dependencies

**Files:** None changed — this restores `vendor/` to match the already-committed state (`vendor/` is tracked in this repo despite `.gitignore`; do not commit anything here).

**Interfaces:** None — this is a prerequisite for Task 2's tests to run at all.

- [ ] **Step 1: Run composer install**

Run: `composer install`
Expected: Composer reinstalls `brain/monkey`, `antecedent/patchwork`, `phpunit/phpunit`, and recreates `vendor/bin/phpunit`. No errors.

- [ ] **Step 2: Verify git is clean on vendor/**

Run: `git status --short vendor/`
Expected: No output (the restored files match what's already committed). If there's unexpected diff output, stop and report it rather than committing — that means the lockfile and committed vendor state have drifted, which is outside this task's scope.

- [ ] **Step 3: Run the existing test suite as a baseline**

Run: `vendor/bin/phpunit`
Expected: All existing tests in `tests/ExpirationTest.php` and `tests/HomepageMetaTest.php` PASS. This confirms the environment is healthy before we add new code.

- [ ] **Step 4: No commit**

Nothing to commit — `vendor/` already matches the tracked state in git, and no other files changed.

---

### Task 2: Event Date module — meta registration and save guards (TDD)

**Files:**
- Create: `modules/event-date/class-event-date.php`
- Create: `tests/EventDateTest.php`
- Modify: `tests/bootstrap.php`

**Interfaces:**
- Produces: `EQL_Event_Date` class with public methods `register_meta(): void` and `save_meta( int $post_id ): void`. Meta key `_event_date` (string, single, not exposed to REST). POST fields: `eql_event_date_nonce` (nonce action `eql_save_event_date`), `eql_event_date` (the datetime value).
- Consumes: nothing from other tasks.

- [ ] **Step 1: Write the failing tests**

Create `tests/EventDateTest.php`:

```php
<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class EventDateTest extends TestCase {

	private EQL_Event_Date $event_date;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->event_date = new EQL_Event_Date();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_register_meta_calls_register_post_meta_for_post_type(): void {
		Functions\expect( 'register_post_meta' )
			->once()
			->with( 'post', '_event_date', \Mockery::type( 'array' ) );

		$this->event_date->register_meta();
	}

	public function test_save_meta_updates_post_meta_when_date_submitted(): void {
		$_POST['eql_event_date_nonce'] = 'valid-nonce';
		$_POST['eql_event_date']       = '2026-09-15T19:00';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'update_post_meta' )
			->once()
			->with( 123, '_event_date', '2026-09-15T19:00' );
		Functions\expect( 'delete_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}

	public function test_save_meta_deletes_post_meta_when_date_is_empty(): void {
		$_POST['eql_event_date_nonce'] = 'valid-nonce';
		$_POST['eql_event_date']       = '';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'current_user_can' )->once()->andReturn( true );
		Functions\expect( 'delete_post_meta' )
			->once()
			->with( 123, '_event_date' );
		Functions\expect( 'update_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}

	public function test_save_meta_does_nothing_when_nonce_is_missing(): void {
		unset( $_POST['eql_event_date_nonce'] );
		$_POST['eql_event_date'] = '2026-09-15T19:00';

		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date'] );
	}

	public function test_save_meta_does_nothing_when_nonce_is_invalid(): void {
		$_POST['eql_event_date_nonce'] = 'bad-nonce';
		$_POST['eql_event_date']       = '2026-09-15T19:00';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( false );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}

	public function test_save_meta_does_nothing_during_autosave(): void {
		$_POST['eql_event_date_nonce'] = 'valid-nonce';
		$_POST['eql_event_date']       = '2026-09-15T19:00';

		Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
		Functions\expect( 'wp_unslash' )->andReturnFirstArg();
		Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
		Functions\expect( 'update_post_meta' )->never();
		Functions\expect( 'delete_post_meta' )->never();

		if ( ! defined( 'DOING_AUTOSAVE' ) ) {
			define( 'DOING_AUTOSAVE', true );
		}

		$this->event_date->save_meta( 123 );

		unset( $_POST['eql_event_date_nonce'], $_POST['eql_event_date'] );
	}
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/phpunit --filter EventDateTest`
Expected: FAIL — `Class "EQL_Event_Date" not found`.

- [ ] **Step 3: Add the bootstrap require**

In `tests/bootstrap.php`, add a line after the existing `require_once` calls (after line 20):

```php
require_once dirname( __DIR__ ) . '/modules/event-date/class-event-date.php';
```

- [ ] **Step 4: Write the minimal implementation**

Create `modules/event-date/class-event-date.php`:

```php
<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Event_Date {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
	}

	public function register_meta(): void {
		register_post_meta(
			'post',
			'_event_date',
			[
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
			]
		);
	}

	public function save_meta( int $post_id ): void {
		if ( ! isset( $_POST['eql_event_date_nonce'] ) ) {
			return;
		}

		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['eql_event_date_nonce'] ) ),
			'eql_save_event_date'
		) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( empty( $_POST['eql_event_date'] ) ) {
			delete_post_meta( $post_id, '_event_date' );
		} else {
			update_post_meta(
				$post_id,
				'_event_date',
				sanitize_text_field( wp_unslash( $_POST['eql_event_date'] ) )
			);
		}
	}
}
```

- [ ] **Step 5: Run tests to verify they pass**

Run: `vendor/bin/phpunit --filter EventDateTest`
Expected: PASS — 6 tests, 0 failures.

- [ ] **Step 6: Run the full suite to check for regressions**

Run: `vendor/bin/phpunit`
Expected: All tests PASS (existing + new).

- [ ] **Step 7: Commit**

```bash
git add modules/event-date/class-event-date.php tests/EventDateTest.php tests/bootstrap.php
git commit -m "feat: add EQL_Event_Date module with meta registration and save guards"
```

---

### Task 3: Event Date module — meta box, category gating, and bootstrap wiring

**Files:**
- Modify: `modules/event-date/class-event-date.php`
- Modify: `enhanced-query-loop.php`

**Interfaces:**
- Consumes: `EQL_Event_Date` class from Task 2.
- Produces: `EQL_Event_Date::is_event_post( \WP_Post $post ): bool` (private), `add_meta_box( string $post_type, \WP_Post $post ): void` (public, hooked to `add_meta_boxes`), `render_meta_box_html( \WP_Post $post ): void` (public). No new tests — render/registration output is verified manually per the Global Constraints.

- [ ] **Step 1: Add the category check, meta box registration, and render callback**

In `modules/event-date/class-event-date.php`, change the constructor and add three methods:

```php
	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ], 10, 2 );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
	}
```

Add after `register_meta()`:

```php
	private function is_event_post( \WP_Post $post ): bool {
		return has_category( 'event', $post );
	}

	public function add_meta_box( string $post_type, \WP_Post $post ): void {
		if ( 'post' !== $post_type || ! $this->is_event_post( $post ) ) {
			return;
		}

		add_meta_box(
			'eql_event_date',
			__( 'Event Date', 'enhanced-query-loop' ),
			[ $this, 'render_meta_box_html' ],
			'post',
			'side',
			'default'
		);
	}

	public function render_meta_box_html( \WP_Post $post ): void {
		$value = get_post_meta( $post->ID, '_event_date', true );
		wp_nonce_field( 'eql_save_event_date', 'eql_event_date_nonce' );
		?>
		<p>
			<label for="eql_event_date">
				<?php esc_html_e( 'Date and time of the event:', 'enhanced-query-loop' ); ?>
			</label>
		</p>
		<p>
			<input
				type="datetime-local"
				id="eql_event_date"
				name="eql_event_date"
				value="<?php echo esc_attr( $value ); ?>"
				style="width:100%"
			>
		</p>
		<?php
	}
```

- [ ] **Step 2: Run the full PHP test suite to confirm no regressions**

Run: `vendor/bin/phpunit`
Expected: All tests still PASS — these new methods aren't covered by tests per the Global Constraints, but nothing existing should break.

- [ ] **Step 3: Wire the module into the plugin bootstrap**

In `enhanced-query-loop.php`, add the require after line 22 (`require_once EQL_PLUGIN_DIR . 'modules/homepage-meta/class-homepage-meta.php';`):

```php
require_once EQL_PLUGIN_DIR . 'modules/event-date/class-event-date.php';
```

And add the instantiation inside the `plugins_loaded` callback, after `new EQL_Homepage_Meta();`:

```php
	new EQL_Event_Date();
```

- [ ] **Step 4: Manually verify in the WordPress editor**

1. Create a new post, do NOT assign the `event` category. Confirm no "Event Date" box appears.
2. Assign the `event` category, update/save the post, reload the editor. Confirm the "Event Date" box now appears in the sidebar.
3. Set a date/time, update the post. Reload and confirm the value persists.
4. Clear the field and update. Confirm the value is removed (check via `get_post_meta` in a debug context, or re-open the editor and see the field is empty).

- [ ] **Step 5: Commit**

```bash
git add modules/event-date/class-event-date.php enhanced-query-loop.php
git commit -m "feat: add event-date meta box gated to the event category"
```

---

### Task 4: Scope the existing expiration meta box to the event category

**Files:**
- Modify: `modules/expiration/class-expiration.php`

**Interfaces:**
- Consumes: nothing new — this only changes when the existing box is registered.
- Produces: `EQL_Expiration::is_event_post( \WP_Post $post ): bool` (private, duplicated from `EQL_Event_Date` — no shared base class per the Global Constraints). `add_meta_box` signature changes from 0 args to `( string $post_type, \WP_Post $post ): void`.

- [ ] **Step 1: Change the hook registration and add the category check**

In `modules/expiration/class-expiration.php`, change line 11 from:

```php
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
```

to:

```php
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ], 10, 2 );
```

Then replace the existing `add_meta_box()` method (currently lines 30-39):

```php
	public function add_meta_box(): void {
		add_meta_box(
			'eql_expiration_date',
			__( 'Expiration Date', 'enhanced-query-loop' ),
			[ $this, 'render_meta_box_html' ],
			'post',
			'side',
			'default'
		);
	}
```

with:

```php
	private function is_event_post( \WP_Post $post ): bool {
		return has_category( 'event', $post );
	}

	public function add_meta_box( string $post_type, \WP_Post $post ): void {
		if ( 'post' !== $post_type || ! $this->is_event_post( $post ) ) {
			return;
		}

		add_meta_box(
			'eql_expiration_date',
			__( 'Expiration Date', 'enhanced-query-loop' ),
			[ $this, 'render_meta_box_html' ],
			'post',
			'side',
			'default'
		);
	}
```

- [ ] **Step 2: Run the full PHP test suite to confirm no regressions**

Run: `vendor/bin/phpunit`
Expected: All tests in `tests/ExpirationTest.php` still PASS — none of them call `add_meta_box()` directly, so this change doesn't affect any existing assertions.

- [ ] **Step 3: Manually verify in the WordPress editor**

1. Open an existing post that is NOT in the `event` category. Confirm the "Expiration Date" box no longer appears.
2. Open a post that already has an `_expiration_date` value set from before this change, but isn't in the `event` category. Confirm the box is hidden, but the underlying data is untouched (the loop filtering in `apply_expiration_filter` still works regardless of category — this is a visibility-only change).
3. Add the `event` category to a post, save, reload. Confirm the "Expiration Date" box now appears.

- [ ] **Step 4: Commit**

```bash
git add modules/expiration/class-expiration.php
git commit -m "fix: scope expiration meta box visibility to the event category"
```

---

### Task 5: Sort-by-event-date query filter

**Files:**
- Modify: `modules/event-date/class-event-date.php`

**Interfaces:**
- Consumes: `_event_date` meta key from Task 2/3.
- Produces: `EQL_Event_Date::filter_sort_by_event_date( array $query_vars, \WP_Block $block, int $page ): array` (hooked to `query_loop_block_query_vars`), `add_event_date_join( string $join, \WP_Query $query ): string` (hooked to `posts_join`), `order_by_event_date( string $orderby, \WP_Query $query ): string` (hooked to `posts_orderby`). Marker query var: `eql_sort_by_event_date`. Block query attribute consumed: `query.sortByEventDate` (boolean) — the JS toggle that sets this is added in Task 6.
- No automated tests per the Global Constraints — verified manually at the end of Task 6, once the UI toggle exists to drive it end-to-end.

- [ ] **Step 1: Add the constructor hooks and three methods**

In `modules/event-date/class-event-date.php`, update the constructor:

```php
	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ], 10, 2 );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
		add_filter( 'query_loop_block_query_vars', [ $this, 'filter_sort_by_event_date' ], 10, 3 );
		add_filter( 'posts_join', [ $this, 'add_event_date_join' ], 10, 2 );
		add_filter( 'posts_orderby', [ $this, 'order_by_event_date' ], 10, 2 );
	}
```

Add these methods at the end of the class, before the closing `}`:

```php
	public function filter_sort_by_event_date( array $query_vars, \WP_Block $block, int $page ): array {
		$query_context = $block->context['query'] ?? [];

		if ( empty( $query_context['sortByEventDate'] ) ) {
			return $query_vars;
		}

		$query_vars['eql_sort_by_event_date'] = true;

		return $query_vars;
	}

	public function add_event_date_join( string $join, \WP_Query $query ): string {
		if ( empty( $query->get( 'eql_sort_by_event_date' ) ) ) {
			return $join;
		}

		global $wpdb;

		$join .= " LEFT JOIN {$wpdb->postmeta} AS eql_event_date ON ( {$wpdb->posts}.ID = eql_event_date.post_id AND eql_event_date.meta_key = '_event_date' )";

		return $join;
	}

	public function order_by_event_date( string $orderby, \WP_Query $query ): string {
		if ( empty( $query->get( 'eql_sort_by_event_date' ) ) ) {
			return $orderby;
		}

		return 'eql_event_date.meta_value IS NULL ASC, eql_event_date.meta_value ASC';
	}
```

- [ ] **Step 2: Run the full PHP test suite to confirm no regressions**

Run: `vendor/bin/phpunit`
Expected: All tests still PASS. `filter_sort_by_event_date` isn't exercised by any test, but nothing existing should break — the new filters all bail immediately when `eql_sort_by_event_date` isn't set, which is the case for every query on the site until Task 6 ships the toggle.

- [ ] **Step 3: Commit**

```bash
git add modules/event-date/class-event-date.php
git commit -m "feat: add scoped posts_join/posts_orderby filters to sort by event date"
```

---

### Task 6: Add the "Sort by event date" toggle to the block inspector

**Files:**
- Modify: `src/query-variation/index.js`

**Interfaces:**
- Consumes: `query.sortByEventDate` attribute, read/written the same way `query.hideExpired` already is.
- Produces: a second `ToggleControl` in the existing "Enhanced Options" `PanelBody`. No new exports.

- [ ] **Step 1: Add the second ToggleControl**

In `src/query-variation/index.js`, replace the `EnhancedInspectorControls` function (currently lines 47-62) with:

```js
export function EnhancedInspectorControls( { query, setAttributes } ) {
	return createElement(
		PanelBody,
		{ title: __( 'Enhanced Options', 'enhanced-query-loop' ) },
		createElement( ToggleControl, {
			label: __( 'Hide expired posts', 'enhanced-query-loop' ),
			help: __(
				'Exclude posts whose expiration date has passed.',
				'enhanced-query-loop'
			),
			checked: !! query?.hideExpired,
			onChange: ( value ) =>
				setAttributes( { query: { ...query, hideExpired: value } } ),
		} ),
		createElement( ToggleControl, {
			label: __( 'Sort by event date (soonest first)', 'enhanced-query-loop' ),
			help: __(
				'Order posts by their event date, soonest first. Posts without an event date are placed last.',
				'enhanced-query-loop'
			),
			checked: !! query?.sortByEventDate,
			onChange: ( value ) =>
				setAttributes( { query: { ...query, sortByEventDate: value } } ),
		} )
	);
}
```

- [ ] **Step 2: Run the JS test suite to confirm no regressions**

Run: `npm run test:js`
Expected: All existing tests in `src/query-variation/index.test.js` still PASS — they target the "hide expired posts" checkbox by its specific accessible name, so the new toggle doesn't collide with them.

- [ ] **Step 3: Build the block assets**

Run: `npm run build`
Expected: Completes without errors, updates `build/query-variation/index.js`.

- [ ] **Step 4: Manually verify the toggle and the end-to-end sort behavior**

1. In WordPress admin, create 3 posts in the `event` category: one with an event date 1 week out, one with an event date 1 month out, one with no event date set.
2. On a page, insert the Enhanced Query Loop block variation, filter it to the `event` category.
3. Open "Enhanced Options" in the inspector, confirm both toggles are visible. Turn on "Sort by event date (soonest first)."
4. Preview/view the page. Confirm order is: 1-week-out post, then 1-month-out post, then the dateless post last.
5. Turn the toggle off. Confirm the order reverts to the default (date published, descending).
6. Turn "Hide expired posts" on at the same time as "Sort by event date." Confirm both apply together without errors (e.g., set one event's `_expiration_date` to a past date and confirm it disappears from the sorted list).

- [ ] **Step 5: Commit**

```bash
git add src/query-variation/index.js build/query-variation/index.js build/query-variation/index.asset.php
git commit -m "feat: add sort-by-event-date toggle to the block inspector"
```
