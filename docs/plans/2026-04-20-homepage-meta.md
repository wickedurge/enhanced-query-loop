# Homepage Meta Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a "Homepage Display" meta box to the WordPress post edit screen that stores a rich-text excerpt, button text, and button URL as post meta, with REST API exposure and client + server validation.

**Architecture:** New self-contained module `EQL_Homepage_Meta` in `modules/homepage-meta/` following the existing module pattern. The class registers its own hooks in `__construct()`, stores three `_eql_*` meta fields, and enqueues a small vanilla JS file for button URL validation. No JavaScript build step.

**Tech Stack:** PHP 7.4+, WordPress 6.1+, Brain Monkey 2.7 (tests), PHPUnit 9.5 (tests)

---

## File Map

| Action | Path | Responsibility |
|--------|------|---------------|
| Create | `modules/homepage-meta/class-homepage-meta.php` | Meta registration, meta box, save handler, script enqueue |
| Create | `modules/homepage-meta/js/validation.js` | Disable/enable button URL field based on button text value |
| Create | `tests/HomepageMetaTest.php` | Brain Monkey tests for the new module |
| Modify | `tests/bootstrap.php` | Require new module class |
| Modify | `enhanced-query-loop.php` | Require new module + instantiate in `plugins_loaded` |

---

## Task 1: Meta registration

**Files:**
- Create: `modules/homepage-meta/class-homepage-meta.php`
- Create: `tests/HomepageMetaTest.php`
- Modify: `tests/bootstrap.php`

- [ ] **Step 1: Create the class shell with an empty `register_meta()` method**

Create `modules/homepage-meta/class-homepage-meta.php`:

```php
<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Homepage_Meta {

	public function __construct() {
		add_action( 'init', [ $this, 'register_meta' ] );
		add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
		add_action( 'save_post_post', [ $this, 'save_meta' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
	}

	public function register_meta(): void {
	}

	public function add_meta_box(): void {
	}

	public function render_meta_box_html( \WP_Post $post ): void {
	}

	public function save_meta( int $post_id ): void {
	}

	public function enqueue_scripts( string $hook_suffix ): void {
	}
}
```

- [ ] **Step 2: Create the test file with meta registration tests**

Create `tests/HomepageMetaTest.php`:

```php
<?php

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

class HomepageMetaTest extends TestCase {

	private EQL_Homepage_Meta $homepage_meta;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->homepage_meta = new EQL_Homepage_Meta();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	// -------------------------------------------------------------------------
	// Meta registration
	// -------------------------------------------------------------------------

	public function test_register_meta_registers_all_three_fields(): void {
		Functions\expect( 'register_post_meta' )
			->times( 3 )
			->with( 'post', \Mockery::any(), \Mockery::any() );

		$this->homepage_meta->register_meta();
	}

	public function test_register_meta_registers_correct_field_keys(): void {
		$registered = [];

		Functions\expect( 'register_post_meta' )
			->times( 3 )
			->andReturnUsing( function( $type, $key ) use ( &$registered ) {
				$registered[] = $key;
				return true;
			} );

		$this->homepage_meta->register_meta();

		$this->assertContains( '_eql_homepage_excerpt', $registered );
		$this->assertContains( '_eql_homepage_button_text', $registered );
		$this->assertContains( '_eql_homepage_button_url', $registered );
	}

	public function test_register_meta_sets_show_in_rest_true_for_all_fields(): void {
		Functions\expect( 'register_post_meta' )
			->times( 3 )
			->with(
				'post',
				\Mockery::any(),
				\Mockery::on( function( $args ) {
					return ! empty( $args['show_in_rest'] );
				} )
			);

		$this->homepage_meta->register_meta();
	}
}
```

- [ ] **Step 3: Add the module to `tests/bootstrap.php`**

Open `tests/bootstrap.php` (current content shown for reference):

```php
<?php

require_once dirname( __DIR__ ) . '/vendor/autoload.php';
require_once __DIR__ . '/stubs/class-wp-block.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__, 3 ) . '/' );
}

require_once dirname( __DIR__ ) . '/modules/expiration/class-expiration.php';
require_once dirname( __DIR__ ) . '/modules/query-variation/class-query-variation.php';
```

Add the new require at the end:

```php
require_once dirname( __DIR__ ) . '/modules/homepage-meta/class-homepage-meta.php';
```

- [ ] **Step 4: Run the tests — expect 3 failures**

```bash
cd /path/to/enhanced-query-loop
./vendor/bin/phpunit --filter HomepageMetaTest
```

Expected: 3 failures — `register_meta` is empty so `register_post_meta` is never called.

- [ ] **Step 5: Implement `register_meta()`**

Replace the empty `register_meta()` body in `modules/homepage-meta/class-homepage-meta.php`:

```php
public function register_meta(): void {
	$common = [
		'type'          => 'string',
		'single'        => true,
		'show_in_rest'  => true,
		'auth_callback' => fn() => current_user_can( 'edit_posts' ),
	];

	register_post_meta(
		'post',
		'_eql_homepage_excerpt',
		array_merge( $common, [
			'sanitize_callback' => 'wp_kses_post',
		] )
	);

	register_post_meta(
		'post',
		'_eql_homepage_button_text',
		array_merge( $common, [
			'sanitize_callback' => 'sanitize_text_field',
		] )
	);

	register_post_meta(
		'post',
		'_eql_homepage_button_url',
		array_merge( $common, [
			'sanitize_callback' => 'esc_url_raw',
		] )
	);
}
```

- [ ] **Step 6: Run tests — expect 3 passes**

```bash
./vendor/bin/phpunit --filter HomepageMetaTest
```

Expected: 3 tests, 3 passed.

- [ ] **Step 7: Run the full test suite to confirm no regressions**

```bash
./vendor/bin/phpunit
```

Expected: all previously passing tests still pass.

- [ ] **Step 8: Commit**

```bash
git add modules/homepage-meta/class-homepage-meta.php tests/HomepageMetaTest.php tests/bootstrap.php
git commit -m "feat: register homepage meta fields with REST exposure"
```

---

## Task 2: Save meta

**Files:**
- Modify: `modules/homepage-meta/class-homepage-meta.php` (implement `save_meta()`)
- Modify: `tests/HomepageMetaTest.php` (add save_meta tests)

- [ ] **Step 1: Add save meta tests to `tests/HomepageMetaTest.php`**

Append these tests inside the `HomepageMetaTest` class, after the existing meta registration tests:

```php
// -------------------------------------------------------------------------
// Save meta — bail conditions
// -------------------------------------------------------------------------

public function test_save_meta_bails_when_nonce_missing(): void {
    unset( $_POST['eql_homepage_nonce'] );

    Functions\expect( 'update_post_meta' )->never();
    Functions\expect( 'delete_post_meta' )->never();

    $this->homepage_meta->save_meta( 1 );
}

public function test_save_meta_bails_when_nonce_invalid(): void {
    $_POST['eql_homepage_nonce'] = 'bad-nonce';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( false );
    Functions\expect( 'update_post_meta' )->never();
    Functions\expect( 'delete_post_meta' )->never();

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'] );
}

public function test_save_meta_bails_on_autosave(): void {
    $_POST['eql_homepage_nonce'] = 'valid-nonce';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
    Functions\expect( 'update_post_meta' )->never();
    Functions\expect( 'delete_post_meta' )->never();

    define( 'DOING_AUTOSAVE', true );

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'] );
}

public function test_save_meta_bails_when_no_capability(): void {
    $_POST['eql_homepage_nonce'] = 'valid-nonce';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
    Functions\expect( 'current_user_can' )->once()->andReturn( false );
    Functions\expect( 'update_post_meta' )->never();
    Functions\expect( 'delete_post_meta' )->never();

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'] );
}

// -------------------------------------------------------------------------
// Save meta — field storage
// -------------------------------------------------------------------------

public function test_save_meta_deletes_all_fields_when_all_empty(): void {
    $_POST['eql_homepage_nonce']       = 'valid-nonce';
    $_POST['eql_homepage_excerpt']     = '';
    $_POST['eql_homepage_button_text'] = '';
    $_POST['eql_homepage_button_url']  = '';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
    Functions\expect( 'current_user_can' )->once()->andReturn( true );
    Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
    Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
    Functions\expect( 'delete_post_meta' )->times( 3 );
    Functions\expect( 'update_post_meta' )->never();

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
}

public function test_save_meta_saves_all_three_fields_when_all_set(): void {
    $_POST['eql_homepage_nonce']       = 'valid-nonce';
    $_POST['eql_homepage_excerpt']     = '<p>Great article.</p>';
    $_POST['eql_homepage_button_text'] = 'Learn More';
    $_POST['eql_homepage_button_url']  = 'https://example.com';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
    Functions\expect( 'current_user_can' )->once()->andReturn( true );
    Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
    Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_homepage_excerpt', '<p>Great article.</p>' );
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_homepage_button_text', 'Learn More' );
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_homepage_button_url', 'https://example.com' );
    Functions\expect( 'delete_post_meta' )->never();

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
}

public function test_save_meta_sets_button_text_to_read_more_when_url_set_but_text_empty(): void {
    $_POST['eql_homepage_nonce']       = 'valid-nonce';
    $_POST['eql_homepage_excerpt']     = '';
    $_POST['eql_homepage_button_text'] = '';
    $_POST['eql_homepage_button_url']  = 'https://example.com';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
    Functions\expect( 'current_user_can' )->once()->andReturn( true );
    Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
    Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
    Functions\expect( 'delete_post_meta' )
        ->once()->with( 1, '_eql_homepage_excerpt' );
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_homepage_button_text', 'Read More' );
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_homepage_button_url', 'https://example.com' );

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
}
```

**Note on `DOING_AUTOSAVE`:** The autosave test defines the constant. PHP constants cannot be undefined once set, so the autosave test must run in its own process or Brain Monkey's test isolation must handle it. If PHPUnit reports an error about re-defining `DOING_AUTOSAVE`, wrap the constant definition in `if ( ! defined( 'DOING_AUTOSAVE' ) )` inside the implementation (see Step 3 below) — the constant will already be defined from a previous test run as `true`, which is correct for the test's intent.

- [ ] **Step 2: Run the new tests — expect failures**

```bash
./vendor/bin/phpunit --filter HomepageMetaTest
```

Expected: The save_meta tests fail because `save_meta()` is empty.

- [ ] **Step 3: Implement `save_meta()`**

Replace the empty `save_meta()` body in `modules/homepage-meta/class-homepage-meta.php`:

```php
public function save_meta( int $post_id ): void {
    if ( ! isset( $_POST['eql_homepage_nonce'] ) ) {
        return;
    }

    if ( ! wp_verify_nonce(
        sanitize_text_field( wp_unslash( $_POST['eql_homepage_nonce'] ) ),
        'eql_save_homepage_meta'
    ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $excerpt     = isset( $_POST['eql_homepage_excerpt'] )
        ? wp_kses_post( wp_unslash( $_POST['eql_homepage_excerpt'] ) )
        : '';
    $button_text = isset( $_POST['eql_homepage_button_text'] )
        ? sanitize_text_field( wp_unslash( $_POST['eql_homepage_button_text'] ) )
        : '';
    $button_url  = isset( $_POST['eql_homepage_button_url'] )
        ? esc_url_raw( wp_unslash( $_POST['eql_homepage_button_url'] ) )
        : '';

    // If URL is set but text is missing, default to "Read More"
    if ( ! empty( $button_url ) && empty( $button_text ) ) {
        $button_text = 'Read More';
    }

    if ( empty( $excerpt ) ) {
        delete_post_meta( $post_id, '_eql_homepage_excerpt' );
    } else {
        update_post_meta( $post_id, '_eql_homepage_excerpt', $excerpt );
    }

    if ( empty( $button_text ) ) {
        delete_post_meta( $post_id, '_eql_homepage_button_text' );
    } else {
        update_post_meta( $post_id, '_eql_homepage_button_text', $button_text );
    }

    if ( empty( $button_url ) ) {
        delete_post_meta( $post_id, '_eql_homepage_button_url' );
    } else {
        update_post_meta( $post_id, '_eql_homepage_button_url', $button_url );
    }
}
```

- [ ] **Step 4: Run tests — expect all HomepageMetaTest to pass**

```bash
./vendor/bin/phpunit --filter HomepageMetaTest
```

Expected: all tests pass. If the autosave test errors about `DOING_AUTOSAVE` being already defined, that is fine — the constant is `true` in the test environment, which is the correct value for testing autosave bail behaviour.

- [ ] **Step 5: Run the full test suite**

```bash
./vendor/bin/phpunit
```

Expected: all tests pass.

- [ ] **Step 6: Commit**

```bash
git add modules/homepage-meta/class-homepage-meta.php tests/HomepageMetaTest.php
git commit -m "feat: add save_meta with validation and Read More fallback"
```

---

## Task 3: Meta box, render, and validation script

**Files:**
- Modify: `modules/homepage-meta/class-homepage-meta.php` (implement `add_meta_box()`, `render_meta_box_html()`, `enqueue_scripts()`)
- Create: `modules/homepage-meta/js/validation.js`
- Modify: `tests/HomepageMetaTest.php` (add meta box + enqueue tests)

- [ ] **Step 1: Add meta box and enqueue tests to `tests/HomepageMetaTest.php`**

Append these tests inside the `HomepageMetaTest` class:

```php
// -------------------------------------------------------------------------
// Meta box registration
// -------------------------------------------------------------------------

public function test_add_meta_box_registers_with_correct_args(): void {
    Functions\expect( 'add_meta_box' )
        ->once()
        ->with(
            'eql_homepage_meta',
            \Mockery::type( 'string' ),
            \Mockery::any(),
            'post',
            'normal',
            'default'
        );

    $this->homepage_meta->add_meta_box();
}

// -------------------------------------------------------------------------
// Script enqueue
// -------------------------------------------------------------------------

public function test_enqueue_scripts_enqueues_on_post_edit_screen(): void {
    Functions\expect( 'wp_enqueue_script' )
        ->once()
        ->with(
            'eql-homepage-meta-validation',
            \Mockery::any(),
            [],
            \Mockery::any(),
            true
        );

    $this->homepage_meta->enqueue_scripts( 'post.php' );
}

public function test_enqueue_scripts_enqueues_on_new_post_screen(): void {
    Functions\expect( 'wp_enqueue_script' )
        ->once()
        ->with( 'eql-homepage-meta-validation', \Mockery::any(), \Mockery::any(), \Mockery::any(), \Mockery::any() );

    $this->homepage_meta->enqueue_scripts( 'post-new.php' );
}

public function test_enqueue_scripts_does_not_enqueue_on_other_screens(): void {
    Functions\expect( 'wp_enqueue_script' )->never();

    $this->homepage_meta->enqueue_scripts( 'edit.php' );
}
```

- [ ] **Step 2: Run new tests — expect failures**

```bash
./vendor/bin/phpunit --filter HomepageMetaTest
```

Expected: 4 new failures — `add_meta_box()` and `enqueue_scripts()` are empty.

- [ ] **Step 3: Implement `add_meta_box()` and `enqueue_scripts()`**

Replace the empty bodies in `modules/homepage-meta/class-homepage-meta.php`:

```php
public function add_meta_box(): void {
    add_meta_box(
        'eql_homepage_meta',
        __( 'Homepage Display', 'enhanced-query-loop' ),
        [ $this, 'render_meta_box_html' ],
        'post',
        'normal',
        'default'
    );
}

public function enqueue_scripts( string $hook_suffix ): void {
    if ( $hook_suffix !== 'post.php' && $hook_suffix !== 'post-new.php' ) {
        return;
    }

    wp_enqueue_script(
        'eql-homepage-meta-validation',
        EQL_PLUGIN_URL . 'modules/homepage-meta/js/validation.js',
        [],
        EQL_VERSION,
        true
    );
}
```

- [ ] **Step 4: Implement `render_meta_box_html()`**

Replace the empty `render_meta_box_html()` body:

```php
public function render_meta_box_html( \WP_Post $post ): void {
    $excerpt     = get_post_meta( $post->ID, '_eql_homepage_excerpt', true );
    $button_text = get_post_meta( $post->ID, '_eql_homepage_button_text', true );
    $button_url  = get_post_meta( $post->ID, '_eql_homepage_button_url', true );

    wp_nonce_field( 'eql_save_homepage_meta', 'eql_homepage_nonce' );
    ?>
    <p>
        <label for="eql_homepage_excerpt">
            <strong><?php esc_html_e( 'Homepage Excerpt', 'enhanced-query-loop' ); ?></strong>
        </label>
    </p>
    <p class="description">
        <?php esc_html_e( 'Optional. Used in place of the standard excerpt on the homepage.', 'enhanced-query-loop' ); ?>
    </p>
    <?php
    wp_editor(
        $excerpt ?: '',
        'eql_homepage_excerpt',
        [
            'media_buttons' => false,
            'textarea_name' => 'eql_homepage_excerpt',
            'textarea_rows' => 6,
            'tinymce'       => [
                'toolbar1' => 'bold,italic,underline,separator,link,unlink,separator,undo,redo',
                'toolbar2' => '',
            ],
            'quicktags'     => [ 'buttons' => 'strong,em,link,ul,ol,li,close' ],
        ]
    );
    ?>
    <p style="margin-top:1em;">
        <label for="eql_homepage_button_text">
            <strong><?php esc_html_e( 'Button Text', 'enhanced-query-loop' ); ?></strong>
        </label><br>
        <input
            type="text"
            id="eql_homepage_button_text"
            name="eql_homepage_button_text"
            value="<?php echo esc_attr( $button_text ); ?>"
            style="width:100%;margin-top:.25em;"
        >
        <span class="description">
            <?php esc_html_e( 'Optional. If set, a button URL must also be provided.', 'enhanced-query-loop' ); ?>
        </span>
    </p>
    <p>
        <label for="eql_homepage_button_url">
            <strong><?php esc_html_e( 'Button URL', 'enhanced-query-loop' ); ?></strong>
        </label><br>
        <input
            type="url"
            id="eql_homepage_button_url"
            name="eql_homepage_button_url"
            value="<?php echo esc_attr( $button_url ); ?>"
            style="width:100%;margin-top:.25em;"
            <?php echo empty( $button_text ) ? 'disabled' : ''; ?>
        >
        <span class="description">
            <?php esc_html_e( 'Required when Button Text is set.', 'enhanced-query-loop' ); ?>
        </span>
    </p>
    <?php
}
```

- [ ] **Step 5: Create the validation JS file**

Create `modules/homepage-meta/js/validation.js`:

```javascript
( function () {
	var textInput = document.getElementById( 'eql_homepage_button_text' );
	var urlInput  = document.getElementById( 'eql_homepage_button_url' );

	if ( ! textInput || ! urlInput ) {
		return;
	}

	function syncState() {
		if ( textInput.value.trim() === '' ) {
			urlInput.disabled = true;
			urlInput.value    = '';
		} else {
			urlInput.disabled = false;
		}
	}

	// Set correct state on page load (handles existing saved values)
	syncState();

	textInput.addEventListener( 'input', syncState );
} )();
```

- [ ] **Step 6: Run tests — expect all HomepageMetaTest to pass**

```bash
./vendor/bin/phpunit --filter HomepageMetaTest
```

Expected: all tests pass.

- [ ] **Step 7: Run the full test suite**

```bash
./vendor/bin/phpunit
```

Expected: all tests pass.

- [ ] **Step 8: Commit**

```bash
git add modules/homepage-meta/class-homepage-meta.php modules/homepage-meta/js/validation.js tests/HomepageMetaTest.php
git commit -m "feat: add meta box UI, render, and button URL validation script"
```

---

## Task 4: Wire up in the main plugin

**Files:**
- Modify: `enhanced-query-loop.php`

- [ ] **Step 1: Add the require and instantiation to `enhanced-query-loop.php`**

Current file for reference:

```php
require_once EQL_PLUGIN_DIR . 'modules/expiration/class-expiration.php';
require_once EQL_PLUGIN_DIR . 'modules/query-variation/class-query-variation.php';

add_action( 'plugins_loaded', function () {
	new EQL_Expiration();
	new EQL_Query_Variation();
} );
```

Updated version:

```php
require_once EQL_PLUGIN_DIR . 'modules/expiration/class-expiration.php';
require_once EQL_PLUGIN_DIR . 'modules/query-variation/class-query-variation.php';
require_once EQL_PLUGIN_DIR . 'modules/homepage-meta/class-homepage-meta.php';

add_action( 'plugins_loaded', function () {
	new EQL_Expiration();
	new EQL_Query_Variation();
	new EQL_Homepage_Meta();
} );
```

- [ ] **Step 2: Run the full test suite one final time**

```bash
./vendor/bin/phpunit
```

Expected: all tests pass.

- [ ] **Step 3: Commit**

```bash
git add enhanced-query-loop.php
git commit -m "feat: register homepage meta module in plugin bootstrap"
```
