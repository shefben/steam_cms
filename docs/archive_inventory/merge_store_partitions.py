#!/usr/bin/env python3
"""Import independently scoped store captures without claiming whole-host coverage."""
import gzip
import hashlib
import json
from pathlib import Path
from datetime import datetime, timezone
from urllib.parse import urlencode

ROOT = Path(__file__).resolve().parent
WORK = ROOT.parent
OUT = ROOT / 'raw' / 'store.steampowered.com'
FIELDS = ['urlkey','timestamp','original','mimetype','statuscode','digest','length']
START, END = '20020101000000', '20101231235959'

def now():
    return datetime.now(timezone.utc).isoformat()

def main():
    OUT.mkdir(parents=True, exist_ok=True)
    statepath = OUT / 'state.json'
    old = json.loads(statepath.read_text()) if statepath.exists() else {}
    original_errors = old.get('whole_host_errors', old.get('errors', []))
    state = {'host':'store.steampowered.com', 'from':START, 'to':END,
             'started_utc':old.get('started_utc',now()), 'updated_utc':now(),
             'collection_mode':'selected_partitions', 'complete':False, 'pages':[],
             'partitions':[], 'row_count':0, 'next_resume_key':None,
             'whole_host_errors':original_errors, 'errors':list(original_errors),
             'completion_basis':'Selected partitions only; whole-host CDX queries repeatedly timed out; not complete.',
             'method':'Original query URLs retained for each exact, prefix, or bounded numeric partition. No status/MIME/collapse filters.'}
    sources = []
    root = ROOT / 'raw' / 'store_root_exact.json'
    if root.exists():
        query = 'https://web.archive.org/cdx/search/cdx?' + urlencode({
            'url':'store.steampowered.com/', 'matchType':'exact', 'from':'2002', 'to':'2010',
            'output':'json', 'limit':'10000', 'showResumeKey':'true'})
        part = {'id':'root_exact','path':'/','match_type':'exact','status':'complete','complete':True,
                'scope':'Exact root URL only; does not include all root query variants.', 'row_count':0,
                'page_count':1,'next_resume_key':None}
        state['partitions'].append(part)
        sources.append((part, root, {'query_url':query,'resume_in':None,'resume_out':None,
                                   'seconds':5.65, 'provenance':'Original successful exact-root probe; independently matched numeric page 0/pageSize 1.',
                                   'retrieved_utc':None},0))
    for path in sorted((WORK / 'store_fallback' / 'partitions').glob('*/manifest.json')):
        manifest = json.loads(path.read_text())
        part = {k:manifest.get(k) for k in ('id','path','match_type','status','complete','row_count','next_resume_key','scope')}
        part['page_count'] = len(manifest.get('pages',[]))
        part['manifest_source'] = str(path.relative_to(WORK))
        state['partitions'].append(part)
        for entry in manifest.get('pages',[]):
            sources.append((part,path.parent/entry['filename'],entry,entry['page_index']))
        for attempt in manifest.get('attempts',[]):
            if attempt.get('result') != 'saved':
                state['errors'].append({'partition_id':part['id'], **attempt})
    app = WORK / 'store_fallback' / 'store_app_page0_size10.json'
    appmeta = WORK / 'store_fallback' / 'store_app_page0_size10_meta.json'
    if appmeta.exists():
        meta = json.loads(appmeta.read_text())
        part = {'id':'app_numeric_page0','path':'/app/','match_type':'prefix with numeric page 0/pageSize 10',
                'status':'bounded numeric-page sample' if app.exists() and not meta.get('error') else 'request failed',
                'complete':False,'row_count':0,'page_count':0,'next_resume_key':None,
                'scope':'Only index page 0 was requested. Neither the app prefix nor the whole host is exhausted.'}
        state['partitions'].append(part)
        if app.exists() and not meta.get('error'):
            sources.append((part,app,{'query_url':meta['query_url'],'resume_in':None,'resume_out':None,
                                     'seconds':meta.get('seconds'),'provenance':meta['scope'],'retrieved_utc':None},0))
            part['page_count'] = 1
        else:
            state['errors'].append({'partition_id':part['id'], **meta})
    used = set()
    part_totals = {}
    for number,(part,path,source,index) in enumerate(sources):
        body = gzip.open(path,'rb').read() if path.name.endswith('.gz') else path.read_bytes()
        data = json.loads(body)
        if data and data[0] != FIELDS:
            raise ValueError('Unexpected CDX header: '+str(path))
        rows = [r for r in data[1:] if isinstance(r,list) and len(r)==7]
        tokens = [r[0] for r in data[1:] if isinstance(r,list) and len(r)==1]
        if any(not START <= r[1] <= END for r in rows):
            raise ValueError('Out-of-range source: '+str(path))
        if len(tokens)>1:
            raise ValueError('Multiple resume tokens: '+str(path))
        digest = hashlib.sha256(body).hexdigest()
        expected = source.get('sha256_uncompressed',source.get('sha256'))
        if expected and expected != digest:
            raise ValueError('Source hash mismatch: '+str(path))
        filename = f'page_{number:06d}.json.gz'
        target = OUT / filename
        with gzip.open(target.with_suffix('.tmp'),'wb',compresslevel=6) as stream:
            stream.write(body)
        target.with_suffix('.tmp').replace(target)
        used.add(filename)
        entry = {'page':number,'filename':filename,'partition_id':part['id'],'partition_page':index,
                 'rows':len(rows),'bytes':len(body),'sha256':digest,'query_url':source['query_url'],
                 'resume_in':source.get('resume_in'),'resume_out':tokens[0] if tokens else None,
                 'first':rows[0][:3] if rows else None,'last':rows[-1][:3] if rows else None,
                 'retrieved_utc':source.get('retrieved_utc'),'copied_utc':now(),
                 'source_file':str(path.relative_to(WORK)),'seconds':source.get('seconds')}
        if source.get('provenance'):
            entry['provenance'] = source['provenance']
        state['pages'].append(entry)
        state['row_count'] += len(rows)
        part_totals[part['id']] = part_totals.get(part['id'],0)+len(rows)
    for part in state['partitions']:
        part['row_count'] = part_totals.get(part['id'],0)
    for path in OUT.glob('page_*.json.gz'):
        if path.name not in used:
            path.unlink()
    temp = statepath.with_suffix('.json.tmp')
    temp.write_text(json.dumps(state,indent=2,ensure_ascii=False)+'\n')
    temp.replace(statepath)
    print(json.dumps({'host':state['host'],'complete':False,'rows':state['row_count'],
                      'pages':len(state['pages']),'partitions':state['partitions']},indent=2))

if __name__ == '__main__':
    main()
