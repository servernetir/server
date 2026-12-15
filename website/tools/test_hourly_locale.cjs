const assert = require('node:assert/strict');
const api = require('../public/assets/js/hourly-explorer.js');
for (const [lang, locale] of Object.entries({fa:'fa-IR', en:'en-GB', tr:'tr-TR', az:'az-AZ', ru:'ru-RU', fr:'fr-FR', ar:'ar-EG'})) {
  assert.equal(api.numberLocale(lang), locale);
  const fmt = new Intl.NumberFormat(api.numberLocale(lang), {minimumFractionDigits:2});
  assert.equal(fmt.format(1234.5), new Intl.NumberFormat(locale, {minimumFractionDigits:2}).format(1234.5));
}
assert.equal(api.numberLocale('invalid'), 'en-GB');
assert.equal(api.normalize('  سرور ۱۲۳ '), 'سرور 123');
assert.equal(api.normalize('٤٥٦٧٨٩٠'), '4567890');
assert.equal(api.search(['4 GB', '8 GB'], '۸', x => x).length, 1);
assert.deepEqual(api.quote({hourly:25,monthly:200}, 4, 2), {total:100, credit:50, monthly:200, breakEven:8});
