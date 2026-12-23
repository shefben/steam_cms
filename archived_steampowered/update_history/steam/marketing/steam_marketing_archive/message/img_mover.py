#!/usr/bin/env python3
# -*- coding: ascii -*-

# Python 3.9-compatible.
import os
import shutil
import filecmp
from pathlib import Path
from datetime import datetime

# Common web image extensions; tweak if needed.
IMAGE_EXTS = {
    ".png", ".jpg", ".jpeg", ".gif", ".bmp", ".webp",
    ".svg", ".ico", ".tif", ".tiff"
}

def is_image_file(name: str) -> bool:
    return os.path.splitext(name)[1].lower() in IMAGE_EXTS

def move_images_from_dir(cur: Path, filenames, dest_img: Path, log, counters) -> None:
    """Move image files from 'cur' to 'dest_img' with conflict handling."""
    for fname in filenames:
        if fname.lower() == "background.gif":
            counters["skipped_bg"] += 1
            continue
        if not is_image_file(fname):
            continue

        src = cur / fname
        dst = dest_img / fname

        if dst.exists():
            try:
                if filecmp.cmp(str(src), str(dst), shallow=False):
                    counters["identical"] += 1
                    continue
                else:
                    counters["conflicts"] += 1
                    log.write(f"CONFLICT (different content): '{src}' -> '{dst}'\n")
                    continue
            except Exception as e:
                counters["conflicts"] += 1
                log.write(f"ERROR comparing '{src}' vs '{dst}': {e}\n")
                continue

        # No destination collision: move the file
        try:
            shutil.move(str(src), str(dest_img))
            counters["moved"] += 1
        except Exception as e:
            counters["conflicts"] += 1
            log.write(f"ERROR moving '{src}' -> '{dest_img}': {e}\n")

def main() -> None:
    root = Path(__file__).resolve().parent
    dest_img = root / "img"
    dest_img.mkdir(exist_ok=True)

    log_path = root / "image_conflicts.txt"

    counters = {
        "moved": 0,
        "identical": 0,
        "conflicts": 0,
        "skipped_bg": 0,
        "scanned_img_dirs": 0,
        "scanned_immediate_roots": 0,
    }

    with log_path.open("a", encoding="latin-1") as log:
        log.write(f"\n--- Run at {datetime.now().strftime('%m/%d/%Y %H:%M:%S')} ---\n")

        # Walk top-down so we can prune directories cleanly
        for dirpath, dirnames, filenames in os.walk(root, topdown=True):
            cur = Path(dirpath)

            # Skip the top-level img/ directory entirely
            try:
                if cur.samefile(dest_img):
                    dirnames[:] = []  # don't descend into it
                    continue
            except FileNotFoundError:
                pass

            # Determine depth relative to root
            try:
                rel_parts = cur.relative_to(root).parts
            except ValueError:
                # Shouldn't happen, but if it does, treat as not under root
                rel_parts = ()

            # Case A: folders literally named 'img' (not the top-level one)
            if cur.name.lower() == "img":
                counters["scanned_img_dirs"] += 1
                # Do not descend into nested dirs under this img/
                dirnames[:] = []
                move_images_from_dir(cur, filenames, dest_img, log, counters)
                continue

            # Case B: the root of each immediate subdirectory under root
            # Example: root/2224/  <-- process files directly in this folder
            if len(rel_parts) == 1 and cur != dest_img:
                counters["scanned_immediate_roots"] += 1
                # We only care about files directly in this folder's root,
                # not its children here. Keep walking deeper for other matches.
                move_images_from_dir(cur, filenames, dest_img, log, counters)
                # Do not modify dirnames here; we still want to discover nested img/ elsewhere.

    print(f"Scanned 'img' folders: {counters['scanned_img_dirs']}")
    print(f"Scanned immediate subfolder roots: {counters['scanned_immediate_roots']}")
    print(f"Moved: {counters['moved']}")
    print(f"Identical (left in place): {counters['identical']}")
    print(f"Skipped 'background.gif': {counters['skipped_bg']}")
    print(f"Conflicts/Errors logged: {counters['conflicts']}")

if __name__ == "__main__":
    main()
