#!/usr/bin/env python3
from __future__ import annotations

import re
from pathlib import Path

IN_GID_DATE = Path("MarketingMessage_gid_date.sql")
IN_MESSAGES = Path("MarketingMessages.sql")
OUT_MESSAGES = Path("MarketingMessages_with_datetime.sql")
LOG_FILE = Path("gid_datetime_merge.log")


INSERT_RE = re.compile(
    r"^\s*INSERT\s+INTO\s+(?P<table>`[^`]+`|\w+)\s*\((?P<cols>[^)]+)\)\s*VALUES\s*(?P<values>.+)$",
    re.IGNORECASE,
)

def strip_ticks(s: str) -> str:
    s = s.strip()
    if s.startswith("`") and s.endswith("`") and len(s) >= 2:
        return s[1:-1]
    return s

def split_sql_csv(s: str) -> list[str]:
    """
    Split a SQL CSV list by commas, but respect single-quoted strings.
    Handles SQL escaped quotes: '' inside strings.
    """
    out = []
    buf = []
    i = 0
    in_str = False
    while i < len(s):
        ch = s[i]
        if ch == "'":
            if in_str:
                # escaped quote?
                if i + 1 < len(s) and s[i + 1] == "'":
                    buf.append("''")
                    i += 2
                    continue
                in_str = False
                buf.append(ch)
                i += 1
                continue
            else:
                in_str = True
                buf.append(ch)
                i += 1
                continue

        if ch == "," and not in_str:
            out.append("".join(buf).strip())
            buf = []
            i += 1
            continue

        buf.append(ch)
        i += 1

    if buf:
        out.append("".join(buf).strip())
    return out

def split_values_tuples(values_part: str) -> tuple[list[str], str]:
    """
    Split " (..),(..),(..) ON DUPLICATE..." into:
      - list of tuple strings "(..)" including parentheses
      - trailing suffix (e.g., " ON DUPLICATE KEY UPDATE ...", or ";", etc.)
    Respects single quotes.
    """
    tuples = []
    i = 0
    in_str = False
    depth = 0
    start = None

    while i < len(values_part):
        ch = values_part[i]
        if ch == "'":
            if in_str:
                if i + 1 < len(values_part) and values_part[i + 1] == "'":
                    i += 2
                    continue
                in_str = False
                i += 1
                continue
            else:
                in_str = True
                i += 1
                continue

        if not in_str:
            if ch == "(":
                if depth == 0:
                    start = i
                depth += 1
            elif ch == ")":
                depth -= 1
                if depth == 0 and start is not None:
                    tuples.append(values_part[start:i+1])
                    start = None
                    # keep scanning, could be comma then another tuple
            elif depth == 0:
                # We are outside tuples; anything after tuples is suffix
                # If we've already collected at least one tuple and now see non-whitespace/non-comma, stop.
                if tuples and ch not in " \t\r\n,":
                    return tuples, values_part[i:]
        i += 1

    return tuples, ""

def parse_tuple_items(tuple_str: str) -> list[str]:
    assert tuple_str.startswith("(") and tuple_str.endswith(")")
    inner = tuple_str[1:-1].strip()
    if not inner:
        return []
    return split_sql_csv(inner)

def normalize_colname(c: str) -> str:
    return strip_ticks(c).strip().lower()

def load_gid_dt_map(sql_path: Path, log) -> dict[str, str]:
    """
    Build gid->datetime map by parsing INSERT statements and locating columns named gid/datetime.
    Works regardless of column order and backticks.
    """
    gid_map: dict[str, str] = {}
    total_inserts = 0
    mapped = 0

    with sql_path.open("r", encoding="utf-8", errors="replace") as f:
        for line_no, line in enumerate(f, 1):
            m = INSERT_RE.match(line)
            if not m:
                continue
            total_inserts += 1
            cols_raw = [c.strip() for c in m.group("cols").split(",")]
            cols = [normalize_colname(c) for c in cols_raw]

            # locate columns
            try:
                gid_i = cols.index("gid")
                dt_i = cols.index("datetime")
            except ValueError:
                continue

            tuples, _suffix = split_values_tuples(m.group("values"))
            for t in tuples:
                items = parse_tuple_items(t)
                if len(items) <= max(gid_i, dt_i):
                    log.write(f"[gid_date PARSE_SHORT] line {line_no}: tuple too short\n")
                    continue

                gid_val = items[gid_i].strip().strip("'")
                dt_val = items[dt_i].strip()
                # dt should be quoted string, store unquoted
                if dt_val.startswith("'") and dt_val.endswith("'") and len(dt_val) >= 2:
                    dt_val = dt_val[1:-1]

                if gid_val.isdigit() and dt_val:
                    gid_map[gid_val] = dt_val
                    mapped += 1

    log.write(f"[gid_date] inserts_seen={total_inserts} gid_mapped={len(gid_map)} tuples_mapped={mapped}\n")
    return gid_map

def upgrade_messages(sql_in: Path, sql_out: Path, gid_map: dict[str, str], log) -> None:
    total_candidate = 0
    upgraded = 0
    missing_gid = 0
    already_has_dt = 0
    parse_fail = 0

    with sql_in.open("r", encoding="utf-8", errors="replace") as fin, \
         sql_out.open("w", encoding="utf-8", errors="replace") as fout:

        for line_no, line in enumerate(fin, 1):
            m = INSERT_RE.match(line)
            if not m:
                fout.write(line)
                continue

            cols_raw = [c.strip() for c in m.group("cols").split(",")]
            cols_norm = [normalize_colname(c) for c in cols_raw]

            # only touch rows that contain gid + html, and do NOT already contain datetime
            if "gid" not in cols_norm or "html" not in cols_norm:
                fout.write(line)
                continue

            if "datetime" in cols_norm:
                already_has_dt += 1
                fout.write(line)
                continue

            total_candidate += 1

            try:
                gid_i = cols_norm.index("gid")
                html_i = cols_norm.index("html")
            except ValueError:
                fout.write(line)
                continue

            tuples, suffix = split_values_tuples(m.group("values"))
            if not tuples:
                parse_fail += 1
                log.write(f"[PARSE_FAIL] line {line_no}: no tuples found\n")
                fout.write(line)
                continue

            new_cols_raw = cols_raw[:]
            new_cols_raw.insert(gid_i + 1, "`DATETIME`")  # normalize output style a bit

            new_tuples = []
            line_upgraded_any = False

            for t in tuples:
                items = parse_tuple_items(t)
                if len(items) <= max(gid_i, html_i):
                    log.write(f"[PARSE_SHORT] line {line_no}: tuple too short\n")
                    new_tuples.append(t)
                    continue

                gid_val = items[gid_i].strip().strip("'")
                dt = gid_map.get(gid_val)
                if not dt:
                    missing_gid += 1
                    new_tuples.append(t)
                    continue

                # Insert quoted datetime right after gid value
                items.insert(gid_i + 1, f"'{dt}'")
                new_tuple = "(" + ", ".join(items) + ")"
                new_tuples.append(new_tuple)
                line_upgraded_any = True

            if not line_upgraded_any:
                fout.write(line)
                continue

            upgraded += 1

            table = m.group("table")
            new_line = f"INSERT INTO {table} ({', '.join(new_cols_raw)}) VALUES {', '.join(new_tuples)}{suffix}"
            # Preserve original newline if present
            if line.endswith("\n") and not new_line.endswith("\n"):
                new_line += "\n"
            fout.write(new_line)

    log.write(
        f"[messages] candidates={total_candidate} upgraded_lines={upgraded} "
        f"missing_gid_tuples={missing_gid} already_has_dt_lines={already_has_dt} parse_fail={parse_fail}\n"
    )

def main() -> int:
    if not IN_GID_DATE.exists():
        print(f"Missing: {IN_GID_DATE}")
        return 2
    if not IN_MESSAGES.exists():
        print(f"Missing: {IN_MESSAGES}")
        return 2

    with LOG_FILE.open("w", encoding="utf-8", errors="replace") as log:
        gid_map = load_gid_dt_map(IN_GID_DATE, log)
        if not gid_map:
            log.write("[FATAL] No GID->DATETIME mappings were built. Your gid_date file format differs.\n")
        upgrade_messages(IN_MESSAGES, OUT_MESSAGES, gid_map, log)

    print(f"Wrote: {OUT_MESSAGES}")
    print(f"Wrote log: {LOG_FILE}")
    return 0

if __name__ == "__main__":
    raise SystemExit(main())
