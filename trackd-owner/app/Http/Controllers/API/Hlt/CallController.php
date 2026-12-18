<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltCall;
use App\Models\Hlt\HltCallParticipant;
use App\Models\Hlt\HltCallSignal;
use App\Traits\FirebaseMessagingTrait;
use Illuminate\Http\Request;

class CallController extends Controller
{
    use FirebaseMessagingTrait;
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $filter = $request->query('filter', 'all'); // all|voice|video|missed|recorded

        $calls = HltCall::with('initiator:id,name,phone', 'participants.user:id,name,phone')
            ->where(function ($q) use ($userId) {
                $q->where('initiator_id', $userId)
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $userId));
            })
            ->when($filter === 'voice', fn ($q) => $q->where('type', 'voice'))
            ->when($filter === 'video', fn ($q) => $q->whereIn('type', ['video', 'group']))
            ->when($filter === 'missed', fn ($q) => $q->where('status', 'missed'))
            ->when($filter === 'recorded', fn ($q) => $q->where('recording_status', 'completed'))
            ->latest('id')
            ->paginate(30);

        return response()->json(['filter' => $filter, 'data' => $calls]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:voice,video,group',
            'conversation_id' => 'nullable|integer|exists:hlt_conversations,id',
            'participant_ids' => 'required|array|min:1|max:7', // initiator + max 7 = 8 total
            'participant_ids.*' => 'integer|exists:users,id',
            'translation_enabled' => 'sometimes|boolean',
            'source_lang' => 'nullable|string|max:10',
            'target_lang' => 'nullable|string|max:10',
        ]);

        $userId = $request->user()->id;

        $call = HltCall::create([
            'initiator_id' => $userId,
            'conversation_id' => $validated['conversation_id'] ?? null,
            'type' => $validated['type'],
            'status' => 'ringing',
            'translation_enabled' => $validated['translation_enabled'] ?? false,
            'source_lang' => $validated['source_lang'] ?? null,
            'target_lang' => $validated['target_lang'] ?? null,
            'started_at' => now(),
        ]);

        HltCallParticipant::create([
            'call_id' => $call->id,
            'user_id' => $userId,
            'status' => 'joined',
            'joined_at' => now(),
        ]);

        foreach (array_unique($validated['participant_ids']) as $pid) {
            if ((int) $pid !== $userId) {
                HltCallParticipant::create([
                    'call_id' => $call->id,
                    'user_id' => $pid,
                    'status' => 'invited',
                ]);

                try {
                    $this->sendOrderFirebaseNotification(
                        (string) $pid,
                        'Incoming ' . ucfirst($call->type) . ' Call',
                        $request->user()->name . ' is calling you',
                        ['is_hlt_call' => '1', 'call_id' => (string) $call->id, 'call_type' => $call->type]
                    );
                } catch (\Throwable $e) {
                    // Firebase credentials optional until configured
                }
            }
        }

        return response()->json(['data' => $call->load('participants.user:id,name,phone')], 201);
    }

    public function show(int $callId)
    {
        $call = HltCall::with('initiator:id,name,phone', 'participants.user:id,name,phone')->findOrFail($callId);

        return response()->json(['data' => $call]);
    }

    public function updateStatus(Request $request, int $callId)
    {
        $call = HltCall::findOrFail($callId);
        $userId = $request->user()->id;

        $validated = $request->validate([
            'action' => 'required|in:accept,decline,end,miss,toggle_translation',
            'translation_enabled' => 'sometimes|boolean',
            'source_lang' => 'nullable|string|max:10',
            'target_lang' => 'nullable|string|max:10',
        ]);

        $participant = HltCallParticipant::where('call_id', $callId)->where('user_id', $userId)->first();

        switch ($validated['action']) {
            case 'accept':
                $call->update(['status' => 'active', 'started_at' => $call->started_at ?? now()]);
                $participant?->update(['status' => 'joined', 'joined_at' => now()]);
                break;
            case 'decline':
                $participant?->update(['status' => 'declined']);
                if ($call->type !== 'group') {
                    $call->update(['status' => 'declined', 'ended_at' => now()]);
                }
                break;
            case 'miss':
                $call->update(['status' => 'missed', 'ended_at' => now()]);
                break;
            case 'end':
                $endedAt = now();
                $duration = $call->started_at ? $endedAt->diffInSeconds($call->started_at) : 0;
                $call->update([
                    'status' => 'ended',
                    'ended_at' => $endedAt,
                    'duration_sec' => $duration,
                ]);
                $participant?->update(['status' => 'left', 'left_at' => $endedAt]);
                break;
            case 'toggle_translation':
                $call->update([
                    'translation_enabled' => $validated['translation_enabled'] ?? !$call->translation_enabled,
                    'source_lang' => $validated['source_lang'] ?? $call->source_lang,
                    'target_lang' => $validated['target_lang'] ?? $call->target_lang,
                ]);
                break;
        }

        return response()->json(['data' => $call->fresh('participants.user:id,name,phone')]);
    }

    public function requestRecording(Request $request, int $callId)
    {
        $call = HltCall::findOrFail($callId);
        $userId = $request->user()->id;

        // Reset consent for all participants; requester automatically consents
        HltCallParticipant::where('call_id', $callId)->update(['recording_consent' => null]);
        HltCallParticipant::where('call_id', $callId)
            ->where('user_id', $userId)
            ->update(['recording_consent' => true]);

        $call->update([
            'recording_status' => 'pending_consent',
            'recording_requested_by' => $userId,
        ]);

        return response()->json([
            'message' => 'Recording consent requested from all participants',
            'data' => $call->fresh('participants'),
        ]);
    }

    public function submitRecordingConsent(Request $request, int $callId)
    {
        $validated = $request->validate(['accepted' => 'required|boolean']);
        $call = HltCall::findOrFail($callId);

        $participant = HltCallParticipant::where('call_id', $callId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $participant->update(['recording_consent' => $validated['accepted']]);

        if (!$validated['accepted']) {
            $call->update(['recording_status' => 'none']);
            return response()->json(['message' => 'Recording declined by participant', 'data' => $call->fresh('participants')]);
        }

        $pendingOrDeclined = HltCallParticipant::where('call_id', $callId)
            ->whereIn('status', ['joined', 'invited'])
            ->where(fn ($q) => $q->whereNull('recording_consent')->orWhere('recording_consent', false))
            ->exists();

        if (!$pendingOrDeclined) {
            $call->update(['recording_status' => 'recording']);
        }

        return response()->json(['data' => $call->fresh('participants')]);
    }

    public function stopRecording(Request $request, int $callId)
    {
        $validated = $request->validate(['recording_url' => 'nullable|string|max:1000']);
        $call = HltCall::findOrFail($callId);

        $call->update([
            'recording_status' => 'completed',
            'recording_url' => $validated['recording_url'] ?? $call->recording_url,
        ]);

        return response()->json(['message' => 'Recording stopped', 'data' => $call]);
    }

    public function iceConfig(int $callId)
    {
        HltCall::findOrFail($callId);

        $iceServers = [
            ['urls' => ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302']],
        ];

        $turnUrl = env('HLT_TURN_URL');
        if (!empty($turnUrl)) {
            $iceServers[] = [
                'urls' => [$turnUrl],
                'username' => env('HLT_TURN_USERNAME', ''),
                'credential' => env('HLT_TURN_PASSWORD', ''),
            ];
        }

        return response()->json(['data' => ['ice_servers' => $iceServers]]);
    }

    public function sendSignal(Request $request, int $callId)
    {
        HltCall::findOrFail($callId);
        $validated = $request->validate([
            'signal_type' => 'required|in:offer,answer,ice_candidate,renegotiate',
            'target_user_id' => 'nullable|integer|exists:users,id',
            'payload' => 'required|array',
        ]);

        $signal = HltCallSignal::create([
            'call_id' => $callId,
            'sender_id' => $request->user()->id,
            'target_user_id' => $validated['target_user_id'] ?? null,
            'signal_type' => $validated['signal_type'],
            'payload' => $validated['payload'],
        ]);

        return response()->json(['data' => $signal], 201);
    }

    public function getSignals(Request $request, int $callId)
    {
        HltCall::findOrFail($callId);
        $userId = $request->user()->id;
        $afterId = (int) $request->query('after_id', 0);

        $signals = HltCallSignal::where('call_id', $callId)
            ->where('id', '>', $afterId)
            ->where('sender_id', '!=', $userId)
            ->where(function ($q) use ($userId) {
                $q->whereNull('target_user_id')->orWhere('target_user_id', $userId);
            })
            ->orderBy('id')
            ->limit(100)
            ->get();

        return response()->json(['data' => $signals]);
    }
}
