<?php

namespace App\Http\Controllers\API\Hlt;

use App\Http\Controllers\Controller;
use App\Models\Hlt\HltCart;
use App\Models\Hlt\HltCartItem;
use App\Models\Hlt\HltConversation;
use App\Models\Hlt\HltConversationParticipant;
use App\Models\Hlt\HltMessage;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(Request $request)
    {
        $validated = $request->validate(['vendor_id' => 'required|integer|exists:vendors,id']);

        $cart = HltCart::with('items', 'vendor:id,name')
            ->firstOrCreate(
                [
                    'user_id' => $request->user()->id,
                    'vendor_id' => $validated['vendor_id'],
                    'status' => 'draft',
                ],
                ['total_amount' => 0]
            );

        return response()->json(['data' => $cart]);
    }

    public function addItem(Request $request)
    {
        $validated = $request->validate([
            'vendor_id' => 'required|integer|exists:vendors,id',
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'sometimes|integer|min:1|max:999',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $qty = $validated['quantity'] ?? 1;
        $price = ($product->discount_price && $product->discount_price > 0)
            ? $product->discount_price
            : $product->price;

        $cart = HltCart::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'vendor_id' => $validated['vendor_id'],
                'status' => 'draft',
            ],
            ['total_amount' => 0]
        );

        $item = HltCartItem::where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->first();

        if ($item) {
            $item->increment('quantity', $qty);
        } else {
            HltCartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'name' => $product->name,
                'unit_price' => $price,
                'quantity' => $qty,
                'image_url' => $product->photo,
            ]);
        }

        $cart->recalculateTotal();

        return response()->json(['data' => $cart->fresh('items')], 201);
    }

    public function updateItem(Request $request, int $itemId)
    {
        $validated = $request->validate(['quantity' => 'required|integer|min:1|max:999']);

        $item = HltCartItem::whereHas('cart', fn ($q) => $q->where('user_id', $request->user()->id)->where('status', 'draft'))
            ->findOrFail($itemId);

        $item->update(['quantity' => $validated['quantity']]);
        $item->cart->recalculateTotal();

        return response()->json(['data' => $item->cart->fresh('items')]);
    }

    public function removeItem(Request $request, int $itemId)
    {
        $item = HltCartItem::whereHas('cart', fn ($q) => $q->where('user_id', $request->user()->id)->where('status', 'draft'))
            ->findOrFail($itemId);

        $cart = $item->cart;
        $item->delete();
        $cart->recalculateTotal();

        return response()->json(['data' => $cart->fresh('items')]);
    }

    public function sendToBusinessChat(Request $request)
    {
        $validated = $request->validate([
            'vendor_id' => 'required|integer|exists:vendors,id',
            'note' => 'nullable|string|max:1000',
        ]);

        $userId = $request->user()->id;
        $cart = HltCart::with('items')
            ->where('user_id', $userId)
            ->where('vendor_id', $validated['vendor_id'])
            ->where('status', 'draft')
            ->firstOrFail();

        if ($cart->items->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 422);
        }

        Vendor::findOrFail($validated['vendor_id']);

        $conversation = HltConversation::where('type', 'business')
            ->where('vendor_id', $validated['vendor_id'])
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->first();

        if (!$conversation) {
            $conversation = HltConversation::create([
                'type' => 'business',
                'vendor_id' => $validated['vendor_id'],
                'created_by' => $userId,
            ]);
            HltConversationParticipant::create([
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
                'role' => 'admin',
            ]);
        }

        $payload = [
            'cart_id' => $cart->id,
            'vendor_id' => $cart->vendor_id,
            'item_count' => $cart->items->sum('quantity'),
            'total_amount' => $cart->total_amount,
            'items' => $cart->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'name' => $i->name,
                'unit_price' => $i->unit_price,
                'quantity' => $i->quantity,
                'image_url' => $i->image_url,
            ])->values()->all(),
        ];

        $message = HltMessage::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $userId,
            'type' => 'cart',
            'body' => $validated['note'] ?? 'Sent a cart order inquiry',
            'cart_payload' => $payload,
        ]);

        $conversation->update(['last_message_at' => now()]);
        $cart->update([
            'status' => 'sent',
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
        ]);

        return response()->json([
            'message' => 'Cart sent to business chat',
            'conversation_id' => $conversation->id,
            'data' => $message,
        ], 201);
    }
}
