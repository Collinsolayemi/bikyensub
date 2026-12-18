<?php

namespace App\Http\Livewire;

use App\Models\Hlt\HltBusinessProfile;
use App\Models\Hlt\HltCall;
use App\Models\Hlt\HltChannel;
use App\Models\Hlt\HltConversation;
use App\Models\Hlt\HltMessage;
use Livewire\Component;
use Livewire\WithPagination;

class HltManagementLivewire extends Component
{
    use WithPagination;

    public string $activeTab = 'overview';
    public string $openaiApiKey = '';
    public string $defaultLanguage = 'en';
    public string $recordingConsentPolicy = 'All participants must consent before call recording starts.';

    public function mount(): void
    {
        $this->openaiApiKey = (string) setting('hlt_openai_api_key', '');
        $this->defaultLanguage = (string) setting('hlt_default_language', 'en');
        $this->recordingConsentPolicy = (string) setting(
            'hlt_recording_consent_policy',
            'All participants must consent before call recording starts.'
        );
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    public function toggleChannelVerified(int $id): void
    {
        $channel = HltChannel::findOrFail($id);
        $channel->update(['is_verified' => !$channel->is_verified]);
    }

    public function toggleChannelFeatured(int $id): void
    {
        $channel = HltChannel::findOrFail($id);
        $channel->update(['is_featured' => !$channel->is_featured]);
    }

    public function deleteChannel(int $id): void
    {
        HltChannel::where('id', $id)->delete();
    }

    public function toggleBusinessVerified(int $id): void
    {
        $profile = HltBusinessProfile::findOrFail($id);
        $profile->update(['is_verified' => !$profile->is_verified]);
    }

    public function saveSettings(): void
    {
        setting([
            'hlt_openai_api_key' => $this->openaiApiKey,
            'hlt_default_language' => $this->defaultLanguage,
            'hlt_recording_consent_policy' => $this->recordingConsentPolicy,
        ])->save();

        session()->flash('message', 'Hey Let\'s Talk settings saved.');
    }

    public function render()
    {
        $stats = [
            'conversations' => HltConversation::count(),
            'messages' => HltMessage::count(),
            'channels' => HltChannel::count(),
            'calls' => HltCall::count(),
            'recorded_calls' => HltCall::where('recording_status', 'completed')->count(),
            'businesses' => HltBusinessProfile::count(),
        ];

        $channels = $this->activeTab === 'channels'
            ? HltChannel::with('owner:id,name')->latest('id')->paginate(15)
            : collect();

        $groups = $this->activeTab === 'groups'
            ? HltConversation::withCount('participants')->where('type', 'group')->latest('id')->paginate(15)
            : collect();

        $calls = $this->activeTab === 'calls'
            ? HltCall::with('initiator:id,name')->withCount('participants')->latest('id')->paginate(15)
            : collect();

        $businesses = $this->activeTab === 'businesses'
            ? HltBusinessProfile::with('vendor:id,name,phone')->latest('id')->paginate(15)
            : collect();

        return view('livewire.hlt-management', compact('stats', 'channels', 'groups', 'calls', 'businesses'))
            ->layout('layouts.app');
    }
}
