#!/usr/bin/env python3
"""Resumable, auditable public CDX collection for a historical host inventory."""
import argparse
import concurrent.futures
import gzip
import hashlib
import json
import pathlib
import threading
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime, timezone

ROOT = pathlib.Path(__file__).resolve().parent
FIELDS = ['urlkey','timestamp','original','mimetype','statuscode','digest','length']
HOSTS = ['beta.valvesoftware.com','steampowered.com','storefront.steampowered.com','store.steampowered.com']
RATE_LOCK = threading.Lock()
NEXT_REQUEST = 0.0
PRINT_LOCK = threading.Lock()

def now():
    return datetime.now(timezone.utc).isoformat()

def atomic_json(path, value):
    temp = path.with_suffix(path.suffix + '.tmp')
    temp.write_text(json.dumps(value, indent=2, ensure_ascii=False), encoding='utf-8')
    temp.replace(path)

def log(value):
    with PRINT_LOCK:
        print(json.dumps(value, ensure_ascii=False), flush=True)

def throttle():
    global NEXT_REQUEST
    with RATE_LOCK:
        wait = max(0, NEXT_REQUEST - time.monotonic())
        if wait:
            time.sleep(wait)
        NEXT_REQUEST = time.monotonic() + 3.0

def parse_page(body):
    data = json.loads(body)
    if not isinstance(data, list):
        raise ValueError('CDX response is not an array')
    if not data:
        return data, [], None
    if data[0] != FIELDS:
        raise ValueError('Unexpected CDX header: ' + repr(data[0])[:200])
    rows, resume = [], None
    for row in data[1:]:
        if not isinstance(row, list):
            raise ValueError('Non-array CDX row')
        if len(row) == len(FIELDS):
            if not (len(row[1]) == 14 and row[1].isdigit()):
                raise ValueError('Invalid CDX capture timestamp')
            rows.append(row)
        elif len(row) == 1:
            if resume is not None:
                raise ValueError('Multiple CDX resume keys')
            resume = row[0]
        elif row:
            raise ValueError('Malformed CDX row: ' + repr(row)[:200])
    return data, rows, resume

def collect(host, args):
    folder = ROOT / 'raw' / host
    folder.mkdir(parents=True, exist_ok=True)
    statefile = folder / 'state.json'
    if statefile.exists():
        state = json.loads(statefile.read_text())
    else:
        state = {'host':host, 'from':'20020101000000', 'to':'20101231235959',
                 'started_utc':now(), 'complete':False, 'pages':[], 'row_count':0,
                 'next_resume_key':None, 'errors':[], 'method':'CDX host; no status/MIME/collapse filters'}
    if state['complete']:
        log({'host':host, 'event':'already_complete', 'rows':state['row_count']})
        return state
    fetched = 0
    active_limit = args.limit
    while not state['complete'] and (not args.max_pages or fetched < args.max_pages):
        page_no = len(state['pages'])
        params = {'url':host, 'matchType':'host', 'from':state['from'], 'to':state['to'],
                  'output':'json', 'fl':','.join(FIELDS), 'limit':str(active_limit), 'showResumeKey':'true'}
        if state['next_resume_key']:
            # Preserve the returned token verbatim; current CDX tokens are opaque.
            params['resumeKey'] = state['next_resume_key']
        success = False
        for attempt in range(args.retries):
            params['limit'] = str(active_limit)
            url = 'https://web.archive.org/cdx/search/cdx?' + urllib.parse.urlencode(params)
            throttle()
            started = time.monotonic()
            try:
                request = urllib.request.Request(url, headers={'User-Agent':'HistoricalURLInventory/1.0 (read-only archive research)'})
                with urllib.request.urlopen(request, timeout=args.timeout) as response:
                    body = response.read()
                    response_headers = dict(response.headers)
                data, rows, resume = parse_page(body)
                if resume and resume == state['next_resume_key']:
                    raise ValueError('Resume key did not advance')
                if any(not (state['from'] <= row[1] <= state['to']) for row in rows):
                    raise ValueError('CDX returned out-of-range rows')
                name = 'page_%06d.json.gz' % page_no
                target = folder / name
                tmp = target.with_suffix('.tmp')
                with gzip.open(tmp, 'wb', compresslevel=6) as stream:
                    stream.write(body)
                tmp.replace(target)
                metadata = {'page':page_no, 'filename':name, 'retrieved_utc':now(), 'query_url':url,
                            'rows':len(rows), 'bytes':len(body), 'sha256':hashlib.sha256(body).hexdigest(),
                            'resume_in':state['next_resume_key'], 'resume_out':resume,
                            'first':rows[0][:3] if rows else None, 'last':rows[-1][:3] if rows else None,
                            'seconds':round(time.monotonic()-started,2), 'requested_limit':active_limit,
                            'response_headers':response_headers}
                state['pages'].append(metadata)
                state['row_count'] += len(rows)
                state['next_resume_key'] = resume
                state['updated_utc'] = now()
                state['complete'] = resume is None
                state['completion_basis'] = 'No resume key in final valid response' if state['complete'] else 'Resume key remains'
                atomic_json(statefile, state)
                log({'host':host, 'page':page_no, 'rows':len(rows), 'total':state['row_count'],
                     'seconds':metadata['seconds'], 'complete':state['complete'],
                     'first_url':rows[0][2][:160] if rows else None,
                     'last_url':rows[-1][2][:160] if rows else None})
                success = True
                fetched += 1
                if len(rows) >= active_limit and metadata['seconds'] < 50:
                    active_limit = min(args.limit, active_limit * 2)
                break
            except Exception as exc:
                error = {'time':now(), 'page':page_no, 'attempt':attempt+1, 'error':type(exc).__name__+': '+str(exc),
                         'seconds':round(time.monotonic()-started,2)}
                state['errors'].append(error)
                atomic_json(statefile, state)
                log({'host':host, **error})
                if isinstance(exc, urllib.error.HTTPError) and exc.code == 429:
                    retry_after = exc.headers.get('Retry-After', '60')
                    try:
                        delay = min(300, max(30, int(retry_after)))
                    except ValueError:
                        delay = 60
                else:
                    delay = min(30, 5 * (attempt + 1))
                if isinstance(exc, urllib.error.HTTPError) and exc.code == 504:
                    active_limit = max(1000, active_limit // 2)
                if attempt + 1 < args.retries:
                    time.sleep(delay)
        if not success:
            log({'host':host,'event':'paused_after_errors','rows':state['row_count']})
            break
    return state

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--hosts', nargs='+', default=HOSTS)
    parser.add_argument('--limit', type=int, default=10000)
    parser.add_argument('--workers', type=int, default=2)
    parser.add_argument('--timeout', type=int, default=90)
    parser.add_argument('--retries', type=int, default=3)
    parser.add_argument('--max-pages', type=int, default=0)
    args = parser.parse_args()
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.workers) as pool:
        futures = [pool.submit(collect, host, args) for host in args.hosts]
        for future in concurrent.futures.as_completed(futures):
            state = future.result()
            log({'host':state['host'],'event':'finished_worker','complete':state['complete'],'rows':state['row_count']})

if __name__ == '__main__':
    main()
