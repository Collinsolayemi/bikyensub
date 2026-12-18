<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltBusinessPost;
use App\Models\Hlt\HltBusinessProfile;
use App\Models\Product;
use App\Models\Review;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $vendorTypeId = $request->query('vendor_type_id');

        $vendors = Vendor::query()
            ->where('is_active', 1)
            ->when($vendorTypeId, fn ($q) => $q->where('vendor_type_id', $vendorTypeId))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->paginate(20);

        return response()->json(['data' => $vendors]);
    }

    public function show(Request $request, int $vendorId)
    {
        $vendor = Vendor::findOrFail($vendorId);
        $profile = HltBusinessProfile::firstOrCreate(
            ['vendor_id' => $vendorId],
            [
                'is_verified' => false,
                'payment_methods' => ['Cash', 'Bank Transfer'],
                'trust_badges' => ['Verified Business'],
                'business_hours' => ['mon-fri' => '09:00 - 18:00'],
            ]
        );

        $isFollowing = DB::table('hlt_business_followers')
            ->where('vendor_id', $vendorId)
            ->where('user_id', $request->user()->id)
            ->exists();

        return response()->json([
            'data' => [
                'id' => $vendor->id,
                'name' => $vendor->name,
                'description' => $vendor->description,
                'phone' => $vendor->phone,
                'whatsapp_phone' => $profile->whatsapp_phone ?? $vendor->phone,
                'email' => $vendor->email,
                'address' => $vendor->address,
                'latitude' => $vendor->latitude,
                'longitude' => $vendor->longitude,
                'logo_url' => $vendor->logo,
                'cover_url' => $profile->cover_url ?? $vendor->feature_image,
                'is_verified' => $profile->is_verified,
                'is_open' => (bool) $vendor->is_open,
                'rating' => $vendor->rating,
                'reviews_count' => $vendor->reviews_count,
                'follower_count' => $profile->follower_count,
                'is_following' => $isFollowing,
                'business_hours' => $profile->business_hours,
                'payment_methods' => $profile->payment_methods,
                'trust_badges' => $profile->trust_badges,
                'vendor_type' => $vendor->vendor_type,
            ],
        ]);
    }

    public function follow(Request $request, int $vendorId)
    {
        Vendor::findOrFail($vendorId);
        $profile = HltBusinessProfile::firstOrCreate(['vendor_id' => $vendorId]);

        $exists = DB::table('hlt_business_followers')
            ->where('vendor_id', $vendorId)
            ->where('user_id', $request->user()->id)
            ->exists();

        if (!$exists) {
            DB::table('hlt_business_followers')->insert([
                'vendor_id' => $vendorId,
                'user_id' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $profile->increment('follower_count');
        }

        return response()->json(['message' => 'Followed business', 'follower_count' => $profile->fresh()->follower_count]);
    }

    public function unfollow(Request $request, int $vendorId)
    {
        $profile = HltBusinessProfile::where('vendor_id', $vendorId)->first();
        $deleted = DB::table('hlt_business_followers')
            ->where('vendor_id', $vendorId)
            ->where('user_id', $request->user()->id)
            ->delete();

        if ($deleted > 0 && $profile && $profile->follower_count > 0) {
            $profile->decrement('follower_count');
        }

        return response()->json(['message' => 'Unfollowed business', 'follower_count' => $profile?->fresh()?->follower_count ?? 0]);
    }

    public function catalog(Request $request, int $vendorId)
    {
        Vendor::findOrFail($vendorId);
        $categoryId = $request->query('category_id');
        $search = $request->query('search');

        $products = Product::where('vendor_id', $vendorId)
            ->where('is_active', 1)
            ->when($categoryId, fn ($q) => $q->whereHas('categories', fn ($c) => $c->where('categories.id', $categoryId)))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->paginate(30);

        return response()->json(['data' => $products]);
    }

    public function reviews(int $vendorId)
    {
        Vendor::findOrFail($vendorId);
        $reviews = Review::with('user:id,name')
            ->where('vendor_id', $vendorId)
            ->latest('id')
            ->paginate(20);

        return response()->json(['data' => $reviews]);
    }

    public function posts(Request $request, int $vendorId)
    {
        Vendor::findOrFail($vendorId);
        $type = $request->query('type'); // photo|post

        $posts = HltBusinessPost::with('author:id,name')
            ->where('vendor_id', $vendorId)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest('id')
            ->paginate(20);

        return response()->json(['data' => $posts]);
    }

    public function storePost(Request $request, int $vendorId)
    {
        Vendor::findOrFail($vendorId);
        $validated = $request->validate([
            'type' => 'required|in:photo,post',
            'caption' => 'nullable|string|max:2000',
            'media_url' => 'nullable|string|max:1000',
        ]);

        $post = HltBusinessPost::create([
            'vendor_id' => $vendorId,
            'author_id' => $request->user()->id,
            'type' => $validated['type'],
            'caption' => $validated['caption'] ?? null,
            'media_url' => $validated['media_url'] ?? null,
        ]);

        return response()->json(['data' => $post], 201);
    }
}
