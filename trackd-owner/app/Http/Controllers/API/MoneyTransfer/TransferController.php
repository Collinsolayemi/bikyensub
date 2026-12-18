<?php

namespace App\Http\Controllers\API\MoneyTransfer;

use App\Http\Controllers\Controller;
use App\Models\MoneyTransfer\MtfExchangeRate;
use App\Models\MoneyTransfer\MtfRecipient;
use App\Models\MoneyTransfer\MtfTransfer;
use App\Models\MoneyTransfer\MtfUserPin;
use App\Models\Wallet;
use App\Services\MoneyTransfer\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TransferController extends Controller
{
    public function calculateFee(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'corridor' => 'sometimes|in:local,international',
            'source_currency' => 'sometimes|string|max:10',
            'target_currency' => 'sometimes|string|max:10',
        ]);

        $amount = (float) $validated['amount'];
        $corridor = $validated['corridor'] ?? 'international';
        $source = strtoupper($validated['source_currency'] ?? ($corridor === 'local' ? 'NGN' : 'USD'));
        $target = strtoupper($validated['target_currency'] ?? 'NGN');

        $fee = $corridor === 'local'
            ? min(100.0, max(25.0, round($amount * 0.005, 2)))
            : min(15.0, max(2.0, round($amount * 0.02, 2)));

        $fxMargin = $corridor === 'local' ? 0.0 : round($amount * 0.01, 2);
        $rateRow = MtfExchangeRate::where('base_currency', $source)->where('target_currency', $target)->first();
        $rate = $rateRow ? $rateRow->rate : 1.0;

        $totalToPay = round($amount + $fee + $fxMargin, 2);
        $receiveAmount = round($amount * $rate, 2);

        return response()->json([
            'data' => [
                'corridor' => $corridor,
                'source_currency' => $source,
                'target_currency' => $target,
                'amount' => $amount,
                'transfer_fee' => $fee,
                'fx_margin' => $fxMargin,
                'exchange_rate' => $rate,
                'total_to_pay' => $totalToPay,
                'receive_amount' => $receiveAmount,
            ],
        ]);
    }

    public function feesAndLimits()
    {
        return response()->json([
            'data' => [
                'international' => [
                    'currency' => 'USD',
                    'fee_range' => '$2.00 - $15.00 (2%)',
                    'fx_margin' => '1% - 3%',
                    'min_transfer' => 10.00,
                    'max_per_transfer' => 2000.00,
                    'daily_limit' => 5000.00,
                    'monthly_limit' => 15000.00,
                ],
                'local_nigeria' => [
                    'currency' => 'NGN',
                    'fee_range' => '₦25 - ₦100',
                    'fx_margin' => '0%',
                    'min_transfer' => 100.00,
                    'max_per_transfer' => 200000.00,
                    'daily_limit' => 500000.00,
                    'monthly_limit' => 2000000.00,
                ],
            ],
        ]);
    }

    public function exchangeRates(Request $request)
    {
        $rates = MtfExchangeRate::orderBy('base_currency')->get();
        $from = strtoupper($request->query('from', 'USD'));
        $to = strtoupper($request->query('to', 'NGN'));
        $amount = (float) $request->query('amount', 0);

        $converted = null;
        if ($amount > 0) {
            $row = $rates->first(fn ($r) => $r->base_currency === $from && $r->target_currency === $to);
            $rate = $row ? $row->rate : 1.0;
            $converted = [
                'from' => $from,
                'to' => $to,
                'amount' => $amount,
                'rate' => $rate,
                'receive_amount' => round($amount * $rate, 2),
            ];
        }

        return response()->json([
            'data' => [
                'rates' => $rates,
                'conversion' => $converted,
            ],
        ]);
    }

    public function setPin(Request $request)
    {
        $validated = $request->validate(['pin' => 'required|digits:4']);
        MtfUserPin::updateOrCreate(
            ['user_id' => $request->user()->id],
            ['pin_hash' => Hash::make($validated['pin'])]
        );

        return response()->json(['message' => 'Transfer PIN saved']);
    }

    public function verifyPin(Request $request)
    {
        $validated = $request->validate(['pin' => 'required|digits:4']);
        $pin = MtfUserPin::where('user_id', $request->user()->id)->first();
        if (!$pin || !Hash::check($validated['pin'], $pin->pin_hash)) {
            return response()->json(['valid' => false, 'message' => 'Invalid 4-digit PIN'], 422);
        }

        return response()->json(['valid' => true, 'message' => 'PIN verified']);
    }

    public function initiate(Request $request, GatewayManager $gateways)
    {
        $validated = $request->validate([
            'recipient_id' => 'required|integer|exists:mtf_recipients,id',
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|in:wallet,card,other',
            'gateway' => 'nullable|in:flutterwave,alternative,paystack,stripe',
            'pin' => 'required|digits:4',
            'corridor' => 'sometimes|in:local,international',
            'source_currency' => 'sometimes|string|max:10',
        ]);

        $user = $request->user();
        $pinRow = MtfUserPin::where('user_id', $user->id)->first();
        if (!$pinRow || !Hash::check($validated['pin'], $pinRow->pin_hash)) {
            return response()->json(['message' => 'Invalid 4-digit transfer PIN'], 422);
        }

        $recipient = MtfRecipient::where('user_id', $user->id)->findOrFail($validated['recipient_id']);
        $corridor = $validated['corridor'] ?? ($recipient->country_code === 'NG' ? 'local' : 'international');
        $source = strtoupper($validated['source_currency'] ?? ($corridor === 'local' ? 'NGN' : 'USD'));
        $target = strtoupper($recipient->currency ?: 'NGN');
        $amount = (float) $validated['amount'];

        $fee = $corridor === 'local'
            ? min(100.0, max(25.0, round($amount * 0.005, 2)))
            : min(15.0, max(2.0, round($amount * 0.02, 2)));
        $fxMargin = $corridor === 'local' ? 0.0 : round($amount * 0.01, 2);
        $rateRow = MtfExchangeRate::where('base_currency', $source)->where('target_currency', $target)->first();
        $rate = $rateRow ? $rateRow->rate : 1.0;

        $totalPaid = round($amount + $fee + $fxMargin, 2);
        $receiveAmount = round($amount * $rate, 2);
        $reference = 'MT' . date('YmdHis') . random_int(100, 999);

        $gatewayUsed = $validated['payment_method'] === 'wallet'
            ? 'wallet'
            : ($validated['gateway'] ?? setting('mtf_active_gateway', 'flutterwave'));

        $gatewayMeta = [];
        $status = 'processing';

        if ($validated['payment_method'] === 'wallet') {
            $wallet = Wallet::firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
            if ($wallet->balance < $totalPaid) {
                return response()->json(['message' => 'Insufficient wallet balance'], 422);
            }
            $wallet->decrement('balance', $totalPaid);
            $status = 'completed';
            $gatewayMeta = ['gateway' => 'wallet', 'gateway_reference' => $reference];
        } else {
            $gw = $gateways->resolve($gatewayUsed);
            $charge = $gw->initiateCardCharge([
                'reference' => $reference,
                'total_paid' => $totalPaid,
                'source_currency' => $source,
                'email' => $user->email,
                'name' => $user->name,
            ]);
            $gatewayMeta = $charge;
            $status = $charge['status'] === 'failed' ? 'failed' : 'processing';
        }

        $nowIso = now()->toIso8601String();
        $steps = [
            ['step' => 'Transfer Initiated', 'completed' => true, 'at' => $nowIso],
            ['step' => 'Processing', 'completed' => true, 'at' => $nowIso],
            ['step' => 'Transfer Completed', 'completed' => $status === 'completed', 'at' => $status === 'completed' ? $nowIso : null],
            ['step' => 'Notification Sent', 'completed' => $status === 'completed', 'at' => $status === 'completed' ? $nowIso : null],
        ];

        $transfer = MtfTransfer::create([
            'reference' => $reference,
            'user_id' => $user->id,
            'recipient_id' => $recipient->id,
            'recipient_snapshot' => $recipient->toArray(),
            'corridor' => $corridor,
            'payment_method' => $validated['payment_method'],
            'gateway' => $gatewayMeta['gateway'] ?? $gatewayUsed,
            'gateway_reference' => $gatewayMeta['gateway_reference'] ?? $reference,
            'source_currency' => $source,
            'target_currency' => $target,
            'amount' => $amount,
            'fee' => $fee,
            'fx_margin' => $fxMargin,
            'exchange_rate' => $rate,
            'total_paid' => $totalPaid,
            'receive_amount' => $receiveAmount,
            'status' => $status,
            'tracking_steps' => $steps,
            'metadata' => $gatewayMeta,
        ]);

        return response()->json(['message' => 'Transfer initiated', 'data' => $transfer], 201);
    }

    public function history(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $transfers = MtfTransfer::where('user_id', $request->user()->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(25);

        return response()->json(['data' => $transfers]);
    }

    public function show(Request $request, string $idOrRef)
    {
        $transfer = MtfTransfer::where('user_id', $request->user()->id)
            ->where(fn ($q) => $q->where('id', $idOrRef)->orWhere('reference', $idOrRef))
            ->firstOrFail();

        return response()->json(['data' => $transfer]);
    }

    public function track(Request $request, string $reference)
    {
        $transfer = MtfTransfer::where('user_id', $request->user()->id)
            ->where('reference', $reference)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'reference' => $transfer->reference,
                'status' => $transfer->status,
                'tracking_steps' => $transfer->tracking_steps,
                'updated_at' => $transfer->updated_at,
            ],
        ]);
    }

    public function webhook(Request $request, string $gateway, GatewayManager $gateways)
    {
        $reference = $request->input('tx_ref') ?? $request->input('data.reference') ?? $request->input('reference');
        if (empty($reference)) {
            return response()->json(['message' => 'Reference missing'], 400);
        }

        $transfer = MtfTransfer::where('reference', $reference)->first();
        if (!$transfer) {
            return response()->json(['message' => 'Transfer not found'], 404);
        }

        $verify = $gateways->resolve($gateway)->verifyTransaction($reference);
        $newStatus = $verify['status'] ?? 'completed';
        $nowIso = now()->toIso8601String();

        $transfer->update([
            'status' => $newStatus,
            'tracking_steps' => [
                ['step' => 'Transfer Initiated', 'completed' => true, 'at' => $transfer->created_at?->toIso8601String()],
                ['step' => 'Processing', 'completed' => true, 'at' => $transfer->created_at?->toIso8601String()],
                ['step' => 'Transfer Completed', 'completed' => $newStatus === 'completed', 'at' => $nowIso],
                ['step' => 'Notification Sent', 'completed' => $newStatus === 'completed', 'at' => $nowIso],
            ],
        ]);

        return response()->json(['message' => 'Webhook processed', 'status' => $newStatus]);
    }
}
