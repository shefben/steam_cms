#!/usr/bin/env python3
# -*- coding: ascii -*-

"""
Scan recursively for corrupted JPG, PNG, and GIF images.
Writes one full path per line to 'corrupte.txt' using latin-1 encoding.
Python 3.9-compatible. No external deps required, but uses Pillow if available.
"""

import os
import sys

# Try to use Pillow if present for robust verification
try:
    from PIL import Image  # type: ignore
    _HAVE_PIL = True
except Exception:
    _HAVE_PIL = False


def is_corrupt_pillow(path: str) -> bool:
    # Two-pass check: verify() then load() in a fresh handle
    try:
        with Image.open(path) as im:
            im.verify()
        with Image.open(path) as im2:
            im2.load()
        return False
    except Exception:
        return True


def is_corrupt_basic(path: str, ext: str) -> bool:
    # Very lightweight header/trailer checks when Pillow isn't available.
    try:
        size = os.path.getsize(path)
        if size < 10:
            return True
        with open(path, 'rb') as f:
            head = f.read(16)
            if ext == '.jpg' or ext == '.jpeg':
                if not (len(head) >= 2 and head[0] == 0xFF and head[1] == 0xD8):
                    return True
                # Check for EOI marker at end
                f.seek(-2, os.SEEK_END)
                tail = f.read(2)
                return not (len(tail) == 2 and tail[0] == 0xFF and tail[1] == 0xD9)

            elif ext == '.png':
                sig = b'\x89PNG\r\n\x1a\n'
                if head[:8] != sig:
                    return True
                # Look for IEND chunk anywhere near the end
                # Not perfect, but cheap: scan last 64KB for b'IEND'
                scan = 65536
                f.seek(-min(scan, size), os.SEEK_END)
                blob = f.read(min(scan, size))
                return b'IEND' not in blob

            elif ext == '.gif':
                if not (head.startswith(b'GIF87a') or head.startswith(b'GIF89a')):
                    return True
                # Trailer byte 0x3B at end
                f.seek(-1, os.SEEK_END)
                tail = f.read(1)
                return not (len(tail) == 1 and tail[0] == 0x3B)

            else:
                # Shouldn't get here
                return True
    except Exception:
        return True


def should_check(path: str) -> bool:
    ext = os.path.splitext(path)[1].lower()
    return ext in ('.jpg', '.jpeg', '.png', '.gif')


def check_path(root_dir: str) -> int:
    out_path = os.path.join(os.getcwd(), 'corrupte.txt')
    # Open once, write as bytes encoded with latin-1 to avoid console drama
    count = 0
    with open(out_path, 'wb') as out:
        for dirpath, dirnames, filenames in os.walk(root_dir):
            # Skip system-ish dirs that love wasting your time
            dirnames[:] = [d for d in dirnames if d not in ('.git', '__pycache__')]
            for name in filenames:
                full = os.path.join(dirpath, name)
                if not should_check(full):
                    continue
                ext = os.path.splitext(full)[1].lower()
                corrupt = False
                if _HAVE_PIL:
                    corrupt = is_corrupt_pillow(full)
                else:
                    corrupt = is_corrupt_basic(full, ext)
                if corrupt:
                    # Write full path, one per line
                    line = (os.path.abspath(full) + '\n').encode('latin-1', 'replace')
                    out.write(line)
                    count += 1
    return count


def main():
    root = sys.argv[1] if len(sys.argv) > 1 else os.getcwd()
    if not os.path.isdir(root):
        print("Given path is not a directory. Nicely done.", file=sys.stderr)
        sys.exit(2)
    found = check_path(root)
    print(f"Scan complete. Corrupted files logged: {found}. Output: corrupte.txt")


if __name__ == '__main__':
    main()
