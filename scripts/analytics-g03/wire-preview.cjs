'use strict';
// Offline fixture wire serializer. No runtime import, consent, sender or Google receipt.
function previewWire(input) {
  const block=reason=>({status:'blocked',reason});
  const nn=n=>Number.isSafeInteger(n)&&n>=0;
  const exact=(obj,keys)=>obj!==null&&typeof obj==='object'&&!Array.isArray(obj)&&Object.keys(obj).sort().join(',')===keys.slice().sort().join(',');
  const identity=(s,prefix)=>typeof s==='string'&&new RegExp('^'+prefix+':[1-9][0-9]{0,15}$').test(s)&&BigInt(s.split(':')[1])<=BigInt(Number.MAX_SAFE_INTEGER);
  const dollars=c=>{
    const n=c/100, token=JSON.stringify(n), m=/^([0-9]+)(?:\.([0-9]{1,2}))?$/.exec(token);
    return m&&BigInt(m[1])*100n+BigInt((m[2]||'').padEnd(2,'0'))===BigInt(c)?n:null;
  };
  if(!exact(input,['status','transaction_id','currency','value_cents','tax_cents','items'])||input.status!=='preview_only')return block('projection_required');
  if(input.currency!=='USD'||!identity(input.transaction_id,'invoice')||!nn(input.value_cents)||input.value_cents===0||!nn(input.tax_cents))return block('invalid_projection');
  if(!Array.isArray(input.items)||!input.items.length||input.items.length>200)return block('invalid_items');
  const value=dollars(input.value_cents),tax=dollars(input.tax_cents);
  if(value===null||tax===null)return block('decimal_precision_loss');
  const items=[],seen=new Map();let total=0n;
  for(const item of input.items){
    if(!exact(item,['item_id','quantity','price_cents'])||!identity(item.item_id,'invoice_item')||!nn(item.quantity)||item.quantity===0||!nn(item.price_cents))return block('invalid_item');
    const price=dollars(item.price_cents);
    if(price===null)return block('decimal_precision_loss');
    const prior=seen.get(item.item_id);
    if(prior){
      if(prior.count!==1||Math.abs(prior.price-item.price_cents)!==1||BigInt(prior.quantity)+BigInt(item.quantity)>BigInt(Number.MAX_SAFE_INTEGER))return block('invalid_split_item');
      prior.count++;
    }else seen.set(item.item_id,{count:1,price:item.price_cents,quantity:item.quantity});
    total+=BigInt(item.quantity)*BigInt(item.price_cents);
    items.push({item_id:item.item_id,price,quantity:item.quantity});
  }
  if(total!==BigInt(input.value_cents))return block('item_value_mismatch');
  return {status:'wire_preview_only',messages:[{ecommerce:null},{event:'purchase',ecommerce:{transaction_id:input.transaction_id,currency:'USD',value,tax,items}}]};
}
module.exports={previewWire};
