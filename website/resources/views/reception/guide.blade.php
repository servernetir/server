@php
    $ticketHumanReply = 'ما در زیرساخت سرورنت از هوش مصنوعی کمک می‌گیریم تا سریع‌تر به درخواست‌ها رسیدگی کنیم. اگر جواب سؤالتون رو نگرفتید، لطفاً توی همون تیکت بنویسید «لطفاً یک کارشناس پشتیبانی بررسی کنه». یکی از همکارانمون موضوع رو بررسی می‌کنه و همون‌جا بهتون جواب می‌ده.';
@endphp
<details class="panel faq">
  <summary>راهنمای پاسخ‌گویی</summary>
  <form id="parts-search" method="get" action="https://servernet.cloud/parts" target="_blank" rel="noopener noreferrer" data-desk-url="{{ route('reception.index', [], false) }}">
    <input id="faq-search" name="q" type="search" maxlength="60" aria-label="جست‌وجو در راهنمای پاسخ‌گویی" placeholder="سؤال، اسم قطعه یا پارت‌نامبر…" autocomplete="off">
    <button class="secondary" type="submit">یافتن مدل در فروشگاه قطعات</button>
  </form>
  <div id="parts-matches" aria-live="polite" hidden></div>
  <div id="faq-list">
    <details name="desk-question" data-topic="پشتیبانی تیکت هوش مصنوعی هوش‌مصنوعی ربات بات چت‌بات پاسخ خودکار جواب اتوماتیک کارشناس واقعی اپراتور نیروی انسانی بررسی انسانی جواب نگرفتم مشکلم حل نشد AI">
      <summary>تیکت می‌ذارم، انگار هوش مصنوعی جواب می‌ده. چطور یک کارشناس بررسی می‌کنه؟</summary>
      <p>{{ $ticketHumanReply }}</p>
    </details>
    <details name="desk-question" data-topic="ظرفیت آزاد موجودی کارت گرافیکی GPU جی پی یو تحویل فوری تخصیص صفر انتظار GTX 1660 Super">
      <summary>عدد «ظرفیت آزاد» کنار مدل کارت گرافیک یعنی چی؟</summary>
      <p>{{ \App\Services\Hermes\ReceptionAraz::GPU_CAPACITY }}</p>
      <p>{{ \App\Services\Hermes\ReceptionAraz::GPU_EXAMPLE }}</p>
      <a href="https://servernet.cloud/gpu" target="_blank" rel="noopener noreferrer">مشاهدهٔ ظرفیت لحظه‌ای کارت‌ها</a>
    </details>
    <details name="desk-question" data-topic="ترمینال کارت گرافیکی کارت گرافیک جی پی یو GPU ژوپیتر جوپیتر ژوپیترلب جوپیترلب jupiter jupyterlab jupyter pytorch پایتورچ پای تورچ شل shell terminal خط فرمان">
      <summary>اگه GPU ساعتی بگیرم، به ترمینال دسترسی دارم؟</summary>
      <p>بله. موقع سفارش، برنامهٔ «Jupyter — PyTorch» رو انتخاب کنید. بعد از آماده شدن سرویس، از پنل وارد Jupyter بشید و Terminal رو باز کنید. اونجا ترمینال کامل محیط خودتون رو دارید و می‌تونید کد پایتون اجرا کنید و کتابخونه‌های سازگار با محیط رو نصب کنید. <a href="https://servernet.cloud/gpu" target="_blank" rel="noopener noreferrer">مدل‌ها و برنامه‌ها در servernet.cloud/gpu</a></p>
    </details>
    <details name="desk-question" data-topic="کارت گرافیکی فیزیکی GPU اجاره خرید کارت گرافیک جی پی یو">
      <summary>کارت گرافیک می‌خوام؛ باید کدوم بخش رو ببینم؟</summary>
      <p>برای اجرای پروژه روی GPU از راه دور، مدل کارت و برنامه رو در صفحهٔ GPU انتخاب کنید. اگر خودِ کارت رو برای نصب روی سرور می‌خواید، از فروش قطعات استعلام بگیرید. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/gpu" target="_blank" rel="noopener noreferrer">مدل‌ها و برنامه‌ها در servernet.cloud/gpu</a> · <a href="https://servernet.cloud/parts/gpu" target="_blank" rel="noopener noreferrer">کارت گرافیک فیزیکی</a></p>
    </details>
    <details name="desk-question" data-topic="رم RAM حافظه ECC RDIMM LRDIMM DIMM DDR3 DDR4 DDR5">
      <summary>رم سرور می‌خوام. چطور مدل مناسب رو پیدا کنم؟</summary>
      <p>ظرفیت موردنیاز، مثلاً ۳۲ گیگ، و مدل سرور رو بفرمایید. عکس برچسب رم فعلی هم برای تشخیص نوع حافظه کمک می‌کنه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/ram" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های رم</a></p>
    </details>
    <details name="desk-question" data-topic="هارد دیسک اس اس دی اس‌اس‌دی SSD HDD SAS SATA NVMe اس ای اس حافظه ذخیره سازی">
      <summary>هارد یا SSD برای سرور دارید؟</summary>
      <p>ظرفیت و مدل سرور رو بفرمایید. اگر نوع اتصال مثل SAS، SATA یا NVMe رو می‌دونید، اون رو هم بگید. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/disk" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های هارد و SSD</a></p>
    </details>
    <details name="desk-question" data-topic="پردازنده CPU سی پی یو سی‌پی‌یو سیپیو زئون xeon">
      <summary>سی‌پی‌یو برای سرورم می‌خوام. چه مشخصاتی بفرستم؟</summary>
      <p>مدل سرور و نسلش رو هم بفرمایید. اگر قصد ارتقا دارید، مدل پردازندهٔ فعلی کمک می‌کنه سازگاری رو بررسی کنیم. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/cpu" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های پردازنده</a></p>
    </details>
    <details name="desk-question" data-topic="ssh root روت اس اس اچ دسترسی کامل سیستم عامل گرافیک لینوکس">
      <summary>برای پروژه‌ام SSH یا دسترسی روت به سرور لازم دارم. کدوم گزینه مناسبه؟</summary>
      <p>ترمینال Jupyter داخل محیط برنامه‌ست. اگر کنترل کامل سیستم‌عامل یا نصب درایور لازم دارید، بخش «سرور کامل GPU» رو ببینید. اسم نرم‌افزار و نوع دسترسی لازم رو هم بفرمایید تا کارشناس پیش از سفارش بررسی کنه. <a href="https://servernet.cloud/gpu" target="_blank" rel="noopener noreferrer">مدل‌ها و برنامه‌ها در servernet.cloud/gpu</a></p>
    </details>
    <details name="desk-question" data-topic="GPU آماده برنامه پایتون پای‌تورچ یادگیری ماشین مدل زبانی اولاما کامفی تصویر ollama comfyui notebook">
      <summary>برای پایتون، مدل زبانی یا تولید تصویر کدوم برنامه رو انتخاب کنم؟</summary>
      <p>برای نوت‌بوک پایتون و PyTorch، گزینهٔ Jupyter رو انتخاب کنید. برای استفاده از مدل زبانی با API، Ollama و برای کار با گردش‌کارهای تولید تصویر، ComfyUI رو ببینید. <a href="https://servernet.cloud/gpu" target="_blank" rel="noopener noreferrer">مدل‌ها و برنامه‌ها در servernet.cloud/gpu</a></p>
    </details>
    <details name="desk-question" data-topic="GPU دسترسی پنل لینک اتصال زمان تحویل راه اندازی صورتحساب پرداخت هزینه تخصیص">
      <summary>بعد از سفارش چطور وصل می‌شم و هزینه از کی حساب می‌شه؟</summary>
      <p>وضعیت آماده‌سازی رو در پنل می‌بینید. وقتی برنامه آماده شد، نشانی اتصال همون‌جا نمایش داده می‌شه. انتظار برای تخصیص هزینه نداره؛ مصرف ساعتی از آماده شدن برنامه حساب می‌شه. <a href="https://servernet.cloud/gpu" target="_blank" rel="noopener noreferrer">مدل‌ها و برنامه‌ها در servernet.cloud/gpu</a></p>
    </details>
    <details name="desk-question" data-topic="استعلام قیمت موجودی قطعه قطعات فیزیکی پارت نامبر پارت‌نامبر part number شماره فنی شماره قطعه PN عکس لیبل قطعه نام مدل">
      <summary>پارت‌نامبر ندارم یا اسم دقیق قطعه رو نمی‌دونم. چطور استعلام بگیرم؟</summary>
      <p>یک عکس واضح از خود قطعه یا برچسبش کافیه. اگر عکس ندارید، اسم قطعه و مدل سرور رو بفرمایید. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم.</p>
    </details>
    <details name="desk-question" data-topic="تجهیزات سخت افزار استوک استک کارکرده نو ریفر refurbished گارانتی ضمانت ارسال پیش فاکتور پیش‌فاکتور خرید عمده تعداد">
      <summary>قطعه نو یا استوک است؟ گارانتی، زمان ارسال یا پیش‌فاکتور چطور؟</summary>
      <p>تعداد، مدل و اینکه نو می‌خواید یا استوک رو بفرمایید. فروش برای همون درخواست، وضعیت قطعه، شرایط ضمانت، زمان ارسال و مبلغ پیش‌فاکتور رو تأیید می‌کنه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم.</p>
    </details>
    <details name="desk-question" data-topic="خرید کارت گرافیک فیزیکی کارت گرافیکی GPU تسلا NVIDIA">
      <summary>خود کارت گرافیک رو برای نصب روی سرور می‌خوام.</summary>
      <p>مدل کارت یا مقدار حافظهٔ موردنیاز و مدل شاسی سرور رو بفرمایید تا فروش هم موجودی رو چک کنه، هم امکان نصب رو. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/gpu" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های کارت گرافیک</a></p>
    </details>
    <details name="desk-question" data-topic="کنترلر رید ریدکنترلر RAID raid controller smart array">
      <summary>برای هاردهای سرورم ریدکنترلر می‌خوام.</summary>
      <p>مدل سرور و نوع دیسک‌ها رو بفرمایید. اگر برای تعویض کنترلر فعلی تماس گرفتید، عکس برچسب همون قطعه مفیده. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/raid" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های کنترلر RAID</a></p>
    </details>
    <details name="desk-question" data-topic="کارت شبکه کارت اترنت NIC ethernet فیبر SFP">
      <summary>کارت شبکهٔ سرور دارید؟</summary>
      <p>مدل سرور، تعداد پورت و سرعت موردنیاز رو بفرمایید. اگر اتصال مسی یا فیبر می‌خواید، اون رو هم ذکر کنید. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/nic" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های کارت شبکه</a></p>
    </details>
    <details name="desk-question" data-topic="پاور منبع تغذیه PSU power supply">
      <summary>پاور سرورم خراب شده. مدل جایگزین دارید؟</summary>
      <p>مدل سرور و توان درج‌شده روی پاور، مثلاً ۸۰۰ وات، رو بفرمایید. با عکس برچسب، فروش می‌تونه جایگزین سازگار رو بررسی کنه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/psu" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های پاور</a></p>
    </details>
    <details name="desk-question" data-topic="شاسی بربون بربُن barebone chassis کیس سرور">
      <summary>شاسی یا بربون سرور می‌خوام. قطعات همراهش چیه؟</summary>
      <p>مدل یا نسل مدنظر و قطعاتی که لازم دارید رو بفرمایید. اقلام همراه هر شاسی رو فروش برای همون مدل تأیید می‌کنه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/chassis" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های شاسی</a></p>
    </details>
    <details name="desk-question" data-topic="سایر قطعات فن هیت سینک هیت‌سینک مادربرد مین برد کدی کیج سینی هارد ریل رایزر کابل باتری بک پلین backplane caddy riser heatsink">
      <summary>فن، هیت‌سینک، کدی هارد، ریل یا قطعهٔ جانبی دارید؟</summary>
      <p>اسم قطعه و مدل سرور رو بفرمایید. برای قطعه‌ای که اسمش رو نمی‌دونید، عکس واضح از قطعه یا برچسبش هم کافیه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/other" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های قطعات جانبی</a></p>
    </details>
    <details name="desk-question" data-topic="استوریج ذخیره ساز ذخیره‌ساز SAN NAS storage">
      <summary>برای ذخیره‌سازی مرکزی SAN یا NAS دارید؟</summary>
      <p>ظرفیت موردنیاز، تعداد سرورها یا کاربرها و نوع اتصال رو بفرمایید تا فروش مدل مناسب رو بررسی کنه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/storage" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های استوریج</a></p>
    </details>
    <details name="desk-question" data-topic="رک راک رکمونت رک ایستاده دیواری رک شبکه rack">
      <summary>برای نصب تجهیزاتم چه رکی بخرم؟</summary>
      <p>تعداد و عمق تجهیزات و فضای نصب رو بفرمایید. اگر ارتفاع موردنیاز به یونیت رو می‌دونید، اون رو هم بگید. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/rack" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های رک</a></p>
    </details>
    <details name="desk-question" data-topic="یو پی اس یوپی‌اس یوپیاس UPS برق پشتیبان">
      <summary>UPS برای زمان قطعی برق می‌خوام. چه اطلاعاتی لازمه؟</summary>
      <p>تجهیزاتی که باید روشن بمونن، توان مصرفی تقریبی و مدت پشتیبانی موردنیاز رو بفرمایید تا کارشناس سایز مناسب رو بررسی کنه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/ups" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های UPS</a></p>
    </details>
    <details name="desk-question" data-topic="سوئیچ سوییچ سویچ شبکه switch PoE">
      <summary>سوئیچ شبکه می‌خوام. چه مشخصاتی بگم؟</summary>
      <p>تعداد پورت، سرعت موردنیاز و نیاز به PoE یا فیبر رو بفرمایید تا مدل‌های مناسب بررسی بشن. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/switch" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های سوئیچ</a></p>
    </details>
    <details name="desk-question" data-topic="پی دی یو پی‌دی‌یو PDU توزیع برق رک پاور ماژول">
      <summary>برای توزیع برق داخل رک PDU دارید؟</summary>
      <p>تعداد خروجی‌ها و نوع دوشاخهٔ تجهیزات رو بفرمایید. اگر مدل فعلی دارید، عکس پلاک اون هم کمک می‌کنه. لطفاً پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ <bdi dir="ltr">۰۹۱۴۲۲۲۳۳۴۳</bdi> بفرستید تا قیمت و موجودی رو براتون بررسی کنیم. <a href="https://servernet.cloud/parts/pdu" target="_blank" rel="noopener noreferrer">مشاهدهٔ مدل‌های PDU</a></p>
    </details>
    <details name="desk-question" data-topic="شروع تماس">
      <summary>برای شروع چه بپرسم؟</summary>
      <p>نام و نام خانوادگی، شمارهٔ تماس و موضوع درخواست را ثبت کنید. اگر مشتری می‌خواهد با کارشناس صحبت کند، تماس را منتقل کنید. اگر کارشناس پاسخ نداد، درخواست تماس برگشتی را ثبت کنید یا مسیر تیکت را توضیح دهید.</p>
        <details>
          <summary>اگر مشتری گفت «تیکتم رو هوش مصنوعی جواب می‌ده»</summary>
          <p>{{ $ticketHumanReply }}</p>
        </details>
    </details>
    <details name="desk-question" data-topic="پشتیبانی">
      <summary>برای مشکل فنی چه کار کنم؟</summary>
      <p>لطفاً از بخش پشتیبانی پنل مشتریان تیکت ثبت کنید و نام سرویس، زمان بروز مشکل، متن خطا و تصویر مرتبط را بنویسید. رمز عبور یا کد یک‌بارمصرف ارسال نکنید.</p>
        <details>
          <summary>اگر مشتری گفت «تیکتم رو هوش مصنوعی جواب می‌ده»</summary>
          <p>{{ $ticketHumanReply }}</p>
        </details>
    </details>
    <details name="desk-question" data-topic="پرداخت">
      <summary>پرداخت کردم ولی سرویس فعال نشده؛ چه کنم؟</summary>
      <p>لطفاً از پنل کاربری تیکت ثبت کنید و شمارهٔ سفارش، شمارهٔ تراکنش و زمان پرداخت را بنویسید تا وضعیت بررسی شود.</p>
        <details>
          <summary>اگر مشتری گفت «تیکتم رو هوش مصنوعی جواب می‌ده»</summary>
          <p>{{ $ticketHumanReply }}</p>
        </details>
    </details>
    <details name="desk-question" data-topic="هاست و VPS"><summary>چه هاست‌ها و چه موقعیت‌هایی برای VPS دارید؟</summary><p>پلن‌های فعال و کشورها در صفحهٔ سرور مجازی مشخص‌اند. هاست لینوکس و ویندوز، وردپرس، ووکامرس، پایتون، دانلود، ایمیل، بکاپ و نمایندگی در کاتالوگ معرفی شده‌اند. امکانات و موجودی را از صفحهٔ محصول بررسی کنید.</p></details>
    <details name="desk-question" data-topic="هاست و VPS">
      <summary>برای انتخاب هاست کمک می‌خواهم.</summary>
      <p>تماس را به کارشناس وصل کنید. اگر پاسخ نداد، از مشتری بخواهید کاربرد سایت و نیازهایش را در تیکت بنویسد.</p>
        <details>
          <summary>اگر مشتری گفت «تیکتم رو هوش مصنوعی جواب می‌ده»</summary>
          <p>{{ $ticketHumanReply }}</p>
        </details>
    </details>
    <details name="desk-question" data-topic="فروش"><summary>قیمت و موجودی را کجا ببینم و چطور بخرم؟</summary><p>در سایت سرورنت صفحهٔ محصول را باز کنید و کشور، منابع و مدت استفاده را انتخاب کنید. قیمت نهایی و امکان خرید در همان مرحلهٔ سفارش نمایش داده می‌شود. برای سفارش سفارشی، مشخصات را برای فروش ثبت کنید.</p></details>
    <details name="desk-question" data-topic="GPU"><summary>GPU ساعتی با GPU اختصاصی چه فرقی دارد؟</summary><p>GPU ساعتی محیط آماده‌ای برای اجرای برنامه با پرداخت ساعتی است. گزینهٔ اختصاصی یک سرور فیزیکی کامل با اجارهٔ ماهانه است. نوع دسترسی و قیمت در صفحهٔ سفارش مشخص است. برای ترمینال، برنامهٔ Jupyter — PyTorch رو انتخاب کنید. <a href="https://servernet.cloud/gpu" target="_blank" rel="noopener noreferrer">مدل‌ها و برنامه‌ها در servernet.cloud/gpu</a></p></details>
    <details name="desk-question" data-topic="GPU"><summary>فایل‌های GPU ساعتی بعد از خاموشی می‌مانند؟</summary><p>پیش از خاموشی کامل محیط، فایل‌های مهم را دانلود کنید یا در فضای ذخیره‌سازی مستقل بگذارید. فایل‌های محلی با خاموشی کامل محیط حذف می‌شوند. جزئیات همان سرویس را در صفحهٔ GPU بررسی کنید.</p></details>
    <details name="desk-question" data-topic="GPU">
      <summary>کدام GPU برای مدل هوش مصنوعی من مناسب است؟</summary>
      <p>انتخاب به مدل، حافظهٔ گرافیکی، دقت محاسبات و نوع کار بستگی دارد. نام مدل، کاربرد و حجم کار را بگیرید و از مشتری بخواهید برای پیشنهاد مدل مناسب تیکت فنی ثبت کند.</p>
        <details>
          <summary>اگر مشتری گفت «تیکتم رو هوش مصنوعی جواب می‌ده»</summary>
          <p>{{ $ticketHumanReply }}</p>
        </details>
    </details>
    <details name="desk-question" data-topic="شرکت شخص اشخاص حقوقی خرید حقوقی شرکتی سازمانی همکاری حقوقی ما شرکت حقوقی هستیم میتونیم حقوقی کار کنیم باهم دیگه">
      <summary>ما شرکت حقوقی هستیم، می‌تونیم با شما همکاری کنیم؟</summary>
      <p>{{ \App\Services\Hermes\ReceptionAraz::CORPORATE }}</p>
    </details>
    <details name="desk-question" data-topic="فاکتور رسمی فاکتور حقوقی شرکت صورتحساب صورت حساب الکترونیکی سامانه مؤدیان مالیات مالیاتی دارایی ارسال ثبت">
      <summary>فاکتور رسمی رو به سامانهٔ مؤدیان می‌فرستید؟</summary>
      <p>{{ \App\Services\Hermes\ReceptionAraz::INVOICING }}</p>
    </details>
    <details name="desk-question" data-topic="اطلاعات شرکت نام ثبتی مشخصات شماره ثبت شناسه ملی کد اقتصادی درباره ما">
      <summary>مشخصات ثبتی شرکت رو از کجا ببینم؟</summary>
      <p>{{ \App\Services\Hermes\ReceptionAraz::REGISTRATION }}</p>
      <p><a href="https://servernet.cloud/about" target="_blank" rel="noopener noreferrer">مشاهدهٔ مشخصات ثبتی شرکت</a></p>
    </details>
    <details name="desk-question" data-topic="مجوزها قانونی سازمان نظام صنفی رایانه ای کشور نصر اینماد ای نماد اعتماد الکترونیکی">
      <summary>مجوز نظام صنفی و اینماد دارید؟</summary>
      <p>{{ \App\Services\Hermes\ReceptionAraz::LICENSES }}</p>
    </details>
    <details name="desk-question" data-topic="فروش سازمانی"><summary>برای خرید سازمانی یا کانفیگ سفارشی چه اطلاعاتی لازم است؟</summary><p>نوع خدمت، تعداد سرویس، کشور، مشخصات فنی، زمان‌بندی و راه تماس را ثبت کنید تا واحد فروش سازمانی بررسی کند و با مشتری تماس بگیرد.</p></details>
    <details name="desk-question" data-topic="مدیریت سرور">
      <summary>خدمات مدیریت سرور و DevOps دارید؟</summary>
      <p>بله، سرورنت خدمات مدیریت سرور، DevOps، امنیت و زیرساخت ارائه می‌دهد. از مشتری بخواهید نیازش را در تیکت بنویسد تا محدودهٔ کار، پیش‌نیازها و هزینه بررسی شود.</p>
        <details>
          <summary>اگر مشتری گفت «تیکتم رو هوش مصنوعی جواب می‌ده»</summary>
          <p>{{ $ticketHumanReply }}</p>
        </details>
    </details>
    <details name="desk-question" data-topic="دامنه"><summary>چطور دامنه ثبت کنم؟</summary><p>در صفحهٔ دامنهٔ سرورنت نام و پسوند را جست‌وجو کنید. آزاد بودن دامنه و قیمت ثبت همان‌جا مشخص است. هزینهٔ تمدید ممکن است با ثبت اولیه متفاوت باشد.</p></details>
    <details name="desk-question" data-topic="سرور ساعتی"><summary>آیا بستن مرورگر هزینهٔ سرور ساعتی را قطع می‌کند؟</summary><p>خیر. بستن مرورگر روی هزینه اثری ندارد. شرایط توقف هزینه در پنل همان سرویس نوشته شده است. اگر پایان هزینه مستلزم حذف سرویس است، پیش از حذف از داده‌ها نسخهٔ پشتیبان بگیرید.</p></details>
    <details name="desk-question" data-topic="ارجاع">
      <summary>اگر سؤال مشتری در راهنما نبود چه بگویم؟</summary>
      <p>تماس را به کارشناس وصل کنید. اگر پاسخ نداد، درخواست را ثبت کنید و از مشتری بخواهید از پنل کاربری تیکت بزند.</p>
        <details>
          <summary>اگر مشتری گفت «تیکتم رو هوش مصنوعی جواب می‌ده»</summary>
          <p>{{ $ticketHumanReply }}</p>
        </details>
    </details>
    <details name="desk-question" data-topic="اطلاعات مجموعه"><summary>راه‌های ارتباطی سرورنت چیست؟</summary><p>سایت servernet.cloud، پنل مشتریان console.servernet.cloud، پشتیبانی support@servernet.cloud و فروش sales@servernet.cloud است. واتساپ و بلهٔ فروش ۰۹۱۴۲۲۲۳۳۴۳ است. مجموعه در محدودهٔ مرزداران تهران قرار دارد و مراجعهٔ حضوری ندارد.</p></details>
  </div>
  <p id="faq-empty" class="muted small" hidden>سؤالی با این عبارت پیدا نشد.</p>
</details>
