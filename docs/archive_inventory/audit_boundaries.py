#!/usr/bin/env python3
"""Read-only, sequential CDX audit of completed main/front pagination boundaries."""
import argparse
from collections import Counter
from datetime import datetime, timezone
from email.utils import parsedate_to_datetime
import gzip
import hashlib
import json
from pathlib import Path
import time
import urllib.error
import urllib.parse
import urllib.request
import uuid

ROOT = Path(__file__).resolve().parent
FIELDS = ["urlkey", "timestamp", "original", "mimetype", "statuscode", "digest", "length"]
HOSTS = ["steampowered.com", "storefront.steampowered.com"]


def now():
    return datetime.now(timezone.utc).isoformat()


def dump(value):
    return json.dumps(value, ensure_ascii=False, separators=(",", ":"))


def log(event, **details):
    print(dump({"time": now(), "event": event, **details}), flush=True)


def save_json(path, value):
    temp = path.with_name(path.name + ".tmp")
    temp.write_text(json.dumps(value, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    temp.replace(path)


def fingerprint(row):
    return hashlib.sha256(dump(row).encode("utf-8")).digest()


def parse_page(body):
    data = json.loads(body)
    if not isinstance(data, list):
        raise ValueError("CDX response is not an array")
    if not data:
        return [], None
    if data[0] != FIELDS:
        raise ValueError("CDX response has an unexpected field header")
    rows, resume = [], None
    tail = False
    for row_number, row in enumerate(data[1:], 2):
        if row == []:
            tail = True
        elif isinstance(row, list) and len(row) == 1 and isinstance(row[0], str):
            if resume is not None:
                raise ValueError("Multiple CDX resume keys")
            resume = row[0]
            tail = True
        elif isinstance(row, list) and len(row) == len(FIELDS) and all(isinstance(v, str) for v in row):
            if tail:
                raise ValueError("CDX data follows a resume tail")
            rows.append((row_number, row))
        else:
            raise ValueError("Malformed CDX data row")
    return rows, resume


def wait_until(deadline):
    while time.monotonic() < deadline:
        time.sleep(min(1.0, deadline - time.monotonic()))


def retry_after_seconds(value):
    if not value:
        return 60.0
    try:
        return max(0.0, float(value))
    except ValueError:
        try:
            timestamp = parsedate_to_datetime(value)
            if timestamp.tzinfo is None:
                timestamp = timestamp.replace(tzinfo=timezone.utc)
            return max(0.0, (timestamp - datetime.now(timezone.utc)).total_seconds())
        except (TypeError, ValueError, OverflowError):
            return 60.0


def prepare(raw_root):
    known, edges, sources = {}, [], []
    for host in HOSTS:
        folder = raw_root / host
        state_bytes = (folder / "state.json").read_bytes()
        state = json.loads(state_bytes)
        if state.get("complete") is not True:
            raise ValueError(f"Boundary audit requires a completed checkpoint for {host}")
        captures = set()
        raw_rows = 0
        for page in state["pages"]:
            with gzip.open(folder / page["filename"], "rb") as stream:
                body = stream.read()
            if hashlib.sha256(body).hexdigest() != page["sha256"]:
                raise ValueError(f"Raw page hash mismatch: {host}/{page['filename']}")
            rows, resume = parse_page(body)
            if resume != page.get("resume_out") or len(rows) != page["rows"]:
                raise ValueError(f"Raw page/checkpoint mismatch: {host}/{page['filename']}")
            raw_rows += len(rows)
            captures.update(fingerprint(row) for _, row in rows)
            if resume is not None:
                if not rows:
                    raise ValueError(f"Resumable page has no boundary row: {host}/{page['filename']}")
                source_row, last = rows[-1]
                params = {"url": last[2], "matchType": "exact", "from": last[1], "to": last[1],
                          "output": "json", "fl": ",".join(FIELDS), "limit": "10000", "showResumeKey": "true"}
                edges.append({"edge_id": f"{host}:page_{page['page']:06d}", "host": host,
                              "source_page": page["filename"], "source_page_number": page["page"],
                              "source_row_including_header": source_row, "last_raw_tuple": last,
                              "query_url": "https://web.archive.org/cdx/search/cdx?" + urllib.parse.urlencode(params),
                              "status": "not_queried", "attempts": []})
        if raw_rows != state["row_count"]:
            raise ValueError(f"Checkpoint total differs from raw rows for {host}")
        known[host] = captures
        sources.append({"host": host, "raw_rows": raw_rows, "unique_raw_tuples": len(captures),
                        "pages": len(state["pages"]), "checkpoint_sha256": hashlib.sha256(state_bytes).hexdigest(),
                        "checkpoint_complete": True})
        log("source_prepared", **sources[-1])
    return known, edges, sources


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--raw-root", type=Path, default=ROOT / "raw")
    parser.add_argument("--output-root", type=Path, default=ROOT / "audits" / "boundaries")
    parser.add_argument("--timeout", type=float, default=45.0)
    args = parser.parse_args()
    args.output_root.mkdir(parents=True, exist_ok=True)
    run_id = datetime.now(timezone.utc).strftime("%Y%m%dT%H%M%SZ") + "_" + uuid.uuid4().hex[:6]
    run_folder = args.output_root / run_id
    run_folder.mkdir()
    known, edges, sources = prepare(args.raw_root)
    started = now()
    missing = {}
    last_request_start = 0.0
    consecutive_failed_edges = 0
    stop_reason = None

    def persist(finished=False):
        counts = Counter(edge["status"] for edge in edges)
        successful = counts["verified"]
        failed = counts["unverified"]
        queried = sum(bool(edge["attempts"]) for edge in edges)
        status = ("completed_with_missing_tuples" if missing else "completed_no_missing_tuples") if finished and successful == len(edges) else ("incomplete_unverified_edges" if finished else "running")
        summary = {"status": status, "run_id": run_id, "started_utc": started, "updated_utc": now(),
                   "planned": len(edges), "queried": queried, "success": successful, "failed": failed,
                   "not_queried": counts["not_queried"], "missing": len(missing),
                   "request_attempts": sum(len(edge["attempts"]) for edge in edges),
                   "stop_reason": stop_reason, "fields": FIELDS, "sources": sources,
                   "method": "Each resumable page's last original URL queried exactly at its final capture second; all returned tuples compared with every downloaded raw tuple for that host.",
                   "verification_requirements": ["HTTP 200 and valid CDX JSON", "boundary tuple present", "all returned rows at the requested second", "no remaining response resume token"],
                   "limits": "One sequential worker, at least 3 seconds between request starts, at most 2 attempts per edge; Retry-After respected for HTTP 429; stop after 3 consecutive failed edges.",
                   "scope_limit": "Tests the specified pagination boundaries only. It does not prove completeness of all CDX holdings.",
                   "edges": edges}
        save_json(args.output_root / "boundary_audit.json", summary)
        if missing:
            save_json(args.output_root / "missing_rows.json", {"run_id": run_id, "fields": FIELDS,
                      "count": len(missing), "rows": list(missing.values())})
        return summary

    persist()
    for edge_index, edge in enumerate(edges, 1):
        host_folder = run_folder / edge["host"]
        host_folder.mkdir(exist_ok=True)
        retry_deadline = 0.0
        for attempt in (1, 2):
            wait_until(max(last_request_start + 3.0, retry_deadline))
            last_request_start = time.monotonic()
            requested_utc = now()
            stem = f"edge_{edge['source_page_number']:06d}_attempt_{attempt}"
            response_path = host_folder / (stem + ".response.json.gz")
            metadata_path = host_folder / (stem + ".metadata.json")
            body, headers, status_code, resolved_url, error = b"", {}, None, None, None
            log("request_started", edge=edge_index, planned=len(edges), edge_id=edge["edge_id"], attempt=attempt)
            try:
                request = urllib.request.Request(edge["query_url"], headers={"User-Agent": "HistoricalURLInventory/1.0 (read-only archive research)"})
                with urllib.request.urlopen(request, timeout=args.timeout) as response:
                    body = response.read()
                    headers = dict(response.headers)
                    status_code = response.status
                    resolved_url = response.url
            except urllib.error.HTTPError as exception:
                status_code = exception.code
                headers = dict(exception.headers)
                body = exception.read()
                error = f"HTTP {exception.code}: {exception.reason}"
            except Exception as exception:
                error = f"{type(exception).__name__}: {exception}"
            seconds = round(time.monotonic() - last_request_start, 3)
            rows, resume, validation_errors = [], None, []
            if error:
                validation_errors.append(error)
            elif status_code != 200:
                validation_errors.append(f"Unexpected HTTP status {status_code}")
            else:
                try:
                    rows, resume = parse_page(body)
                    if not rows:
                        validation_errors.append("Empty CDX response; the known boundary tuple was not verified")
                    elif not any(row == edge["last_raw_tuple"] for _, row in rows):
                        validation_errors.append("Known boundary tuple absent from exact-second response")
                    if any(row[1] != edge["last_raw_tuple"][1] for _, row in rows):
                        validation_errors.append("Response contains rows outside the requested capture second")
                    if resume is not None:
                        validation_errors.append("Response has a resume token; this edge query is incomplete")
                except (ValueError, TypeError) as exception:
                    validation_errors.append(f"Invalid CDX response: {exception}")
            verified = not validation_errors
            with gzip.open(response_path, "wb", compresslevel=6) as stream:
                stream.write(body)
            observed_missing = []
            for response_row, row in rows:
                signature = fingerprint(row)
                if signature in known[edge["host"]]:
                    continue
                key = edge["host"] + ":" + signature.hex()
                observation = {"edge_id": edge["edge_id"], "source_page": edge["source_page"],
                               "attempt": attempt, "query_verified": verified,
                               "response_file": str(response_path.relative_to(args.output_root)),
                               "response_row_including_header": response_row, "query_url": edge["query_url"]}
                if key not in missing:
                    missing[key] = {"host": edge["host"], "tuple_sha256": signature.hex(),
                                    "row": row, "record": dict(zip(FIELDS, row)), "observations": []}
                missing[key]["observations"].append(observation)
                observed_missing.append(signature.hex())
            metadata = {"edge_id": edge["edge_id"], "attempt": attempt, "requested_utc": requested_utc,
                        "query_url": edge["query_url"], "resolved_url": resolved_url, "http_status": status_code,
                        "response_headers": headers, "seconds": seconds, "body_bytes": len(body),
                        "body_sha256": hashlib.sha256(body).hexdigest(),
                        "response_file": str(response_path.relative_to(args.output_root)),
                        "returned_rows": len(rows), "resume_out": resume,
                        "verified": verified, "validation_errors": validation_errors,
                        "missing_tuple_hashes": observed_missing}
            save_json(metadata_path, metadata)
            edge["attempts"].append({"attempt": attempt, "http_status": status_code, "seconds": seconds,
                                     "verified": verified, "returned_rows": len(rows),
                                     "missing_rows": len(observed_missing), "errors": validation_errors,
                                     "metadata_file": str(metadata_path.relative_to(args.output_root))})
            edge["status"] = "verified" if verified else "unverified"
            log("edge_attempt_finished", edge=edge_index, planned=len(edges), edge_id=edge["edge_id"],
                attempt=attempt, status=edge["status"], returned_rows=len(rows),
                missing_rows=len(observed_missing), seconds=seconds, errors=validation_errors)
            persist()
            if verified:
                break
            if attempt == 1:
                lower_headers = {key.lower(): value for key, value in headers.items()}
                delay = retry_after_seconds(lower_headers.get("retry-after")) if status_code == 429 else 3.0
                retry_deadline = time.monotonic() + delay
                log("retry_wait", edge_id=edge["edge_id"], seconds=delay)
        if edge["status"] == "verified":
            consecutive_failed_edges = 0
        else:
            consecutive_failed_edges += 1
            if consecutive_failed_edges >= 3:
                stop_reason = "Stopped after three consecutive unverified edges (each attempted twice)"
                log("stopped_consecutive_failures", reason=stop_reason)
                break
    summary = persist(finished=True)
    log("audit_finished", status=summary["status"], planned=summary["planned"], queried=summary["queried"],
        success=summary["success"], failed=summary["failed"], missing=summary["missing"], stop_reason=stop_reason)
    return 0 if summary["success"] == summary["planned"] else 1


if __name__ == "__main__":
    raise SystemExit(main())
