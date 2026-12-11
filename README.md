# Banners and Popups

Site banners and modal popups for WordPress. Each one is shown on the pages you choose. No other plugins are required.

## Requirements

- WordPress 6.0 or later, PHP 7.4 or later.
- A modern browser. Popups use the native `<dialog>` element.

## Updates

New versions are published as releases on GitHub. Each site shows the usual **Update now** link on the Plugins page, and automatic updates work too. See [RELEASING.md](RELEASING.md) for publishing a release.

## Managing banners and popups

Everything is under **Banners and Popups** in the admin menu, with separate **Banners** and **Popups** lists. Each banner or popup is its own post:

- **Title:** a name for the admin only. Visitors never see it.
- **Message:** the main editor. This is the text visitors see.
- **Link** (banners only): below the editor, optional. **Add link** opens the standard WordPress link dialog, where you search for a page or post (or paste any URL) and tick **Open link in a new tab**. The whole banner then becomes clickable. Links inside the message still go to their own pages.
- **Button** (popups only): below the editor. **Add button** opens the standard WordPress link dialog, where you search for a page or post (or paste any URL), set the button text, and tick **Open link in a new tab**. **Edit button** changes it and **Remove** clears it. The button appears when it has both text and a link.
- **Status:** only **Published** entries appear on the site. Drafts are hidden, and **Schedule** publishes an entry at a set time.

Below the editor, the settings box has tabs:

| Tab | Settings |
|---|---|
| **Rules** | **Show on** and **Hide on** rules. See [Targeting](#targeting). Banners also have **Position** (see [Banner placement](#banner-placement)). Popups also have **Timing**: **Delay (ms)** before the popup opens, and **Hide after closing (minutes)**, how long a visitor won't see it again after closing it (0 shows it on every visit). |
| **Style** | See [Styling](#styling). |

The list screens show where each entry shows. A banner needs a message to appear. A popup needs a message, an image, or a button.

By default, only administrators can manage banners and popups. To allow another role, return a different capability from the `bap_capability` filter:

```php
add_filter( 'bap_capability', fn() => 'edit_pages' ); // Editors too.
```

## Targeting

Each entry's **Rules** tab has two lists of rules: **Show on** and **Hide on**. Add a rule with **Add rule**, choose its type, then pick a page or type a path:

| Rule | Matches |
|---|---|
| **This page and its subpages** | The chosen page, every page under it, and any other address that starts with its address (for example `/about/careers/` under **About**). Keeps working if the page's address or parent changes. |
| **This page only** | Just the chosen page. |
| **URLs starting with** | Any address starting with the path you type, for example `/blog/` for the blog and everything under it. Full URLs work too; only the path is used. `/` means the home page only. |

How the rules combine:

- **Show on** with no rules: every page.
- **Hide on** always wins. A page matching any Hide on rule never shows the entry, even if it matches a Show on rule.
- If a chosen page is deleted, its rule appears as "(deleted page)". If every Show on page is deleted, the entry shows nowhere until you fix it.

The plugin shows at most one banner and one popup on each page. When several entries match, the most specific one wins:

1. A **This page only** match.
2. Otherwise the rule with the longest address, whether that's a page's address or a typed path. So **About › Team** beats **About**.
3. Entries with no Show on rules (every page) are used only when nothing more specific matches.
4. On a tie, the most recently published entry wins.

An entry hidden on a page by its Hide on rules is skipped there, so the next best match shows instead.

## Popup dismissal

When a visitor closes a popup, a cookie (`bap_popup_dismissed_<slug>`) keeps it hidden for the popup's **Hide after closing** time. The slug comes from the popup's title when it's first published. Changing the slug in the **Slug** box (hidden by default, under **Screen Options**) shows the popup again to visitors who already closed it.

## Styling

Banners and popups use the **theme's font** automatically, including web fonts the theme or a font plugin loads, so they match the site. Headings inside a message use the theme's heading styles.

### Style tab

Each banner or popup has a **Style** tab. Empty fields use the defaults.

| Setting | Banner | Popup |
|---|---|---|
| **Image** | | Shown beside the message, in two columns (stacked on phones). Without an image, the popup is a simple box. |
| **Colors** | **Background** and **Text** columns for the banner. Default dark gray with white text. | **Background** and **Text** columns, with a **Popup** row (default dark gray with white text) and a **Button** row (default blue with white text; hover darkens it slightly). |
| **Font size** | The banner text. Default: the theme's size. | The message. Default `1.5rem`. |
| **Padding** (top, right, bottom, left) | Inside the banner. Default `8px 16px`. | Around the message and button. Default `40px`. |
| **Margin** (top, right, bottom, left) | Outside the banner. Negative values and `auto` allowed. | |
| **Width** | | Default `520px`, or `800px` with an image. Never wider than the screen. |
| **Custom CSS** | Scoped to this banner automatically. | Scoped to this popup automatically. |

Sizes accept `px`, `em`, `rem`, `%`, `vh` or `vw`; a plain number means `px`. The color pickers show the theme's color palette as swatches when the theme defines one; otherwise they're plain color pickers.

The Style settings are printed in a `<style>` block after the plugin's stylesheet, only on pages where that banner or popup shows.

Custom CSS is wrapped in `#bap-banner { … }` or `#bap-popup { … }` automatically, using native CSS nesting. Write properties directly, nest selectors for elements inside, and use `&` for the banner or popup itself:

```css
border-radius: 8px;

a { color: inherit; }

&:hover { opacity: 0.95; }

@media (max-width: 600px) {
  font-size: 14px;
}
```

This popup's CSS is printed as:

```css
#bap-popup {
  border-radius: 8px;
  a { color: inherit; }
  &:hover { opacity: 0.95; }
  @media (max-width: 600px) { font-size: 14px; }
}
```

`%root%` still works and means the same as `&`. Things to know:

- `@keyframes`, `@font-face` and `@import` can't go inside a selector, so they're ignored here. Put them in the theme's CSS instead.
- Don't write `#bap-popup` or `#bap-banner` yourself: inside the wrapper it would look for the element inside itself. Use `&`.
- CSS nesting works in every current browser (Chrome and Edge 120+, Safari 17.2+, Firefox 117+, all from 2023). Much older browsers may ignore some or all of the Custom CSS, but the other Style settings still apply.

Only users who can edit site CSS (administrators, by default) can change Custom CSS. Others see it read-only.

### Site-wide CSS variables

To change defaults for every banner and popup, set these in the theme's CSS (for example on `:root`). A Style tab setting overrides them for that entry.

| Variable | Controls | Default |
|---|---|---|
| `--bap-font-family` | Font for banner and popup text | The theme's font |
| `--bap-banner-link-color` | Link color inside banners | The banner's text color |
| `--bap-button-bg` | Popup button background | `#2563eb` |
| `--bap-button-bg-hover` | Popup button background on hover and keyboard focus | `#1d4ed8` |
| `--bap-button-color` | Popup button text | `#fff` |
| `--bap-close-color` | Popup close (×) icon | The text color; white over an image |
| `--bap-backdrop` | Overlay behind an open popup | `rgba(0, 0, 0, 0.8)` |

## Banner placement

Each banner's **Rules** tab has a **Position**:

| Position | Behavior |
|---|---|
| **Above the header** (default) | Sits above the header and scrolls away with the page. A fixed or sticky header is moved down while the banner is visible, then slides back up, so it doesn't jump or leave a gap. |
| **Pinned to the top of the screen** | Always visible. A fixed or sticky header stays just below it. |
| **Pinned to the bottom of the screen** | Always visible, and never touches the header. Use it if a theme's header still misbehaves with the other two. |

### Where it goes in the page

The banner is moved to just before the first `.site-header` element. If there isn't one, it goes before the first `header`, then `main`, then the first element in `<body>`. To place it somewhere else, return a CSS selector from the `bap_banner_insert_before` filter:

```php
add_filter( 'bap_banner_insert_before', fn() => '#masthead' );
```

The banner is inserted before the first element that matches. An invisible spacer (`.bap-banner-spacer`) keeps its room in the page, so padding a theme adds when its header turns fixed doesn't push the banner down.

### Fixed and sticky headers

For **Above the header** and **Pinned to the top**, the plugin's script finds fixed or sticky headers that come after the banner and sets their `top` to clear the visible part of the banner. It:

- works whether the header is fixed from the start, sticky, or switched to fixed by the theme's script as you scroll;
- keeps the admin bar offset, and corrects themes that measured the banner on load and kept that gap;
- skips anything inside an element with the class `bap-no-offset`, plus full-screen menus and overlays.

To handle it in the theme instead, turn this off and use the live values the script sets on `<html>`:

```php
add_filter( 'bap_offset_headers', '__return_false' );
```

| Variable | Value |
|---|---|
| `--bap-banner-height` | The banner's height |
| `--bap-banner-offset` | How much of the banner is on screen at the top: its height at the top of the page, 0 once scrolled away. Always the full height when pinned to the top, 0 when pinned to the bottom. |

```css
.site-header.is-fixed { top: var(--bap-banner-offset, 0px); }
```

Without JavaScript, the banner simply sits at the top of the page.

## CSS class reference

For Custom CSS or theme CSS:

| Class | Element |
|---|---|
| `.bap-banner` | Banner wrapper |
| `.bap-banner__message` | Banner message |
| `.bap-banner--top` / `--pinned` / `--bottom` | The banner's position |
| `.bap-banner-spacer` | Invisible spacer that keeps the banner's room in the page |
| `.bap-banner--linked` | Added to the banner when the whole banner is a link |
| `.bap-banner__link` | The link covering the whole banner |
| `.bap-popup` | Popup `<dialog>` |
| `.bap-popup--has-image` | Added to the popup when it has an image |
| `.bap-popup__content` | Message and button area |
| `.bap-popup__media` / `.bap-popup__image` | Image area and image |
| `.bap-popup__message` | Popup message |
| `.bap-popup__primary` | Popup button |
| `.bap-popup__close` | Close button |
| `body.has-banners-and-popups` | The page has a targeted banner or popup |
| `body.bap-popup-open` | A popup is open (page scrolling is locked) |
