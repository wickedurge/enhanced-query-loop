# Featured Image Block Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Register a `eql-card` image size and build an `eql/featured-image` block that displays featured images at a fixed 3:2 aspect ratio with an optional blurred background fill to handle images of any uploaded size.

**Architecture:** A new PHP module (`EQL_Featured_Image`) handles block registration and server-side rendering. The render callback outputs a `<figure>` with two `<img>` elements — a blurred background fill and a foreground — unless the per-post `_eql_blur_disabled` meta flag is set. The blur toggle is stored as post meta and managed by the existing `EQL_Homepage_Meta` class.

**Tech Stack:** PHP (WordPress block registration + render), `@wordpress/scripts` (JS build), Brain Monkey (PHP tests).

---

## File Map

**Create:**
- `src/featured-image/block.json` — block metadata
- `src/featured-image/index.js` — editor entry point (`registerBlockType`)
- `src/featured-image/edit.js` — editor preview component
- `src/featured-image/style-index.css` — frontend + editor styles
- `modules/featured-image/class-featured-image.php` — PHP module

**Modify:**
- `enhanced-query-loop.php` — add `add_image_size`, require + instantiate `EQL_Featured_Image`
- `package.json` — add `build:featured` script, update `postbuild` and `build`
- `modules/homepage-meta/class-homepage-meta.php` — add `_eql_blur_disabled` to `register_meta`, `render_meta_box_html`, and `save_meta`
- `tests/HomepageMetaTest.php` — update 5 tests that will break + add 2 new tests

---

## Task 1: Register eql-card image size

**Files:**
- Modify: `enhanced-query-loop.php`

- [ ] **Step 1: Add image size registration**

In `enhanced-query-loop.php`, add this call directly after the `define()` constants (before `require_once`):

```php
add_action( 'after_setup_theme', function () {
	add_image_size( 'eql-card', 768, 512, false );
} );
```

- [ ] **Step 2: Verify the size is registered**

Log in to WP Admin → Settings → Media and confirm no conflicts. Then install/run WP-CLI or use the Regenerate Thumbnails plugin to regenerate. No automated test needed — this is a WordPress registration call.

- [ ] **Step 3: Commit**

```bash
git add enhanced-query-loop.php
git commit -m "feat: register eql-card image size (768x512, 3:2)"
```

---

## Task 2: Add `_eql_blur_disabled` meta field (TDD)

**Files:**
- Modify: `modules/homepage-meta/class-homepage-meta.php`
- Modify: `tests/HomepageMetaTest.php`

The existing `HomepageMetaTest` has tests that count exact calls to `register_post_meta` and `delete_post_meta`. Adding a fourth field breaks those counts. Update the broken tests first, then add the implementation, then add new tests for the new field.

- [ ] **Step 1: Write the failing tests**

Open `tests/HomepageMetaTest.php`. Make these changes:

**Update `test_register_meta_registers_all_three_fields`** — change `times(3)` to `times(4)` and update the test name:

```php
public function test_register_meta_registers_all_four_fields(): void {
    Functions\expect( 'register_post_meta' )
        ->times( 4 )
        ->with( 'post', \Mockery::any(), \Mockery::any() );

    $this->homepage_meta->register_meta();
    $this->addToAssertionCount( 1 );
}
```

**Update `test_register_meta_registers_correct_field_keys`** — add the new key and allow 4 calls:

```php
public function test_register_meta_registers_correct_field_keys(): void {
    $registered = [];

    Functions\expect( 'register_post_meta' )
        ->times( 4 )
        ->andReturnUsing( function( $type, $key ) use ( &$registered ) {
            $registered[] = $key;
            return true;
        } );

    $this->homepage_meta->register_meta();

    $this->assertContains( '_eql_homepage_excerpt', $registered );
    $this->assertContains( '_eql_homepage_button_text', $registered );
    $this->assertContains( '_eql_homepage_button_url', $registered );
    $this->assertContains( '_eql_blur_disabled', $registered );
}
```

**Update `test_register_meta_sets_show_in_rest_true_for_all_fields`** — change `times(3)` to `times(4)`:

```php
public function test_register_meta_sets_show_in_rest_true_for_all_fields(): void {
    Functions\expect( 'register_post_meta' )
        ->times( 4 )
        ->with(
            'post',
            \Mockery::any(),
            \Mockery::on( function( $args ) {
                return ! empty( $args['show_in_rest'] );
            } )
        );

    $this->homepage_meta->register_meta();
    $this->addToAssertionCount( 1 );
}
```

**Update `test_save_meta_deletes_all_fields_when_all_empty`** — change `times(3)` to `times(4)`:

```php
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
    Functions\expect( 'delete_post_meta' )->times( 4 );
    Functions\expect( 'update_post_meta' )->never();

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
    $this->addToAssertionCount( 1 );
}
```

**Update `test_save_meta_saves_all_three_fields_when_all_set`** — blur_disabled checkbox absent means `delete_post_meta` is called once for `_eql_blur_disabled`. Replace `->never()` with `->once()`:

```php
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
    Functions\expect( 'delete_post_meta' )
        ->once()->with( 1, '_eql_blur_disabled' );

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
    $this->addToAssertionCount( 1 );
}
```

**Update `test_save_meta_sets_button_text_to_read_more_when_url_set_but_text_empty`** — now two `delete_post_meta` calls: excerpt and blur_disabled. Replace `->once()->with( 1, '_eql_homepage_excerpt' )` with two separate expectations:

```php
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
    Functions\expect( '__' )->andReturnFirstArg();
    Functions\expect( 'delete_post_meta' )
        ->once()->with( 1, '_eql_homepage_excerpt' );
    Functions\expect( 'delete_post_meta' )
        ->once()->with( 1, '_eql_blur_disabled' );
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_homepage_button_text', 'Read More' );
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_homepage_button_url', 'https://example.com' );

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
    $this->addToAssertionCount( 1 );
}
```

**Add two new tests** at the end of the `// Save meta — field storage` section:

```php
public function test_save_meta_saves_blur_disabled_when_checkbox_checked(): void {
    $_POST['eql_homepage_nonce']       = 'valid-nonce';
    $_POST['eql_homepage_excerpt']     = '';
    $_POST['eql_homepage_button_text'] = '';
    $_POST['eql_homepage_button_url']  = '';
    $_POST['eql_blur_disabled']        = '1';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
    Functions\expect( 'current_user_can' )->once()->andReturn( true );
    Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
    Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
    Functions\expect( 'delete_post_meta' )->times( 3 );
    Functions\expect( 'update_post_meta' )
        ->once()->with( 1, '_eql_blur_disabled', true );

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'],
           $_POST['eql_blur_disabled'] );
    $this->addToAssertionCount( 1 );
}

public function test_save_meta_deletes_blur_disabled_when_checkbox_unchecked(): void {
    // Set the other three fields so they get updated (not deleted), leaving
    // _eql_blur_disabled as the only delete_post_meta call.
    $_POST['eql_homepage_nonce']       = 'valid-nonce';
    $_POST['eql_homepage_excerpt']     = '<p>Content</p>';
    $_POST['eql_homepage_button_text'] = 'Click';
    $_POST['eql_homepage_button_url']  = 'https://example.com';

    Functions\expect( 'sanitize_text_field' )->andReturnFirstArg();
    Functions\expect( 'wp_unslash' )->andReturnFirstArg();
    Functions\expect( 'wp_verify_nonce' )->once()->andReturn( 1 );
    Functions\expect( 'current_user_can' )->once()->andReturn( true );
    Functions\expect( 'wp_kses_post' )->andReturnFirstArg();
    Functions\expect( 'esc_url_raw' )->andReturnFirstArg();
    Functions\expect( 'delete_post_meta' )
        ->once()->with( 1, '_eql_blur_disabled' );
    Functions\expect( 'update_post_meta' )->times( 3 );

    $this->homepage_meta->save_meta( 1 );

    unset( $_POST['eql_homepage_nonce'], $_POST['eql_homepage_excerpt'],
           $_POST['eql_homepage_button_text'], $_POST['eql_homepage_button_url'] );
    $this->addToAssertionCount( 1 );
}
```

- [ ] **Step 2: Run tests to confirm they fail**

```bash
./vendor/bin/phpunit tests/HomepageMetaTest.php
```

Expected: multiple failures referencing `times(3)` mismatches and undefined `_eql_blur_disabled`.

- [ ] **Step 3: Add `_eql_blur_disabled` to `register_meta()`**

In `modules/homepage-meta/class-homepage-meta.php`, add a fourth `register_post_meta` call inside `register_meta()`, after the existing three:

```php
register_post_meta(
    'post',
    '_eql_blur_disabled',
    array_merge( $common, [
        'type'              => 'boolean',
        'sanitize_callback' => fn( $v ) => (bool) $v,
        'default'           => false,
    ] )
);
```

Note: `$common` sets `type` to `'string'` — the array_merge override sets it to `'boolean'` for this field.

- [ ] **Step 4: Add checkbox to `render_meta_box_html()`**

In `render_meta_box_html()`, add this after the button URL `<p>` block, before the closing `?>`:

```php
<?php $blur_disabled = get_post_meta( $post->ID, '_eql_blur_disabled', true ); ?>
<p style="margin-top:1em;">
    <label>
        <input
            type="checkbox"
            name="eql_blur_disabled"
            value="1"
            <?php checked( $blur_disabled, true ); ?>
        >
        <?php esc_html_e( 'Disable blurred background fill', 'enhanced-query-loop' ); ?>
    </label>
    <span class="description" style="display:block;margin-top:.25em;">
        <?php esc_html_e( 'Enable for images with transparency.', 'enhanced-query-loop' ); ?>
    </span>
</p>
```

- [ ] **Step 5: Add `_eql_blur_disabled` handling to `save_meta()`**

In `save_meta()`, add this block after the `$button_url` delete/update logic:

```php
$blur_disabled = isset( $_POST['eql_blur_disabled'] );

if ( $blur_disabled ) {
    update_post_meta( $post_id, '_eql_blur_disabled', true );
} else {
    delete_post_meta( $post_id, '_eql_blur_disabled' );
}
```

- [ ] **Step 6: Run tests to confirm they pass**

```bash
./vendor/bin/phpunit tests/HomepageMetaTest.php
```

Expected: all tests pass.

- [ ] **Step 7: Commit**

```bash
git add modules/homepage-meta/class-homepage-meta.php tests/HomepageMetaTest.php
git commit -m "feat: add _eql_blur_disabled meta field to homepage meta"
```

---

## Task 3: Create eql/featured-image block files

**Files:**
- Create: `src/featured-image/block.json`
- Create: `src/featured-image/index.js`
- Create: `src/featured-image/edit.js`
- Create: `src/featured-image/style-index.css`

- [ ] **Step 1: Create `src/featured-image/block.json`**

```json
{
    "$schema": "https://schemas.wp.org/trunk/block.json",
    "apiVersion": 3,
    "name": "eql/featured-image",
    "version": "1.0.0",
    "title": "EQL Featured Image",
    "category": "theme",
    "description": "Displays the post featured image at 3:2 with an optional blurred background fill.",
    "attributes": {
        "className": {
            "type": "string"
        }
    },
    "usesContext": [ "postId", "postType" ],
    "supports": {
        "html": false,
        "spacing": {
            "margin": true
        }
    },
    "textdomain": "enhanced-query-loop",
    "editorScript": "file:./index.js",
    "style": "file:./style-index.css"
}
```

- [ ] **Step 2: Create `src/featured-image/edit.js`**

```js
import { useBlockProps } from '@wordpress/block-editor';
import { useEntityProp } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

export default function Edit( { context } ) {
	const { postId, postType = 'post' } = context;

	const [ featuredMediaId ] = useEntityProp( 'postType', postType, 'featured_media', postId );

	const featuredMediaUrl = useSelect(
		( select ) => {
			if ( ! featuredMediaId ) return null;
			const media = select( 'core' ).getMedia( featuredMediaId );
			return media?.source_url;
		},
		[ featuredMediaId ]
	);

	const blockProps = useBlockProps( { className: 'eql-featured-image' } );

	if ( ! featuredMediaUrl ) {
		return (
			<figure { ...blockProps }>
				<p>{ __( 'No featured image set.', 'enhanced-query-loop' ) }</p>
			</figure>
		);
	}

	return (
		<figure { ...blockProps }>
			<img
				className="eql-featured-image__fg"
				src={ featuredMediaUrl }
				alt=""
			/>
		</figure>
	);
}
```

- [ ] **Step 3: Create `src/featured-image/index.js`**

```js
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, { edit: Edit } );
```

- [ ] **Step 4: Create `src/featured-image/style-index.css`**

```css
.eql-featured-image {
	position: relative;
	aspect-ratio: 3 / 2;
	overflow: hidden;
	margin: 0;
	padding: 0;
}

.eql-featured-image__bg {
	position: absolute;
	inset: -5%;
	width: 110%;
	height: 110%;
	object-fit: cover;
	filter: blur( 20px );
}

.eql-featured-image__fg {
	position: relative;
	z-index: 1;
	object-fit: contain;
	width: 100%;
	height: 100%;
	display: block;
}
```

- [ ] **Step 5: Commit**

```bash
git add src/featured-image/
git commit -m "feat: add eql/featured-image block source files"
```

---

## Task 4: Create EQL_Featured_Image PHP module

**Files:**
- Create: `modules/featured-image/class-featured-image.php`

No unit tests: the render callback output and block registration are verified manually in the editor per project testing philosophy.

- [ ] **Step 1: Create `modules/featured-image/class-featured-image.php`**

```php
<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EQL_Featured_Image {

	public function __construct() {
		add_action( 'init', [ $this, 'register_block' ] );
	}

	public function register_block(): void {
		register_block_type(
			EQL_PLUGIN_DIR . 'build/featured-image',
			[
				'render_callback' => [ $this, 'render' ],
			]
		);
	}

	public function render( array $attributes, string $content, \WP_Block $block ): string {
		$post_id = $block->context['postId'] ?? get_the_ID();

		if ( ! $post_id ) {
			return '';
		}

		$thumbnail_id = get_post_thumbnail_id( $post_id );
		if ( ! $thumbnail_id ) {
			return '';
		}

		$blur_disabled = (bool) get_post_meta( $post_id, '_eql_blur_disabled', true );

		$class = 'eql-featured-image';
		if ( ! $blur_disabled ) {
			$class .= ' eql-featured-image--blur';
		}
		if ( ! empty( $attributes['className'] ) ) {
			$class .= ' ' . $attributes['className'];
		}

		$fg_img = wp_get_attachment_image(
			$thumbnail_id,
			'eql-card',
			false,
			[
				'class' => 'eql-featured-image__fg',
				'alt'   => get_the_title( $post_id ),
			]
		);

		$bg_img = '';
		if ( ! $blur_disabled ) {
			$bg_img = wp_get_attachment_image(
				$thumbnail_id,
				'eql-card',
				false,
				[
					'class'       => 'eql-featured-image__bg',
					'alt'         => '',
					'aria-hidden' => 'true',
				]
			);
		}

		return sprintf(
			'<figure class="%s">%s%s</figure>',
			esc_attr( $class ),
			$bg_img,
			$fg_img
		);
	}
}
```

- [ ] **Step 2: Commit**

```bash
git add modules/featured-image/class-featured-image.php
git commit -m "feat: add EQL_Featured_Image PHP module with render callback"
```

---

## Task 5: Wire up the module and build pipeline

**Files:**
- Modify: `enhanced-query-loop.php`
- Modify: `package.json`

- [ ] **Step 1: Register module in `enhanced-query-loop.php`**

Add the require and instantiation alongside the existing modules:

```php
require_once EQL_PLUGIN_DIR . 'modules/featured-image/class-featured-image.php';
```

And inside the `plugins_loaded` closure:

```php
new EQL_Featured_Image();
```

- [ ] **Step 2: Update `package.json` build scripts**

Replace the `scripts` block with:

```json
"scripts": {
    "build:query": "wp-scripts build src/query-variation/index.js --output-path=build/query-variation",
    "build:meta": "wp-scripts build src/homepage-meta-display/index.js --output-path=build/homepage-meta-display",
    "build:featured": "wp-scripts build src/featured-image/index.js --output-path=build/featured-image",
    "postbuild": "cp src/query-variation/block.json build/query-variation/block.json && cp src/homepage-meta-display/block.json build/homepage-meta-display/block.json && cp src/featured-image/block.json build/featured-image/block.json",
    "build": "npm run build:query && npm run build:meta && npm run build:featured && npm run postbuild",
    "start": "wp-scripts start src/query-variation/index.js src/homepage-meta-display/index.js src/featured-image/index.js --output-path=build",
    "test:js": "wp-scripts test-unit-js"
},
```

- [ ] **Step 3: Commit**

```bash
git add enhanced-query-loop.php package.json
git commit -m "feat: register EQL_Featured_Image module and add build script"
```

---

## Task 6: Build assets and verify

- [ ] **Step 1: Run the build**

```bash
npm run build
```

Expected: exits 0, produces `build/featured-image/index.js`, `build/featured-image/style-index.css`, `build/featured-image/block.json`.

- [ ] **Step 2: Verify build output exists**

```bash
ls build/featured-image/
```

Expected output includes: `index.js`, `index.asset.php`, `style-index.css`, `block.json`.

- [ ] **Step 3: Run full PHP test suite**

```bash
./vendor/bin/phpunit
```

Expected: all tests pass.

- [ ] **Step 4: Manually verify in the editor**

1. Open a post in WP Admin that has a featured image set
2. Confirm the "EQL Featured Image" block appears in the block inserter
3. Add it to a Query Loop template — confirm it shows the post's featured image
4. Open the "Homepage Display" meta box — confirm the "Disable blurred background fill" checkbox is present
5. Check the checkbox and save — confirm the frontend renders without the blurred background
6. Uncheck and save — confirm the blurred background returns

- [ ] **Step 5: Commit build artifacts**

```bash
git add build/featured-image/
git commit -m "build: compile eql/featured-image block assets"
```
