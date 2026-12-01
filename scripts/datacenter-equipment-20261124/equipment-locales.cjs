const { locales, translate } = require('./equipment-copy.cjs');

const nameFormats = {
  rack: ['server rack', model => ['Серверная стойка '+model, model+' server rəfi', 'Rack pour serveurs '+model, 'رف خوادم '+model]],
  ups: ['UPS', model => ['Источник бесперебойного питания (UPS) '+model, model+' fasiləsiz enerji təchizatı (UPS)', 'Onduleur '+model+' (UPS)', 'مزود طاقة غير منقطعة (UPS) '+model]],
  switch: ['network switch', model => ['Сетевой коммутатор '+model, model+' şəbəkə kommutatoru', 'Commutateur réseau '+model, 'مبدّل شبكة '+model]],
  pdu: ['rack PDU', model => ['Блок распределения питания (PDU) для стойки '+model, model+' rəf enerji paylama bloku (PDU)', 'Unité de distribution électrique pour rack (PDU) '+model, 'وحدة توزيع الطاقة للرف (PDU) '+model]],
  gpu: ['server GPU', model => ['Серверный GPU '+model, model+' server qrafik prosessoru', 'GPU de serveur '+model, 'وحدة معالجة رسومات للخوادم '+model]],
  server: ['server', model => ['Сервер '+model, model+' serveri', 'Serveur '+model, 'خادم '+model]],
};

function localizedNames(source, category) {
  const [suffix, format] = nameFormats[category];
  if (!source.endsWith(' '+suffix)) throw Error('Name requires review: '+source);
  return format(source.slice(0, -suffix.length-1));
}

// Explicit invariants: part specs are numeric values with standard units;
// bare CPU identifiers and memory standards are manufacturer nomenclature.
// Phrases such as "2U rack" or "3rd Gen Xeon Scalable" are NOT invariants.
const invariantServerSpecs = new Set([
  'Xeon E5-2600 v2', 'Xeon E5-2600 v3', 'Intel Xeon Scalable', 'DDR3', 'DDR4',
]);
function serverSpec(value, locale) {
  return invariantServerSpecs.has(value) ? value : translate(value, locale);
}

function localizePart(record) {
  const { data, presentation } = record;
  const paragraphs = data.body.en.split('\n\n');
  if (paragraphs.length !== 5 || paragraphs[0] !== data.name.en+' — '+data.tagline.en
      || paragraphs[1] !== presentation.benefit.en || paragraphs[2] !== presentation.limitation.en
      || data.tagline.en !== data.summary.en) throw Error('Part copy requires review: '+record.slug);
  const names = localizedNames(data.name.en, data.category);
  // The generator shares source objects across records. Never mutate them.
  for (const key of ['name','tagline','summary','body']) data[key] = { ...data[key] };
  for (const key of ['benefit','limitation']) presentation[key] = { ...presentation[key] };
  data.specs = data.specs.map(spec => ({
    ...spec, label: { ...spec.label }, value: { ...spec.value },
  }));
  for (const [index, locale] of locales.entries()) {
    data.name[locale] = names[index];
    data.tagline[locale] = data.summary[locale] = translate(data.tagline.en, locale);
    for (const key of ['benefit','limitation']) presentation[key][locale] = translate(presentation[key].en, locale);
    data.body[locale] = [data.name[locale]+' — '+data.tagline[locale], presentation.benefit[locale],
      presentation.limitation[locale], translate(paragraphs[3], locale), translate(paragraphs[4], locale)].join('\n\n');
    for (const spec of data.specs) {
      spec.label[locale] = translate(spec.label.en, locale);
      if (!/^\d+(?: (?:U|mm|VA|W|Gb\/s|A|GB))?$/.test(spec.value.en)) {
        throw Error('Unreviewed part specification: '+record.slug);
      }
      spec.value[locale] = spec.value.en;
    }
  }
}

function localizeServer(record) {
  const { data } = record;
  const paragraphs = data.body.en.split('\n\n');
  if (data.specs.length !== 3 || data.specs.map(spec => spec.label.en).join('|') !== 'Processor|Memory|Form factor') {
    throw Error('Server specification shape requires review: '+record.slug);
  }
  const [processor, memory, form] = data.specs.map(spec => spec.en);
  const sourceFact = form+', '+processor+', '+memory+' memory';
  const sourceUse = data.description.en;
  const [sourceLimit, sourceVerify] = data.weaknesses.en;
  if (data.weaknesses.en.length !== 2 || data.strengths.en.length !== 2
      || data.tag.en !== sourceFact || data.hero_d.en !== sourceFact
      || data.strengths.en[0] !== sourceFact || data.strengths.en[1] !== sourceUse
      || paragraphs.length !== 4 || paragraphs[0] !== data.name.en+' — '+sourceFact
      || paragraphs[1] !== sourceUse || paragraphs[2] !== sourceLimit || paragraphs[3] !== sourceVerify) {
    throw Error('Server body requires review: '+record.slug);
  }
  const names = localizedNames(data.name.en, 'server');
  for (const key of ['name','tag','hero_d','description','body','strengths','weaknesses']) data[key] = { ...data[key] };
  data.specs = data.specs.map(spec => ({ ...spec, label: { ...spec.label } }));
  for (const [index, locale] of locales.entries()) {
    data.name[locale] = names[index];
    for (const spec of data.specs) {
      spec.label[locale] = translate(spec.label.en, locale);
      spec[locale] = serverSpec(spec.en, locale);
    }
    const [cpu, mem, rack] = data.specs.map(spec => spec[locale]);
    const fact = [
      rack+', '+cpu+', память: '+mem,
      rack+', '+cpu+', yaddaş: '+mem,
      rack+', '+cpu+', mémoire : '+mem,
      rack+'، '+cpu+'، الذاكرة: '+mem,
    ][index];
    const use = translate(sourceUse, locale);
    const limit = translate(sourceLimit, locale);
    const verify = translate(sourceVerify, locale);
    data.tag[locale] = data.hero_d[locale] = fact;
    data.description[locale] = use;
    data.body[locale] = [data.name[locale]+' — '+fact, use, limit, verify].join('\n\n');
    data.strengths[locale] = [fact, use];
    data.weaknesses[locale] = [limit, verify];
  }
}

function localizeEquipment(record) {
  if (record.kind === 'server') return localizeServer(record);
  if (record.kind === 'part' && record.data.category === 'storage') return;
  if (record.kind !== 'part' || !Object.hasOwn(nameFormats, record.data.category)) {
    throw Error('Equipment category requires review: '+record.slug);
  }
  localizePart(record);
}

module.exports = { localizeEquipment };
