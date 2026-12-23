# postprocess_dev_pub_ids.py
# Python 3.9+. Runs the post-crawl resolution passes over a .sql file produced
# by parse_steam_wayback_urls_to_sql.py (or its _subs_ sibling):
#
#   1. Developer / publisher name tokens become real developers.id and
#      publishers.id values, and the two lookup tables are written into the
#      file header.
#   2. Trailer-link tokens become game_trailers rows, appended at the end of
#      the file so every trailers row they reference already exists. A link
#      whose trailer was never crawled is dropped rather than left to fail on
#      the foreign key; the sidebar link itself is still in media_links.
#
# The grabber runs this automatically at the end of a crawl. Run it by hand
# when the crawl was started with --no-postprocess, when several crawl outputs
# have been concatenated and need one shared id space (and so that a game in
# one file can link to a trailer in another), or to re-check an existing dump -
# a file with no tokens left is reported and not touched.
#
# Usage:
#   python postprocess_dev_pub_ids.py storefront_2009.sql [more.sql ...]
#   python postprocess_dev_pub_ids.py --dry-run storefront_2009.sql
#
# Encoding: latin-1, to match the grabber's own I/O.

import argparse
import importlib.util
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
GRABBER = os.path.join(HERE, 'parse_steam_wayback_urls_to_sql.py')


def _say(line: str) -> None:
    """Print a line that may hold a non-ASCII studio name.

    The Windows console is cp1252, so writing a name like "Nordic Games
    Publishing AB" is fine but "Péndulo Studios" raises UnicodeEncodeError and
    takes the whole run down. Replace what the console cannot show.
    """
    enc = sys.stdout.encoding or 'utf-8'
    sys.stdout.write(line.encode(enc, 'replace').decode(enc, 'replace') + "\n")


def _load_grabber():
    """Import the grabber module for its token format and SQL helpers.

    Importing rather than re-implementing keeps the token regex, the id
    ordering and the escaping identical to what wrote the file.
    """
    spec = importlib.util.spec_from_file_location('storefront_grabber', GRABBER)
    if spec is None or spec.loader is None:
        raise SystemExit(f"Cannot load {GRABBER}")
    mod = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(mod)
    return mod


def main() -> int:
    ap = argparse.ArgumentParser(
        description="Resolve developer/publisher name tokens in a grabber .sql file into row ids.")
    ap.add_argument("sql_files", nargs='+', help="Generated .sql file(s) to rewrite in place")
    ap.add_argument("--dry-run", action="store_true",
                    help="Report the names found without rewriting the file")
    args = ap.parse_args()

    grabber = _load_grabber()
    rc = 0

    for path in args.sql_files:
        if not os.path.isfile(path):
            sys.stderr.write(f"[SKIP] not a file: {path}\n")
            rc = 1
            continue

        if args.dry_run:
            with open(path, 'r', encoding='latin-1', errors='ignore') as f:
                text = f.read()
            names = {'DEV': set(), 'PUB': set()}
            for m in grabber.NAME_TOKEN_RE.finditer(text):
                try:
                    name = grabber.norm_ws(bytes.fromhex(m.group(2)).decode('utf-8', 'replace'))
                except ValueError:
                    continue
                if name:
                    names[m.group(1)].add(name)

            pairs = grabber.TRAILER_TOKEN_RE.findall(text)
            known = {m.group(1) for m in grabber.TRAILER_ROW_RE.finditer(text)}
            resolvable = sorted({(a, t) for a, t in pairs if t in known})
            unresolvable = sorted({t for _a, t in pairs if t not in known})

            _say(f"{path}: {len(names['DEV'])} developers, {len(names['PUB'])} publishers, "
                 f"{len(resolvable)} trailer links ({len(unresolvable)} unresolvable) "
                 f"(dry run, file unchanged)")
            for kind, label in (('DEV', 'developer'), ('PUB', 'publisher')):
                for i, name in enumerate(sorted(names[kind], key=lambda s: s.lower()), start=1):
                    _say(f"  {label} {i}: {name}")
            for app_id, trailer_app_id in resolvable:
                _say(f"  trailer link: game {app_id} -> trailer {trailer_app_id}")
            for trailer_app_id in unresolvable:
                _say(f"  trailer {trailer_app_id} linked but never crawled, link will be dropped")
            continue

        stats = grabber.postprocess_sql(path)
        if not any(stats.values()):
            _say(f"{path}: no tokens found, left unchanged")
        else:
            _say(f"{path}: wrote {stats['developers']} developers, "
                 f"{stats['publishers']} publishers, "
                 f"{stats['trailer_links']} trailer links "
                 f"({stats['trailer_links_dropped']} dropped: either end not in this file; "
                 f"{stats['trailers_unlinked']} trailers no page links to)")
            _say(f"{path}: normalised {stats['languages_rewritten']} language rows and "
                 f"{stats['genres_rewritten']} genre rows onto "
                 f"{stats['language_names']} canonical languages "
                 f"({stats['languages_dropped']} footnote rows dropped, "
                 f"{stats['unmapped']} names with no mapping)")
            _say(f"{path}: dropped {stats['orphan_rows_dropped']} rows whose app "
                 f"has no games row in this file")

    return rc


if __name__ == "__main__":
    raise SystemExit(main())
