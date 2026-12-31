<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerNote;
use App\Models\CustomerNoteAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CustomerNoteController extends Controller
{
    private const TYPES = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp', 'application/pdf'=>'pdf'];

    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $user = $request->user('web');
        abort_unless($user?->isStaff(), 403);
        $url = '/admin/customers/'.$customer->id.'#support';
        $validator = Validator::make($request->all(), [
            'existing_note_id' => ['nullable','integer','min:1'],
            'body' => ['nullable','string','max:5000','required_without:attachments'],
            'attachments' => ['nullable','array','min:1','max:6','required_with:existing_note_id'],
            'attachments.*' => ['required','file','max:4096'],
        ], [
            'body.required_without' => 'متن یادداشت یا یک پیوست لازم است.',
            'attachments.required_with' => 'حداقل یک پیوست انتخاب کنید.',
            'attachments.max' => 'حداکثر ۶ پیوست مجاز است.',
            'attachments.*.max' => 'هر پیوست باید حداکثر ۴ مگابایت باشد.',
            'attachments.*.uploaded' => 'بارگذاری انجام نشد. اندازهٔ هر فایل باید حداکثر ۴ مگابایت باشد.',
        ]);
        $written = [];
        $disk = Storage::disk('local');
        try {
            $data = $validator->validate();
            $files = $data['attachments'] ?? [];
            if (array_sum(array_map(fn ($f) => $f->getSize(), $files)) > 12 * 1024 * 1024) {
                throw ValidationException::withMessages(['attachments'=>'حجم کل پیوست‌ها بیش از ۱۲ مگابایت است.']);
            }
            $existing = $data['existing_note_id'] ?? null;
            if ($existing && filled($data['body'] ?? null)) {
                throw ValidationException::withMessages(['body'=>'ابتدا تغییر متن را جداگانه ذخیره کنید.']);
            }
            $metadata = [];
            foreach ($files as $file) {
                $bytes = $file->get();
                $mime = $this->checkFile($file, $bytes);
                $hash = hash('sha256', $bytes);
                $path = 'note-evidence/'.bin2hex(random_bytes(24)).'.enc';
                $written[] = $path;
                $sealed = Crypt::encryptString($bytes);
                if (!$disk->put($path, $sealed, 'private') || $disk->get($path) !== $sealed) {
                    throw new \RuntimeException('Note attachment write failed');
                }
                $metadata[] = ['uploaded_by'=>$user->id, 'path'=>$path, 'mime_type'=>$mime,
                    'size_bytes'=>strlen($bytes), 'sha256'=>$hash];
                unset($bytes, $sealed);
            }

            $note = DB::transaction(function () use ($customer, $user, $data, $metadata, $existing, $request) {
                Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
                if ($existing) {
                    $note = $customer->notes()->whereKey($existing)->lockForUpdate()->firstOrFail();
                    $this->authorizeNote($request, $customer, $note);
                } else {
                    $note = $customer->notes()->create(['user_id'=>$user->id, 'body'=>trim($data['body'] ?? '')]);
                }
                if ($metadata) {
                    $note->attachments()->createMany($metadata);
                    Log::info('admin.note.archived', ['staff_id'=>$user->id, 'note_id'=>$note->id, 'count'=>count($metadata)]);
                } else {
                    ActivityLog::record($customer->id, 'internal_note_created', 'یادداشت داخلی #'.$note->id.' ثبت شد', $request, 'staff');
                }
                return $note;
            });
        } catch (\Throwable $e) {
            // Preserve files if a database commit succeeded but its acknowledgement was lost.
            foreach ($written as $path) {
                if (!CustomerNoteAttachment::where('path', $path)->exists()) {
                    $disk->delete($path);
                }
            }
            if ($e instanceof ValidationException) {
                throw $e->redirectTo($url);
            }
            throw $e;
        }

        return redirect($url)->with('ok', $files
            ? 'پیوست‌ها در یادداشت شمارهٔ '.$note->id.' بایگانی شدند. این یادداشت فقط خواندنی است.'
            : 'یادداشت داخلی ثبت شد.');
    }

    private function checkFile(UploadedFile $file, string $bytes): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $valid = isset(self::TYPES[$mime]) && strlen($bytes) <= 4194304 && $file->isValid();
        if ($valid && $mime === 'application/pdf') {
            $valid = str_starts_with($bytes, '%PDF-') && str_contains(substr($bytes, -2048), '%%EOF');
        } elseif ($valid) {
            $size = @getimagesizefromstring($bytes);
            $valid = $size && $size['mime'] === $mime && $size[0] > 0 && $size[1] > 0
                && $size[0] * $size[1] <= 40000000;
        }
        if (!$valid) {
            throw ValidationException::withMessages(['attachments'=>'فقط تصویر سالم JPG، PNG، WebP یا سند PDF پذیرفته می‌شود.']);
        }
        return $mime;
    }

    public function attachment(Request $request, Customer $customer, CustomerNote $note, CustomerNoteAttachment $attachment): Response
    {
        abort_unless($request->user('web')?->isStaff(), 403);
        abort_unless((int) $note->customer_id === (int) $customer->id
            && (int) $attachment->customer_note_id === (int) $note->id
            && isset(self::TYPES[$attachment->mime_type])
            && preg_match('~\Anote-evidence/[a-f0-9]{48}\.enc\z~', $attachment->path), 404);
        $sealed = Storage::disk('local')->get($attachment->path);
        abort_if(!$sealed, 404);
        try {
            $bytes = Crypt::decryptString($sealed);
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            abort(409, 'اصالت پیوست تأیید نشد.');
        }
        abort_unless(strlen($bytes) === (int) $attachment->size_bytes
            && hash_equals($attachment->sha256, hash('sha256', $bytes)), 409);
        $download = $request->boolean('download') || $attachment->mime_type === 'application/pdf';
        $name = 'note-'.$note->id.'-'.$attachment->id.'.'.self::TYPES[$attachment->mime_type];
        Log::info('admin.note.access', ['staff_id'=>$request->user('web')->id, 'attachment_id'=>$attachment->id, 'download'=>$download]);
        return response($bytes, 200, [
            'Content-Type'=>$attachment->mime_type,
            'Content-Disposition'=>($download ? 'attachment' : 'inline').'; filename="'.$name.'"',
            'Cache-Control'=>'no-store, private, max-age=0',
            'X-Content-Type-Options'=>'nosniff',
            'Content-Security-Policy'=>"default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy'=>'same-origin',
            'Referrer-Policy'=>'no-referrer',
            'X-Robots-Tag'=>'noindex, noarchive',
        ]);
    }

    public function update(Request $request, Customer $customer, CustomerNote $note): RedirectResponse
    {
        $this->authorizeNote($request, $customer, $note);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        DB::transaction(function () use ($request, $customer, $note, $data) {
            $locked = $customer->notes()->whereKey($note->id)->lockForUpdate()->firstOrFail();
            $this->authorizeNote($request, $customer, $locked);
            $locked->update(['body' => trim($data['body'])]);
            ActivityLog::record($customer->id, 'internal_note_updated', 'یادداشت داخلی #'.$note->id.' ویرایش شد', $request, 'staff');
        });
        return redirect('/admin/customers/'.$customer->id.'#support')->with('ok', 'یادداشت داخلی ویرایش شد.');
    }

    public function destroy(Request $request, Customer $customer, CustomerNote $note): RedirectResponse
    {
        DB::transaction(function () use ($request, $customer, $note) {
            $locked = CustomerNote::whereKey($note->id)->lockForUpdate()->firstOrFail();
            $this->authorizeNote($request, $customer, $locked);
            $locked->delete();
            ActivityLog::record($customer->id, 'internal_note_deleted', 'یادداشت داخلی #'.$note->id.' حذف شد', $request, 'staff');
        });
        return redirect('/admin/customers/'.$customer->id.'#support')->with('ok', 'یادداشت داخلی حذف شد.');
    }

    private function authorizeNote(Request $request, Customer $customer, CustomerNote $note): void
    {
        $user = $request->user('web');
        abort_unless($user?->isStaff(), 403);
        abort_unless((int) $note->customer_id === (int) $customer->id, 404);
        abort_unless($user->isAdmin() || (int) $note->user_id === (int) $user->id, 403);
        abort_if($note->attachments()->exists(), 409, 'یادداشت بایگانی‌شده قابل تغییر نیست.');
    }
}
