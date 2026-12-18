<?php

namespace App\Http\Controllers\API\MoneyTransfer;

use App\Http\Controllers\Controller;
use App\Models\MoneyTransfer\MtfRecipient;
use App\Services\MoneyTransfer\GatewayManager;
use Illuminate\Http\Request;

class RecipientController extends Controller
{
    public function index(Request $request)
    {
        $recipients = MtfRecipient::where('user_id', $request->user()->id)
            ->orderByDesc('is_trusted')
            ->latest('id')
            ->get();

        return response()->json(['data' => $recipients]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'country' => 'required|string|max:60',
            'country_code' => 'sometimes|string|max:5',
            'currency' => 'sometimes|string|max:10',
            'recipient_name' => 'required|string|max:120',
            'bank_name' => 'required|string|max:120',
            'bank_code' => 'nullable|string|max:30',
            'account_number' => 'required|string|max:40',
            'sort_code' => 'nullable|string|max:30',
            'nickname' => 'nullable|string|max:60',
            'is_trusted' => 'sometimes|boolean',
        ]);

        $recipient = MtfRecipient::create(array_merge($validated, [
            'user_id' => $request->user()->id,
        ]));

        return response()->json(['message' => 'Recipient saved', 'data' => $recipient], 201);
    }

    public function update(Request $request, int $id)
    {
        $recipient = MtfRecipient::where('user_id', $request->user()->id)->findOrFail($id);

        $validated = $request->validate([
            'country' => 'sometimes|string|max:60',
            'country_code' => 'sometimes|string|max:5',
            'currency' => 'sometimes|string|max:10',
            'recipient_name' => 'sometimes|string|max:120',
            'bank_name' => 'sometimes|string|max:120',
            'bank_code' => 'nullable|string|max:30',
            'account_number' => 'sometimes|string|max:40',
            'sort_code' => 'nullable|string|max:30',
            'nickname' => 'nullable|string|max:60',
            'is_trusted' => 'sometimes|boolean',
        ]);

        $recipient->update($validated);

        return response()->json(['message' => 'Recipient updated', 'data' => $recipient]);
    }

    public function destroy(Request $request, int $id)
    {
        $recipient = MtfRecipient::where('user_id', $request->user()->id)->findOrFail($id);
        $recipient->delete();

        return response()->json(['message' => 'Recipient deleted']);
    }

    public function countriesAndBanks(Request $request, GatewayManager $gateways)
    {
        $countryCode = strtoupper($request->query('country_code', 'NG'));
        $banks = $gateways->resolve()->fetchBanks($countryCode);

        return response()->json([
            'countries' => [
                ['code' => 'NG', 'name' => 'Nigeria', 'currency' => 'NGN'],
                ['code' => 'GB', 'name' => 'United Kingdom', 'currency' => 'GBP'],
                ['code' => 'US', 'name' => 'United States', 'currency' => 'USD'],
                ['code' => 'CA', 'name' => 'Canada', 'currency' => 'CAD'],
                ['code' => 'DE', 'name' => 'Germany', 'currency' => 'EUR'],
                ['code' => 'AE', 'name' => 'United Arab Emirates', 'currency' => 'AED'],
            ],
            'country_code' => $countryCode,
            'banks' => $banks,
        ]);
    }
}
