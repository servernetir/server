/* Administrator-only. External statements are read in this page, never posted or persisted. */
(function () {
    'use strict';
    const headers = [
        'ref_id,bank_reference,gross_irr,fee_irr',
        'bank_reference,date,credit_irr',
        'invoice,tax_id,gross_irr,tax_irr,status',
        'tax_id,gross_irr,tax_irr,status,class',
        'key,deadline,principal_irr,penalty_irr,paid_irr'
    ];
    const digits = s => String(s ?? '').replace(/[۰-۹٠-٩]/g, c => String(c.charCodeAt(0) & 15));
    const key = s => /^[A-Za-z0-9][A-Za-z0-9._:/-]{0,149}$/.test(s);
    const money = s => /^\d{1,18}$/.test(s);
    const taxId = s => /^[0-9A-Za-z]{22}$/.test(s);
    const pair = (a,b) => money(a) && money(b) && BigInt(a) > BigInt(b);
    const state = s => ['accepted','system','pending','rejected','void','review'].includes(s);
    const payable = s => s === 'accepted' || s === 'system';
    const day = s => /^20\d\d-\d\d-\d\d$/.test(s) && Number.isFinite(Date.parse(s)) && new Date(s).toISOString().slice(0,10) === s;
    const valid = [
        ([a,b,c,d]) => key(a) && key(b) && pair(c,d),
        ([a,b,c]) => key(a) && day(b) && money(c) && BigInt(c)>0n,
        ([a,b,c,d,e]) => key(a) && taxId(b) && pair(c,d) && state(e),
        ([a,b,c,d,e]) => taxId(a) && pair(b,c) && state(d) && ['eligible','asset','private','review'].includes(e),
        ([a,b,c,d,e]) => key(a) && (b==='-' || day(b)) && [c,d,e].every(money) && BigInt(c)+BigInt(d)>=BigInt(e)
    ];
    function parse(raw, i) {
        if(typeof raw !== 'string'||raw.length>2000000) throw Error(String(i+1));
        if(!raw.trim()) return [];
        const lines=raw.trim().split(/\r?\n/);
        if(lines.length>10001 || lines.shift().replace(/\t/g,',')!==headers[i] || !lines.length) throw Error(String(i+1));
        return lines.map((s,n)=>{
            const r=s.split(s.includes('\t')?'\t':',').map(v=>digits(v.trim()));
            if(r.length!==headers[i].split(',').length || !valid[i](r)) throw Error((i+1)+' / '+(n+2));
            if(i===2 || i===3) r[3-i]=r[3-i].toUpperCase();
            return r;
        });
    }
    function unique(rows,field) {
        const m=new Map();
        for(const row of rows) {
            const id=String(row[field]??'').trim();
            if(id) m.set(id,m.has(id)?null:row);
        }
        return m;
    }
    function reconcile(payments,bills,files,today) {
        if(!Array.isArray(payments)||!Array.isArray(bills)||files.length!==5||!day(today)) throw Error('format');
        const [settlements,credits,sales,purchases,debts]=files.map(parse);
        const refs=unique(payments,'ref_id'), parts=unique(payments,'invoice'), bank=unique(credits,0);
        const byReceipt=unique(settlements,0), tax=unique(sales,0), invoices=unique(bills,'invoice');
        const taxKeys=unique([...sales.map(r=>[r[1]]),...purchases.map(r=>[r[0]])],0);
        const batches=new Map(), paid=new Set(), traced=new Set(), links=new Set();
        const lines=[];
        const log=(reason,ref)=>lines.push([reason,String(ref||'–')]);
        let funded=0n,received=0n,saleVat=0n,inputVat=0n,applied=0n,net=0n,open=0n;
        for(const [ref,id,gross,fee] of settlements) {
            const p=refs.get(ref),b=bank.get(id);
            const batch=batches.get(id)||{ok:true,amount:0n};
            batch.ok=Boolean(batch.ok&&p&&b&&byReceipt.get(ref)&&p.status==='unmatched'&&money(p.gross_irr)&&
                money(p.fee_irr)&&BigInt(gross)===BigInt(p.gross_irr)&&BigInt(fee)===BigInt(p.fee_irr)&&
                day(p.paid_tehran?.slice(0,10))&&b[1]>=p.paid_tehran.slice(0,10));
            batch.amount+=BigInt(gross)-BigInt(fee);
            batches.set(id,batch);
            if(!p)log(0,ref);
        }
        for(const [id,batch] of batches) {
            if(batch.ok && batch.amount===BigInt(bank.get(id)[2])) {
                paid.add(id);
                net+=batch.amount;
            } else log(1,id);
        }
        for(const [id] of credits) if(!batches.has(id))log(1,id);
        for(const [bill,id,gross,vat,status] of sales) {
            const b=invoices.get(bill);
            if(b&&b.status==='paid'&&b.kind!=='topup'&&tax.get(bill)&&taxKeys.get(id)&&payable(status)
                &&money(b.gross_irr)&&money(b.tax_irr)&&BigInt(b.gross_irr)===BigInt(gross)&&BigInt(b.tax_irr)===BigInt(vat)) {
                traced.add(bill);
                applied+=BigInt(vat);
            } else log(2,bill);
        }
        for(const b of bills) {
            if(b.status!=='paid'||b.kind==='topup')continue;
            if(!money(b.tax_irr)||!money(b.gross_irr)||!invoices.get(b.invoice)) { log(3,b.invoice);continue; }
            saleVat+=BigInt(b.tax_irr);
            if(!tax.has(b.invoice))log(3,b.invoice);
        }
        for(const p of payments) {
            if(!money(p.gross_irr)) throw Error('amount');
            const ref=p.ref_id,row=byReceipt.get(ref),b=invoices.get(p.invoice);
            received+=BigInt(p.gross_irr);
            const settled=Boolean(row&&refs.get(ref)&&paid.has(row[1]));
            if(!settled) log(4,ref);
            if(String(p.advance)==='1') {
                funded+=BigInt(p.gross_irr);
                if(p.invoice_status!=='paid')log(5,ref);
                continue;
            }
            if(!b||!p.invoice||p.invoice_status!=='paid'||b.status!=='paid'||!parts.get(p.invoice)||
                String(p.paid_parts)!=='1'||!money(b.gross_irr)||BigInt(b.gross_irr)!==BigInt(p.gross_irr)) {
                log(5,ref);continue;
            }
            if(settled&&traced.has(p.invoice)) {
                links.add(ref);
                log(6,ref+' → '+row[1]+' → '+p.invoice+' → '+tax.get(p.invoice)[1]);
            }
        }
        for(const [id,,vat,status,group] of purchases) {
            if(taxKeys.get(id)&&payable(status)&&group==='eligible') inputVat+=BigInt(vat);
            else log(7,id);
        }
        const keys=unique(debts,0);
        for(const [id,due,principal,penalty,amount] of debts) {
            if(!keys.get(id)) throw Error('5 / '+id);
            const left=BigInt(principal)+BigInt(penalty)-BigInt(amount);
            open+=left;
            if(left)log(due==='-'?8:due<today?9:Date.parse(due)-Date.parse(today)<=7*864e5?10:11,id+' · '+due+' · '+left);
        }
        return {stats:[payments.length,received,funded,credits.length&&settlements.length?net:null,
            saleVat,sales.length?applied:null,purchases.length?inputVat:null,
            purchases.length&&sales.length?applied-inputVat:null,
            traced.size,links.size,debts.length?open:null],lines};
    }
    if(typeof module!=='undefined'&&module.exports)module.exports={reconcile,parse,headers};
    if(typeof document==='undefined')return;
    const root=document.querySelector('[data-tax-room]');
    if(!root)return;
    const locales = {
    "fa": [
        "مدیریت مالیات و سامانهٔ مؤدیان",
        "فایل‌های استانداردشده را برای همین بازه انتخاب کنید. همهٔ ارقام به ریال، تاریخ‌ها میلادی و شناسه‌ها متنی باشند. فایل‌ها فقط در این صفحه پردازش می‌شوند.",
        "تسویهٔ زرین‌پال|گردش بستانکار ملت|فروش مؤدیان|خرید مؤدیان|بدهی و سررسید",
        "تعداد دریافت|ناخالص زرین‌پال|شارژ و اعتبار|خالص منطبق با بانک|مالیات فاکتورهای پرداخت‌شده|مالیات فروش تطبیق‌یافته|اعتبار خرید انتخابی|تفاضل دو مبلغ تطبیقی|تطبیق فروش|تطبیق کامل چهار منبع|بدهی باز",
        "شناسهٔ پرداخت|مغایرت بانک|مغایرت فروش|فاکتور بدون تطبیق|تسویهٔ نامشخص|بررسی رابطه با فاکتور|زنجیرهٔ منطبق|خرید نیازمند بررسی|فاقد تاریخ|سررسید گذشته|تا ۷ روز|سررسید بعدی",
        "خروجی بررسی",
        "نتیجه بر اساس فایل‌های انتخابی است. خط تیره یعنی داده کافی نیست. تفاضل، مبلغ قبض نیست. هیچ اظهارنامه یا سندی ثبت نمی‌شود.",
        "فقط برای خرید مستند و قابل کسر، گزینهٔ eligible را بگذارید. برای مهلت نامعلوم از - استفاده کنید. هشدارها هنگام بررسی محاسبه می‌شوند.",
        "قالب فایل",
        "همهٔ دریافت‌ها و فاکتورهای داخلی در بازه بررسی می‌شوند. برای تطبیق کامل هر سه فایل اول لازم است.",
        "شناسهٔ شرکت را با مبدأ اسناد کنترل کنید. طبق نمونه، هر ردیف تسویه را با مرجع واریز بانک و هر فروش را با شماره فاکتور داخلی وارد کنید.",
        "ساختار ورودی، ریال، تاریخ و نشست ورود را بررسی کنید."
    ],
    "en": [
        "Tax and taxpayer portal",
        "Choose normalized files for this period. Use IRR, Gregorian dates and text IDs. Files stay in this page.",
        "Zarinpal settlement|Mellat credits|Portal sales|Portal purchases|Debt and due dates",
        "Receipts|Gross payments|Wallet advances|Matched net deposits|Paid invoice VAT|Matched sales VAT|Selected input VAT|Matched difference|Sales matches|Four-way matches|Open balance",
        "Payment reference|Bank mismatch|Sales mismatch|Unlinked invoice|Unverified settlement|Check invoice link|Matched chain|Review purchase|Undated|Overdue|Due in 7 days|Later",
        "Download report",
        "Based on selected files. A dash means insufficient data. The difference is not a bill. No filing or posting.",
        "Use eligible only for supported deductible inputs. Mark unknown dates with -. Alerts are calculated on review.",
        "Template",
        "All internal payments and invoices in the period are reviewed. The first three files are required for full matching.",
        "Verify the company on each source. Supply the bank reference for each settlement row and the internal invoice number for each sale.",
        "Check file format, IRR values, dates and session."
    ],
    "tr": [
        "Vergi ve mükellef portalı",
        "Döneme ait dosyaları seçin. IRR, Miladi tarih ve metin kimlikleri kullanın. Dosyalar bu sayfada kalır.",
        "Zarinpal mutabakatı|Mellat girişleri|Portal satışları|Portal alımları|Borç ve vade",
        "Tahsilat|Brüt|Cüzdan kredisi|Eşleşen net|Ödenmiş fatura KDV|Eşleşen KDV|Seçilen girdi KDV|Eşleşme farkı|Eşleşen satış|Dört kaynak|Açık borç",
        "Ödeme kodu|Banka farkı|Satış farkı|Eksik fatura|Mutabakat eksik|Faturayı incele|Tam eşleşme|Alımı incele|Tarihsiz|Gecikmiş|7 gün içinde|Daha sonra",
        "Raporu indir",
        "Tire eksik veridir. Fark ödeme tutarı değildir. Beyan ve kayıt yapılmaz.",
        "Yalnız belgeli indirilebilir alımlar için eligible kullanın. Bilinmeyen tarih için - yazın. Uyarılar inceleme anında hesaplanır.",
        "Şablon",
        "Tam eşleşme için ilk üç dosya gereklidir.",
        "Şirketi doğrulayın. Her ödeme için banka referansı ve her satış için iç fatura numarası gerekir.",
        "Dosyayı, tarihi, IRR ve oturumu kontrol edin."
    ],
    "ar": [
        "الضريبة وبوابة المكلفين",
        "اختر ملفات الفترة بالريال الإيراني والتاريخ الميلادي ومعرفات نصية. تبقى الملفات في الصفحة.",
        "تسوية زرين بال|إيداعات ملت|مبيعات البوابة|مشتريات البوابة|الدين والاستحقاق",
        "الدفعات|الإجمالي|شحن المحفظة|الصافي المطابق|ضريبة الفواتير المدفوعة|ضريبة البيع المطابق|ضريبة الشراء المحدد|الفرق|مبيعات مطابقة|مطابقة رباعية|الدين",
        "مرجع الدفع|اختلاف البنك|اختلاف البيع|فاتورة غير مرتبطة|تسوية ناقصة|راجع الفاتورة|مطابقة كاملة|راجع الشراء|بلا تاريخ|متأخر|خلال ٧ أيام|لاحقاً",
        "تنزيل التقرير",
        "الشرطة تعني نقص البيانات. الفرق ليس فاتورة. لا يتم الإرسال أو التسجيل.",
        "اختر eligible للمشتريات الموثقة القابلة للخصم فقط. استخدم - للتاريخ المجهول. التنبيهات عند المراجعة.",
        "نموذج",
        "الملفات الثلاثة الأولى لازمة للمطابقة الكاملة.",
        "تحقق من الشركة. أدخل المرجع البنكي لكل دفعة ورقم الفاتورة الداخلية لكل بيع.",
        "تحقق من الملف والمبالغ والتاريخ والجلسة."
    ],
    "ru": [
        "Налоги и кабинет налогоплательщика",
        "Выберите файлы за период. Используйте IRR, григорианские даты и текстовые коды. Файлы остаются на странице.",
        "Выплаты Zarinpal|Поступления Mellat|Продажи|Покупки|Долг и сроки",
        "Платежи|Валовая сумма|Авансы|Сверено с банком|НДС оплаченных счетов|НДС продаж|Входной НДС|Разница|Продажи сверены|Четыре источника|Долг",
        "Код платежа|Расхождение банка|Продажа|Нет связи|Не сверено|Проверить счёт|Совпадение|Проверить покупку|Без даты|Просрочено|До 7 дней|Позже",
        "Скачать отчёт",
        "Прочерк означает нехватку данных. Разница не является счётом. Ничего не отправляется.",
        "Только подтверждённые вычеты помечайте eligible. Неизвестная дата — дефис. Сроки проверяются при расчёте.",
        "Шаблон",
        "Для полной сверки нужны первые три файла.",
        "Проверьте компанию. Для каждой выплаты укажите банковский код, для продажи — номер внутреннего счёта.",
        "Проверьте файл, суммы, даты и вход."
    ],
    "az": [
        "Vergi və ödəyici portalı",
        "Dövr üzrə IRR məbləğli, miladi tarixli və mətn kodlu faylları seçin. Fayllar səhifədə qalır.",
        "Zarinpal hesablaşması|Mellat mədaxili|Satış|Alış|Borc və vaxt",
        "Ödəniş|Ümumi|Balans artımı|Xalis uyğun|Ödənən ƏDV|Uyğun satış ƏDV|Seçilmiş alış ƏDV|Fərq|Satış sayı|Dörd mənbə|Açıq borc",
        "Kod|Bank fərqi|Satış fərqi|Əlaqəsiz faktura|Hesablaşma yoxdur|Fakturanı yoxla|Uyğundur|Alışı yoxla|Tarixsiz|Gecikmiş|7 gün|Sonra",
        "Hesabatı endir",
        "Tire natamam məlumatdır. Fərq hesab deyil. Məlumat göndərilmir.",
        "Yalnız sənədli çıxılan alışlara eligible yazın. Tarix bilinmirsə - qoyun. Xəbərdarlıq yoxlama zamanı hesablanır.",
        "Nümunə",
        "Tam yoxlama üçün ilk üç fayl lazımdır.",
        "Şirkəti yoxlayın. Ödəniş üçün bank kodunu, satış üçün daxili faktura nömrəsini daxil edin.",
        "Faylı, tarixi, məbləği və sessiyanı yoxlayın."
    ],
    "fr": [
        "Fiscalité et portail fiscal",
        "Choisissez les fichiers de la période. Utilisez IRR, dates grégoriennes et identifiants texte. Traitement dans la page.",
        "Règlements Zarinpal|Crédits Mellat|Ventes|Achats|Dette et échéances",
        "Encaissements|Brut|Avances|Net rapproché|TVA factures payées|TVA ventes rapprochées|TVA achats retenus|Écart|Ventes rapprochées|Quatre sources|Dette",
        "Référence|Écart bancaire|Écart vente|Facture isolée|Règlement à vérifier|Vérifier facture|Concordance|Vérifier achat|Sans date|En retard|Sous 7 jours|Plus tard",
        "Télécharger",
        "Le tiret indique une donnée manquante. L’écart ne vaut pas avis de paiement. Aucun envoi.",
        "Réservez eligible aux achats justifiés et déductibles. Date inconnue indiquée par -. Alertes lors du contrôle.",
        "Modèle",
        "Les trois premiers fichiers sont nécessaires au rapprochement complet.",
        "Vérifiez la société. Indiquez la référence bancaire pour chaque règlement et le numéro interne pour chaque vente.",
        "Vérifiez le fichier, les montants, les dates et la session."
    ]
};
    const lang=document.documentElement.lang.split('-')[0];
    const [title,note,fileLabels,metrics,issues,save,limit,help,template,required,linkHelp,invalid]=locales[lang]||locales.en;
    const d=root.dataset;
    const labels=metrics.split('|'),reasons=issues.split('|');
    const el=(parent,tag,value,css)=>{
        const node=document.createElement(tag);
        if(css)node.className=css;
        if(value!=null)node.textContent=value;
        parent.append(node);
        return node;
    };
    function download(name,txt) {
        const a=document.createElement('a');
        const url=URL.createObjectURL(new Blob(['\uFEFF',txt],{type:'text/plain;charset=utf-8'}));
        a.download=name;a.href=url;a.click();
        setTimeout(()=>URL.revokeObjectURL(url),2000);
    }
    const button=(parent,name,act)=>{
        const b=el(parent,'button',name,'ad-btn');b.type='button';b.addEventListener('click',act);return b;
    };
    root.querySelector('h3').textContent=title;
    const jump=document.querySelector('[data-tax-jump]');
    if(jump)jump.textContent=title;
    el(root,'p',d.period+' · '+note);
    el(root,'p',required+' '+linkHelp);
    const grid=el(root,'div',null,'fc-columns');
    const inputs=headers.map((h,i)=>{
        const card=el(grid,'div',null,'fc-panel');
        const label=el(card,'label',(i+1)+' · '+fileLabels.split('|')[i]);
        const example=el(label,'small',h);
        example.dir='ltr';example.style.overflowWrap='anywhere';
        const input=el(label,'input',null,'ad-input');
        input.type='file';input.accept='.csv,.tsv,.txt';input.style.cssText='max-width:100%;width:100%;box-sizing:border-box;margin-block:8px';
        if(i===2||i===3)el(card,'small','status = accepted / system / pending / rejected / void / review').dir='ltr';
        if(i===3)el(card,'small','class = eligible / review / asset / private').dir='ltr';
        if(i===4||i===1)el(card,'small','YYYY-MM-DD').dir='ltr';
        button(card,template+' CSV',()=>download('review-'+(i+1)+'.csv',h+'\r\n'));
        return input;
    });
    el(root,'p',help);
    const controls=el(root,'div',null,'fc-actions');
    const out=el(root,'div');out.setAttribute('aria-live','polite');
    el(root,'p',limit,'fc-warn');
    let report='';
    const clear=()=>{report='';out.replaceChildren();exportBtn.hidden=true;exportBtn.disabled=true;};
    async function read(path) {
        const url=new URL(path,location.href);
        if(url.origin!==location.origin)throw Error('origin');
        const response=await fetch(url,{credentials:'same-origin',cache:'no-store',redirect:'error',headers:{Accept:'application/json'}});
        if(!response.ok||!response.headers.get('content-type')?.includes('application/json'))throw Error('feed');
        return response.json();
    }
    const go=button(controls,d.run,async()=>{
        clear();go.disabled=true;inputs.forEach(x=>x.disabled=true);out.textContent=d.busy;
        try {
            const files=await Promise.all(inputs.map(async(x,i)=>{
                const f=x.files[0];if(!f)return '';
                if(f.size>2000000||!f.size)throw Error(String(i+1));
                const text=await f.text();
                if(!text.trim())throw Error(String(i+1));return text;
            }));
            const [payments,bills]=await Promise.all([read(d.pay),read(d.bills)]);
            const {stats,lines}=reconcile(payments,bills,files,d.today);
            out.replaceChildren();
            const kpis=el(out,'div',null,'fc-kpis');kpis.style.marginBlock='12px';
            const format=new Intl.NumberFormat(lang);
            const summary=stats.map((v,i)=>{
                const card=el(kpis,'div');
                el(card,'span',labels[i]+([0,8,9].includes(i)?'':' · IRR'));
                el(card,'strong',v===null?'—':format.format(v)).dir='ltr';
                return labels[i]+'\t'+(v===null?'—':String(v));
            });
            for(const i of [9,10,8,11,0,1,2,3,4,5,7,6]) {
                const subset=lines.filter(l=>l[0]===i).map(l=>l[1]);
                if(!subset.length)continue;
                const detail=el(out,'details',null,'fc-compare');
                detail.open=i===9||i===10;
                el(detail,'summary',reasons[i]+' · '+format.format(subset.length));
                const list=el(detail,'pre',subset.join('\n'));
                list.style.cssText='white-space:pre-wrap;overflow-wrap:anywhere;max-height:250px;overflow:auto';
                list.dir='ltr';
            }
            report=[title,d.period,limit,'IRR',...summary,...lines.map(([i,x])=>reasons[i]+'\t'+x)].join('\r\n');
            exportBtn.hidden=false;exportBtn.disabled=false;
        }catch(e){clear();out.textContent=invalid+(/^[1-5]( \/ [0-9]+)?$/.test(e.message)?' · '+e.message:'');}
        finally{go.disabled=false;inputs.forEach(x=>x.disabled=false);}
    });
    const exportBtn=button(controls,save,()=>{if(report)download('tax-review-'+d.today+'.txt',report);});
    inputs.forEach(x=>x.addEventListener('change',clear));
    clear();
})();
