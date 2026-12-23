#!/usr/bin/env python3
"""
Strip redundant leading folder names from url() paths in CSS files.

For each *.css file found under the script’s directory:
    • If a url() value is **relative** (doesn’t start with /, a scheme, data:, etc.)
    • …and its first path segment matches the name of the folder that the CSS file sits in
      (e.g. url(64bit/img/foo.png) inside  …/64bit/styles.css)
    • then that first segment is removed → url(img/foo.png)

Files are modified in place; unchanged files are left as-is.
"""

import os
import re
from pathlib import Path

# Regex matches url(  optional quote  PATH  same optional quote  )
URL_RE = re.compile(
    r'url\(\s*([\'"]?)([^\'")]+)\1\s*\)',  # capture optional quotes & the path
    flags=re.IGNORECASE,
)

# Detect an absolute URL or data URI quickly
ABSOLUTE_RE = re.compile(r'^(?:[a-z][a-z0-9+\-.]*://|/|data:)', re.I)


def fix_css_file(css_path: Path) -> bool:
    """Rewrite one CSS file. Return True if the file was changed."""
    folder_name = css_path.parent.name

    def _rewrite(match):
        quote, path = match.groups()

        # Skip absolute/data URLs
        if ABSOLUTE_RE.match(path):
            return match.group(0)

        parts = path.split('/')
        if len(parts) > 1 and parts[0] == folder_name:
            # Drop the redundant first segment
            new_path = '/'.join(parts[1:])
            return f"url({quote}{new_path}{quote})"
        return match.group(0)

    original = css_path.read_text(encoding='utf-8', errors='ignore')
    rewritten = URL_RE.sub(_rewrite, original)

    if rewritten != original:
        css_path.write_text(rewritten, encoding='utf-8')
        return True
    return False


def main():
    root = Path(__file__).resolve().parent
    changed = 0

    for css_file in root.rglob('*.css'):
        if fix_css_file(css_file):
            changed += 1

    print(f"Updated {changed} CSS file(s).")


if __name__ == "__main__":
    main()
