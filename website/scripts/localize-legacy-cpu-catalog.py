"""Offline, reviewed translation of the legacy public CPU catalog only.

No crawler, database, network, or release operation. The original source
manifest remains the single data source. Fail on unreviewed source drift or
a conflicting translation; never replace translations with English fallback.
"""

from __future__ import annotations

import argparse
import copy
import hashlib
import json
from pathlib import Path
import re


MANIFEST = Path(__file__).resolve().parents[1] / 'database/catalog/hardware-products-20261014.json'
BASE_LOCALES = ('fa', 'en', 'tr')
NEW_LOCALES = ('ru', 'az', 'fr', 'ar')
TEXT_FIELDS = ('name', 'tagline', 'summary', 'body')
REFERENCE_DIGEST = '9e691a8617b2f823a43c6e297ca62931f790b3ca33022070efb472ceaad5c6a8'

# The attribute names, units and order belong to the historical manifest.
# In the description its numbers have their original decimal representation;
# in the specification table integral floats are written as integers.
ATTRIBUTES = {
    'cache_mb': ('Cache', ' MB'),
    'reference_clock': ('Clock listed in the Intel reference', ''),
    'cores': ('CPU cores', ''),
    'threads': ('CPU threads', ''),
    'ghz': ('Base clock', ' GHz'),
    'ghz_turbo': ('Maximum turbo clock', ' GHz'),
    'tdp': ('Thermal design power (TDP)', ' W'),
    'socket': ('CPU socket', ''),
    'memory_type': ('Memory type', ''),
    'lifecycle': ('Manufacturer marketing status', ''),
}

LABELS = {
    'Model / identifier': ('Модель / идентификатор', 'Model / identifikator', 'Modèle / identifiant', 'الطراز / المعرّف'),
    'Cache': ('Кэш-память', 'Keş yaddaşı', 'Mémoire cache', 'ذاكرة التخزين المؤقت'),
    'Clock listed in the Intel reference': ('Частота, указанная в справочнике Intel', 'Intel məlumatlarında göstərilən tezlik', 'Fréquence indiquée dans la documentation Intel', 'التردد المذكور في مرجع Intel'),
    'CPU cores': ('Количество ядер процессора', 'Prosessor nüvələrinin sayı', 'Cœurs du processeur', 'عدد أنوية المعالج'),
    'CPU threads': ('Количество потоков процессора', 'Prosessorun icra axınlarının sayı', 'Threads du processeur', 'عدد خيوط المعالجة'),
    'Base clock': ('Базовая частота', 'Əsas takt tezliyi', 'Fréquence de base', 'التردد الأساسي'),
    'Maximum turbo clock': ('Максимальная турбочастота', 'Maksimum turbo tezliyi', 'Fréquence turbo maximale', 'أقصى تردد توربو'),
    'Thermal design power (TDP)': ('Расчётная тепловая мощность (TDP)', 'Hesablanmış istilik gücü (TDP)', 'Enveloppe thermique (TDP)', 'قدرة التصميم الحراري (TDP)'),
    'CPU socket': ('Сокет процессора', 'Prosessor yuvası', 'Socket du processeur', 'مقبس المعالج'),
    'Memory type': ('Тип памяти', 'Yaddaş növü', 'Type de mémoire', 'نوع الذاكرة'),
    'Manufacturer marketing status': ('Статус выпуска по данным производителя', 'İstehsalçıya görə məhsulun buraxılış statusu', 'Statut de commercialisation du fabricant', 'حالة طرح المنتج لدى الشركة المصنّعة'),
}

LIFECYCLE = {
    'Discontinued': ('Выпуск прекращён', 'Buraxılışı dayandırılıb', 'Commercialisation arrêtée', 'توقّف طرحه في السوق'),
    'Launched': ('Выпущен', 'Bazara çıxarılıb', 'Commercialisé', 'طُرح في السوق'),
}

# The old FA/TR table and the DDR5 detail sentence carried these exact English
# phrases. Correct those base-language gaps too, without changing identifiers,
# machine attributes, or already localized prose.
BASE_VALUE_COPY = {
    'fa': {
        'Discontinued': 'عرضه متوقف شده',
        'Launched': 'عرضه‌شده',
        'Up to DDR5 4800 MT/s 1DPC Up to DDR5 4400 MT/s 2DPC': 'تا DDR5 4800 MT/s در حالت 1DPC و تا DDR5 4400 MT/s در حالت 2DPC',
        'Up to DDR5 4400 MT/s 1DPC and 2DPC': 'تا DDR5 4400 MT/s در حالت‌های 1DPC و 2DPC',
    },
    'tr': {
        'Discontinued': 'Üretimden kaldırıldı',
        'Launched': 'Piyasaya sürüldü',
        'Up to DDR5 4800 MT/s 1DPC Up to DDR5 4400 MT/s 2DPC': "DDR5 4800 MT/s'ye kadar (1DPC), DDR5 4400 MT/s'ye kadar (2DPC)",
        'Up to DDR5 4400 MT/s 1DPC and 2DPC': "DDR5 4400 MT/s'ye kadar (1DPC ve 2DPC)",
    },
}

MEMORY_TEXT = {
    'Up to DDR5 4800 MT/s 1DPC Up to DDR5 4400 MT/s 2DPC': (
        'До DDR5 4800 MT/s при 1DPC, до DDR5 4400 MT/s при 2DPC',
        'DDR5 4800 MT/s-dək (1DPC), DDR5 4400 MT/s-dək (2DPC)',
        'Jusqu’à DDR5 4800 MT/s en 1DPC, jusqu’à DDR5 4400 MT/s en 2DPC',
        'حتى DDR5 4800 MT/s عند 1DPC، وحتى DDR5 4400 MT/s عند 2DPC',
    ),
    'Up to DDR5 4400 MT/s 1DPC and 2DPC': (
        'До DDR5 4400 MT/s при 1DPC и 2DPC',
        'DDR5 4400 MT/s-dək (1DPC və 2DPC)',
        'Jusqu’à DDR5 4400 MT/s en 1DPC et 2DPC',
        'حتى DDR5 4400 MT/s عند 1DPC و 2DPC',
    ),
}

# Plain names and table values are technical model identifiers. In customer
# titles/prose translate the generic words in these four exceptional names;
# retain the full original identifying string in the model specification.
GENERIC_MODEL_WORDS = {
    'Intel Xeon Bronze 3206R Processor': 'Intel Xeon Bronze 3206R',
    'CPU 1650 V3': '1650 V3',
    'CPU 1630 V3': '1630 V3',
    'CPU 1275 V3': '1275 V3',
}

COPY = {
    'ru': {
        'name': 'Серверный процессор {model}',
        'tagline': 'Серверный процессор',
        'summary': '{name}: характеристики, применение, аналоги. Проверьте совместимость; уточните конфигурацию, наличие и цену.',
        'intro': '{model} относится к классу серверных процессоров. Эта страница поможет определить модель, сравнить альтернативы и подготовить запрос на конфигурацию. ',
        'facts': 'Идентификаторы и технические характеристики модели: {details}.',
        'no_facts': 'Перед выбором варианта сверьте название модели с номером детали на маркировке самого компонента.',
        'compare': 'При сравнении {model} учитывайте полный суффикс модели и конфигурацию. Сходство названий не подтверждает взаимозаменяемость. Чтобы определить нужный вариант и комплектующие, укажите в запросе точную модель сервера, установленные компоненты и версию прошивки.',
        'quote': 'Цена и условия поставки {model} должны относиться к фактически поставляемому варианту. В коммерческом предложении укажите состояние (новый, бывший в употреблении или восстановленный), приложите фотографии маркировки, результаты проверки исправности и условия гарантии. Запись в каталоге сама по себе не подтверждает наличие на складе или немедленную поставку.',
        'colon': ': ', 'separator': '; ',
    },
    'az': {
        'name': '{model} server prosessoru',
        'tagline': 'Server prosessoru',
        'summary': '{name}: xüsusiyyətlər, tətbiq, alternativlər. Uyğunluğu yoxlayın; konfiqurasiya, mövcudluq və qiyməti soruşun.',
        'intro': '{model} server prosessorları kateqoriyasına aiddir. Modeli müəyyən etmək, alternativləri müqayisə etmək və konfiqurasiya sorğusu hazırlamaq üçün bu səhifədən istifadə edin. ',
        'facts': 'Modelin identifikatorları və texniki göstəriciləri: {details}.',
        'no_facts': 'Variantı seçməzdən əvvəl model adını komponentin üzərində göstərilən hissə nömrəsi ilə tutuşdurun.',
        'compare': '{model} modelini müqayisə edərkən modelin tam sonluğunu və konfiqurasiyasını nəzərə alın. Oxşar ad komponentlərin bir-birini əvəz edə bildiyini göstərmir. Lazımi variantı və aksessuarları müəyyənləşdirmək üçün sorğuda serverin dəqiq modelini, quraşdırılmış komponentləri və mikroproqramın versiyasını göstərin.',
        'quote': '{model} üçün qiymət və çatdırılma şərtləri faktiki təchiz ediləcək varianta aid olmalıdır. Təklifdə məhsulun yeni, işlənmiş və ya bərpa edilmiş olmasını, etiketin fotoşəkillərini, işləkliyin yoxlanmasının nəticələrini və zəmanət şərtlərini qeyd edin. Bu kataloq qeydi özlüyündə anbarda mövcudluğun təsdiqi və ya dərhal çatdırılma vədi deyil.',
        'colon': ': ', 'separator': '; ',
    },
    'fr': {
        'name': 'Processeur serveur {model}',
        'tagline': 'Processeur serveur',
        'summary': '{name} : spécifications, usages, alternatives. Vérifiez la compatibilité ; demandez configuration, stock et prix.',
        'intro': '{model} figure dans la catégorie des processeurs pour serveurs. Consultez cette page pour identifier le modèle, comparer les alternatives et préparer une demande de configuration. ',
        'facts': 'Identifiants et caractéristiques du modèle : {details}.',
        'no_facts': 'Avant de choisir une variante, vérifiez la correspondance entre le modèle et la référence inscrite sur le composant.',
        'compare': 'Pour comparer {model}, tenez compte du suffixe complet du modèle et de la configuration. Un nom similaire ne garantit pas l’interchangeabilité. Indiquez dans votre demande le modèle exact du serveur, les composants installés et la version du micrologiciel afin d’identifier la variante et les accessoires nécessaires.',
        'quote': 'Le prix et les conditions de livraison de {model} doivent correspondre à la variante effectivement fournie. Précisez dans le devis l’état (neuf, d’occasion ou reconditionné), les photos de l’étiquette, les résultats des tests de bon fonctionnement et les conditions de garantie. Cette fiche catalogue ne confirme à elle seule ni la disponibilité en stock ni une livraison immédiate.',
        'colon': ' : ', 'separator': ' ; ',
    },
    'ar': {
        'name': 'معالج خوادم {model}',
        'tagline': 'معالج خوادم',
        'summary': '{name}: المواصفات والاستخدامات والبدائل. تحقق من التوافق، واستفسر عن التكوين والتوفر والسعر.',
        'intro': '{model} مدرج ضمن معالجات الخوادم. استخدم هذه الصفحة للتعرّف على الطراز ومقارنة البدائل وإعداد طلب بخصوص التكوين. ',
        'facts': 'معرّفات الطراز ومواصفاته: {details}.',
        'no_facts': 'قبل اختيار إصدار معين، طابق اسم الطراز مع رقم القطعة المدوّن على المكوّن نفسه.',
        'compare': 'عند مقارنة {model}، راعِ اللاحقة الكاملة للطراز والتكوين. تشابه الأسماء لا يثبت إمكانية الاستبدال. أدرج في استفسارك طراز الخادم الدقيق والمكوّنات المثبّتة وإصدار البرنامج الثابت لتحديد الإصدار والملحقات اللازمة.',
        'quote': 'يجب أن يشير سعر {model} وشروط تسليمه إلى الإصدار الذي سيُورّد فعليًا. حدّد في عرض السعر الحالة (جديد أو مستعمل أو مجدّد)، وأرفق صور الملصق ونتائج فحص سلامة القطعة وشروط الضمان. هذا الإدراج في الكتالوج لا يؤكد وحده توفر المنتج في المخزون أو إمكانية تسليمه فورًا.',
        'colon': ': ', 'separator': '؛ ',
    },
}

EN = {
    'tagline': 'server processor',
    'summary': '{model}: specifications, applications and alternatives. Check compatibility and request configuration, availability and pricing.',
    'intro': '{model} is listed as server processor. Use this page to identify the model, compare alternatives and prepare a configuration enquiry. ',
    'facts': 'Model identifiers and specifications: {details}.',
    'no_facts': 'Match the model with the part number printed on the physical component before choosing a variant.',
    'compare': 'When comparing {model}, retain the full model suffix and configuration. A similar name does not establish interchangeability. Include the exact server, installed components and firmware with your enquiry to identify the required variant and accessories.',
    'quote': 'Pricing and delivery for {model} must refer to the variant actually supplied. Record new/used/refurbished condition, label photographs, health testing and warranty terms in the quotation. This catalog entry alone does not confirm stock or immediate delivery.',
    'colon': ': ', 'separator': '; ',
}

NUMBERS = re.compile(r'\d+(?:[.,]\d+)*')
TECH = re.compile(r'\b(?:Intel|Xeon|DDR[345]L?|FCLGA\d+|[12]DPC|MT/s|GHz|MB|TDP|W)\b')
MARKUP = re.compile(r'https?://[^\s]+|</?\w[^>]*>|(?<![\w:]):[a-zA-Z_][a-zA-Z_0-9]*')


def fail(message):
    raise ValueError(message)


def is_cpu_record(record):
    return (record.get('kind') == 'part' and 'existing_id' not in record
            and (record.get('data') or {}).get('category') == 'cpu')


def maps(record):
    data = record['data']
    for field in TEXT_FIELDS:
        yield field, data[field]
    for index, row in enumerate(data['specs']):
        for field in ('label', 'value'):
            yield f'specs/{index}/{field}', row[field]


def reference_records(records):
    """Restore only the reviewed language delta; refuse unrelated source drift."""
    result = copy.deepcopy(records)
    for record in result:
        if not is_cpu_record(record):
            continue
        for path, mapping in maps(record):
            if not set(BASE_LOCALES) <= mapping.keys() or set(mapping) - set(BASE_LOCALES + NEW_LOCALES):
                fail(f'{record["slug"]}/{path}: unexpected locale shape')
            for locale in NEW_LOCALES:
                mapping.pop(locale, None)
        base_corrections(record['data'], restore=True)
    return result


def validate_reference(records):
    reference = [record for record in reference_records(records) if is_cpu_record(record)]
    digest = hashlib.sha256(json.dumps(reference, ensure_ascii=False, sort_keys=True, separators=(',', ':')).encode()).hexdigest()
    if len(reference) != 156 or digest != REFERENCE_DIGEST:
        fail('Reviewed CPU reference changed; review new source before translating')


def local_label(label, locale):
    return label if locale == 'en' else LABELS[label][NEW_LOCALES.index(locale)]


def local_value(label, value, locale):
    """Explicitly localize prose values; exact identifiers/units stay fixed."""
    if locale == 'en':
        return value, True
    index = NEW_LOCALES.index(locale)
    if label == 'Manufacturer marketing status':
        return LIFECYCLE[value][index], False
    if label == 'Memory type':
        if value in MEMORY_TEXT:
            return MEMORY_TEXT[value][index], False
        memory_identifier = r'DDR[345]L?[- ]\d+(?:/\d+)*(?: @ \d+(?:\.\d+)?V)?'
        if not all(re.fullmatch(memory_identifier, item) for item in value.split(', ')):
            fail(f'Unreviewed memory value: {value}')
    return value, True


def spec_value(value, unit):
    if isinstance(value, float) and value.is_integer():
        value = int(value)
    return str(value) + unit


def source_facts(data):
    attrs = data['attrs']
    unknown = set(attrs) - ({'kind'} | ATTRIBUTES.keys())
    if unknown or attrs.get('kind') != 'cpu':
        fail('Unreviewed CPU attribute shape')
    facts = [(ATTRIBUTES[key][0], str(value) + ATTRIBUTES[key][1])
             for key, value in attrs.items() if key != 'kind' and key != 'lifecycle']
    expected_specs = [('Model / identifier', data['name']['en'])] + [
        (ATTRIBUTES[key][0], spec_value(value, ATTRIBUTES[key][1]))
        for key, value in attrs.items() if key != 'kind'
    ]
    if expected_specs != [(row['label']['en'], row['value']['en']) for row in data['specs']]:
        fail('Specifications no longer agree with reviewed source attributes')
    return facts


def body(model, facts, locale):
    copy_text = EN if locale == 'en' else COPY[locale]
    details = copy_text['separator'].join(local_label(label, locale) + copy_text['colon'] + local_value(label, value, locale)[0]
                                          for label, value in facts)
    intro = copy_text['intro'].format(model=model)
    intro += copy_text['facts'].format(details=details) if facts else copy_text['no_facts']
    return '\n\n'.join([intro, copy_text['compare'].format(model=model), copy_text['quote'].format(model=model)])


def validate_tokens(source, value, path):
    for pattern in (NUMBERS, TECH, MARKUP):
        if pattern.findall(source) != pattern.findall(value):
            fail(f'{path}: source token changed')


def base_corrections(data, restore=False):
    counts = dict.fromkeys(BASE_VALUE_COPY, 0)
    for row in data['specs']:
        label = row['label']['en']
        source = row['value']['en']
        if label not in ('Memory type', 'Manufacturer marketing status'):
            continue
        for locale, dictionary in BASE_VALUE_COPY.items():
            if source not in dictionary:
                continue
            native = dictionary[source]
            current = row['value'][locale]
            if current not in (source, native):
                fail(f'{label}/{locale}: conflicting base-language translation')
            validate_tokens(source, native, f'{label}/{locale}')
            row['value'][locale] = source if restore else native
            counts[locale] += 1
            if label == 'Memory type':
                current = data['body'][locale]
                if current.count(source) == 1 and native not in current:
                    original = current
                elif current.count(native) == 1 and source not in current:
                    original = current.replace(native, source)
                else:
                    fail(f'Memory type/{locale}: source detail drift')
                translated = original.replace(source, native)
                validate_tokens(original, translated, f'body/{locale}')
                data['body'][locale] = original if restore else translated
                counts[locale] += 1
    return counts


def add(mapping, locale, value, invariant, counts, path):
    source = mapping['en']
    if not value.strip() or (value == source) != invariant:
        fail(f'{path}/{locale}: translation or invariant classification is wrong')
    validate_tokens(source, value, f'{path}/{locale}')
    if locale in mapping and mapping[locale] != value:
        fail(f'{path}/{locale}: conflicting existing translation')
    mapping[locale] = value
    counts[locale]['fixed' if invariant else 'translated'] += 1


def localize(records):
    validate_reference(records)
    result = copy.deepcopy(records)
    counts = {locale: {'translated': 0, 'fixed': 0} for locale in NEW_LOCALES}
    base_counts = dict.fromkeys(BASE_VALUE_COPY, 0)
    for record in result:
        if not is_cpu_record(record):
            continue
        data = record['data']
        slug = record['slug']
        model = data['name']['en']
        facts = source_facts(data)
        if (data['tagline']['en'] != EN['tagline'] or data['summary']['en'] != EN['summary'].format(model=model)
                or data['body']['en'] != body(model, facts, 'en')):
            fail(f'{slug}: unreviewed source text')
        display_model = GENERIC_MODEL_WORDS.get(model, model)
        for locale, number in base_corrections(data).items():
            base_counts[locale] += number
        for locale in NEW_LOCALES:
            text = COPY[locale]
            name = text['name'].format(model=display_model)
            values = {
                'name': name,
                'tagline': text['tagline'],
                'summary': text['summary'].format(name=name),
                'body': body(display_model, facts, locale),
            }
            if len(values['summary']) > 160:
                fail(f'{slug}/{locale}: summary exceeds 160 characters')
            for key, value in values.items():
                add(data[key], locale, value, False, counts, f'{slug}/{key}')
            for index, spec in enumerate(data['specs']):
                label = spec['label']['en']
                value, fixed = local_value(label, spec['value']['en'], locale)
                add(spec['label'], locale, local_label(label, locale), False, counts, f'{slug}/specs/{index}/label')
                add(spec['value'], locale, value, fixed, counts, f'{slug}/specs/{index}/value')
    if reference_records(result) != reference_records(records):
        fail('A non-localization field changed')
    return result, counts, base_counts


def serialize(records):
    return json.dumps(records, ensure_ascii=False, indent=2).encode('utf-8')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    mode = parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--check', action='store_true', help='verify the committed manifest without writing')
    mode.add_argument('--write', action='store_true', help='regenerate reviewed CPU locale maps in the source manifest')
    args = parser.parse_args()
    original = MANIFEST.read_bytes()
    records = json.loads(original)
    if serialize(records) != original:
        fail('Unexpected JSON serialization; cannot preserve manifest bytes')
    result, counts, base_counts = localize(records)
    output = serialize(result)
    if args.check and output != original:
        fail('Reviewed CPU translations differ from the committed manifest')
    if args.write and output != original:
        MANIFEST.write_bytes(output)
    print(json.dumps({'cpu_records': sum(is_cpu_record(record) for record in records), 'locales': counts, 'base_corrected': base_counts}))


if __name__ == '__main__':
    main()
