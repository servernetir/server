"""Assemble initial catalog records from validated, private technical rows. Does not connect to a store."""
import json,re,sys,hashlib
from pathlib import Path
LANG='fa en tr az ru fr ar'.split()
def loc(s):
 a=s.split('|')
 assert len(a)==7,s
 return dict(zip(LANG,a))
N={k:loc(v) for k,v in dict(
cpu='پردازنده|Processor|İşlemci|Prosessor|Процессор|Processeur|معالج',
ram='رم|Memory|Bellek|Yaddaş|Память|Mémoire|ذاكرة',
chassis='سرور و شاسی|Server platform|Sunucu platformu|Server platforması|Платформа сервера|Plateforme serveur|منصة خادم',
psu='پاور|Power supply|Güç kaynağı|Enerji bloku|Блок питания|Alimentation|مزود طاقة',
raid='کنترلر ذخیره‌سازی|Storage controller|Depolama denetleyicisi|Yaddaş kontrolleri|Контроллер хранения|Contrôleur de stockage|وحدة تحكم التخزين',
disk='ذخیره‌ساز|Storage drive|Depolama sürücüsü|Yaddaş diski|Накопитель|Disque|وحدة تخزين',
gpu='کارت گرافیک|GPU|Ekran kartı|Videokart|Видеокарта|Carte graphique|بطاقة رسومات',
storage='استوریج|Storage system|Depolama sistemi|Saxlama sistemi|Система хранения|Système de stockage|نظام تخزين',
nic='آداپتور شبکه|Network adapter|Ağ adaptörü|Şəbəkə adapteri|Сетевой адаптер|Carte réseau|بطاقة شبكة',
other='قطعه سرور|Server component|Sunucu bileşeni|Server hissəsi|Комплектующая|Composant serveur|قطعة خادم',
cooling='خنک‌کننده|Cooling|Soğutma|Soyutma|Охлаждение|Refroidissement|تبريد',
cable='کابل|Cable|Kablo|Kabel|Кабель|Câble|كبل',
caddy='تجهیزات نصب دیسک|Drive hardware|Disk montajı|Disk montajı|Монтаж диска|Montage de disque|تركيب الأقراص',
rail='ریل سرور|Rack rail|Sunucu rayı|Server relsi|Рельсы|Rail de baie|سكة الرف',
sfp='ماژول شبکه|Network module|Ağ modülü|Şəbəkə modulu|Сетевой модуль|Module réseau|وحدة شبكة',
riser='رایزر|Riser|Yükseltici kart|Riser kartı|Райзер|Carte riser|بطاقة رفع',
label='مدل|Model|Model|Model|Модель|Modèle|الطراز',
pn='پارت‌نامبر|Part number|Parça numarası|Hissə nömrəsi|Артикул|Référence|رقم القطعة',
brand='برند|Brand|Marka|Marka|Бренд|Marque|العلامة التجارية',
gen='نسل مرتبط|Platform generation|Platform nesli|Platforma nəsli|Поколение платформы|Génération|جيل المنصة',
gb='ظرفیت|Capacity|Kapasite|Tutum|Ёмкость|Capacité|السعة',
form='فرم‌فاکتور|Form factor|Form faktörü|Forma amili|Форм-фактор|Format|الشكل',
port='رابط|Interface|Arayüz|İnterfeys|Интерфейс|Interface|الواجهة',
ramtype='نوع حافظه|Memory type|Bellek türü|Yaddaş növü|Тип памяти|Type de mémoire|نوع الذاكرة',
cores='تعداد هسته|Core count|Çekirdek sayısı|Nüvə sayı|Число ядер|Nombre de cœurs|عدد الأنوية',
freq='فرکانس|Clock speed|Saat hızı|Tezlik|Частота|Fréquence|التردد',
power='توان|Power|Güç|Güc|Мощность|Puissance|القدرة',
bays='جایگاه دیسک|Drive bays|Disk yuvaları|Disk yuvaları|Отсеки дисков|Baies de disques|حجرات الأقراص',
rate='نرخ انتقال|Transfer rate|Aktarım hızı|Ötürmə sürəti|Скорость передачи|Débit|سرعة النقل',
ports='تعداد پورت|Ports|Port sayısı|Port sayı|Количество портов|Ports|عدد المنافذ',
quote='برای استعلام قیمت و زمان تأمین، تعداد و مدل کامل دستگاه را بفرستید.|Send the quantity and full system model for a price and lead time.|Fiyat ve tedarik süresi için adedi ve tam cihaz modelini iletin.|Qiymət və təchizat müddəti üçün say və tam modeli bildirin.|Для расчёта цены и срока поставки укажите количество и точную модель системы.|Indiquez la quantité et le modèle exact du système pour obtenir un prix et un délai.|أرسل الكمية وطراز الجهاز الكامل لمعرفة السعر ومدة التوريد.',
platform='راهنمای مدل|Model reference|Model kılavuzu|Model təlimatı|Справочник модели|Référence du modèle|مرجع الطراز',
).items()}
T={k:loc(t) for k,t in dict(
cpu='سوکت مادربرد و نسخهٔ BIOS را با مدل پردازنده تطبیق دهید. در سیستم دوپردازنده‌ای، مدل پردازندهٔ فعلی و نوع هیت‌سینک را هم بفرستید.|Match the CPU to the socket and BIOS. For a second socket, include the installed CPU model and heatsink type.|Soketi ve BIOS sürümünü doğrulayın. İkinci işlemci için takılı işlemciyi ve soğutucuyu belirtin.|Soketi və BIOS versiyasını yoxlayın. İkinci prosessor üçün mövcud modeli və radiatoru göstərin.|Сверьте сокет и BIOS. Для второго процессора укажите уже установленный процессор и тип радиатора.|Vérifiez le socket et le BIOS. Pour un second processeur, précisez le modèle installé et le dissipateur.|تحقق من المقبس وإصدار BIOS. عند إضافة معالج ثانٍ، حدّد المعالج الحالي ونوع المشتت.',
ram='عکس برچسب ماژول فعلی و تعداد اسلات‌های پر را بررسی کنید. نوع DIMM، رتبه و چیدمان کانال‌ها روی امکان ارتقا و سرعت نهایی اثر دارند.|Check the existing DIMM label and populated slots. Module type, rank and channel layout affect upgrade options and operating speed.|Mevcut DIMM etiketini ve dolu yuvaları inceleyin. Modül tipi, rank ve kanal düzeni çalışma hızını etkiler.|DIMM etiketini və dolu yuvaları yoxlayın. Modul növü, rank və kanal düzülüşü sürətə təsir edir.|Проверьте маркировку DIMM и занятые слоты. Тип модуля, ранг и схема каналов влияют на рабочую частоту.|Contrôlez les DIMM installées et les emplacements occupés. Le type, le rang et les canaux influent sur la vitesse.|راجع ملصق الذاكرة والفتحات المشغولة. يؤثر نوع الوحدة وترتيبها وتوزيع القنوات في السرعة.',
disk='رابط دیسک را با کنترلر و بک‌پلین تطبیق دهید. برای تعویض در آرایه، سایز کدی و اندازهٔ سکتور دیسک قبلی را هم بررسی کنید.|Match the drive interface to the controller and backplane. For array replacements, check the carrier and original sector size.|Arabirimi denetleyici ve arka panelle eşleştirin. Dizide değişim için kızak ve sektör boyutunu kontrol edin.|İnterfeysi kontroller və arxa panellə tutuşdurun. Massivdə dəyişmə üçün yuva və sektor ölçüsünü yoxlayın.|Сверьте интерфейс с контроллером и задней платой. Для замены в массиве проверьте салазки и размер сектора.|Vérifiez la compatibilité avec le contrôleur et le fond de panier. Pour un remplacement, comparez le support et la taille des secteurs.|طابق الواجهة مع وحدة التحكم واللوحة الخلفية. عند الاستبدال في مصفوفة افحص الحامل وحجم القطاع.',
chassis='شکل و تعداد جایگاه‌های دیسک را با نیاز پروژه مقایسه کنید. پیش از سفارش مشخص کنید چه پردازنده، ماژول‌های رم، کنترلر و منبع تغذیه‌ای باید همراه شاسی باشد.|Check the bay layout against your storage plan. Confirm the CPU, memory, controller and power supplies to include with the chassis.|Disk yuvalarını kontrol edin. Kasayla birlikte istediğiniz işlemci, bellek, denetleyici ve güç kaynaklarını belirtin.|Disk yuvalarını yoxlayın. Korpusa hansı prosessor, yaddaş, kontroller və enerji bloklarının daxil olacağını bildirin.|Сверьте отсеки с планом хранения. Уточните состав комплекта по процессорам, памяти, контроллеру и блокам питания.|Vérifiez les baies prévues. Précisez le processeur, la mémoire, le contrôleur et les alimentations à inclure avec le châssis.|تحقق من عدد حجرات الأقراص ومقاسها وحدد المعالج والذاكرة ووحدة التحكم ومزودات الطاقة المطلوبة مع الهيكل.',
gpu='علاوه بر حافظهٔ کارت، عرض اسلات، نوع اتصال، توان پاور و مسیر خنک‌کاری شاسی را بررسی کنید. برای نصب چند کارت، مدل رایزر را هم مشخص کنید.|Check memory, slot width, connector, power budget and airflow. For multiple GPUs, specify the riser model.|Bellek, yuva genişliği, bağlantı, güç ve hava akışını doğrulayın. Birden çok kart için riser modelini belirtin.|Yaddaşı, yuva enini, bağlantını, gücü və hava axınını yoxlayın. Bir neçə kart üçün riser modelini göstərin.|Проверьте память, ширину слота, разъёмы, питание и охлаждение. Для нескольких карт укажите райзер.|Vérifiez la mémoire, la largeur du logement, le connecteur, la puissance et la ventilation. Pour plusieurs cartes, précisez le riser.|تحقق من الذاكرة وعرض الفتحة والموصل والطاقة والتبريد. حدّد بطاقة الرفع عند تركيب عدة بطاقات.',
nic='نوع اسلات و تعداد پورت‌ها را با سرور تطبیق دهید. برای انتخاب کابل یا ماژول مناسب، مدل سوئیچ یا تجهیز طرف مقابل را هم ذکر کنید.|Match the slot and port count. Include the peer switch or device model to select a cable or transceiver.|Yuva ve port sayısını doğrulayın. Kablo veya modül seçimi için karşı cihazı belirtin.|Yuva və port sayını yoxlayın. Kabel və ya modul seçimi üçün qarşı cihazın modelini bildirin.|Сверьте слот и число портов. Для подбора кабеля или модуля укажите модель устройства на другом конце линии.|Vérifiez le format du logement et le nombre de ports. Indiquez le modèle distant pour choisir le câble ou le module.|طابق الفتحة وعدد المنافذ وحدد الجهاز المقابل لاختيار الكبل أو وحدة الإرسال.',
raid='نوع و تعداد درایوها و کانکتور بک‌پلین را بررسی کنید. برای ارتقا، مدل کنترلر فعلی و وضعیت باتری یا خازن کش را ذکر کنید.|Check drive types, drive count and backplane connector. For upgrades, include the current controller and cache protection module.|Disk türlerini, sayısını ve arka panel bağlantısını doğrulayın. Mevcut denetleyiciyi ve önbellek korumasını belirtin.|Disk növünü, sayını və arxa panel bağlantısını yoxlayın. Mövcud kontrolleri və keş qoruyucusunu bildirin.|Проверьте тип и число дисков и разъём задней платы. Укажите модель контроллера и модуль защиты кеша.|Vérifiez le type et le nombre de disques et le fond de panier. Précisez le contrôleur actuel et la protection du cache.|تحقق من نوع الأقراص وعددها وموصل اللوحة الخلفية وحدد وحدة التحكم الحالية وحماية الذاكرة المؤقتة.',
psu='توان، ولتاژ ورودی و فرم اتصال را از روی برچسب پاور فعلی تطبیق دهید. در حالت افزونه، مدل پاور دوم را هم بررسی کنید.|Check wattage, input voltage and connector against the existing PSU label. For redundancy, verify the second supply model.|Güç, giriş gerilimi ve bağlantıyı mevcut etiketten doğrulayın. Yedekli sistemlerde ikinci güç kaynağını kontrol edin.|Gücü, giriş gərginliyini və konnektoru etiketlə tutuşdurun. Ehtiyat blokun modelini yoxlayın.|Сверьте мощность, входное напряжение и разъём. Для резервирования проверьте второй блок питания.|Comparez la puissance, la tension et le connecteur avec l’étiquette actuelle. Vérifiez le second bloc en cas de redondance.|طابق القدرة وجهد الدخل والموصل مع الملصق. للتحقق من التكرار راجع طراز المزود الثاني.',
storage='برای انتخاب تجهیز، مدل سیستم ذخیره‌سازی و نوع اتصال میزبان را مشخص کنید. اقلام همراه، ظرفیت قابل استفاده و نیاز به مجوز را جداگانه استعلام کنید.|Specify the storage system and host interface. Confirm included items, usable capacity and any licence requirements.|Sistemi ve bağlantıyı belirtin. Paket içeriğini, kullanılabilir kapasiteyi ve lisans gereksinimlerini doğrulayın.|Sistemi və interfeysi bildirin. Dəst tərkibini, istifadə olunan tutumu və lisenziya tələblərini yoxlayın.|Укажите систему и интерфейс хоста. Уточните комплектацию, полезную ёмкость и лицензии.|Précisez le système et l’interface hôte. Confirmez le contenu du kit, la capacité utile et les licences.|حدد نظام التخزين وواجهة المضيف وتحقق من المحتويات والسعة المتاحة والتراخيص المطلوبة.',
other='کد روی قطعه و محل نصب آن را با شاسی مقایسه کنید. برای تشخیص نسخهٔ مناسب، عکس برچسب و نمای محل اتصال را همراه درخواست بفرستید.|Compare the label and installation point with the chassis. A photo of the label and connector helps identify the right revision.|Etiketi ve montaj yerini kasayla karşılaştırın. Doğru sürüm için etiket ve bağlantı fotoğrafını gönderin.|Etiketi və montaj yerini korpusla tutuşdurun. Uyğun versiya üçün etiket və birləşmə şəklini göndərin.|Сверьте маркировку и место установки. Фото этикетки и разъёма поможет определить нужную ревизию.|Comparez le marquage et le point de montage avec le châssis. Une photo de l’étiquette et du connecteur aide à choisir la révision.|طابق الملصق وموضع التركيب مع الهيكل وأرفق صورة الملصق والموصل لاختيار الإصدار المناسب.'
).items()}

SOURCES={'a00073551enw':'DL380 Gen12','a50006984enw':'DL360 Gen12','a50004307enw':'DL380 Gen11','a50004309enw':'DL380a Gen11','a00008180enw':'DL380 Gen10','a50002553enw':'DL380 Gen10 Plus','c04346247':'DL380 Gen9','c04123238':'DL380p Gen8'}
def convert(a):
 c,t,p,g,refs,k=a['c'],a['t'],a['p'],a['g'],a['refs'],a.get('k')
 assert t and len(t)<185 and not re.search('(?i)elvin|laptop|notebook|[<>{}]|https?:|لپ',t+p)
 assert all(r in SOURCES for r in refs)
 assert re.fullmatch('[a-z0-9-]{1,167}',a['slug'])
 attr={};specs=[];facts=[]
 def spec(label,v,show=False):
  if v and not any(i['value']['en']==v for i in specs):
   specs.append(dict(label=N[label],value=dict.fromkeys(LANG,v)))
   if show:facts.append(v)
 def take(pat):
  m=re.search(pat,t,re.I)
  return m.group(1).strip() if m else None
 if p:
  attr['part_number']=p
  spec('pn',p)
 if k:attr['kind']=k
 if refs:attr['reference_docs']=refs
 if refs:spec('platform',', '.join(SOURCES[r] for r in refs),True)
 elif g:spec('gen',' / '.join(v.title() for v in g),True)
 if c in ['disk','ram','gpu','storage']:
  v=take(r'(?<![\d.])(\d+(?:\.\d+)?)\s*(?=GB|TB)')
  if v:
   unit=take(re.escape(v)+r'\s*(GB|TB)').upper()
   spec('gb',v+' '+unit,True)
   if c!='storage':attr['gb']=round(float(v)*(1000 if unit=='TB' else 1))
 if c=='cpu':
  v=take(r'(\d+)[ -]?cores?')
  if v:spec('cores',v,False);attr['cores']=int(v)
  v=take(r'(\d+(?:\.\d+)?)\s*GHz')
  if v:spec('freq',v+' GHz',True);attr['ghz']=float(v)
 if c in ['cpu','psu','chassis']:
  v=take(r'\b(\d+)\s*W\b')
  if v:
   spec('power',v+' W',True)
   if c!='chassis':attr['tdp' if c=='cpu' else 'watt']=int(v)
 if c in ['chassis','other']:
  v=take(r'\b(\d+\s*(?:EDSFF|SFF|LFF))\b')
  if v:
   spec('bays',v,True)
   if c=='chassis':attr['bays']=int(re.match(r'\d+',v)[0])
 if c=='ram':
  v=take(r'\b(DDR[345]L?|PC[345]L?)')
  if v:spec('ramtype',v,True);attr['memory_type']=v
  v=take(r'\b(?:DDR[345]L?|PC4)-([12-8]\d{3})\b')
  if v:spec('rate',v+' MT/s',True);attr['speed_mts']=int(v)
 if c in ['nic','raid']:
  v=take(r'\b(\d+)[ -]?ports?\b')
  if v:spec('ports',v);attr['ports']=int(v)
  v=take(r'\b(\d+(?:/\d+)?\s*Gb(?:E|/s)?)')
  if v:spec('rate',v,True)
 if c in ['disk','gpu','nic','raid','other','storage']:
  v=take(r'\b(NVMe|SATA|SAS|PCIe(?:\d(?:\.\d)?)?|BASE-T|QSFP28|SFP28|SFP\+|Fibre Channel|InfiniBand|USB)\b')
  if v:spec('port',v,True);attr['interface']=v
  v=take(r'\b(EDSFF|SFF|LFF|FH/HL|HH/HL|OCP\s*[23](?:\.0)?|U\.3|U\.2|M\.2|E3S)\b')
  if v:spec('form',v,True)
 if a['b']:spec('brand',a['b'])
 spec('label',t)
 data=dict(category=c,brand=a['b'],condition='catalog',in_stock=False,price_contact=True,compat_gens=g,active=True,popular=False,sort=180 if 'gen12' in g else 230 if 'gen11' in g else 300 if a['i'] else 420,gallery=[],attrs=attr,specs=specs)
 for f in ('name','tagline','summary','body'):data[f]={}
 for lang in LANG:
  category=N[k if k in N else c][lang]
  headline=t if len(t)<=62 else t[:62].rsplit(' ',1)[0].strip(',-/')
  key=category+' '+headline+(' · '+p if p and p.lower() not in headline.lower() else '')
  detail=' · '.join(facts[:4]) or t
  name=category+' '+t+(' · '+p if p and p.lower() not in t.lower() else '')
  data['name'][lang]=key
  data['tagline'][lang]=detail if detail!=t else N['quote'][lang]
  data['summary'][lang]=key+' — '+(detail+' · ' if detail!=t else '')+N['quote'][lang]
  data['body'][lang]=name+'\n\n'+T[c][lang]+'\n\n'+N['quote'][lang]
 return dict(kind='part',slug=a['slug'],data=data)
def main():
 rows=json.loads(Path(sys.argv[1]).read_text())
 assert len(rows)==len(set(a['slug'] for a in rows))
 found=set(); out=Path(sys.argv[2])
 with out.open("x") as w:
  w.write('[\n')
  for i,a in enumerate(rows):
   obj=convert(a)
   key=obj['data']['name']['en'].lower()
   if key in found:raise ValueError((key,a))
   found.add(key)
   w.write((',' if i else '')+json.dumps(obj,ensure_ascii=False,separators=(',',':'))+'\n')
  w.write(']\n')
 print(len(found),hashlib.sha256(out.read_bytes()).hexdigest())
if __name__=='__main__':main()
