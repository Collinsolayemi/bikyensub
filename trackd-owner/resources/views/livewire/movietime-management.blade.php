@section('title', __('MovieTime Management'))
<div class="td-admin-wrap">
    <style>
        .td-admin-wrap { padding: 24px; max-width: 1280px; margin: 0 auto; }
        .td-header { margin-bottom: 20px; }
        .td-header h1 { font-size: 24px; font-weight: 700; color: #1f2937; margin: 0 0 4px; }
        .td-header p { font-size: 14px; color: #6b7280; margin: 0; }
        .td-alert-ok { padding: 12px 16px; border-radius: 8px; background: #dcfce7; color: #166534; font-size: 14px; margin-bottom: 16px; border: 1px solid #bbf7d0; }
        .td-alert-err { padding: 12px 16px; border-radius: 8px; background: #fee2e2; color: #991b1b; font-size: 14px; margin-bottom: 16px; border: 1px solid #fecaca; }
        .td-tabs { display: flex; flex-wrap: wrap; gap: 8px; border-bottom: 1px solid #e5e7eb; padding-bottom: 12px; margin-bottom: 20px; }
        .td-tab { padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 500; border: 1px solid #e5e7eb; background: #f9fafb; color: #374151; cursor: pointer; transition: all 0.15s ease; }
        .td-tab:hover { background: #f3f4f6; }
        .td-tab.active { background: #2563eb; color: #ffffff; border-color: #2563eb; }
        .td-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .td-table-wrap { overflow-x: auto; background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .td-table { width: 100%; border-collapse: collapse; font-size: 14px; min-width: 640px; }
        .td-table th { background: #f9fafb; padding: 12px 16px; text-align: left; font-weight: 600; color: #374151; border-bottom: 1px solid #e5e7eb; }
        .td-table td { padding: 12px 16px; border-bottom: 1px solid #f3f4f6; color: #1f2937; vertical-align: middle; }
        .td-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
        .td-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .td-field { margin-bottom: 16px; }
        .td-label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .td-input, .td-select, .td-textarea { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff; color: #111827; box-sizing: border-box; }
        .td-input:focus, .td-select:focus, .td-textarea:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.12); }
        .td-pill-group { display: flex; flex-wrap: wrap; gap: 10px; }
        .td-pill { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border: 1px solid #d1d5db; border-radius: 999px; background: #f9fafb; font-size: 13px; font-weight: 500; color: #374151; cursor: pointer; transition: all 0.15s ease; }
        .td-pill:hover { background: #eff6ff; border-color: #93c5fd; }
        .td-pill input { margin: 0; accent-color: #2563eb; }
        .td-btn { display: inline-flex; align-items: center; justify-content: center; padding: 10px 18px; border-radius: 8px; font-size: 14px; font-weight: 600; border: none; cursor: pointer; background: #2563eb; color: #ffffff; }
        .td-btn:hover { background: #1d4ed8; }
        .td-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; border: none; cursor: pointer; }
        .td-badge-green { background: #dcfce7; color: #166534; }
        .td-badge-gray { background: #f3f4f6; color: #4b5563; }
        .td-badge-red { background: #fee2e2; color: #b91c1c; }
        .td-search-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
        @media (max-width: 768px) {
            .td-admin-wrap { padding: 14px; }
            .td-grid-2, .td-grid-3 { grid-template-columns: 1fr; }
        }
    </style>

    <div class="td-header">
        <h1>{{ __('MovieTime — Multi-Services') }}</h1>
        <p>{{ __('Manage Catalog, Manual Movie Uploads & Archive.org / TMDB Imports') }}</p>
    </div>

    @if (session()->has('message'))
        <div class="td-alert-ok">{{ session('message') }}</div>
    @endif
    @if (session()->has('error'))
        <div class="td-alert-err">{{ session('error') }}</div>
    @endif

    <div class="td-tabs">
        @foreach (['catalog' => 'Catalog', 'upload' => 'Manual Upload', 'archive' => 'Archive.org Import', 'tmdb' => 'TMDB Import', 'settings' => 'API Settings'] as $key => $label)
            <button wire:click="setTab('{{ $key }}')" class="td-tab {{ $activeTab === $key ? 'active' : '' }}">
                {{ __($label) }}
            </button>
        @endforeach
    </div>

    @if ($activeTab === 'catalog')
        <div class="td-table-wrap">
            <table class="td-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Source</th>
                        <th>Quality</th>
                        <th>Trending</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($titles as $item)
                        <tr>
                            <td style="font-weight:600;">{{ $item->title }}</td>
                            <td style="text-transform:uppercase;">{{ $item->type }}</td>
                            <td>{{ $item->source }}</td>
                            <td>{{ $item->quality }}</td>
                            <td>
                                <button wire:click="toggleTrending({{ $item->id }})" class="td-badge {{ $item->is_trending ? 'td-badge-green' : 'td-badge-gray' }}">
                                    {{ $item->is_trending ? 'Trending' : 'Normal' }}
                                </button>
                            </td>
                            <td>
                                <button wire:click="deleteTitle({{ $item->id }})" class="td-badge td-badge-red">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;color:#6b7280;padding:28px;">No movies or series uploaded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:16px;">{{ $titles->links() }}</div>
    @elseif ($activeTab === 'upload')
        <div class="td-card" style="max-width:860px;">
            <div class="td-grid-2">
                <div>
                    <label class="td-label">Title</label>
                    <input type="text" wire:model.defer="title" class="td-input" placeholder="e.g. Lagos Hustle" />
                </div>
                <div>
                    <label class="td-label">Type</label>
                    <select wire:model.defer="type" class="td-select">
                        <option value="movie">Movie</option>
                        <option value="series">Series</option>
                        <option value="live_tv">Live TV</option>
                        <option value="kids">Kids</option>
                    </select>
                </div>
                <div>
                    <label class="td-label">Release Year</label>
                    <input type="number" wire:model.defer="release_year" class="td-input" />
                </div>
                <div>
                    <label class="td-label">Duration (min)</label>
                    <input type="number" wire:model.defer="duration_min" class="td-input" placeholder="e.g. 115" />
                </div>
            </div>

            <div class="td-field">
                <label class="td-label">Synopsis</label>
                <textarea wire:model.defer="synopsis" rows="3" class="td-textarea" placeholder="Brief movie description..."></textarea>
            </div>

            <div class="td-grid-2">
                <div>
                    <label class="td-label">Video File (MP4/MKV/WEBM)</label>
                    <input type="file" wire:model="videoFile" class="td-input" />
                </div>
                <div>
                    <label class="td-label">Or Stream URL</label>
                    <input type="text" wire:model.defer="stream_url" class="td-input" placeholder="https://..." />
                </div>
                <div>
                    <label class="td-label">Poster Image</label>
                    <input type="file" wire:model="posterFile" class="td-input" />
                </div>
                <div>
                    <label class="td-label">Trailer URL</label>
                    <input type="text" wire:model.defer="trailer_url" class="td-input" placeholder="https://youtube.com/..." />
                </div>
            </div>

            <div class="td-field">
                <label class="td-label">Highlights</label>
                <div class="td-pill-group">
                    <label class="td-pill"><input type="checkbox" wire:model.defer="is_trending"> Trending</label>
                    <label class="td-pill"><input type="checkbox" wire:model.defer="is_nollywood"> Nollywood</label>
                    <label class="td-pill"><input type="checkbox" wire:model.defer="is_featured_hero"> Featured Hero</label>
                </div>
            </div>

            <div class="td-field">
                <label class="td-label">Categories</label>
                <div class="td-pill-group">
                    @foreach ($categories as $cat)
                        <label class="td-pill">
                            <input type="checkbox" wire:model.defer="selectedCategories" value="{{ $cat->id }}">
                            <span>{{ $cat->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <button wire:click="uploadMovie" class="td-btn">
                {{ __('Upload Movie') }}
            </button>
        </div>
    @elseif ($activeTab === 'archive')
        <div class="td-card">
            <div class="td-search-bar">
                <input type="text" wire:model.defer="archiveQuery" class="td-input" style="flex:1;min-width:220px;" placeholder="Search Archive.org free movies..." />
                <select wire:model.defer="archiveCategoryId" class="td-select" style="width:220px;">
                    <option value="">Auto-detect Category</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <button wire:click="searchArchive" class="td-btn">Search</button>
            </div>
            <div class="td-grid-3">
                @foreach ($archiveResults as $r)
                    <div class="td-card" style="padding:16px;">
                        <div style="font-weight:600;margin-bottom:4px;">{{ $r['title'] }}</div>
                        <div style="font-size:12px;color:#6b7280;margin-bottom:12px;">{{ $r['year'] ?? 'N/A' }} • {{ $r['identifier'] }}</div>
                        <button wire:click="importFromArchive('{{ $r['identifier'] }}')" class="td-btn" style="padding:6px 12px;font-size:12px;">
                            Import to MovieTime
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($activeTab === 'tmdb')
        <div class="td-card">
            <div class="td-search-bar">
                <input type="text" wire:model.defer="tmdbQuery" class="td-input" style="flex:1;min-width:220px;" placeholder="Search TMDB movies or series..." />
                <button wire:click="searchTmdb" class="td-btn">Search</button>
            </div>
            <div class="td-grid-3">
                @foreach ($tmdbResults as $r)
                    @php $mType = ($r['media_type'] ?? 'movie') === 'tv' ? 'tv' : 'movie'; @endphp
                    <div class="td-card" style="padding:16px;">
                        <div style="font-weight:600;margin-bottom:4px;">{{ $r['title'] ?? $r['name'] ?? 'Untitled' }}</div>
                        <div style="font-size:12px;color:#6b7280;margin-bottom:12px;">{{ strtoupper($mType) }} • {{ $r['release_date'] ?? $r['first_air_date'] ?? '' }}</div>
                        <button wire:click="importFromTmdb({{ $r['id'] }}, '{{ $mType }}')" class="td-btn" style="padding:6px 12px;font-size:12px;">
                            Import to MovieTime
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif ($activeTab === 'settings')
        <div class="td-card" style="max-width:600px;">
            <div class="td-field">
                <label class="td-label">TMDB API Key (v3 — Optional)</label>
                <input type="password" wire:model.defer="tmdbApiKey" class="td-input" placeholder="Enter TMDB API key..." />
            </div>
            <div class="td-field">
                <label class="td-label">Archive.org S3 Access Key (Optional)</label>
                <input type="text" wire:model.defer="archiveAccessKey" class="td-input" placeholder="Archive.org access key..." />
            </div>
            <div class="td-field">
                <label class="td-label">Archive.org S3 Secret Key (Optional)</label>
                <input type="password" wire:model.defer="archiveSecretKey" class="td-input" placeholder="Archive.org secret key..." />
            </div>
            <button wire:click="saveSettings" class="td-btn">Save Settings</button>
        </div>
    @endif
</div>
