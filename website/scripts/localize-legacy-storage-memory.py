"""Reviewed offline localization of the legacy disk and RAM catalog.

Only the selected new-record locale maps are changed. No DB/network access.
"""
import argparse
import copy
import hashlib
import importlib.util
import json
from pathlib import Path
import re

spec = importlib.util.spec_from_file_location('cpu_copy', Path(__file__).with_name('localize-legacy-cpu-catalog.py'))
cpu = importlib.util.module_from_spec(spec)
spec.loader.exec_module(cpu)

REFERENCE = '37934e5e7650c66bb9c5fd78729ab2b493476557548f7d4f1df9798575d6cccc'
ATTRS = {'gb': ('Nominal capacity', ' GB'), 'speed_mts': ('Nominal memory speed', ' MT/s'),
         'interface': ('Interface in model identifier', ''), 'part_number': ('Listed part number', ''),
         'memory_type': ('Memory type', '')}
LABELS = {**cpu.LABELS,
    'Nominal capacity': ('Номинальная ёмкость', 'Nominal tutum', 'Capacité nominale', 'السعة الاسمية'),
    'Nominal memory speed': ('Номинальная скорость памяти', 'Yaddaşın nominal sürəti', 'Vitesse nominale de la mémoire', 'سرعة الذاكرة الاسمية'),
    'Interface in model identifier': ('Интерфейс в обозначении модели', 'Model identifikatorundakı interfeys', 'Interface indiquée dans la référence du modèle', 'الواجهة المذكورة في معرّف الطراز'),
    'Listed part number': ('Указанный номер детали', 'Göstərilən hissə nömrəsi', 'Référence de pièce indiquée', 'رقم القطعة المذكور'),
}
CATEGORY = {
    'disk': ('storage hardware', ('Оборудование хранения данных', 'Məlumat saxlama avadanlığı', 'Matériel de stockage', 'معدات تخزين البيانات')),
    'ram': ('server memory', ('Серверная память', 'Server yaddaşı', 'Mémoire serveur', 'ذاكرة الخادم')),
}
INTRO = (
    '{model} относится к категории «{category}». Эта страница поможет определить модель, сравнить альтернативы и подготовить запрос на конфигурацию. ',
    '{model} «{category}» kateqoriyasına aiddir. Modeli müəyyən etmək, alternativləri müqayisə etmək və konfiqurasiya sorğusu hazırlamaq üçün bu səhifədən istifadə edin. ',
    '{model} appartient à la catégorie « {category} ». Consultez cette page pour identifier le modèle, comparer les alternatives et préparer une demande de configuration. ',
    '{model} مدرج ضمن فئة «{category}». استخدم هذه الصفحة للتعرّف على الطراز ومقارنة البدائل وإعداد طلب بخصوص التكوين. ',
)
DISPLAY_WORDS = {
    'Single Rank': ('одноранговая', 'bir ranqlı', 'simple rang', 'أحادية الرتبة'),
    'Dual Rank': ('двухранговая', 'iki ranqlı', 'double rang', 'ثنائية الرتبة'),
    'Quad Rank': ('четырёхранговая', 'dörd ranqlı', 'quadruple rang', 'رباعية الرتبة'),
    'Disk Enclosure': ('дисковая полка', 'disk korpusu', 'boîtier de disques', 'حاوية أقراص'),
    'for Proliant Servers': ('для серверов Proliant', 'Proliant serverləri üçün', 'pour serveurs Proliant', 'لخوادم Proliant'),
    'new bulk': ('новый, без розничной упаковки', 'yeni, pərakəndə qablaşdırmasız', 'neuf, en vrac', 'جديد دون عبوة تجزئة'),
}
# Compact but complete summaries for long identifiers (same source propositions).
COMPACT = (
    '{name}: параметры, применение, аналоги. Уточните совместимость, конфигурацию, наличие, цену.',
    '{name}: göstəricilər, tətbiq, alternativlər. Uyğunluq, konfiqurasiya, stok, qiyməti soruşun.',
    '{name} : caractéristiques, usages, alternatives. Vérifiez compatibilité, configuration, stock, prix.',
    '{name}: المواصفات والاستخدامات والبدائل؛ تحقق من التوافق واستفسر عن التكوين والتوفر والسعر.',
)

def target(row):
    return row.get('kind') == 'part' and 'existing_id' not in row and (row.get('data') or {}).get('category') in CATEGORY

def reference(records):
    result = copy.deepcopy(records)
    for row in result:
        if target(row):
            for path, mapping in cpu.maps(row):
                if not set(cpu.BASE_LOCALES) <= mapping.keys() or set(mapping) - set(cpu.BASE_LOCALES + cpu.NEW_LOCALES):
                    raise ValueError(f'{row["slug"]}/{path}: unexpected locale shape')
                for locale in cpu.NEW_LOCALES: mapping.pop(locale, None)
    return result

def display(model, index):
    for word, translations in DISPLAY_WORDS.items():
        model = re.sub(re.escape(word), lambda _: translations[index], model, flags=re.IGNORECASE)
    return model

def localize(records):
    orig = reference(records)
    selected = [row for row in orig if target(row)]
    digest = hashlib.sha256(json.dumps(selected, ensure_ascii=False, sort_keys=True, separators=(',', ':')).encode()).hexdigest()
    if digest != REFERENCE: raise ValueError('Reviewed disk/RAM source changed')
    result = copy.deepcopy(records)
    counts = {l: {'translated': 0, 'fixed': 0} for l in cpu.NEW_LOCALES}
    for row in result:
        if not target(row): continue
        d = row['data']; category = d['category']; model = d['specs'][0]['value']['en']; slug = row['slug']
        attrs = d['attrs']; en_category, names = CATEGORY[category]
        if set(attrs) - ({'kind'} | ATTRS.keys()): raise ValueError(f'{slug}: unknown attributes')
        facts = [(ATTRS[k][0], str(v)+ATTRS[k][1]) for k,v in attrs.items() if k != 'kind']
        expected_specs = [('Model / identifier', model)] + [(ATTRS[k][0], cpu.spec_value(v, ATTRS[k][1])) for k,v in attrs.items() if k != 'kind']
        if expected_specs != [(s['label']['en'], s['value']['en']) for s in d['specs']]: raise ValueError(f'{slug}: spec drift')
        en = cpu.EN
        intro = en['intro'].replace('server processor', en_category).format(model=model)
        details = '; '.join(k+': '+v for k,v in facts)
        expected = '\n\n'.join([intro+(en['facts'].format(details=details) if facts else en['no_facts']), en['compare'].format(model=model), en['quote'].format(model=model)])
        full_summary = en['summary'].format(model=model)
        if len(full_summary)>160: full_summary = full_summary[:157].rsplit(' ',1)[0]+'…'
        if d['body']['en'] != expected or d['tagline']['en'] != en_category or d['summary']['en'] != full_summary or d['name']['en'] not in (model, 'Storage system — '+model):
            raise ValueError(f'{slug}: source prose drift')
        for i, l in enumerate(cpu.NEW_LOCALES):
            c = cpu.COPY[l]; native_model = display(model,i); name = names[i]+' — '+native_model
            if d['name']['en'].startswith('Storage system — '):
                name = ('Система хранения данных', 'Məlumat saxlama sistemi', 'Système de stockage', 'نظام تخزين البيانات')[i]+' — '+native_model
            summary = c['summary'].format(name=name)
            if len(summary)>160:
                # Shorter native category prefix for long model identifiers.
                if category == 'disk' and not d['name']['en'].startswith('Storage system — '):
                    name = ('Хранение данных', 'Saxlama avadanlığı', 'Stockage', 'وحدة تخزين')[i]+' — '+native_model
                summary=COMPACT[i].format(name=name)
            if len(summary)>160: raise ValueError(f'{slug}/{l}: summary too long')
            localized_details = c['separator'].join(LABELS[k][i]+c['colon']+v for k,v in facts)
            body = '\n\n'.join([INTRO[i].format(model=native_model, category=names[i])+(c['facts'].format(details=localized_details) if facts else c['no_facts']), c['compare'].format(model=native_model), c['quote'].format(model=native_model)])
            for key, val in {'name':name, 'tagline':names[i], 'summary':summary,'body':body}.items():
                cpu.add(d[key],l,val,False,counts,slug+'/'+key)
            for j,s in enumerate(d['specs']):
                label=s['label']['en']; value=s['value']['en']
                cpu.add(s['label'],l,LABELS[label][i],False,counts,f'{slug}/specs/{j}/label')
                # Exact model/part number, capacity, speed, protocol and memory standard.
                cpu.add(s['value'],l,value,True,counts,f'{slug}/specs/{j}/value')
    if reference(result) != orig: raise ValueError('Non-target data changed')
    return result, counts

def main():
    parser=argparse.ArgumentParser(description=__doc__); group=parser.add_mutually_exclusive_group(required=True)
    group.add_argument('--write', action='store_true'); group.add_argument('--check', action='store_true'); args=parser.parse_args()
    original=cpu.MANIFEST.read_bytes(); records=json.loads(original)
    if cpu.serialize(records)!=original: raise ValueError('Unexpected source serialization')
    result,counts=localize(records); output=cpu.serialize(result)
    if args.check and output!=original: raise ValueError('Committed translations differ')
    if args.write and output!=original: cpu.MANIFEST.write_bytes(output)
    print(json.dumps({'disk':sum(target(r) and r['data']['category']=='disk' for r in records),'ram':sum(target(r) and r['data']['category']=='ram' for r in records),'locales':counts}))

if __name__=='__main__': main()
