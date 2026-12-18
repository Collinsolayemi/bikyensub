<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltChannel;
use App\Models\Hlt\HltConversation;
use App\Models\Hlt\HltConversationParticipant;
use App\Models\Hlt\HltMessage;
use App\Services\Hlt\TranslationService;
use App\Traits\FirebaseMessagingTrait;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    use FirebaseMessagingTrait;
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $filter = $request->query('filter', 'all'); // all|unread|groups|channels|business
        $search = $request->query('search');

        if ($filter === 'channels') {
            $channels = HltChannel::whereHas('members', fn ($q) => $q->where('user_id', $userId))
                ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
                ->latest('updated_at')
                ->paginate(20);

            return response()->json(['filter' => 'channels', 'data' => $channels]);
        }

        $query = HltConversation::with(['lastMessage.sender:id,name', 'vendor:id,name,phone', 'participants.user:id,name,phone'])
            ->whereHas('participants', function ($q) use ($userId, $filter) {
                $q->where('user_id', $userId);
                if ($filter === 'unread') {
                    $q->where('unread_count', '>', 0);
                }
            })
            ->when($filter === 'groups', fn ($q) => $q->where('type', 'group'))
            ->when($filter === 'business', fn ($q) => $q->where('type', 'business'))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhereHas('participants.user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at');

        return response()->json(['filter' => $filter, 'data' => $query->paginate(25)]);
    }

    public function startDirect(Request $request)
    {
        $validated = $request->validate([
            'peer_user_id' => 'required_without:vendor_id|integer|exists:users,id',
            'vendor_id' => 'nullable|integer|exists:vendors,id',
        ]);

        $userId = $request->user()->id;
        $type = !empty($validated['vendor_id']) ? 'business' : 'direct';

        if ($type === 'business') {
            $existing = HltConversation::where('type', 'business')
                ->where('vendor_id', $validated['vendor_id'])
                ->whereHas('participants', fn ($q) => $q->where('user_id', $userId))
                ->first();
        } else {
            $peerId = $validated['peer_user_id'];
            $existing = HltConversation::where('type', 'direct')
                ->whereHas('participants', fn ($q) => $q->where('user_id', $userId))
                ->whereHas('participants', fn ($q) => $q->where('user_id', $peerId))
                ->first();
        }

        if ($existing) {
            return response()->json(['data' => $existing->load('participants.user:id,name,phone', 'vendor:id,name')]);
        }

        $conversation = HltConversation::create([
            'type' => $type,
            'vendor_id' => $validated['vendor_id'] ?? null,
            'created_by' => $userId,
        ]);

        HltConversationParticipant::create([
            'conversation_id' => $conversation->id,
            'user_id' => $userId,
            'role' => 'admin',
        ]);

        if (!empty($validated['peer_user_id']) && $validated['peer_user_id'] !== $userId) {
            HltConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $validated['peer_user_id'],
                'role' => 'member',
            ]);
        }

        return response()->json([
            'data' => $conversation->load('participants.user:id,name,phone', 'vendor:id,name'),
        ], 201);
    }

    public function messages(Request $request, int $conversationId)
    {
        $participant = HltConversationParticipant::where('conversation_id', $conversationId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($request->boolean('mark_read', true)) {
            $participant->update(['unread_count' => 0, 'last_read_at' => now()]);
        }

        $messages = HltMessage::with('sender:id,name,phone', 'replyTo')
            ->where('conversation_id', $conversationId)
            ->latest('id')
            ->paginate(40);

        return response()->json(['data' => $messages]);
    }

    public function sendMessage(Request $request, int $conversationId, TranslationService $translator)
    {
        $userId = $request->user()->id;
        $conversation = HltConversation::whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->findOrFail($conversationId);

        $validated = $request->validate([
            'type' => 'sometimes|in:text,image,video,document,audio,cart',
            'body' => 'nullable|string|max:5000',
            'reply_to_id' => 'nullable|integer|exists:hlt_messages,id',
            'attachments' => 'nullable|array',
            'source_lang' => 'nullable|string|max:10',
            'target_lang' => 'nullable|string|max:10',
        ]);

        $body = $validated['body'] ?? null;
        $translatedBody = null;
        $sourceLang = $validated['source_lang'] ?? $conversation->source_lang;
        $targetLang = $validated['target_lang'] ?? $conversation->target_lang;

        if (!empty($body) && ($conversation->translation_enabled || !empty($validated['target_lang']))) {
            $res = $translator->translate($body, $targetLang, $sourceLang);
            $translatedBody = $res['translated_text'];
        }

        $message = HltMessage::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $userId,
            'reply_to_id' => $validated['reply_to_id'] ?? null,
            'type' => $validated['type'] ?? 'text',
            'body' => $body,
            'translated_body' => $translatedBody,
            'source_lang' => $sourceLang,
            'target_lang' => $targetLang,
            'attachments' => $validated['attachments'] ?? null,
        ]);

        $conversation->update(['last_message_at' => now()]);

        HltConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', '!=', $userId)
            ->increment('unread_count');

        $recipientIds = HltConversationParticipant::where('conversation_id', $conversation->id)
            ->where('user_id', '!=', $userId)
            ->where('is_muted', false)
            ->pluck('user_id');

        foreach ($recipientIds as $rid) {
            try {
                $this->sendOrderFirebaseNotification(
                    (string) $rid,
                    $request->user()->name,
                    $body ?: ('Sent ' . ($validated['type'] ?? 'message')),
                    ['is_hlt_chat' => '1', 'conversation_id' => (string) $conversation->id]
                );
            } catch (\Throwable $e) {
                // Firebase credentials optional until configured
            }
        }

        return response()->json(['data' => $message->load('sender:id,name')], 201);
    }

    public function toggleTranslation(Request $request, int $conversationId)
    {
        $userId = $request->user()->id;
        $conversation = HltConversation::whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->findOrFail($conversationId);

        $validated = $request->validate([
            'translation_enabled' => 'required|boolean',
            'source_lang' => 'sometimes|string|max:10',
            'target_lang' => 'sometimes|string|max:10',
        ]);

        $conversation->update($validated);

        return response()->json(['data' => $conversation]);
    }

    public function translateText(Request $request, TranslationService $translator)
    {
        $validated = $request->validate([
            'text' => 'required|string|max:5000',
            'target_lang' => 'required|string|max:10',
            'source_lang' => 'nullable|string|max:10',
        ]);

        $result = $translator->translate(
            $validated['text'],
            $validated['target_lang'],
            $validated['source_lang'] ?? null
        );

        return response()->json(['data' => $result]);
    }

    public function markRead(Request $request, int $conversationId)
    {
        HltConversationParticipant::where('conversation_id', $conversationId)
            ->where('user_id', $request->user()->id)
            ->update(['unread_count' => 0, 'last_read_at' => now()]);

        return response()->json(['message' => 'Conversation marked as read']);
    }

    public function deleteMessage(Request $request, int $conversationId, int $messageId)
    {
        $message = HltMessage::where('conversation_id', $conversationId)
            ->where('sender_id', $request->user()->id)
            ->findOrFail($messageId);

        $message->delete();

        return response()->json(['message' => 'Message deleted']);
    }
}
