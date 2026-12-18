@section('title', __("Hey Let's Talk Management"))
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
        .td-stats-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .td-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .td-stat-label { font-size: 13px; color: #6b7280; margin-bottom: 6px; }
        .td-stat-val { font-size: 26px; font-weight: 700; color: #111827; }
        .td-table-wrap { overflow-x: auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .td-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 640px; }
        .td-table th { background: #f9fafb; padding: 12px 16px; text-align: left; font-weight: 600; color: #374151; border-bottom: 1px solid #e5e7eb; }
        .td-table td { padding: 12px 16px; border-bottom: 1px solid #f3f4f6; color: #1f2937; }
        .td-field { margin-bottom: 16px; }
        .td-label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .td-input, .td-textarea { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .td-btn { padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 600; border: none; cursor: pointer; background: #2563eb; color: #ffffff; }
        .td-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; border: none; cursor: pointer; }
        .td-badge-green { background: #dcfce7; color: #166534; }
        .td-badge-blue { background: #dbeafe; color: #1e40af; }
        .td-badge-gray { background: #f3f4f6; color: #4b5563; }
        .td-badge-red { background: #fee2e2; color: #b91c1c; }
        @media (max-width: 768px) {
            .td-admin-wrap { padding: 14px; }
            .td-stats-grid { grid-template-columns: 1fr; }
        }
    </style>

    <div class="td-header">
        <h1>{{ __("Hey Let's Talk — Management") }}</h1>
        <p>{{ __("Manage Chats, Groups, Channels, Calls, Business Profiles & Live Translation") }}</p>
    </div>

    @if (session()->has('message'))
        <div class="td-alert-ok">{{ session('message') }}</div>
    @endif

    <div class="td-tabs">
        @foreach (['overview' => 'Overview', 'channels' => 'Channels', 'groups' => 'Groups', 'calls' => 'Calls & Recordings', 'businesses' => 'Business Profiles', 'settings' => 'Settings'] as $key => $label)
            <button wire:click="setTab('{{ $key }}')" class="td-tab {{ $activeTab === $key ? 'active' : '' }}">
                {{ __($label) }}
            </button>
        @endforeach
    </div>

    @if ($activeTab === 'overview')
        <div class="td-stats-grid">
            <div class="td-card">
                <div class="td-stat-label">{{ __('Total Conversations') }}</div>
                <div class="td-stat-val">{{ $stats['conversations'] }}</div>
            </div>
            <div class="td-card">
                <div class="td-stat-label">{{ __('Total Messages') }}</div>
                <div class="td-stat-val">{{ $stats['messages'] }}</div>
            </div>
            <div class="td-card">
                <div class="td-stat-label">{{ __('Channels') }}</div>
                <div class="td-stat-val">{{ $stats['channels'] }}</div>
            </div>
            <div class="td-card">
                <div class="td-stat-label">{{ __('Total Calls') }}</div>
                <div class="td-stat-val">{{ $stats['calls'] }}</div>
            </div>
            <div class="td-card">
                <div class="td-stat-label">{{ __('Recorded Calls') }}</div>
                <div class="td-stat-val">{{ $stats['recorded_calls'] }}</div>
            </div>
            <div class="td-card">
                <div class="td-stat-label">{{ __('Business Profiles') }}</div>
                <div class="td-stat-val">{{ $stats['businesses'] }}</div>
            </div>
        </div>
    @elseif ($activeTab === 'channels')
        <div class="td-table-wrap">
            <table class="td-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Followers</th>
                        <th>Verified</th>
                        <th>Featured</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($channels as $ch)
                        <tr>
                            <td style="font-weight:600;">{{ $ch->name }}</td>
                            <td>{{ $ch->category }}</td>
                            <td style="text-transform:uppercase;">{{ $ch->type }}</td>
                            <td>{{ $ch->follower_count }}</td>
                            <td>
                                <button wire:click="toggleChannelVerified({{ $ch->id }})" class="td-badge {{ $ch->is_verified ? 'td-badge-green' : 'td-badge-gray' }}">
                                    {{ $ch->is_verified ? 'Verified' : 'Verify' }}
                                </button>
                            </td>
                            <td>
                                <button wire:click="toggleChannelFeatured({{ $ch->id }})" class="td-badge {{ $ch->is_featured ? 'td-badge-blue' : 'td-badge-gray' }}">
                                    {{ $ch->is_featured ? 'Featured' : 'Feature' }}
                                </button>
                            </td>
                            <td>
                                <button wire:click="deleteChannel({{ $ch->id }})" class="td-badge td-badge-red">Delete</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $channels->links() }}</div>
    @elseif ($activeTab === 'groups')
        <div class="td-table-wrap">
            <table class="td-table">
                <thead>
                    <tr>
                        <th>Group Name</th>
                        <th>Privacy</th>
                        <th>Invite Code</th>
                        <th>Members</th>
                        <th>Translation</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($groups as $g)
                        <tr>
                            <td style="font-weight:600;">{{ $g->name }}</td>
                            <td>{{ $g->privacy }}</td>
                            <td style="font-family:monospace;">{{ $g->invite_code }}</td>
                            <td>{{ $g->participants_count }} / 256</td>
                            <td>{{ $g->translation_enabled ? "{$g->source_lang} -> {$g->target_lang}" : 'Off' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $groups->links() }}</div>
    @elseif ($activeTab === 'calls')
        <div class="td-table-wrap">
            <table class="td-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Initiator</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Participants</th>
                        <th>Duration (s)</th>
                        <th>Recording</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($calls as $c)
                        <tr>
                            <td>#{{ $c->id }}</td>
                            <td>{{ $c->initiator?->name }}</td>
                            <td style="text-transform:uppercase;">{{ $c->type }}</td>
                            <td>{{ $c->status }}</td>
                            <td>{{ $c->participants_count }} / 8</td>
                            <td>{{ $c->duration_sec }}</td>
                            <td>{{ $c->recording_status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $calls->links() }}</div>
    @elseif ($activeTab === 'businesses')
        <div class="td-table-wrap">
            <table class="td-table">
                <thead>
                    <tr>
                        <th>Vendor</th>
                        <th>WhatsApp Phone</th>
                        <th>Followers</th>
                        <th>Verified</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($businesses as $b)
                        <tr>
                            <td style="font-weight:600;">{{ $b->vendor?->name }}</td>
                            <td>{{ $b->whatsapp_phone ?? $b->vendor?->phone }}</td>
                            <td>{{ $b->follower_count }}</td>
                            <td>
                                <button wire:click="toggleBusinessVerified({{ $b->id }})" class="td-badge {{ $b->is_verified ? 'td-badge-green' : 'td-badge-gray' }}">
                                    {{ $b->is_verified ? 'Verified' : 'Verify' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $businesses->links() }}</div>
    @elseif ($activeTab === 'settings')
        <div class="td-card" style="max-width:600px;">
            <div class="td-field">
                <label class="td-label">{{ __('OpenAI API Key (Optional override; .env OPENAI_API_KEY used by default)') }}</label>
                <input type="password" wire:model.defer="openaiApiKey" class="td-input" placeholder="sk-proj-..." />
            </div>
            <div class="td-field">
                <label class="td-label">{{ __('Default Language Code') }}</label>
                <input type="text" wire:model.defer="defaultLanguage" class="td-input" placeholder="en" />
            </div>
            <div class="td-field">
                <label class="td-label">{{ __('Recording Consent Policy') }}</label>
                <textarea wire:model.defer="recordingConsentPolicy" rows="3" class="td-textarea"></textarea>
            </div>
            <button wire:click="saveSettings" class="td-btn">
                {{ __('Save Settings') }}
            </button>
        </div>
    @endif
</div>
