<?php

namespace App\Http\Controllers\Admin;

use App\Models\PhoneCall;
use App\Services\CloudPhone\CallTranscript;
use App\Models\ReceptionCallNote;
use App\Services\CloudPhone\CustomerMatcher;
use App\Services\CloudPhone\ReceptionRecording;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Env;
use Symfony\Component\HttpFoundation\Response;

final class CallHistoryController
{
    /** Mirror the desk bootstrap. An explicit empty setting disables the fallback. */
    public static function lines(): array
    {
        $lines = (array) config('reception.extensions', []);
        if (! $lines && app()->isProduction() && Env::get('RECEPTION_PHONE_EXTENSIONS') === null) {
            $file = base_path('reception-runtime/verified-lines.txt');
            $lines = is_readable($file) ? file($file, FILE_SKIP_EMPTY_LINES | FILE_IGNORE_NEW_LINES) : [];
        }

        return array_values(array_filter($lines ?: [], static fn ($value) => is_string($value)
            && preg_match('/\A[0-9]{8,15}\z/D', $value) === 1));
    }

    private function resolve(Request $request, string $id): PhoneCall
    {
        abort_unless($request->user('web')?->isAdmin(), 403);
        $call = PhoneCall::where('direction', 'incoming')->whereIn('callee_extension', self::lines())
            ->whereNotNull('started_at')->findOrFail($id);
        if ($request->has('customer')) {
            $customer = $request->query('customer');
            abort_unless(is_string($customer) && ctype_digit($customer) && $call->isConfidentMatch()
                && (string) $call->customer_id === $customer, 404);
            $match = app(CustomerMatcher::class)->match($call->caller_number);
            abort_unless($match['confidence'] === PhoneCall::MATCH_EXACT
                && (string) $match['customer_id'] === $customer, 404);
        }

        return app(\App\Services\CloudPhone\ReceptionCallRecovery::class)->forHistory($call, self::lines());
    }

    public function detail(Request $request, string $call): Response
    {
        $row = $this->resolve($request, $call);
        $note = Schema::hasTable('reception_call_notes')
            ? ReceptionCallNote::where('call_reference_id', $row->call_reference_id)->first() : null;

        return response()->json([
            'note' => $note ? [
                'summary' => $note->summary, 'name' => $note->caller_name,
                'time' => sdate_full($note->updated_at),
                'editor' => $note->editor_user_id ? \App\Models\User::find($note->editor_user_id)?->name : null,
            ] : null,
            'transcript' => app(CallTranscript::class)->read($row),
            'recording' => $row->ended_at ? ReceptionRecording::availability($row) : 'pending',
        ])->header('Cache-Control', 'private, no-store');
    }

    public function transcribe(Request $request, string $call, CallTranscript $speech): Response
    {
        $row = $this->resolve($request,$call);
        $check = validator($request->only(['part','accept']),['part'=>'required|integer|min:0|max:16','accept'=>'accepted']);
        if ($check->fails()) return response()->json(['error'=>'consent_or_part_required'],422)->header('Cache-Control','private, no-store');
        $data = $check->validated();
        abort_unless($row->ended_at && $row->recording_id, 404);
        try {
            $value = $speech->step($row,(int)$data['part'],(int)$request->user('web')->id);
        } catch (\Throwable) {
            return response()->json(['error'=>'speech_unavailable'],409)->header('Cache-Control','private, no-store');
        }
        return response()->json($value)->header('Cache-Control','private, no-store');
    }

    public function audio(Request $request, string $call, ReceptionRecording $recordings): Response
    {
        $row = $this->resolve($request, $call);
        abort_unless($row->ended_at, 404);
        $id = $recordings->recordingId($row);
        abort_if($id === null, 404);
        if ($request->boolean('check')) {
            return response()->json(['available' => true])->header('Cache-Control', 'private, no-store');
        }
        $audio = $recordings->audio($id, $request->header('Range'));
        $audio->headers->set('Cache-Control', 'private, no-store');
        $audio->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        return $audio;
    }
}
