/* Exercise progressive enhancement without browser dependencies. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname, '../resources/views/partials/compute-choice.blade.php'), 'utf8');
const script = source.split('<script>')[1].split('</script>')[0];
const buttons = ['2','4','8'].map(snHours => ({
  dataset: {snHours},
  setAttribute(name, val) { this[name] = val; },
  closest() { return this; }
}));
const items = Array.from({length: 12}, (_, i) => ({dataset: {snPeriod: buttons[i%3].dataset.snHours}}));
const controls = {
  hidden: true,
  parentElement: {querySelectorAll: () => items},
  querySelectorAll: () => buttons,
  addEventListener(name, callback) { this[name] = callback; }
};
vm.runInNewContext(script, {document: {querySelector: () => controls}});
function check(period) {
  assert.equal(controls.hidden, false);
  for (const b of buttons) assert.equal(b['aria-pressed'], String(b.dataset.snHours === period));
  for (const item of items) assert.equal(item.hidden, item.dataset.snPeriod !== period);
}
check('2');
for (const target of buttons.slice().reverse()) {
  controls.click({target});
  check(target.dataset.snHours);
}
