<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltStatus;
use App\Models\Hlt\HltStatusView;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $active = HltStatus::with('user:id,name,phone', 'views')
            ->where('expires_at', '>', now())
            ->latest('created_at')
            ->get();

        $myStatuses = $active->where('user_id', $userId)->values();
        $others = $active->where('user_id', '!=', $userId);

        $recentUpdates = [];
        $viewedUpdates = [];

        foreach ($others->groupBy('user_id') as $authorId => $items) {
            $allViewed = $items->every(fn ($s) => $s->views->contains('viewer_id', $userId));
            $entry = [
                'user' => $items->first()->user,
                'statuses' => $items->values(),
            ];
            if ($allViewed) {
                $viewedUpdates[] = $entry;
            } else {
                $recentUpdates[] = $entry;
            }
        }

        return response()->json([
            'my_statuses' => $myStatuses,
            'recent_updates' => $recentUpdates,
            'viewed_updates' => $viewedUpdates,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'media_type' => 'required|in:camera,gallery,text',
            'media_url' => 'nullable|string|max:1000',
            'text' => 'nullable|string|max:1000',
            'background_color' => 'nullable|string|max:20',
        ]);

        $status = HltStatus::create([
            'user_id' => $request->user()->id,
            'media_type' => $validated['media_type'],
            'media_url' => $validated['media_url'] ?? null,
            'text' => $validated['text'] ?? null,
            'background_color' => $validated['background_color'] ?? '#1E293B',
            'expires_at' => now()->addHours(24),
        ]);

        return response()->json(['data' => $status], 201);
    }

    public function markViewed(Request $request, int $statusId)
    {
        HltStatus::findOrFail($statusId);

        HltStatusView::firstOrCreate(
            ['status_id' => $statusId, 'viewer_id' => $request->user()->id],
            ['viewed_at' => now()]
        );

        return response()->json(['message' => 'Status marked as viewed']);
    }

    public function destroy(Request $request, int $statusId)
    {
        $status = HltStatus::where('user_id', $request->user()->id)->findOrFail($statusId);
        $status->delete();

        return response()->json(['message' => 'Status deleted']);
    }
}
