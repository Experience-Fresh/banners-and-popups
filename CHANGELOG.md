# Changelog

Newest first. Each release needs a section here before it's tagged; installed sites show it in **View version details**.

## 1.0.10

- Fixed a gap above sticky headers that are fixed without a set top position, such as Beaver Themer headers. The header stayed below where the banner had been after the banner scrolled away; it now sits flush at the top of the screen.

## 1.0.9

- Fixed and sticky headers no longer jump or leave a gap below a banner. The header is moved down while the banner is visible, then slides back up as it scrolls away. This works with headers that are always fixed, sticky, or switched to fixed by the theme as you scroll.
- New **Position** setting for banners (Rules tab): **Above the header** (default), **Pinned to the top of the screen**, or **Pinned to the bottom of the screen**.
- The banner ignores themes' spacing between page sections, which left a gap above it in block themes such as Ipsum.
- Development copies (a plugin folder containing `.git`, such as a Git checkout symlinked into a test site) no longer check for updates. An update deletes the plugin folder first, which would have wiped the working copy. The Plugins screen notes when updates are off for this reason.
- Themes can position their own headers with the `--bap-banner-height` and `--bap-banner-offset` CSS variables, and turn the automatic offset off with the `bap_offset_headers` filter.

## 1.0.8

- Banners can link somewhere: an optional **Link** below the editor, set in the same link dialog as the popup button, makes the whole banner clickable. Links inside the message still work.

## 1.0.7

- Updates keep the plugin's installed folder name. Before, a copy installed from GitHub's **Download ZIP** (folder `banners-and-popups-main`) was deactivated after updating.

## 1.0.6

- Added an **Add Popup** link to the admin menu, under **Popups**.

## 1.0.5

- Renamed to **Banners and Popups**. The plugin folder, main file, text domain and zip are now `banners-and-popups`.
- Updates come from the `Experience-Fresh/banners-and-popups` repository.

## 1.0.4

- One-click updates: new versions are published as GitHub releases, and sites show the usual **Update now** link on the Plugins page.
- Added the `Update URI` header, so a WordPress.org plugin with the same folder name can never be offered as an update.

## 1.0.3

- First release of the rebuilt plugin: banners and popups as their own posts, with no ACF needed.
- **Rules** tab with **Show on** and **Hide on** rules (page and subpages, page only, or URLs starting with a path), plus popup timing.
- **Style** tab: colors (with the theme's palette), font size, padding, margin, popup image and width, and custom CSS scoped to the banner or popup.
- Popup button below the editor, edited in the standard WordPress link dialog.
