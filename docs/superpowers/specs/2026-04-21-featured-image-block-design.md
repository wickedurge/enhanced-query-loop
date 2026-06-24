# Featured Image Block — Design Spec
_2026-04-21_

## Image Sizes

Register `eql-card` at **768×512** (3:2, no hard crop) via `add_image_size()` in `enhanced-query-loop.php`. No other custom sizes needed. WordPress's built-in `medium` and `large` cover remaining contexts.

## Block: `eql/featured-image`

Server-side rendered. Follows the existing module pattern: `src/featured-image/` (JS) + `modules/featured-image/class-featured-image.php` (PHP).

### Markup

```html
<figure class="eql-featured-image eql-featured-image--blur"> <!-- --blur class omitted when disabled -->
  <img class="eql-featured-image__bg" src="..." alt="" aria-hidden="true" /> <!-- decorative blur fill, omitted when blur disabled -->
  <img class="eql-featured-image__fg" src="..." srcset="..." sizes="..." alt="[post title]" />
</figure>
```

### CSS

- Container: `aspect-ratio: 3/2; overflow: hidden; position: relative`
- Background: `position: absolute; inset: -5%; width: 110%; height: 110%; object-fit: cover; filter: blur(20px)` — scaled 110% to prevent blurry edge bleed
- Foreground: `position: relative; z-index: 1; object-fit: contain; width: 100%; height: 100%`

### Blur toggle

- Per-post meta field: `_eql_blur_disabled` (boolean)
- Added to existing `EQL_Homepage_Meta` class — new checkbox in the meta box
- Render callback checks the field; when true, omits the background `<img>` and the `eql-featured-image--blur` class

### No JS required — entirely CSS + PHP.
