<?php

namespace App\Http\Livewire;

use App\Models\MoneyTransfer\MtfExchangeRate;
use App\Models\MoneyTransfer\MtfTransfer;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;
use Livewire\WithPagination;

class MoneyTransferManagementLivewire extends Component
{
    use WithPagination;

    public string $activeTab = 'transfers';
    public string $activeGateway = 'flutterwave';
    public string $flwApiVersion = 'v4';
    public string $flwEnvironment = 'live';
    public string $flwClientId = '';
    public string $flwClientSecret = '';
    public string $flwPublicKey = '';
    public string $flwSecretKey = '';
    public string $flwEncryptionKey = '';
    public string $altGatewayName = 'paystack';
    public string $altBaseUrl = 'https://api.paystack.co';
    public string $altSecretKey = '';

    public string $rateBase = 'USD';
    public string $rateTarget = 'NGN';
    public string $rateValue = '1600.00';

    public function mount(): void
    {
        $this->activeGateway = (string) setting('mtf_active_gateway', 'flutterwave');
        $this->flwApiVersion = (string) setting('mtf_flw_api_version', 'v4');
        $this->flwEnvironment = (string) setting('mtf_flw_environment', 'live');
        $this->flwClientId = (string) setting('mtf_flw_client_id', '');
        $this->flwClientSecret = (string) setting('mtf_flw_client_secret', '');
        $this->flwPublicKey = (string) setting('mtf_flw_public_key', '');
        $this->flwSecretKey = (string) setting('mtf_flw_secret_key', '');
        $this->flwEncryptionKey = (string) setting('mtf_flw_encryption_key', '');
        $this->altGatewayName = (string) setting('mtf_alt_gateway_name', 'paystack');
        $this->altBaseUrl = (string) setting('mtf_alt_base_url', 'https://api.paystack.co');
        $this->altSecretKey = (string) setting('mtf_alt_secret_key', '');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function markCompleted(int $id): void
    {
        $t = MtfTransfer::findOrFail($id);
        $nowIso = now()->toIso8601String();
        $t->update([
            'status' => 'completed',
            'tracking_steps' => [
                ['step' => 'Transfer Initiated', 'completed' => true, 'at' => $t->created_at?->toIso8601String()],
                ['step' => 'Processing', 'completed' => true, 'at' => $t->created_at?->toIso8601String()],
                ['step' => 'Transfer Completed', 'completed' => true, 'at' => $nowIso],
                ['step' => 'Notification Sent', 'completed' => true, 'at' => $nowIso],
            ],
        ]);
        session()->flash('message', "Transfer {$t->reference} marked completed.");
    }

    public function saveRate(): void
    {
        $this->validate(['rateValue' => 'required|numeric|min:0.0001']);
        MtfExchangeRate::updateOrCreate(
            ['base_currency' => strtoupper($this->rateBase), 'target_currency' => strtoupper($this->rateTarget)],
            ['rate' => (float) $this->rateValue]
        );
        session()->flash('message', 'Exchange rate updated.');
    }

    public function saveGatewaySettings(): void
    {
        setting([
            'mtf_active_gateway' => $this->activeGateway,
            'mtf_flw_api_version' => $this->flwApiVersion,
            'mtf_flw_environment' => $this->flwEnvironment,
            'mtf_flw_client_id' => $this->flwClientId,
            'mtf_flw_client_secret' => $this->flwClientSecret,
            'mtf_flw_public_key' => $this->flwPublicKey,
            'mtf_flw_secret_key' => $this->flwSecretKey,
            'mtf_flw_encryption_key' => $this->flwEncryptionKey,
            'mtf_alt_gateway_name' => $this->altGatewayName,
            'mtf_alt_base_url' => $this->altBaseUrl,
            'mtf_alt_secret_key' => $this->altSecretKey,
        ])->save();

        Cache::forget('mtf_flw_v4_access_token');

        session()->flash('message', 'Money Transfer gateway settings saved.');
    }

    public function render()
    {
        $transfers = MtfTransfer::with('user:id,name')->latest('id')->paginate(15);
        $rates = MtfExchangeRate::orderBy('base_currency')->get();

        return view('livewire.money-transfer-management', compact('transfers', 'rates'))
            ->layout('layouts.app');
    }
}
