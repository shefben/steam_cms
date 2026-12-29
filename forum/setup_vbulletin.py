#!/usr/bin/env python3
r"""
Automatic local vBulletin setup for XAMPP.

Flow:
1. Prompt only for MySQL port.
2. Use MySQL root account to create/update DB + DB user.
3. Import SQL dump with progress.
4. Optionally set all vBulletin users to one master password.
5. Create/update forums/includes/config.php.
6. Store generated DB credentials on disk.
"""

from __future__ import annotations

import argparse
import getpass
import os
import re
import secrets
import shutil
import socket
import string
import subprocess
import sys
import time
from contextlib import suppress
from datetime import datetime
from pathlib import Path
from typing import Dict, List, Optional, Set, Tuple


DEFAULT_XAMPP_ROOT = Path(r"C:\xampp")
DEFAULT_FORUMS_DIR = DEFAULT_XAMPP_ROOT / "htdocs" / "forums"
DEFAULT_SQL_DUMP = DEFAULT_XAMPP_ROOT / "htdocs" / "db-03-01-2.valvesoftware.com-mysql-vb_steam.sql"
DEFAULT_MYSQL_EXE = DEFAULT_XAMPP_ROOT / "mysql" / "bin" / "mysql.exe"
DEFAULT_PHP_INI = DEFAULT_XAMPP_ROOT / "php" / "php.ini"
DEFAULT_MYSQL_PORT = 3306
DEFAULT_MYSQL_CHARSET = "utf8"

AUTO_DB_NAME = "vb_steam"
AUTO_DB_USER = "steam_vb"
AUTO_DB_HOST = "localhost"
AUTO_TABLE_PREFIX = ""
AUTO_ROOT_USER = "root"
DEFAULT_FORUMS_BASE_FROM_URL = "http://forums.steampowered.com/"
DEFAULT_FORUMS_BASE_TO_URL = ""

RISKY_BASE_TABLES: Set[str] = {
    "datastore",
    "setting",
    "settinggroup",
    "session",
    "adminsession",
    "style",
    "stylevar",
    "language",
    "phrase",
    "template",
    "plugin",
    "pluginhook",
    "cron",
    "product",
}


def prompt(text: str, default: Optional[str] = None) -> str:
    label = text
    if default not in (None, ""):
        label += f" [{default}]"
    label += ": "
    while True:
        value = input(label).strip()
        if value:
            return value
        if default is not None:
            return default
        print("Value is required.")


def yes_no(question: str, default: bool = False) -> bool:
    suffix = "[Y/n]" if default else "[y/N]"
    while True:
        answer = input(f"{question} {suffix}: ").strip().lower()
        if not answer:
            return default
        if answer in {"y", "yes"}:
            return True
        if answer in {"n", "no"}:
            return False
        print("Please answer y or n.")


def generate_password(length: int = 24) -> str:
    alphabet = string.ascii_letters + string.digits + "!@#$%^&*()-_=+[]{}"
    while True:
        pw = "".join(secrets.choice(alphabet) for _ in range(length))
        if any(c.islower() for c in pw) and any(c.isupper() for c in pw) and any(c.isdigit() for c in pw):
            return pw


def format_size(num_bytes: float) -> str:
    units = ["B", "KB", "MB", "GB", "TB"]
    size = float(num_bytes)
    for unit in units:
        if size < 1024.0 or unit == units[-1]:
            return f"{size:.2f} {unit}"
        size /= 1024.0
    return f"{num_bytes:.2f} B"


def format_eta(seconds: float) -> str:
    if seconds < 0 or seconds == float("inf"):
        return "--:--:--"
    s = int(seconds)
    m, s = divmod(s, 60)
    h, m = divmod(m, 60)
    return f"{h:02d}:{m:02d}:{s:02d}"


def parse_vb_config(config_path: Path) -> Dict[str, str]:
    defaults: Dict[str, str] = {}
    if not config_path.exists():
        return defaults

    patterns = {
        "tableprefix": r"\$config\['Database'\]\['tableprefix'\]\s*=\s*'([^']*)';",
    }
    text = config_path.read_text(encoding="utf-8", errors="ignore")
    for key, pattern in patterns.items():
        match = re.search(pattern, text)
        if match:
            defaults[key] = match.group(1)
    return defaults


def ensure_vb_config_exists(config_path: Path, template_path: Path) -> Path:
    if config_path.exists():
        return config_path
    if template_path.exists():
        config_path.write_text(template_path.read_text(encoding="utf-8", errors="ignore"), encoding="utf-8")
        return config_path
    raise FileNotFoundError(
        f"Could not find {config_path.name} or template {template_path.name} in {config_path.parent}"
    )


def update_vb_config(
    config_path: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    dbname: str,
    tableprefix: str,
) -> None:
    text = config_path.read_text(encoding="utf-8", errors="ignore")

    def php_single_quote_escape(value: str) -> str:
        return value.replace("\\", "\\\\").replace("'", "\\'")

    updated = text
    string_replacements = [
        (r"(\$config\['MasterServer'\]\['servername'\]\s*=\s*)'[^']*';", host),
        (r"(\$config\['MasterServer'\]\['username'\]\s*=\s*)'[^']*';", user),
        (r"(\$config\['MasterServer'\]\['password'\]\s*=\s*)'[^']*';", password),
        (r"(\$config\['Database'\]\['dbname'\]\s*=\s*)'[^']*';", dbname),
        (r"(\$config\['Database'\]\['tableprefix'\]\s*=\s*)'[^']*';", tableprefix),
    ]
    for pattern, value in string_replacements:
        escaped = php_single_quote_escape(value)
        updated, _ = re.subn(pattern, lambda m, esc=escaped: f"{m.group(1)}'{esc}';", updated)

    updated, _ = re.subn(
        r"(\$config\['MasterServer'\]\['port'\]\s*=\s*)[0-9]+;",
        lambda m: f"{m.group(1)}{port};",
        updated,
    )

    backup = config_path.with_suffix(config_path.suffix + ".bak")
    backup.write_text(text, encoding="utf-8")
    config_path.write_text(updated, encoding="utf-8")


def mysql_env(password: str) -> Dict[str, str]:
    env = os.environ.copy()
    if password:
        env["MYSQL_PWD"] = password
    elif "MYSQL_PWD" in env:
        del env["MYSQL_PWD"]
    return env


def run_mysql_query(
    mysql_exe: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    query: str,
    database: Optional[str] = None,
    capture: bool = False,
) -> subprocess.CompletedProcess:
    cmd = [
        str(mysql_exe),
        "-h",
        host,
        "-P",
        str(port),
        "-u",
        user,
        "--default-character-set=" + DEFAULT_MYSQL_CHARSET,
        "--protocol=TCP",
    ]
    if database:
        cmd.append(database)
    cmd.extend(["-e", query])

    return subprocess.run(
        cmd,
        env=mysql_env(password),
        text=True,
        capture_output=capture,
        check=False,
    )


def run_mysql_query_rows(
    mysql_exe: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    query: str,
    database: Optional[str] = None,
) -> List[List[str]]:
    cmd = [
        str(mysql_exe),
        "-h",
        host,
        "-P",
        str(port),
        "-u",
        user,
        "--default-character-set=" + DEFAULT_MYSQL_CHARSET,
        "--protocol=TCP",
        "-N",
        "-B",
    ]
    if database:
        cmd.append(database)
    cmd.extend(["-e", query])

    result = subprocess.run(
        cmd,
        env=mysql_env(password),
        text=True,
        capture_output=True,
        check=False,
    )
    if result.returncode != 0:
        raise RuntimeError(result.stderr.strip())

    rows: List[List[str]] = []
    for line in result.stdout.splitlines():
        line = line.rstrip("\r\n")
        if line:
            rows.append(line.split("\t"))
    return rows


def stream_import_sql(
    mysql_exe: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    database: str,
    sql_file: Path,
    show_progress_every: float = 0.5,
) -> None:
    total_bytes = sql_file.stat().st_size
    cmd = [
        str(mysql_exe),
        "-h",
        host,
        "-P",
        str(port),
        "-u",
        user,
        "--default-character-set=" + DEFAULT_MYSQL_CHARSET,
        "--protocol=TCP",
        database,
    ]

    print(f"\nImporting SQL file: {sql_file}")
    print(f"Target database: {database}")
    print(f"File size: {format_size(total_bytes)}")

    proc = subprocess.Popen(
        cmd,
        env=mysql_env(password),
        stdin=subprocess.PIPE,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.PIPE,
    )
    assert proc.stdin is not None

    chunk_size = 1024 * 1024
    sent = 0
    start = time.time()
    last_print = 0.0
    last_render_len = 0

    try:
        with sql_file.open("rb") as fh:
            while True:
                chunk = fh.read(chunk_size)
                if not chunk:
                    break
                proc.stdin.write(chunk)
                sent += len(chunk)

                now = time.time()
                if (now - last_print) >= show_progress_every:
                    elapsed = max(now - start, 0.0001)
                    pct = (sent / total_bytes) * 100 if total_bytes else 100.0
                    speed = sent / elapsed
                    remaining = total_bytes - sent
                    eta = (remaining / speed) if speed > 0 else float("inf")
                    bar_len = 30
                    fill = int((pct / 100.0) * bar_len)
                    bar = "#" * fill + "-" * (bar_len - fill)
                    line = (
                        f"[{bar}] {pct:6.2f}%  "
                        f"{format_size(sent)}/{format_size(total_bytes)}  "
                        f"{format_size(speed)}/s  ETA {format_eta(eta)}"
                    )
                    pad = " " * max(0, last_render_len - len(line))
                    sys.stdout.write("\r" + line + pad)
                    sys.stdout.flush()
                    last_render_len = len(line)
                    last_print = now

        proc.stdin.close()
        stderr = proc.stderr.read().decode("utf-8", errors="ignore") if proc.stderr else ""
        rc = proc.wait()

        elapsed = max(time.time() - start, 0.0001)
        speed = sent / elapsed
        line = (
            f"[{'#' * 30}] 100.00%  {format_size(sent)}/{format_size(total_bytes)}  "
            f"{format_size(speed)}/s  ETA 00:00:00"
        )
        pad = " " * max(0, last_render_len - len(line))
        sys.stdout.write("\r" + line + pad + "\n")
        sys.stdout.flush()

        if rc != 0:
            raise RuntimeError(f"MySQL import failed (exit code {rc}).\n{stderr.strip()}")

        print(f"Import completed in {format_eta(elapsed)} ({format_size(speed)}/s average).")

    except Exception:
        with suppress(Exception):
            proc.kill()
        raise


def mysql_escape_sql_string(value: str) -> str:
    escaped = (
        value.replace("\\", "\\\\")
        .replace("\0", "\\0")
        .replace("\n", "\\n")
        .replace("\r", "\\r")
        .replace("\x1a", "\\Z")
        .replace("'", "\\'")
    )
    return f"'{escaped}'"


def reset_all_user_passwords(
    mysql_exe: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    database: str,
    tableprefix: str,
    master_password: str,
) -> None:
    user_table = f"`{tableprefix}user`"
    pw_literal = mysql_escape_sql_string(master_password)
    query = (
        f"UPDATE {user_table} "
        f"SET `password` = MD5(CONCAT(MD5({pw_literal}), `salt`)); "
        "SELECT ROW_COUNT() AS rows_updated;"
    )
    result = run_mysql_query(
        mysql_exe=mysql_exe,
        host=host,
        port=port,
        user=user,
        password=password,
        query=query,
        database=database,
        capture=True,
    )
    if result.returncode != 0:
        raise RuntimeError(f"Password reset failed:\n{result.stderr.strip()}")

    lines = [line.strip() for line in result.stdout.splitlines() if line.strip()]
    updated_info = lines[-1] if lines else "(unknown)"
    print(f"Password reset complete. Rows updated: {updated_info}")


def set_all_forums_default_view_age_all_threads(
    mysql_exe: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    database: str,
    tableprefix: str,
) -> None:
    forum_table = f"`{tableprefix}forum`"
    query = (
        f"UPDATE {forum_table} SET `daysprune` = -1 WHERE `daysprune` <> -1; "
        "SELECT ROW_COUNT() AS rows_updated;"
    )
    result = run_mysql_query(
        mysql_exe=mysql_exe,
        host=host,
        port=port,
        user=user,
        password=password,
        query=query,
        database=database,
        capture=True,
    )
    if result.returncode != 0:
        raise RuntimeError(f"Failed to update forum Default View Age:\n{result.stderr.strip()}")

    lines = [line.strip() for line in result.stdout.splitlines() if line.strip()]
    updated_info = lines[-1] if lines else "(unknown)"
    print(f"Forum Default View Age updated to show all threads. Rows updated: {updated_info}")


def run_xampp_cli(xampp_root: Path, command: str, service_name: str) -> subprocess.CompletedProcess:
    cli_path = xampp_root / "xampp_cli.exe"
    if not cli_path.exists():
        raise FileNotFoundError(f"xampp_cli.exe not found at: {cli_path}")

    return subprocess.run(
        [str(cli_path), command, service_name],
        cwd=str(xampp_root),
        text=True,
        capture_output=True,
        check=False,
    )


def is_xampp_service_running(xampp_root: Path, service_name: str) -> bool:
    proc = run_xampp_cli(xampp_root, "status", service_name)
    return proc.returncode == 0


def stop_xampp_service_if_running(xampp_root: Path, service_name: str) -> None:
    if not is_xampp_service_running(xampp_root, service_name):
        return

    proc = run_xampp_cli(xampp_root, "stop", service_name)
    if proc.returncode != 0:
        msg = proc.stderr.strip() or proc.stdout.strip() or f"Failed to stop {service_name} (exit {proc.returncode})"
        raise RuntimeError(msg)

    deadline = time.time() + 20
    while time.time() < deadline:
        if not is_xampp_service_running(xampp_root, service_name):
            return
        time.sleep(0.5)
    raise RuntimeError(f"Timed out waiting for {service_name} to stop")


def start_xampp_service_direct(xampp_root: Path, service_name: str) -> None:
    proc = run_xampp_cli(xampp_root, "start", service_name)
    if proc.returncode != 0:
        msg = proc.stderr.strip() or proc.stdout.strip() or f"Failed to start {service_name} (exit {proc.returncode})"
        raise RuntimeError(msg)


def wait_for_mysql_ready(
    mysql_exe: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    timeout_seconds: int = 40,
) -> bool:
    deadline = time.time() + timeout_seconds
    while time.time() < deadline:
        test = run_mysql_query(
            mysql_exe=mysql_exe,
            host=host,
            port=port,
            user=user,
            password=password,
            query="SELECT 1;",
            capture=True,
        )
        if test.returncode == 0:
            return True
        time.sleep(1.0)
    return False


def normalize_url_prefix(url: str) -> str:
    url = url.strip()
    if not url:
        return url
    if not url.endswith("/"):
        url += "/"
    return url


def normalize_base_replacement_target(value: str) -> str:
    value = value.strip()
    if not value:
        return value
    if value == "/":
        return value
    if value.startswith(("http://", "https://")):
        return normalize_url_prefix(value)
    # Support bare host/IP input like "192.168.1.10" or "forums.example.com"
    return normalize_url_prefix("http://" + value)


def detect_local_ip() -> str:
    try:
        sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        sock.connect(("8.8.8.8", 80))
        ip = sock.getsockname()[0]
        sock.close()
        return ip
    except Exception:
        return "127.0.0.1"


def quote_identifier(identifier: str) -> str:
    return "`" + identifier.replace("`", "``") + "`"


def replace_forums_base_url_across_db(
    mysql_exe: Path,
    host: str,
    port: int,
    user: str,
    password: str,
    database: str,
    tableprefix: str,
    from_url: str,
    to_url: str,
) -> Tuple[int, int, int]:
    db_lit = mysql_escape_sql_string(database)
    columns_query = (
        "SELECT TABLE_NAME, COLUMN_NAME "
        "FROM information_schema.COLUMNS "
        f"WHERE TABLE_SCHEMA = {db_lit} "
        "AND DATA_TYPE IN ('char','varchar','tinytext','text','mediumtext','longtext') "
        "ORDER BY TABLE_NAME, ORDINAL_POSITION;"
    )
    columns = run_mysql_query_rows(
        mysql_exe=mysql_exe,
        host=host,
        port=port,
        user=user,
        password=password,
        query=columns_query,
    )

    total_columns = len(columns)
    if total_columns == 0:
        return 0, 0, 0

    from_lit = mysql_escape_sql_string(from_url)
    to_lit = mysql_escape_sql_string(to_url)
    matched_columns: List[Tuple[str, str, int]] = []
    risky_skipped = 0

    print(f"Scanning {total_columns} text columns for base URL replacement...")
    for idx, row in enumerate(columns, start=1):
        if len(row) < 2:
            continue
        table_name, column_name = row[0], row[1]

        base_name = table_name
        if tableprefix and table_name.startswith(tableprefix):
            base_name = table_name[len(tableprefix) :]

        if base_name in RISKY_BASE_TABLES:
            risky_skipped += 1
            pct = (idx / total_columns) * 100.0
            bar_len = 30
            fill = int((idx / total_columns) * bar_len)
            bar = "#" * fill + "-" * (bar_len - fill)
            sys.stdout.write(
                "\r"
                f"[{bar}] {pct:6.2f}%  columns {idx}/{total_columns}  "
                f"matches {len(matched_columns)}  skipped-risky {risky_skipped}"
            )
            sys.stdout.flush()
            continue

        t = quote_identifier(table_name)
        c = quote_identifier(column_name)
        count_query = f"SELECT COUNT(*) FROM {t} WHERE INSTR({c}, {from_lit}) > 0;"
        out = run_mysql_query_rows(
            mysql_exe=mysql_exe,
            host=host,
            port=port,
            user=user,
            password=password,
            database=database,
            query=count_query,
        )
        match_count = int(out[0][0]) if out and out[0] else 0
        if match_count > 0:
            matched_columns.append((table_name, column_name, match_count))

        pct = (idx / total_columns) * 100.0
        bar_len = 30
        fill = int((idx / total_columns) * bar_len)
        bar = "#" * fill + "-" * (bar_len - fill)
        sys.stdout.write(
            "\r"
            f"[{bar}] {pct:6.2f}%  columns {idx}/{total_columns}  "
            f"matches {len(matched_columns)}  skipped-risky {risky_skipped}"
        )
        sys.stdout.flush()

    sys.stdout.write("\n")
    sys.stdout.flush()

    if not matched_columns:
        return risky_skipped, 0, 0

    print(f"Applying base URL replacement across {len(matched_columns)} matched columns...")
    updated_columns = 0
    updated_rows = 0
    for idx, (table_name, column_name, _) in enumerate(matched_columns, start=1):
        t = quote_identifier(table_name)
        c = quote_identifier(column_name)
        query = (
            f"UPDATE {t} SET {c} = REPLACE({c}, {from_lit}, {to_lit}) "
            f"WHERE INSTR({c}, {from_lit}) > 0; "
            "SELECT ROW_COUNT();"
        )
        out = run_mysql_query_rows(
            mysql_exe=mysql_exe,
            host=host,
            port=port,
            user=user,
            password=password,
            database=database,
            query=query,
        )
        changed = 0
        if out and out[-1]:
            with suppress(ValueError):
                changed = int(out[-1][0])
        if changed > 0:
            updated_columns += 1
            updated_rows += changed

        pct = (idx / len(matched_columns)) * 100.0
        bar_len = 30
        fill = int((idx / len(matched_columns)) * bar_len)
        bar = "#" * fill + "-" * (bar_len - fill)
        sys.stdout.write(
            "\r"
            f"[{bar}] {pct:6.2f}%  columns {idx}/{len(matched_columns)}  rows updated {updated_rows}"
        )
        sys.stdout.flush()

    sys.stdout.write("\n")
    sys.stdout.flush()
    return risky_skipped, updated_columns, updated_rows


def ensure_mysql_exe(path: Path) -> Path:
    if path.exists() and path.is_file():
        return path
    raise FileNotFoundError(f"mysql.exe not found at: {path}")


def set_php_timezone(php_ini_path: Path, timezone: str) -> bool:
    if not php_ini_path.exists():
        raise FileNotFoundError(f"php.ini not found at: {php_ini_path}")

    text = php_ini_path.read_text(encoding="cp1252", errors="ignore")
    desired_line = f'date.timezone = "{timezone}"'

    if re.search(r"(?m)^\s*;\s*date\.timezone\s*=", text):
        updated = re.sub(
            r"(?m)^\s*;\s*date\.timezone\s*=.*$",
            desired_line,
            text,
            count=1,
        )
    elif re.search(r"(?m)^\s*date\.timezone\s*=", text):
        updated = re.sub(
            r"(?m)^\s*date\.timezone\s*=.*$",
            desired_line,
            text,
        )
    else:
        updated = text.rstrip() + "\r\n" + desired_line + "\r\n"

    if updated != text:
        php_ini_path.write_text(updated, encoding="cp1252")
        return True
    return False


def set_vbulletin_runtime_timezone(forums_dir: Path, timezone: str) -> bool:
    init_path = forums_dir / "includes" / "init.php"
    if not init_path.exists():
        raise FileNotFoundError(f"vBulletin init.php not found at: {init_path}")

    text = init_path.read_text(encoding="cp1252", errors="ignore")
    timezone_line = f"date_default_timezone_set('{timezone}');"

    if timezone_line in text:
        return False

    if "@ini_set('pcre.backtrack_limit', -1);" in text:
        updated = text.replace(
            "@ini_set('pcre.backtrack_limit', -1);",
            "@ini_set('pcre.backtrack_limit', -1);\n" + timezone_line,
            1,
        )
    else:
        updated = timezone_line + "\n" + text

    init_path.write_text(updated, encoding="cp1252")
    return True


def patch_legacy_vbulletin_php_compat(forums_dir: Path) -> int:
    # PHP 5.3+ deprecates "assigning the return value of new by reference".
    targets = [
        forums_dir / "includes" / "init.php",
        forums_dir / "includes" / "class_core.php",
    ]
    changed_files = 0
    for target in targets:
        if not target.exists():
            continue
        text = target.read_text(encoding="cp1252", errors="ignore")
        updated = re.sub(r"=&\s*new\s+", "= new ", text)
        if updated != text:
            target.write_text(updated, encoding="cp1252")
            changed_files += 1
    return changed_files


def remove_vbulletin_install_scripts(forums_dir: Path) -> Tuple[List[str], List[str]]:
    install_dir = forums_dir / "install"
    targets = [
        install_dir / "init.php",
        install_dir / "install.php",
    ]
    removed: List[str] = []
    missing: List[str] = []

    for target in targets:
        if target.exists():
            target.unlink()
            removed.append(str(target))
        else:
            missing.append(str(target))
    return removed, missing


def rebuild_vbulletin_forumcache(xampp_root: Path, forums_dir: Path) -> None:
    php_exe = xampp_root / "php" / "php.exe"
    if not php_exe.exists():
        raise FileNotFoundError(f"php.exe not found at: {php_exe}")

    runner_path = forums_dir / "rebuild_forumcache_cli.php"
    runner_code = (
        "<?php\n"
        "define('THIS_SCRIPT', 'misc');\n"
        "require_once(__DIR__ . '/global.php');\n"
        "require_once(DIR . '/includes/adminfunctions.php');\n"
        "build_forum_permissions(true);\n"
        "echo \"forumcache rebuilt\\n\";\n"
    )
    runner_path.write_text(runner_code, encoding="ascii")
    try:
        proc = subprocess.run(
            [str(php_exe), ".\\rebuild_forumcache_cli.php"],
            cwd=str(forums_dir),
            text=True,
            capture_output=True,
            check=False,
        )
        if proc.returncode != 0:
            msg = proc.stderr.strip() or proc.stdout.strip() or "forumcache rebuild failed"
            raise RuntimeError(msg)
    finally:
        with suppress(Exception):
            runner_path.unlink()


def move_sql_dump_to_xampp_root(sql_file: Path, xampp_root: Path) -> Optional[Path]:
    htdocs_dir = xampp_root / "htdocs"
    try:
        sql_resolved = sql_file.resolve()
        htdocs_resolved = htdocs_dir.resolve()
    except Exception:
        return None

    # Only move when the dump is currently inside htdocs.
    if htdocs_resolved not in sql_resolved.parents:
        return None

    target = xampp_root / sql_file.name
    if target.resolve() == sql_resolved:
        return None

    if target.exists():
        timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
        target = xampp_root / f"{sql_file.stem}_{timestamp}{sql_file.suffix}"

    shutil.move(str(sql_file), str(target))
    return target


def write_credentials_file(path: Path, host: str, port: int, dbname: str, username: str, password: str) -> None:
    timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    content = (
        "# Auto-generated by setup_vbulletin.py\n"
        f"# Generated: {timestamp}\n"
        f"host={host}\n"
        f"port={port}\n"
        f"database={dbname}\n"
        f"username={username}\n"
        f"password={password}\n"
    )
    path.write_text(content, encoding="utf-8")


def setup_database_and_user(
    mysql_exe: Path,
    port: int,
    root_password: str,
    db_name: str,
    db_user: str,
    db_password: str,
) -> None:
    pw_literal = mysql_escape_sql_string(db_password)
    setup_sql = (
        f"CREATE DATABASE IF NOT EXISTS `{db_name}` CHARACTER SET latin1 COLLATE latin1_swedish_ci;"
        f"GRANT USAGE ON *.* TO '{db_user}'@'localhost' IDENTIFIED BY {pw_literal};"
        f"GRANT ALL PRIVILEGES ON `{db_name}`.* TO '{db_user}'@'localhost';"
        "FLUSH PRIVILEGES;"
    )
    result = run_mysql_query(
        mysql_exe=mysql_exe,
        host=AUTO_DB_HOST,
        port=port,
        user=AUTO_ROOT_USER,
        password=root_password,
        query=setup_sql,
        capture=True,
    )
    if result.returncode != 0:
        raise RuntimeError(result.stderr.strip())


def find_php_exe(mysql_bin: Path) -> Optional[Path]:
    """Try to locate php.exe relative to the MySQL bin folder, then fall back to PATH."""
    # XAMPP layout: mysql/bin/ → ../../php/php.exe
    candidate = mysql_bin.parent.parent / "php" / "php.exe"
    if candidate.exists():
        return candidate
    for name in ("php", "php.exe"):
        found = shutil.which(name)
        if found:
            return Path(found)
    return None


def main() -> int:
    parser = argparse.ArgumentParser(description="vBulletin setup helper.")
    parser.add_argument("--sql-file", default=str(DEFAULT_SQL_DUMP), help="Path to SQL dump (optional)")
    parser.add_argument("--timezone", default="America/Los_Angeles", help="PHP timezone")
    parser.add_argument(
        "--replace-from-url",
        default=DEFAULT_FORUMS_BASE_FROM_URL,
        help="Base URL prefix to replace in DB",
    )
    args = parser.parse_args()

    print("vBulletin Setup Helper")
    print("=" * 60)

    # ── a. Path to mysqld.exe → derive bin folder ────────────────────────────
    default_mysqld = str(DEFAULT_XAMPP_ROOT / "mysql" / "bin" / "mysqld.exe")
    mysqld_str = prompt("Path to mysqld.exe", default_mysqld)
    mysqld_path = Path(mysqld_str)
    mysql_bin = mysqld_path.parent

    mysql_exe = mysql_bin / "mysql.exe"
    mysqldump_exe = mysql_bin / "mysqldump.exe"

    if not mysql_exe.exists():
        print(f"ERROR: mysql.exe not found at {mysql_exe}", file=sys.stderr)
        return 1
    if not mysqldump_exe.exists():
        print(f"Warning: mysqldump.exe not found at {mysqldump_exe}")

    # ── b. MySQL connection details ──────────────────────────────────────────
    print()
    db_host     = prompt("MySQL host / IP", "localhost")
    db_port     = int(prompt("MySQL port", str(DEFAULT_MYSQL_PORT)))
    db_user     = prompt("MySQL username", "root")
    db_password = getpass.getpass(f"MySQL password for '{db_user}' (blank = none): ")
    db_name     = prompt("Database name", AUTO_DB_NAME)

    # ── c. Forum directory ───────────────────────────────────────────────────
    print()
    forums_dir_str = prompt("Path to forum directory", str(DEFAULT_FORUMS_DIR))
    forums_dir = Path(forums_dir_str)
    if not forums_dir.exists():
        print(f"ERROR: Forum directory not found: {forums_dir}", file=sys.stderr)
        return 1

    includes_dir        = forums_dir / "includes"
    config_path         = includes_dir / "config.php"
    config_template_path = includes_dir / "config.php.new"
    creds_path          = includes_dir / "generated_db_credentials.txt"

    tableprefix = (
        parse_vb_config(config_path) or parse_vb_config(config_template_path) or {}
    ).get("tableprefix", AUTO_TABLE_PREFIX)

    if config_path.exists():
        print(f"  Found: {config_path}")
    elif config_template_path.exists():
        print(f"  Found template: {config_template_path}")
    else:
        print("  Warning: neither config.php nor config.php.new found in includes/")

    # ── Test connection ──────────────────────────────────────────────────────
    print("\nTesting MySQL connection...")
    test = run_mysql_query(
        mysql_exe=mysql_exe,
        host=db_host,
        port=db_port,
        user=db_user,
        password=db_password,
        query="SELECT 1;",
        capture=True,
    )
    if test.returncode != 0:
        print(f"ERROR: connection failed:\n{test.stderr.strip()}", file=sys.stderr)
        return 1
    print("Connection OK.")

    # ── d. Write config.php (rename .new → config.php + fill in values) ─────
    try:
        ensured_config = ensure_vb_config_exists(config_path, config_template_path)
        update_vb_config(
            config_path=ensured_config,
            host=db_host,
            port=db_port,
            user=db_user,
            password=db_password,
            dbname=db_name,
            tableprefix=tableprefix,
        )
        print(f"Config written: {config_path}")
    except Exception as exc:
        print(f"ERROR writing config.php: {exc}", file=sys.stderr)
        return 1

    # ── Optional: apply PHP timezone fixes ──────────────────────────────────
    php_ini_candidate = mysql_bin.parent.parent / "php" / "php.ini"
    if php_ini_candidate.exists() and yes_no(f"Apply timezone fix to {php_ini_candidate}?", default=True):
        try:
            changed = set_php_timezone(php_ini_candidate, args.timezone)
            print("PHP timezone updated." if changed else "PHP timezone already set.")
        except Exception as exc:
            print(f"Warning: could not set PHP timezone: {exc}")
        try:
            changed = set_vbulletin_runtime_timezone(forums_dir, args.timezone)
            print("vBulletin runtime timezone updated." if changed else "vBulletin runtime timezone already set.")
        except Exception as exc:
            print(f"Warning: could not set vBulletin runtime timezone: {exc}")

    # ── Optional: import SQL dump ────────────────────────────────────────────
    sql_file = Path(args.sql_file)
    if sql_file.exists():
        if yes_no(f"\nImport SQL dump ({sql_file.name}, {format_size(sql_file.stat().st_size)})?", default=False):
            # Ensure the target DB exists first
            run_mysql_query(
                mysql_exe=mysql_exe,
                host=db_host,
                port=db_port,
                user=db_user,
                password=db_password,
                query=f"CREATE DATABASE IF NOT EXISTS `{db_name}` CHARACTER SET latin1 COLLATE latin1_swedish_ci;",
                capture=True,
            )
            try:
                stream_import_sql(mysql_exe, db_host, db_port, db_user, db_password, db_name, sql_file)
            except Exception as exc:
                print(f"\nERROR: {exc}", file=sys.stderr)
                return 1
    else:
        print(f"\nSQL dump not found, skipping import: {sql_file}")

    # ── Optional: reset all user passwords to one master ────────────────────
    if yes_no("\nReset all vBulletin user passwords to one master password?", default=False):
        while True:
            master_1 = getpass.getpass("Master password: ")
            master_2 = getpass.getpass("Confirm master password: ")
            if not master_1:
                print("Password cannot be empty.")
                continue
            if master_1 != master_2:
                print("Passwords do not match. Try again.")
                continue
            break
        try:
            reset_all_user_passwords(
                mysql_exe=mysql_exe,
                host=db_host,
                port=db_port,
                user=db_user,
                password=db_password,
                database=db_name,
                tableprefix=tableprefix,
                master_password=master_1,
            )
        except Exception as exc:
            print(f"{exc}", file=sys.stderr)
            return 1

    # ── Optional: set all forums to show all threads ─────────────────────────
    if yes_no("Set all forums Default View Age to show all threads?", default=True):
        try:
            set_all_forums_default_view_age_all_threads(
                mysql_exe=mysql_exe,
                host=db_host,
                port=db_port,
                user=db_user,
                password=db_password,
                database=db_name,
                tableprefix=tableprefix,
            )
        except Exception as exc:
            print(f"{exc}", file=sys.stderr)
            return 1

    # ── Optional: rebuild forum cache ────────────────────────────────────────
    php_exe = find_php_exe(mysql_bin)
    if php_exe:
        try:
            rebuild_vbulletin_forumcache(php_exe.parent.parent, forums_dir)
            print("Rebuilt vBulletin forum cache.")
        except Exception as exc:
            print(f"Warning: could not rebuild forum cache: {exc}")
    else:
        print("php.exe not found – skipping forum cache rebuild.")

    # ── Optional: replace base URL across DB ─────────────────────────────────
    replace_default = detect_local_ip()
    if yes_no(f"\nReplace '{args.replace_from_url}' with a local URL across the DB?", default=True):
        replacement_input = prompt(
            "Replacement target (IP, domain, or full URL)",
            replace_default,
        )
        replacement_to_url = normalize_base_replacement_target(replacement_input)
        if not replacement_to_url:
            print("Replacement target cannot be empty.", file=sys.stderr)
            return 1
        try:
            skipped_risky, updated_columns, updated_rows = replace_forums_base_url_across_db(
                mysql_exe=mysql_exe,
                host=db_host,
                port=db_port,
                user=db_user,
                password=db_password,
                database=db_name,
                tableprefix=tableprefix,
                from_url=normalize_url_prefix(args.replace_from_url),
                to_url=replacement_to_url,
            )
            print(
                "Base URL replacement complete. "
                f"risky columns skipped: {skipped_risky}, "
                f"columns updated: {updated_columns}, rows updated: {updated_rows}"
            )
        except Exception as exc:
            print(f"Failed base URL replacement: {exc}", file=sys.stderr)
            return 1

    # ── Save credentials ─────────────────────────────────────────────────────
    try:
        write_credentials_file(
            path=creds_path,
            host=db_host,
            port=db_port,
            dbname=db_name,
            username=db_user,
            password=db_password,
        )
        print(f"Credentials saved: {creds_path}")
    except Exception as exc:
        print(f"Warning: could not save credentials: {exc}")

    # ── Misc cleanup ─────────────────────────────────────────────────────────
    compat_changed = patch_legacy_vbulletin_php_compat(forums_dir)
    if compat_changed:
        print(f"Applied legacy PHP compatibility patch to {compat_changed} file(s).")

    with suppress(Exception):
        removed, _ = remove_vbulletin_install_scripts(forums_dir)
        if removed:
            print(f"Removed {len(removed)} installer file(s).")

    print("\nAll done.")
    print(f"  Config : {config_path}")
    print(f"  DB     : {db_user}@{db_host}:{db_port}/{db_name}")
    return 0


if __name__ == "__main__":
    exit_code = 1
    try:
        exit_code = main()
    finally:
        try:
            input("\nPress Enter to close...")
        except EOFError:
            pass
    sys.exit(exit_code)
