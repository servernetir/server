"""Offline reviewed localization of remaining new part rows (not patch guards)."""
import argparse
import copy
import hashlib
import importlib.util
import json
from pathlib import Path
import re

spec = importlib.util.spec_from_file_location('storage_copy', Path(__file__).with_name('localize-legacy-storage-memory.py'))
storage = importlib.util.module_from_spec(spec)
spec.loader.exec_module(storage)
cpu = storage.cpu
REFERENCE = '9df8df7dc052b213df1cb2205c89892530ff2cd7683ceacff2a30fb1d13b716e'
CATEGORIES = {
    'other': ('server accessory', ('Комплектующая сервера', 'Server aksessuarı', 'Accessoire serveur', 'ملحق خادم')),
    'nic': ('network or storage adapter', ('Сетевой адаптер или адаптер СХД', 'Şəbəkə və ya saxlama adapteri', 'Adaptateur réseau ou stockage', 'محوّل شبكة أو تخزين')),
    'raid': ('storage controller or component', ('Контроллер или компонент СХД', 'Saxlama kontrolleri və ya komponenti', 'Contrôleur ou composant de stockage', 'متحكم أو مكوّن تخزين')),
    'psu': ('server power supply', ('Блок питания сервера', 'Server enerji təchizatı bloku', 'Alimentation serveur', 'مزود طاقة خادم')),
    'chassis': ('chassis and installation hardware', ('Шасси и монтажное оборудование', 'Şassi və quraşdırma avadanlığı', 'Châssis et matériel de montage', 'هيكل ومعدات تركيب')),
}
PREFIXES = {
    'Cooling component': ('Компонент охлаждения', 'Soyutma komponenti', 'Composant de refroidissement', 'مكوّن تبريد'),
    'Rail kit': ('Комплект направляющих', 'Montaj relsləri dəsti', 'Kit de rails', 'طقم سكك تركيب'),
    'Accessory': ('Аксессуар', 'Aksessuar', 'Accessoire', 'ملحق'),
    'System board': ('Системная плата', 'Sistem platası', 'Carte système', 'لوحة النظام'),
    'Drive caddy': ('Салазки накопителя', 'Disk daşıyıcısı', 'Berceau de disque', 'حامل قرص'),
    'Cache battery': ('Батарея кэш-памяти', 'Keş yaddaşı batareyası', 'Batterie de cache', 'بطارية ذاكرة التخزين المؤقت'),
    'Riser': ('Плата расширения', 'Genişləndirmə platası', 'Carte d’extension', 'بطاقة توسعة'),
    'Transceiver': ('Приёмопередатчик', 'Qəbuledici-verici', 'Émetteur-récepteur', 'وحدة إرسال واستقبال'),
    'Cable': ('Кабель', 'Kabel', 'Câble', 'كابل'),
    'Licence': ('Лицензия', 'Lisenziya', 'Licence logicielle', 'ترخيص'),
}
WORDS = {
    'Fan Module': ('вентиляторный модуль', 'ventilyator modulu', 'module ventilateur', 'وحدة مروحة'),
    'Server Fan': ('серверный вентилятор', 'server ventilyatoru', 'ventilateur serveur', 'مروحة خادم'),
    'Caddy': ('салазки', 'disk daşıyıcısı', 'berceau', 'حامل قرص'),
    'External Mini SAS': ('внешний Mini SAS', 'xarici Mini SAS', 'Mini SAS externe', 'Mini SAS خارجي'),
    'Cable': ('кабель', 'kabel', 'câble', 'كابل'),
    'Compatible': ('совместимый', 'uyğun', 'compatible', 'متوافق'),
    'Controller': ('контроллер', 'kontroller', 'contrôleur', 'متحكم'),
    'Adapter': ('адаптер', 'adapter', 'adaptateur', 'محوّل'),
    'Dual Port': ('два порта', 'iki port', 'deux ports', 'منفذان'),
    'Bay': ('отсек', 'yuva', 'baie', 'حجرة'),
    'New': ('новый', 'yeni', 'neuf', 'جديد'),
    'Used': ('бывший в употреблении', 'işlənmiş', 'd’occasion', 'مستعمل'),
}
SHORT = {
    'other': ('Деталь сервера', 'Server hissəsi', 'Pièce serveur', 'قطعة خادم'),
    'nic': ('Адаптер', 'Adapter', 'Adaptateur', 'محوّل'),
    'raid': ('Компонент СХД', 'Saxlama komponenti', 'Composant de stockage', 'مكوّن تخزين'),
    'psu': ('Блок питания', 'Enerji bloku', 'Alimentation', 'مزود طاقة'),
    'chassis': ('Шасси и крепления', 'Şassi və montaj', 'Châssis et montage', 'هيكل وتركيب'),
}

def target(row):
    return row.get('kind') == 'part' and 'existing_id' not in row and (row.get('data') or {}).get('category') in CATEGORIES

def reference(records):
    out = copy.deepcopy(records)
    for row in filter(target, out):
        for path, mapping in cpu.maps(row):
            if not set(cpu.BASE_LOCALES) <= mapping.keys() or set(mapping)-set(cpu.BASE_LOCALES+cpu.NEW_LOCALES):
                raise ValueError(f'{row["slug"]}/{path}: unexpected locale map')
            for locale in cpu.NEW_LOCALES: mapping.pop(locale,None)
    return out

def display(model, i):
    for word, values in WORDS.items():
        model = re.sub(re.escape(word), lambda _:values[i], model, flags=re.I)
    model = re.sub(r'(\d+)[ -]?(?:ports?)\b', lambda m:m[1]+((' порт' if m[1]=='1' else ' порта'), ' port', (' port' if m[1]=='1' else ' ports'), ' منفذ')[i], model, flags=re.I)
    return model

def localize(records):
    original=reference(records)
    reviewed=[r for r in original if target(r)]
    if hashlib.sha256(json.dumps(reviewed,ensure_ascii=False,sort_keys=True,separators=(',',':')).encode()).hexdigest()!=REFERENCE:
        raise ValueError('Reviewed remaining parts source changed')
    out=copy.deepcopy(records); counts={l:{'translated':0,'fixed':0} for l in cpu.NEW_LOCALES}
    for row in filter(target,out):
        d=row['data']; slug=row['slug']; category=d['category']; en_category,names=CATEGORIES[category]; model=d['specs'][0]['value']['en']; attrs=d['attrs']
        if set(attrs)-{'kind','part_number','interface'}: raise ValueError(f'{slug}: attribute drift')
        facts=[(storage.ATTRS[k][0],str(v)+storage.ATTRS[k][1]) for k,v in attrs.items() if k!='kind']
        if [('Model / identifier',model)]+facts != [(s['label']['en'],s['value']['en']) for s in d['specs']]: raise ValueError(f'{slug}: spec drift')
        source_name=d['name']['en']; prefix=None
        if source_name!=model:
            prefix, sep, tail=source_name.partition(' — ')
            if not sep or tail!=model or prefix not in PREFIXES: raise ValueError(f'{slug}: unknown title')
        en=cpu.EN; intro=en['intro'].replace('server processor',en_category).format(model=model)
        details='; '.join(k+': '+v for k,v in facts)
        expected='\n\n'.join([intro+(en['facts'].format(details=details) if facts else en['no_facts']),en['compare'].format(model=model),en['quote'].format(model=model)])
        summary=en['summary'].format(model=model)
        if len(summary)>160: summary=summary[:157].rsplit(' ',1)[0]+'…'
        if d['body']['en']!=expected or d['summary']['en']!=summary or d['tagline']['en']!=en_category: raise ValueError(f'{slug}: prose drift')
        for i,l in enumerate(cpu.NEW_LOCALES):
            c=cpu.COPY[l]; native_model=display(model,i); name=(PREFIXES[prefix][i] if prefix else names[i])+' — '+native_model
            native_summary=c['summary'].format(name=name)
            if len(native_summary)>160:
                if not prefix: name=SHORT[category][i]+' — '+native_model
                native_summary=storage.COMPACT[i].format(name=name)
            if len(native_summary)>160:
                native_summary=('{name}: параметры, применение, аналоги; совместимость, конфигурация, наличие, цена.', '{name}: göstəricilər, tətbiq, alternativlər; uyğunluq, konfiqurasiya, stok, qiymət.', '{name} : caractéristiques, usages, alternatives ; compatibilité, configuration, stock, prix.', '{name}: المواصفات والاستخدامات والبدائل؛ التوافق والتكوين والتوفر والسعر.')[i].format(name=name)
            if len(native_summary)>160: raise ValueError(f'{slug}/{l}: summary too long')
            details=c['separator'].join(storage.LABELS[k][i]+c['colon']+v for k,v in facts)
            body='\n\n'.join([storage.INTRO[i].format(model=native_model,category=names[i])+(c['facts'].format(details=details) if facts else c['no_facts']),c['compare'].format(model=native_model),c['quote'].format(model=native_model)])
            for k,v in {'name':name,'tagline':names[i],'summary':native_summary,'body':body}.items(): cpu.add(d[k],l,v,False,counts,slug+'/'+k)
            for j,s in enumerate(d['specs']):
                cpu.add(s['label'],l,storage.LABELS[s['label']['en']][i],False,counts,f'{slug}/specs/{j}/label')
                cpu.add(s['value'],l,s['value']['en'],True,counts,f'{slug}/specs/{j}/value')
    if reference(out)!=original: raise ValueError('Non-target data changed')
    return out,counts

def main():
    parser=argparse.ArgumentParser(description=__doc__); mode=parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--write',action='store_true'); mode.add_argument('--check',action='store_true'); args=parser.parse_args()
    before=cpu.MANIFEST.read_bytes(); records=json.loads(before)
    if cpu.serialize(records)!=before: raise ValueError('Unexpected source serialization')
    out,counts=localize(records); after=cpu.serialize(out)
    if args.check and before!=after: raise ValueError('Committed translations differ')
    if args.write and before!=after: cpu.MANIFEST.write_bytes(after)
    print(json.dumps({'rows':sum(target(r) for r in records),'locales':counts}))

if __name__=='__main__': main()
