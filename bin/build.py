#!/usr/bin/env python3
"""Build a release of Banners and Popups.

Writes to dist/:
  banners-and-popups.zip  the plugin, inside a banners-and-popups/ folder
  update.json            what installed copies read to find the update
  release-notes.md       this version's CHANGELOG.md section

Usage:
  python3 bin/build.py                       # local build
  python3 bin/build.py --tag v1.0.4 --repo owner/name   # CI: also checks they match the plugin header
"""

import argparse
import html
import json
import re
import sys
import zipfile
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SLUG = "banners-and-popups"
MAIN_FILE = ROOT / f"{SLUG}.php"
DIST = ROOT / "dist"

# Only these go into the zip.
INCLUDE = ["banners-and-popups.php", "README.md", "CHANGELOG.md", "includes", "admin", "assets"]
SKIP_NAMES = {".DS_Store", "Thumbs.db"}


def fail(message):
    sys.exit(f"build: {message}")


def read_header():
    text = MAIN_FILE.read_text(encoding="utf-8")[:8192]
    header = {}
    for field in ["Version", "Requires at least", "Requires PHP", "Tested up to", "Update URI"]:
        match = re.search(rf"^[ \t/*#@]*{re.escape(field)}:(.*)$", text, re.MULTILINE | re.IGNORECASE)
        header[field] = match.group(1).strip() if match else ""
    return header


def changelog_sections():
    """CHANGELOG.md as [(version, markdown body)], newest first."""
    path = ROOT / "CHANGELOG.md"
    if not path.exists():
        fail("CHANGELOG.md is missing")
    sections = []
    for block in re.split(r"^## ", path.read_text(encoding="utf-8"), flags=re.MULTILINE)[1:]:
        heading, _, body = block.partition("\n")
        version = heading.split()[0] if heading.split() else ""
        sections.append((version, body.strip()))
    return sections


def markdown_to_html(markdown):
    """Just enough Markdown for a changelog: bullets, paragraphs, **bold** and `code`."""
    def inline(text):
        text = html.escape(text, quote=False)
        text = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", text)
        return re.sub(r"`(.+?)`", r"<code>\1</code>", text)

    out, in_list = [], False
    for line in markdown.splitlines():
        line = line.rstrip()
        if line.startswith(("- ", "* ")):
            if not in_list:
                out.append("<ul>")
                in_list = True
            out.append(f"<li>{inline(line[2:])}</li>")
            continue
        if in_list:
            out.append("</ul>")
            in_list = False
        if line:
            out.append(f"<p>{inline(line)}</p>")
    if in_list:
        out.append("</ul>")
    return "\n".join(out)


def build_zip(path):
    with zipfile.ZipFile(path, "w", zipfile.ZIP_DEFLATED) as archive:
        for name in INCLUDE:
            source = ROOT / name
            if not source.exists():
                fail(f"{name} is missing")
            files = [source] if source.is_file() else sorted(p for p in source.rglob("*") if p.is_file())
            for file in files:
                if file.name in SKIP_NAMES:
                    continue
                archive.write(file, f"{SLUG}/{file.relative_to(ROOT).as_posix()}")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--tag", help="Git tag being released; must be v + the plugin version")
    parser.add_argument("--repo", help="GitHub owner/name; must match the plugin's Update URI")
    args = parser.parse_args()

    header = read_header()
    version = header["Version"]
    if not re.fullmatch(r"\d+\.\d+\.\d+", version):
        fail(f"plugin Version '{version}' isn't x.y.z")

    match = re.fullmatch(r"https://github\.com/([\w.-]+/[\w.-]+?)/?", header["Update URI"])
    if not match:
        fail("plugin header needs 'Update URI: https://github.com/owner/repo'")
    repo = match.group(1)

    if args.tag and args.tag != f"v{version}":
        fail(f"tag {args.tag} doesn't match the plugin Version {version} (expected v{version})")
    if args.repo and args.repo.lower() != repo.lower():
        fail(f"Update URI points at {repo}, but this is {args.repo}. Update the header so installed sites look here.")

    sections = changelog_sections()
    current = next((body for v, body in sections if v == version), None)
    if not current:
        fail(f"CHANGELOG.md has no '## {version}' section")

    DIST.mkdir(exist_ok=True)
    build_zip(DIST / f"{SLUG}.zip")

    changelog_html = "\n".join(
        f"<h4>{html.escape(v)}</h4>\n{markdown_to_html(body)}" for v, body in sections[:10]
    )
    manifest = {
        "name": "Banners and Popups",
        "slug": SLUG,
        "version": version,
        "download_url": f"https://github.com/{repo}/releases/download/v{version}/{SLUG}.zip",
        "requires": header["Requires at least"],
        "requires_php": header["Requires PHP"],
        "tested": header["Tested up to"],
        "released": datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M:%S GMT"),
        "changelog": changelog_html,
    }
    (DIST / "update.json").write_text(json.dumps(manifest, indent=2) + "\n", encoding="utf-8")
    (DIST / "release-notes.md").write_text(current + "\n", encoding="utf-8")

    print(f"Built {SLUG} {version} for {repo} in {DIST.relative_to(ROOT)}/")


if __name__ == "__main__":
    main()
