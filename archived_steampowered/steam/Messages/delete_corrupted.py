#!/usr/bin/env python3
# -*- coding: ascii -*-

"""
Delete files listed in corrupte.txt, one per line.
Each line must be an absolute or relative path to the file.
"""

import os
import sys

def main():
    listfile = "corrupte.txt"
    if not os.path.exists(listfile):
        print("No corrupte.txt found. Nothing to burn.")
        sys.exit(1)

    deleted = 0
    failed = 0
    with open(listfile, "r", encoding="latin-1", errors="replace") as f:
        for line in f:
            path = line.strip()
            if not path:
                continue
            try:
                os.remove(path)
                print(f"Deleted: {path}")
                deleted += 1
            except Exception as e:
                print(f"Failed to delete {path}: {e}")
                failed += 1

    print(f"\nSummary: {deleted} deleted, {failed} failed.")

if __name__ == "__main__":
    main()
