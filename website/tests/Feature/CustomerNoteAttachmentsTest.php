<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class CustomerNoteAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;
    private string $notes;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->customer = $this->makeCustomer('A');
        $this->notes = '/admin/customers/'.$this->customer->id.'/notes';
    }

    private function makeCustomer(string $suffix): Customer
    {
        return Customer::create([
            'code' => 'SN-NOTE-'.$suffix, 'email' => 'note-'.$suffix.'@example.test',
            'phone'=>'0912000090'.($suffix === 'A' ? '1' : '2'), 'password' => bcrypt('fixture'), 'status' => 'active', 'locale' => 'fa',
        ]);
    }

    private function staff(string $role = 'admin'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function imageNote(): CustomerNote
    {
        $this->post($this->notes, ['attachments' => [UploadedFile::fake()->image('image.png', 16, 16)]])
            ->assertRedirect()->assertSessionHasNoErrors();

        return $this->customer->notes()->latest('id')->firstOrFail();
    }

    private function bytes(TestResponse $response): string
    {
        $base = $response->baseResponse;
        if ($base instanceof BinaryFileResponse) {
            return file_get_contents($base->getFile()->getPathname());
        }

        return $base instanceof StreamedResponse ? $response->streamedContent() : $response->getContent();
    }

    public function test_clipboard_image_without_text_is_private_and_retrievable_by_staff(): void
    {
        $support = $this->staff('support');
        $this->actingAs($support, 'web');
        $file = UploadedFile::fake()->image('image.png', 32, 24);
        $bytes = file_get_contents($file->getRealPath());
        $this->post($this->notes, ['attachments' => [$file]])->assertRedirect()->assertSessionHasNoErrors();
        $note = $this->customer->notes()->sole();
        $this->assertSame($support->id, (int) $note->user_id);
        $attachment = $note->attachments()->sole();
        $this->assertSame('image/png', $attachment->mime_type);
        $this->assertSame(strlen($bytes), (int) $attachment->size_bytes);
        $this->assertSame(hash('sha256', $bytes), $attachment->sha256);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $url = "{$this->notes}/{$note->id}/attachments/{$attachment->id}";
        $this->get('/admin/customers/'.$this->customer->id)->assertOk()
            ->assertSee($url, false)->assertDontSee($attachment->path, false);
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame($bytes, $this->bytes($response));

        $download = $this->actingAs($this->staff(), 'web')->get($url.'?download=1')->assertOk();
        $this->assertStringStartsWith('attachment', (string) $download->headers->get('Content-Disposition'));
        $this->assertSame($bytes, $this->bytes($download));
    }

    public function test_two_documents_are_distinct_and_pdf_is_download_only(): void
    {
        $this->actingAs($this->staff(), 'web');
        $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Count 0 /Kids [] >>\nendobj\n"
            ."trailer\n<< /Root 1 0 R /Size 3 >>\n%%EOF\n";
        $this->post($this->notes, ['body' => 'Two documents', 'attachments' => [
            UploadedFile::fake()->image('scan.jpg', 10, 10),
            UploadedFile::fake()->createWithContent('letter.pdf', $pdf),
        ]])->assertRedirect()->assertSessionHasNoErrors();

        $note = $this->customer->notes()->sole();
        $this->assertSame('Two documents', $note->body);
        $this->assertCount(2, $note->attachments->pluck('path')->unique());
        $file = $note->attachments->where('mime_type', 'application/pdf')->sole();
        $response = $this->get("{$this->notes}/{$note->id}/attachments/{$file->id}")->assertOk();
        $this->assertStringStartsWith('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame($pdf, $this->bytes($response));
    }

    public function test_only_staff_can_read_or_upload_files_and_both_parent_ids_are_checked(): void
    {
        $this->actingAs($this->staff(), 'web');
        $a = $this->imageNote();
        $b = $this->imageNote();
        $file = $a->attachments()->sole();
        $other = $this->makeCustomer('B');
        $path = "/{$a->id}/attachments/{$file->id}";
        $this->get("/admin/customers/{$other->id}/notes".$path)->assertNotFound();
        $this->get("{$this->notes}/{$b->id}/attachments/{$file->id}")->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->get($this->notes.$path)->assertRedirect('/admin/login');
        $this->actingAs($this->staff('author'), 'web')->get($this->notes.$path.'?download=1')->assertForbidden();
        $this->post($this->notes, ['attachments' => [UploadedFile::fake()->image('pic.png')]])->assertForbidden();
        $this->assertSame(2, $this->customer->notes()->count());
    }

    public function test_bad_file_or_limit_violation_rejects_the_entire_note(): void
    {
        $this->actingAs($this->staff(), 'web');
        $images = static fn (int $count, int $kb) => array_map(
            static fn ($index) => UploadedFile::fake()->image("image-{$index}.png", 10, 10)->size($kb),
            range(1, $count)
        );
        foreach ([
            [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->createWithContent('b.jpg', 'not an image')],
            [UploadedFile::fake()->createWithContent('fake.pdf', 'not a pdf')],
            $images(7, 1),
            $images(1, 4097),
            $images(4, 3100),
        ] as $files) {
            $this->post($this->notes, ['body' => 'Do not partially save', 'attachments' => $files])->assertSessionHasErrors();
            $this->assertSame(0, $this->customer->notes()->count());
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
        $this->post($this->notes, ['body' => '  '])->assertSessionHasErrors();
    }

    public function test_attachments_cannot_be_modified_or_removed_and_corrupted_bytes_are_not_served(): void
    {
        $this->actingAs($this->staff(), 'web');
        $note = $this->imageNote();
        $file = $note->attachments()->sole();
        $url = "{$this->notes}/{$note->id}";
        $this->assertContains($this->put($url, ['body' => 'Changed'])->status(), [302, 403, 409, 422]);
        $this->assertSame($note->body, $note->fresh()->body);
        $this->assertContains($this->delete($url)->status(), [302, 403, 409, 422]);
        $this->assertNotNull($note->fresh());
        $this->assertSame($file->sha256, $note->attachments()->sole()->sha256);
        Storage::disk('local')->assertExists($file->path);
        Storage::disk('local')->put($file->path, str_repeat('Z', (int) $file->size_bytes));
        $response = $this->get($url.'/attachments/'.$file->id);
        $this->assertContains($response->status(), [404, 409, 410, 422]);
    }

    public function test_text_only_notes_still_allow_edits_and_deletion(): void
    {
        $this->actingAs($this->staff('support'), 'web');
        $this->post($this->notes, ['body' => 'Initial'])->assertRedirect()->assertSessionHasNoErrors();
        $note = $this->customer->notes()->sole();
        $url = "{$this->notes}/{$note->id}";
        $this->put($url, ['body' => 'Edited'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Edited', $note->fresh()->body);
        $this->delete($url)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($note->fresh());
    }

    public function test_both_images_attach_to_the_original_note_without_rewriting_text_or_removing_the_customer(): void
    {
        $owner = $this->staff();
        $this->actingAs($owner, 'web')->post($this->notes, ['body' => 'Original report'])->assertSessionHasNoErrors();
        $note = $this->customer->notes()->sole();
        $files = fn () => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.jpg')];
        $this->actingAs($this->staff('support'), 'web')->post($this->notes, [
            'existing_note_id'=>$note->id, 'attachments'=>$files(),
        ])->assertForbidden();
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->actingAs($owner, 'web')->post($this->notes, [
            'existing_note_id'=>$note->id, 'attachments'=>$files(),
        ])->assertRedirect('/admin/customers/'.$this->customer->id.'#support')->assertSessionHasNoErrors();
        $this->assertSame('Original report', $this->customer->notes()->sole()->body);
        $this->assertSame(2, $note->attachments()->count());
        $item = $note->attachments()->firstOrFail();
        $this->assertNotSame($item->sha256, hash('sha256', Storage::disk('local')->get($item->path)));
        $this->post('/admin/customers/'.$this->customer->id.'/delete')->assertSessionHasErrors();
        $this->assertNotNull($this->customer->fresh());
        $this->assertFalse($note->delete());
        $this->assertSame(2, $note->attachments()->count());
    }
}
