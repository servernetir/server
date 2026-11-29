<div class="wt-single">
  <input type="number" id="y-in" class="wt-input-lg" placeholder="1024" step="any" dir="ltr">
</div>
<div class="wt-fields" style="border:0;padding-top:14px">
  <label class="wt-range">{{ __('ui.wt_from') }}
    <select id="y-unit" class="wt-select">
      <option value="0">B</option><option value="1">KiB</option><option value="2" selected>MiB</option>
      <option value="3">GiB</option><option value="4">TiB</option><option value="5">PiB</option>
    </select>
  </label>
  <label class="wt-chk"><input type="checkbox" id="y-si"> {{ __('ui.wt_si') }}</label>
</div>
<div class="wt-out-box" id="y-out" style="margin-top:16px"></div>
<script>
(function () {
  const $ = id => document.getElementById(id);
  const locale = @json(app()->getLocale());
  const binary = ['B','KiB','MiB','GiB','TiB','PiB'];
  const decimal = ['B','kB','MB','GB','TB','PB'];
  function run() {
    const si = $('y-si').checked;
    const units = si ? decimal : binary;
    Array.from($('y-unit').options).forEach((option, i) => { option.textContent = units[i]; });
    const v = parseFloat($('y-in').value);
    if (isNaN(v)) { $('y-out').innerHTML=''; return; }
    const base = si ? 1000 : 1024;
    const bytes = v * Math.pow(base, +$('y-unit').value);
    $('y-out').innerHTML = units.map((u,i) => {
      const n = bytes / Math.pow(base, i);
      const s = n >= 1000 ? n.toFixed(2) : n >= 1 ? n.toFixed(3) : n.toPrecision(4);
      return '<div class="wt-out-row"><span>'+u+'</span><b dir="ltr">'+Number(s).toLocaleString(locale)+'</b></div>';
    }).join('');
  }
  ['y-in','y-unit','y-si'].forEach(id => $(id).addEventListener('input', run));
  $('y-unit').addEventListener('change', run);
  run();
})();
</script>
