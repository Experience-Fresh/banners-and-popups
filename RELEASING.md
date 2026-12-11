# Releasing updates

Sites running Banners and Popups get updates from this repository's GitHub releases. A new release shows the usual **Update now** link on each site's Plugins page, and automatic updates work too.

## How it works

1. The plugin header's `Update URI` names this repository. WordPress then never asks WordPress.org about this plugin; it asks the plugin instead (`includes/updater.php`).
2. About twice a day, each site downloads `update.json` from the latest release:
   `https://github.com/<owner>/<repo>/releases/latest/download/update.json`.
   The plugin caches it for 6 hours. **Dashboard → Updates → Check again** skips the cache.
3. If that version is newer than the installed one, WordPress offers the update. The update installs the release's `banners-and-popups.zip`.

The repository must be **public**, because sites download the release files without logging in to GitHub.

## Publishing a release

1. Bump `Version:` in `banners-and-popups.php` (e.g. `1.0.5`).
2. Add a `## 1.0.5` section at the top of `CHANGELOG.md`. Sites show it under **View version 1.0.5 details**.
3. Commit, then tag and push:

   ```sh
   git commit -am "Release 1.0.5"
   git tag v1.0.5
   git push && git push --tags
   ```

The **Release** workflow (`.github/workflows/release.yml`) checks the PHP syntax and builds `banners-and-popups.zip` and `update.json` (`bin/build.py`). It then publishes the release. The build stops without releasing if any of these are true:

- the tag isn't `v` plus the plugin version;
- `CHANGELOG.md` has no section for the version;
- the `Update URI` doesn't point at this repository.

To build locally without releasing, run `python3 bin/build.py`. The files go to `dist/`.

## First install on a site

Sites need a copy installed once by hand: **Plugins → Add New → Upload Plugin**, using `banners-and-popups.zip` from a release. Every update after that is one click.

Use the `banners-and-popups.zip` attached to the release, not GitHub's green **Code → Download ZIP** button or the release's "Source code" links. Those contain the whole repository (build files included) in a folder named `banners-and-popups-main` or `banners-and-popups-1.0.x`.

## Testing on a local site

Symlink the repository into a test site's plugins folder, so edits show up on refresh:

```sh
ln -s ~/"Local Sites/banners-and-popups" ~/"Local Sites/<site>/app/public/wp-content/plugins/banners-and-popups"
```

Because the folder contains `.git`, the plugin doesn't check for updates there. The Plugins screen shows **Updates off: development copy (Git checkout)**. An update would delete the plugin folder, which through the symlink is the repository. To test the update flow itself, use a site with a normal install from a release zip.

## Moving the repository

If the repository moves to a different owner or name, update `Update URI` and release a new version from the *old* location first. Installed sites only learn the new address from an update.
