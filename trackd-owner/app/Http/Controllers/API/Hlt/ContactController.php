<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltBlockedContact;
use App\Models\Hlt\HltUserSetting;
use App\Models\User;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $search = $request->query('search');

        $blockedIds = HltBlockedContact::where('user_id', $userId)->pluck('blocked_user_id');

        $users = User::query()
            ->where('id', '!=', $userId)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->select('id', 'name', 'email', 'phone')
            ->paginate(30);

        $settings = HltUserSetting::whereIn('user_id', $users->pluck('id'))
            ->get()
            ->keyBy('user_id');

        $users->getCollection()->transform(function ($u) use ($blockedIds, $settings) {
            $setting = $settings->get($u->id);
            return [
                'id' => $u->id,
                'name' => $u->name,
                'phone' => $u->raw_phone ?? $u->phone,
                'avatar_url' => $u->photo,
                'is_online' => (bool) ($setting->is_online ?? false),
                'last_seen_at' => $setting?->last_seen_at,
                'preferred_language' => $setting->preferred_language ?? 'en',
                'is_blocked' => $blockedIds->contains($u->id),
            ];
        });

        return response()->json(['data' => $users]);
    }

    public function blocked(Request $request)
    {
        $blocked = HltBlockedContact::with('blockedUser')
            ->where('user_id', $request->user()->id)
            ->get()
            ->map(function ($row) {
                $u = $row->blockedUser;
                return [
                    'id' => $u?->id,
                    'name' => $u?->name,
                    'phone' => $u?->raw_phone ?? $u?->phone,
                    'avatar_url' => $u?->photo,
                    'blocked_at' => $row->created_at,
                ];
            });

        return response()->json([
            'count' => $blocked->count(),
            'data' => $blocked,
        ]);
    }

    public function block(Request $request, int $userId)
    {
        if ($userId === $request->user()->id) {
            return response()->json(['message' => 'Cannot block yourself'], 422);
        }
        User::findOrFail($userId);

        HltBlockedContact::firstOrCreate([
            'user_id' => $request->user()->id,
            'blocked_user_id' => $userId,
        ]);

        return response()->json(['message' => 'Contact blocked successfully']);
    }

    public function unblock(Request $request, int $userId)
    {
        HltBlockedContact::where('user_id', $request->user()->id)
            ->where('blocked_user_id', $userId)
            ->delete();

        return response()->json(['message' => 'Contact unblocked successfully']);
    }

    public function settings(Request $request)
    {
        $setting = HltUserSetting::firstOrCreate(
            ['user_id' => $request->user()->id],
            ['preferred_language' => 'en', 'ringtone_id' => 'default']
        );

        return response()->json(['data' => $setting]);
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'preferred_language' => 'sometimes|string|max:10',
            'auto_translate' => 'sometimes|boolean',
            'ringtone_id' => 'sometimes|string|max:60',
            'notify_incoming_calls' => 'sometimes|boolean',
            'notify_missed_calls' => 'sometimes|boolean',
            'notify_call_ended' => 'sometimes|boolean',
            'is_online' => 'sometimes|boolean',
        ]);

        if (array_key_exists('is_online', $validated) && !$validated['is_online']) {
            $validated['last_seen_at'] = now();
        }

        $setting = HltUserSetting::updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return response()->json([
            'message' => 'Settings updated',
            'data' => $setting,
        ]);
    }
}
