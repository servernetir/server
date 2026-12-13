(function () {
  'use strict';
  // Search keys only: catalogue display, resource filters and SKUs remain intact.
  function foldSearchText(value) {
    return value.toLocaleLowerCase().replace(/[\u0660-\u0669\u06f0-\u06f9]/g, function (digit) {
      var code=digit.charCodeAt(0);
      return String(code-(code>=0x06f0?0x06f0:0x0660));
    }).replace(/\u0643/g, '\u06a9').replace(/\u064a/g, '\u06cc');
  }
  document.querySelectorAll('[data-vps-catalog]').forEach(function (root) {
    var form=root.querySelector('[data-vps-filters]'); if(!form)return;
    var tbody=root.querySelector('tbody'), rest=root.querySelector('template[data-vps-rest]');
    // Rows past the first page ship inside a <template>: they cost no layout or
    // image requests until a filter, a sort or "more" actually shows them.
    var rows=Array.from(tbody.querySelectorAll('[data-vps-row]'));
    if(rest){rows=rows.concat(Array.from(document.importNode(rest.content,true).querySelectorAll('[data-vps-row]')));}
    var search=root.querySelector('[data-vps-search]'),country=root.querySelector('[data-vps-country]'),city=root.querySelector('[data-vps-city]');
    var cpu=root.querySelector('[data-vps-cpu]'),ram=root.querySelector('[data-vps-ram]'),traffic=root.querySelector('[data-vps-traffic]');
    var billing=root.querySelector('[data-vps-billing]'),sort=root.querySelector('[data-vps-sort]'),more=root.querySelector('[data-vps-more]');
    var count=root.querySelector('[data-vps-count]'),empty=root.querySelector('[data-vps-empty]'),limit=50;
    var text=new Map(rows.map(function(r){return [r,foldSearchText(r.textContent)];}));
    function draw(reset){
      if(reset)limit=50;
      var selectedCountry=country?country.value:'', q=foldSearchText(search.value.trim());
      Array.from(city.options).forEach(function(o){o.hidden=!!(o.value&&selectedCountry&&o.dataset.country!==selectedCountry);});
      if(city.selectedOptions[0]&&city.selectedOptions[0].hidden)city.value='';
      var matched=rows.filter(function(r){return (!selectedCountry||r.dataset.country===selectedCountry)&&(!city.value||r.dataset.city===city.value)&&(!q||text.get(r).includes(q))&&(!cpu.value||r.dataset.cpu===cpu.value)&&(!ram.value||r.dataset.ram===ram.value)&&(!traffic||!traffic.value||r.dataset.unmetered==='1')&&(!billing.value||(billing.value==='hourly'?Number(r.dataset.hourly)>0:Number(r.dataset.hourly)===0));});
      var key=sort.value;
      matched.sort(function(a,b){var x=Number(a.dataset[key]),y=Number(b.dataset[key]);if(key==='hourly'){x=x||Infinity;y=y||Infinity;}return x-y||Number(a.dataset.monthly)-Number(b.dataset.monthly);});
      var shown=matched.slice(0,limit);
      shown.forEach(function(r){r.hidden=false;});
      tbody.replaceChildren.apply(tbody,shown);
      var number=new Intl.NumberFormat(document.documentElement.lang||'fa');
      count.textContent=(count.getAttribute('data-vps-count-template')||':shown / :total').replace(':shown',number.format(matched.length)).replace(':total',number.format(rows.length));
      empty.hidden=matched.length>0;more.hidden=matched.length<=limit;
    }
    form.addEventListener('submit',function(e){e.preventDefault();});
    form.addEventListener('input',function(){draw(true);});form.addEventListener('change',function(){draw(true);});
    more.addEventListener('click',function(){limit+=50;draw(false);});draw(true);
  });
}());
