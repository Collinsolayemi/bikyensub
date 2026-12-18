@section('title', __('Money Transfer Management'))
<div class="td-admin-wrap">
    <style>
        .td-admin-wrap { padding: 24px; max-width: 1280px; margin: 0 auto; }
        .td-header { margin-bottom: 20px; }
        .td-header h1 { font-size: 24px; font-weight: 700; color: #1f2937; margin: 0 0 4px; }
        .td-header p { font-size: 14px; color: #6b7280; margin: 0; }
        .td-alert-ok { padding: 12px 16px; border-radius: 8px; background: #dcfce7; color: #166534; font-size: 14px; margin-bottom: 16px; border: 1px solid #bbf7d0; }
        .td-tabs { display: flex; flex-wrap: wrap; gap: 8px; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 20px; }
        .td-tab { padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 500; border: 1px solid #e5e7eb; background: #f9fafb; color: #374151; cursor: pointer; }
        .td-tab.active { background: #2563eb; color: #ffffff; border-color: #2563eb; }
        .td-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .td-table-wrap { overflow-x: auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .td-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 680px; }
        .td-table th { background: #f9fafb; padding: 12px 16px; text-align: left; font-weight: 600; color: #374151; border-bottom: 1px solid #e5e7eb; }
        .td-table td { padding: 12px 16px; border-bottom: 1px solid #f3f4f6; color: #1f2937; }
        .td-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
        .td-field { margin-bottom: 16px; }
        .td-label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .td-input, .td-select { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .td-btn { padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 600; border: none; cursor: pointer; background: #2563eb; color: #ffffff; }
        .td-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; border: none; cursor: pointer; }
        .td-badge-green { background: #dcfce7; color: #166534; }
        .td-badge-blue { background: #dbeafe; color: #1e40af; }
        @media (max-width: 768px) {
            .td-admin-wrap { padding: 14px; }
            .td-grid-2 { grid-template-columns: 1fr; }
        }
    </style>

    <div class="td-header">
        <h1>{{ __('Money Transfer — Management') }}</h1>
        <p>{{ __('Manage Transfers, Exchange Rates, Flutterwave & Alternative Payment Gateways') }}</p>
    </div>

    @if (session()->has('message'))
        <div class="td-alert-ok">{{ session('message') }}</div>
    @endif

    <div class="td-tabs">
        @foreach (['transfers' => 'Transfers', 'rates' => 'Exchange Rates', 'gateways' => 'Flutterwave & Gateways'] as $key => $label)
            <button wire:click="setTab('{{ $key }}')" class="td-tab {{ $activeTab === $key ? 'active' : '' }}">
                {{ __($label) }}
            </button>
        @endforeach
    </div>

    @if ($activeTab === 'transfers')
        <div class="td-table-wrap">
            <table class="td-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>User</th>
                        <th>Method / Gateway</th>
                        <th>Amount</th>
                        <th>Receive</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transfers as $t)
                        <tr>
                            <td style="font-family:monospace;font-weight:600;">{{ $t->reference }}</td>
                            <td>{{ $t->user?->name }}</td>
                            <td>{{ strtoupper($t->payment_method) }} / {{ $t->gateway }}</td>
                            <td>{{ $t->source_currency }} {{ number_format($t->total_paid, 2) }}</td>
                            <td>{{ $t->target_currency }} {{ number_format($t->receive_amount, 2) }}</td>
                            <td><span class="td-badge td-badge-blue">{{ ucfirst($t->status) }}</span></td>
                            <td>
                                @if ($t->status !== 'completed')
                                    <button wire:click="markCompleted({{ $t->id }})" class="td-badge td-badge-green">Mark Completed</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;color:#6b7280;padding:24px;">No transfers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $transfers->links() }}</div>
    @elseif ($activeTab === 'rates')
        <div class="td-card" style="max-width:680px;">
            <div class="td-grid-2">
                <div>
                    <label class="td-label">From Currency</label>
                    <input type="text" wire:model.defer="rateBase" class="td-input" />
                </div>
                <div>
                    <label class="td-label">To Currency</label>
                    <input type="text" wire:model.defer="rateTarget" class="td-input" />
                </div>
            </div>
            <div class="td-field">
                <label class="td-label">Rate</label>
                <input type="number" step="0.0001" wire:model.defer="rateValue" class="td-input" />
            </div>
            <button wire:click="saveRate" class="td-btn">Save Rate</button>
        </div>
        <div class="td-table-wrap">
            <table class="td-table">
                <thead><tr><th>Pair</th><th>Rate</th><th>Change %</th></tr></thead>
                <tbody>
                    @foreach ($rates as $r)
                        <tr>
                            <td style="font-weight:600;">{{ $r->base_currency }} -> {{ $r->target_currency }}</td>
                            <td>{{ $r->rate }}</td>
                            <td>{{ $r->change_percent }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif ($activeTab === 'gateways')
        <div class="td-card" style="max-width:760px;">
            <div class="td-field">
                <label class="td-label">Default Active Gateway (Card / Payouts)</label>
                <select wire:model.defer="activeGateway" class="td-select">
                    <option value="flutterwave">Flutterwave</option>
                    <option value="alternative">Alternative Gateway (Paystack / Stripe / Custom)</option>
                </select>
            </div>
            <div class="td-grid-2">
                <div>
                    <label class="td-label">Flutterwave API Version</label>
                    <select wire:model.defer="flwApiVersion" class="td-select">
                        <option value="v4">V4 (OAuth Client ID + Client Secret)</option>
                        <option value="v3">V3 (Legacy Public / Secret Key)</option>
                    </select>
                </div>
                <div>
                    <label class="td-label">Flutterwave Environment</label>
                    <select wire:model.defer="flwEnvironment" class="td-select">
                        <option value="live">Live (Production)</option>
                        <option value="sandbox">Sandbox (Test)</option>
                    </select>
                </div>
            </div>
            <div class="td-grid-2">
                <div>
                    <label class="td-label">Flutterwave V4 Client ID</label>
                    <input type="text" wire:model.defer="flwClientId" class="td-input" placeholder="6c10589d-..." />
                </div>
                <div>
                    <label class="td-label">Flutterwave V4 Client Secret</label>
                    <input type="password" wire:model.defer="flwClientSecret" class="td-input" placeholder="Client Secret" />
                </div>
            </div>
            <div class="td-grid-2">
                <div>
                    <label class="td-label">Flutterwave V3 Public Key (Optional)</label>
                    <input type="text" wire:model.defer="flwPublicKey" class="td-input" placeholder="FLWPUBK-..." />
                </div>
                <div>
                    <label class="td-label">Flutterwave V3 Secret Key (Optional)</label>
                    <input type="password" wire:model.defer="flwSecretKey" class="td-input" placeholder="FLWSECK-..." />
                </div>
            </div>
            <div class="td-field">
                <label class="td-label">Flutterwave Encryption Key</label>
                <input type="password" wire:model.defer="flwEncryptionKey" class="td-input" />
            </div>
            <hr style="margin:20px 0;border:none;border-top:1px solid #e5e7eb;">
            <div class="td-grid-2">
                <div>
                    <label class="td-label">Alternative Gateway Name</label>
                    <input type="text" wire:model.defer="altGatewayName" class="td-input" placeholder="paystack" />
                </div>
                <div>
                    <label class="td-label">Alternative Gateway Base URL</label>
                    <input type="text" wire:model.defer="altBaseUrl" class="td-input" placeholder="https://api.paystack.co" />
                </div>
            </div>
            <div class="td-field">
                <label class="td-label">Alternative Gateway Secret Key</label>
                <input type="password" wire:model.defer="altSecretKey" class="td-input" placeholder="sk_..." />
            </div>
            <button wire:click="saveGatewaySettings" class="td-btn">Save Gateway Settings</button>
        </div>
    @endif
</div>
