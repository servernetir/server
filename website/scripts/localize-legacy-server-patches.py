"""Offline localization of new server data and effective historical patch text.

Never changes before guards, identities, attributes, or release state.
"""
import argparse
import copy
import hashlib
import importlib.util
import json
from pathlib import Path

s=importlib.util.spec_from_file_location('storage',Path(__file__).with_name('localize-legacy-storage-memory.py'))
storage=importlib.util.module_from_spec(s);s.loader.exec_module(storage)
cpu=storage.cpu
SERVER_SHA='f8c701d7d0f19cf28ecad7dccfd277a9da23e7e2598be5467bc5deae5a429fb4'
PATCH_SHA='c13b30f54baa08cfa4ac3aecf53d62d626320145d51e44c4af7bd5976128fde2'
NAMES=('Серверная платформа','Server platforması','Plateforme serveur','منصة خادم')
LABELS={**storage.LABELS,
        'Platform form':('Конструктив платформы','Platformanın form-faktoru','Format de la plateforme','الشكل الهيكلي للمنصة'),
        'Platform CPU family':('Семейство процессоров платформы','Platformanın prosessor ailəsi','Famille de processeurs de la plateforme','عائلة معالجات المنصة')}
VALUES={
    'Rack':('Стоечный','Rəf tipli','Rackable','للتركيب في الرف'),
    'Tower':('Башенный','Qüllə tipli','Tour','برجي'),
    'Blade':('Блейд','Bleyd tipli','Lame','شفري'),
    'Edge / modular':('Периферийный / модульный','Kənar hesablama / modul tipli','Périphérique / modulaire','طرفي / معياري'),
    'Edge':('Периферийный','Kənar hesablama','Périphérique','طرفي'),
    'Intel Xeon Scalable 4th / 5th generation':('Intel Xeon Scalable 4-го / 5-го поколения','Intel Xeon Scalable 4-cü / 5-ci nəsil','Intel Xeon Scalable de 4e / 5e génération','Intel Xeon Scalable من الجيل 4 / 5'),
    'Up to DDR5 4000 MT/s 1DPC and 2DPC':('До DDR5 4000 MT/s при 1DPC и 2DPC','DDR5 4000 MT/s-dək (1DPC və 2DPC)','Jusqu’à DDR5 4000 MT/s en 1DPC et 2DPC','حتى DDR5 4000 MT/s عند 1DPC و 2DPC'),
}
REFERENCE_LABEL=('Справочные характеристики платформы: ','Platformanın istinad göstəriciləri: ','Référence de la plateforme : ','المواصفات المرجعية للمنصة: ')
PLAIN_FORMS={'Rack','Tower','Blade','Edge / modular'}

def new_server(r): return r.get('kind')=='server' and 'existing_id' not in r
def effective_patch(r): return 'existing_id' in r and bool({'body','specs'}&r.get('patch',{}).keys())
def maps(r):
    if new_server(r):
        d=r['data']
        for k in ('name','body','tag','hero_d','description'): yield k,d[k]
        for i,v in enumerate(d['specs']):
            yield f'specs/{i}/label',v['label']; yield f'specs/{i}/direct',v
    if effective_patch(r):
        d=r['patch']
        if 'body' in d: yield 'body',d['body']
        for i,v in enumerate(d.get('specs',[])):
            yield f'specs/{i}/label',v['label'];yield f'specs/{i}/value',v['value']

def reference(records):
    o=copy.deepcopy(records)
    for r in o:
        for path,m in maps(r):
            if not set(cpu.BASE_LOCALES)<=m.keys() or set(m)-set(cpu.BASE_LOCALES+cpu.NEW_LOCALES+('label',) if path.endswith('/direct') else cpu.BASE_LOCALES+cpu.NEW_LOCALES):
                raise ValueError(f'{r["slug"]}/{path}: unexpected locale shape')
            for l in cpu.NEW_LOCALES:m.pop(l,None)
    return o

def digest(rows):return hashlib.sha256(json.dumps(rows,ensure_ascii=False,sort_keys=True,separators=(',',':')).encode()).hexdigest()

def value(label,text,i):
    if text in VALUES and label in ('Platform form','Platform CPU family','Memory type'):return VALUES[text][i],False
    if label in ('Model / identifier','Listed part number','Platform form','Platform CPU family') or text=='DDR5 RDIMM':return text,True
    return cpu.local_value(label,text,cpu.NEW_LOCALES[i])

def server_body(source,model,i,specs=None):
    # Gen11 references have a separate leading paragraph; the original body
    # category wording describes the rack even for reference forms 1U/2P etc.
    en=cpu.EN; lead=''; details=[]
    if source.startswith('Platform reference: '):
        p,source=source.split('\n\n',1)
        values=p.removeprefix('Platform reference: ').removesuffix('.').split(' · ')
        if specs is None or values!=[x['en'] for x in specs[1:]]:raise ValueError('Platform reference drift')
        lead=REFERENCE_LABEL[i]+' · '.join(value(x['label']['en'],x['en'],i)[0] for x in specs[1:])+'.\n\n'
    start=en['intro'].replace('server processor','server platform').format(model=model)
    if not source.startswith(start):raise ValueError('Server intro drift')
    first,second,third=source.split('\n\n')
    for fact in first[len(start):].removeprefix('Model identifiers and specifications: ').removesuffix('.').split('; '):
        k,v=fact.split(': ',1)
        if k not in ('Platform form','Listed part number') or (k=='Platform form' and v not in PLAIN_FORMS):raise ValueError('Server fact drift')
        details.append((k,v))
    if first!=start+en['facts'].format(details='; '.join(k+': '+v for k,v in details)) or second!=en['compare'].format(model=model) or third!=en['quote'].format(model=model):raise ValueError('Server prose drift')
    c=cpu.COPY[cpu.NEW_LOCALES[i]]
    loc_details=c['separator'].join(LABELS[k][i]+c['colon']+value(k,v,i)[0] for k,v in details)
    return lead+'\n\n'.join([storage.INTRO[i].format(model=model,category=NAMES[i])+c['facts'].format(details=loc_details),c['compare'].format(model=model),c['quote'].format(model=model)])

def localize(records):
    orig=reference(records)
    if digest([r for r in orig if new_server(r)])!=SERVER_SHA or digest([r for r in orig if effective_patch(r)])!=PATCH_SHA:raise ValueError('Reviewed source drift')
    result=copy.deepcopy(records); counts={l:{'translated':0,'fixed':0} for l in cpu.NEW_LOCALES}
    for r in result:
        if not (new_server(r) or effective_patch(r)):continue
        d=r['data'] if new_server(r) else r['patch'];slug=r['slug']
        for i,l in enumerate(cpu.NEW_LOCALES):
            c=cpu.COPY[l]
            if new_server(r):
                model=d['name']['en'];name=NAMES[i]+' — '+model
                summary=c['summary'].format(name=name)
                if len(summary)>160:summary=storage.COMPACT[i].format(name=name)
                if len(summary)>160:raise ValueError('Summary too long')
                for field,v in [('name',name),('tag',NAMES[i]),('hero_d',summary),('description',summary)]:cpu.add(d[field],l,v,False,counts,slug+'/'+field)
                cpu.add(d['body'],l,server_body(d['body']['en'],model,i,d['specs']),False,counts,slug+'/body')
            elif 'body' in d:
                model=d['body']['en'].split(' is listed as server platform.',1)[0]
                cpu.add(d['body'],l,server_body(d['body']['en'],model,i),False,counts,slug+'/patch/body')
            for j,row in enumerate(d.get('specs',[])):
                label=row['label']['en'];m=row if new_server(r) else row['value']
                local,fixed=value(label,m['en'],i)
                cpu.add(row['label'],l,LABELS[label][i],False,counts,f'{slug}/specs/{j}/label')
                cpu.add(m,l,local,fixed,counts,f'{slug}/specs/{j}/value')
    if reference(result)!=orig:raise ValueError('Non-target data changed')
    return result,counts

def main():
    p=argparse.ArgumentParser(description=__doc__);g=p.add_mutually_exclusive_group(required=True);g.add_argument('--write',action='store_true');g.add_argument('--check',action='store_true');args=p.parse_args()
    original=cpu.MANIFEST.read_bytes();rows=json.loads(original)
    if cpu.serialize(rows)!=original:raise ValueError('Unexpected source serialization')
    result,counts=localize(rows);output=cpu.serialize(result)
    if args.check and output!=original:raise ValueError('Committed source mismatch')
    if args.write and output!=original:cpu.MANIFEST.write_bytes(output)
    print(json.dumps({'servers':sum(new_server(r) for r in rows),'patches':sum(effective_patch(r) for r in rows),'locales':counts}))

if __name__=='__main__':main()
