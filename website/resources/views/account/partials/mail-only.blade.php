@php
  $identity = data_get($s->provision_meta, 'ses_outbound', []);
  $records = ($identity['domain'] ?? '') === strtolower($s->domain)
      && ($identity['owner'] ?? null) === (int)$s->customer_id ? ($identity['records'] ?? []) : [];
  $states = [
    'fa'=>'رکوردها را در DNS دامنه اضافه کنید. بررسی هر پنج دقیقه خودکار است.|در انتظار تأیید تنظیمات ارسال|دامنه تأیید شد. مسیر ارسال در حال آماده‌سازی است.|ارسال با آدرس همان صندوق فعال است.|تنظیمات نیاز به بررسی دارد. رکوردهای فعلی را حذف نکنید.|تأیید شد',
    'en'=>'Publish the records in your DNS. We check every five minutes.|Verifying sending settings|Domain verified. Preparing the sending route.|Sending is active with the signed-in mailbox address.|Settings need review. Keep existing records.|Verified',
    'tr'=>'Kayıtları DNS paneline ekleyin. Her beş dakikada bir kontrol edilir.|Gönderim ayarları doğrulanıyor|Alan adı doğrulandı. Gönderim yolu hazırlanıyor.|Oturum açtığınız posta kutusu adresiyle gönderim etkin.|Ayarlar incelenmeli. Mevcut kayıtları koruyun.|Doğrulandı',
    'az'=>'Qeydləri DNS panelinə əlavə edin. Hər beş dəqiqədən bir yoxlanılır.|Göndəriş parametrləri yoxlanılır|Domen təsdiqləndi. Göndəriş marşrutu hazırlanır.|Daxil olduğunuz poçt ünvanından göndəriş aktivdir.|Parametrlər yoxlanmalıdır. Mövcud qeydləri saxlayın.|Təsdiqləndi',
    'ru'=>'Добавьте записи в DNS. Проверка выполняется каждые пять минут.|Проверяем настройки отправки|Домен подтверждён. Настраиваем маршрут отправки.|Отправка доступна с адреса, под которым вы вошли.|Требуется проверка. Сохраните текущие записи.|Подтверждено',
    'fr'=>'Ajoutez les entrées DNS. La vérification a lieu toutes les cinq minutes.|Vérification des paramètres d’envoi|Domaine validé. Préparation de l’envoi.|Envoi actif avec l’adresse de la boîte connectée.|Paramètres à vérifier. Conservez les entrées existantes.|Validé',
    'ar'=>'أضف السجلات إلى DNS. يتم التحقق تلقائيًا كل خمس دقائق.|جارٍ التحقق من إعدادات الإرسال|تم تأكيد النطاق. يجري إعداد مسار الإرسال.|الإرسال متاح من عنوان صندوق البريد الذي سجلت الدخول به.|الإعدادات بحاجة إلى مراجعة. احتفظ بالسجلات الحالية.|تم التأكيد',
  ];
  $ms = explode('|', $states[app()->getLocale()] ?? $states['en']);
  $phase = $identity['phase'] ?? '';
  $state = match($phase) {
      'verified' => ($identity['until'] ?? 0) <= time() ? 1 :
          (!empty($identity['routed']) && $s->status === 'active' && $s->provision_status === 'done' ? 3 : 2),
      'review' => 4, 'dns' => 0, default => 1,
  };
  $labels = [
    'fa' => 'تنظیمات ایمیل دامنه|نیم‌سرورها، رکوردهای سایت و MX اصلی را حفظ کنید. رکورد MX زیر فقط برای bounce است. اگر DMARC دارید، آن را جایگزین نکنید.|رکوردهای ارسال هنوز آماده نیستند. فعلاً DNS را تغییر ندهید.|تأیید دامنه|آخرین بررسی DNS|تطبیق یافته|در انتظار|نام رکورد|مقدار|کپی|کپی شد|دانلود رکوردها',
    'en' => 'Domain email setup|Keep your nameservers, website records and main MX. The MX below is for bounce only. Keep any existing DMARC policy.|Records are pending. No DNS changes are needed yet.|Domain verification|Last DNS check|Matched|Pending|Record name|Value|Copy|Copied|Download records',
    'tr' => 'Alan adı e-posta ayarları|Ad sunucularını, web kayıtlarını ve ana MX kaydını koruyun. Aşağıdaki MX yalnızca bounce içindir. Mevcut DMARC kaydını değiştirmeyin.|Kayıtlar henüz hazır değil. DNS ayarlarını değiştirmeyin.|Alan adı doğrulaması|Son DNS kontrolü|Eşleşti|Bekliyor|Kayıt adı|Değer|Kopyala|Kopyalandı|Kayıtları indir',
    'az' => 'Domenin e-poçt ayarları|Ad serverlərini, sayt qeydlərini və əsas MX qeydini saxlayın. Aşağıdakı MX yalnız bounce üçündür. Mövcud DMARC qeydini dəyişməyin.|Qeydlər hazır deyil. DNS ayarlarını dəyişməyin.|Domen təsdiqi|Son DNS yoxlaması|Uyğundur|Gözləyir|Qeyd adı|Dəyər|Kopyala|Kopyalandı|Qeydləri endir',
    'ru' => 'Настройки почты домена|Сохраните NS, записи сайта и основной MX. Новый MX нужен только для bounce. Не заменяйте существующую запись DMARC.|Записи ещё не готовы. Пока не меняйте DNS.|Проверка домена|Проверка DNS|Совпадает|Ожидание|Имя записи|Значение|Копировать|Скопировано|Скачать записи',
    'fr' => 'E-mail du domaine|Conservez les serveurs DNS, les entrées du site et le MX principal. Le MX ci-dessous concerne uniquement bounce. Gardez toute règle DMARC existante.|Les entrées sont en attente. Ne modifiez pas encore le DNS.|Vérification du domaine|Dernier contrôle DNS|Conforme|En attente|Nom|Valeur|Copier|Copié|Télécharger les entrées',
    'ar' => 'إعدادات بريد النطاق|احتفظ بخوادم الأسماء وسجلات الموقع وسجل MX الرئيسي. يخص سجل MX أدناه النطاق الفرعي bounce فقط. لا تستبدل سجل DMARC الحالي.|السجلات غير جاهزة بعد. لا تغيّر إعدادات DNS الآن.|التحقق من النطاق|آخر فحص DNS|مطابق|قيد الانتظار|اسم السجل|القيمة|نسخ|تم النسخ|تنزيل السجلات',
  ];
  $mt = explode('|', $labels[app()->getLocale()] ?? $labels['en']);
  $matched = count(array_filter($identity['matches'] ?? []));
@endphp
<section class="sn-mail" data-mail-only>
  <div class="sn-mhead">
    <strong>{{ $mt[0] }} · <bdi>{{ $s->domain }}</bdi></strong>
    @if($records)
      <a class="pnl-btn" download="mail-dns.txt" href="data:text/plain;charset=utf-8,{{ rawurlencode(collect($records)->map(fn($r)=>implode(' ',[$r[1],$r[0],$r[2]]))->implode(chr(10))) }}">{{ $mt[11] }} ↓</a>
    @endif
  </div>
  @if(!$records)
    <p>{{ $phase === 'review' ? $ms[4] : $mt[2] }}</p>
  @else
    @if($phase)<p role="status"><strong>{{ $ms[$state] }}</strong></p>@endif
    <p>{{ str_replace('bounce', $identity['bounce'] ?? 'bounce', $mt[1]) }}</p>
    <div class="sn-mhead">
      <span>{{ $mt[3] }} · {{ ($identity['status'] ?? '') === 'SUCCESS' ? $ms[5] : $mt[6] }} · <bdi>{{ $identity['checked'] }}</bdi></span>
      @if(isset($identity['dns_checked']))
        <span>{{ $mt[4] }} · <bdi>{{ $identity['dns_checked'] }}</bdi></span>
      @endif
      <strong><bdi>DNS {{ $matched }}/{{ count($records) }}</bdi></strong>
    </div>
    <progress max="{{ count($records) }}" value="{{ $matched }}" aria-label="DNS"></progress>
    @foreach($records as $row)
      @php($hit = $identity['matches'][$loop->index] ?? false)
      <div class="sn-rr">
        <div><b dir="ltr">{{ $row[0] }}</b><small class="{{ $hit ? 'matched' : '' }}">{{ $hit ? $mt[5] : $mt[6] }}</small></div>
        @foreach([1,2] as $idx)
          <div class="sn-field">
            <small>{{ $mt[$idx+6] }}</small>
            <code dir="ltr">{{ $row[$idx] }}</code>
            <button type="button" class="sn-copy" aria-label="{{ $mt[9] }} · {{ $mt[$idx+6] }} · {{ $row[1] }}" data-done="{{ $mt[10] }}">{{ $mt[9] }}</button>
          </div>
        @endforeach
      </div>
    @endforeach
  @endif
</section>
@once
<script>
document.addEventListener('click',async function(e){
  const btn=e.target.closest('.sn-mail .sn-copy');
  if(!btn || btn.disabled)return;
  const code=btn.previousElementSibling, original=btn.textContent;
  try {
    await navigator.clipboard.writeText(code.textContent);
    btn.textContent=btn.dataset.done; btn.disabled=true;
    setTimeout(()=>{btn.textContent=original;btn.disabled=false},1500);
  } catch {
    const range=document.createRange(); range.selectNodeContents(code);
    const selection=window.getSelection();selection.removeAllRanges();selection.addRange(range);
  }
});
</script>
@endonce
