#!/usr/bin/env python3
"""
dedupe_lines.py

Compare every line in a text file against every other line and
remove duplicates (exact string match).

Preserves original order of first occurrence.

Input:
  /mnt/data/gids.txt

Output:
  gids_deduped.txt
"""

from pathlib import Path

INPUT_FILE = Path("gids.txt")
OUTPUT_FILE = Path("gids_deduped.txt")


def main():
    if not INPUT_FILE.exists():
        raise FileNotFoundError(f"Input file not found: {INPUT_FILE}")

    with INPUT_FILE.open("r", encoding="utf-8", errors="replace") as f:
        lines = [line.rstrip("\n") for line in f]

    unique_lines = []
    for i, line in enumerate(lines):
        duplicate = False
        for prev in unique_lines:
            if line == prev:
                duplicate = True
                break
        if not duplicate:
            unique_lines.append(line)

    with OUTPUT_FILE.open("w", encoding="utf-8", newline="\n") as f:
        for line in unique_lines:
            f.write(line + "\n")

    print(f"Original lines : {len(lines)}")
    print(f"Unique lines   : {len(unique_lines)}")
    print(f"Output written : {OUTPUT_FILE.resolve()}")


if __name__ == "__main__":
    main()
