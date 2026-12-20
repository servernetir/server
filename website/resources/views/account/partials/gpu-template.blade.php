@if(\App\Services\Cloud\GpuTemplate::allowed($service))
@php
$gt = match(app()->getLocale()){
'fa'=>['قالب‌های خصوصی GPU','مدل‌ها را انتخاب کنید. فقط دستور نصب در حساب شما می‌ماند. برای نصب، فایل را در Jupyter محیط ComfyUI باز و اجرا کنید. دریافت مدل روی ماشین تازه زمان و هزینهٔ ساعتی دارد. خروجی‌ها را پیش از خاموشی ذخیره کنید.','نام قالب','ذخیرهٔ قالب','دریافت دفترچهٔ نصب','حذف قالب','مدل‌های دیگر','حذف این قالب؟'],
'tr'=>['Özel GPU şablonları','Hesapta yalnızca kurulum tarifi saklanır. Dosyayı ComfyUI ortamında Jupyter ile çalıştırın. Yeni makinedeki indirme süresi ücretlidir. Kapatmadan önce çıktıları yedekleyin.','Şablon adı','Kaydet','Kurulum defteri','Sil','Diğer modeller','Şablon silinsin mi?'],
'ru'=>['Личные шаблоны GPU','Сохраняются только инструкции. Запустите файл в Jupyter с ComfyUI. На новой машине загрузка оплачивается по времени. Сохраните результаты перед остановкой.','Название','Сохранить','Скачать блокнот','Удалить','Другие модели','Удалить шаблон?'],
'ar'=>['قوالب GPU الخاصة','تُحفظ تعليمات التثبيت فقط. شغّل الملف في Jupyter ضمن بيئة ComfyUI. يُحتسب وقت التنزيل على الجهاز الجديد. احفظ النتائج قبل الإيقاف.','اسم القالب','حفظ','تنزيل دفتر التثبيت','حذف','نماذج أخرى','حذف القالب؟'],
'fr'=>['Modèles GPU privés','Seule la recette est conservée. Exécutez le fichier dans Jupyter avec ComfyUI. Le téléchargement sur une nouvelle machine est facturé au temps passé. Sauvegardez vos résultats avant l’arrêt.','Nom','Enregistrer','Télécharger le notebook','Supprimer','Autres modèles','Supprimer ce modèle ?'],
'az'=>['Şəxsi GPU şablonları','Yalnız quraşdırma təlimatı saxlanılır. Faylı ComfyUI mühitində Jupyter ilə işə salın. Yeni maşında yükləmə vaxtı ödənişlidir. Dayandırmadan əvvəl nəticələri saxlayın.','Ad','Saxla','Quraşdırma faylı','Sil','Digər modellər','Şablon silinsin?'],
default=>['Private GPU templates','Only installation recipes are saved. Open and run the notebook in Jupyter with ComfyUI. Downloads on a fresh machine incur hourly charges. Back up outputs before stopping.','Template name','Save template','Download notebook','Delete','Other models','Delete this template?']};
$gtList = \App\Services\Cloud\GpuTemplate::saved($service);
$gtUrl = lroute('account.cloud.gpu-template',$service);
@endphp
<details id="gpu-templates" style="border:1px solid var(--line);border-radius:16px;padding:16px;margin-block:16px;line-height:1.9;overflow-wrap:anywhere" @if($gtList) open @endif>
<summary style="cursor:pointer;font-weight:700">{{ $gt[0] }} · {{ count($gtList) }}/5</summary>
<p style="color:var(--muted)">{{ $gt[1] }}</p>
@foreach($gtList as $slot=>$entry)
<form method="post" action="{{ $gtUrl }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-block:12px">
@csrf
<input type="hidden" name="slot" value="{{ $slot }}">
<details style="flex:1;min-width:150px"><summary>{{ $entry['title'] }} · {{ round(array_sum(array_column($entry['rows'],2))/1e9,2) }} GB</summary>
@foreach($entry['rows'] as $row)<div dir="ltr"><small>{{ $row[1] }}</small></div>@endforeach
</details>
<button class="pnl-btn" name="task" value="download">{{ $gt[4] }}</button>
<details><summary>{{ $gt[5] }}</summary><button class="pnl-btn" name="task" value="remove">{{ $gt[7] }}</button></details>
</form>
@endforeach
@if(count($gtList)<5)
<form method="post" action="{{ $gtUrl }}">
@csrf
<input type="hidden" name="slot" value="{{ min(array_diff(range(1,5),array_keys($gtList))) }}">
<label>{{ $gt[2] }} <input name="title" maxlength="48" required style="max-width:100%;padding:8px;border-radius:8px;border:1px solid var(--line);background:var(--bg);color:inherit"></label>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:8px;margin-block:14px">
@foreach(\App\Services\Cloud\GpuTemplate::CATALOG as $k=>$row)
<label dir="ltr" style="padding:10px;border:1px solid var(--line);border-radius:10px;cursor:pointer;font:12px/1.6 monospace"><input type="checkbox" name="models[]" value="{{ $k }}"> <b>{{ round($row[2]/1e9,2) }} GB</b> · {{ explode('/',$row[0])[3] }}<br>{{ basename($row[1],'.safetensors') }}</label>
@endforeach
</div>
<details><summary>{{ $gt[6] }} · JSON</summary>
<textarea name="extra" dir="ltr" maxlength="16000" style="width:100%;padding:10px" rows="4" placeholder='[["https://huggingface.co/ORG/REPO/resolve/COMMIT_40/model.safetensors","checkpoints/model.safetensors",123456,"SHA256_64"]]'></textarea></details>
<button style="margin-top:12px;background:#087868;color:white" class="pnl-btn" name="task" value="save">{{ $gt[3] }}</button>
</form>
@endif
</details>
@endif
