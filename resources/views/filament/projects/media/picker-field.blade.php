@php
    /** @var \App\Filament\Projects\MediaPicker\Components\ProjectMediaPickerField $field */
    $cards = $field->cards();
    $kind = $field->getKind();
    $shape = $field->getShape();
    $isSingle = $shape === 'single';
    $isRows = $shape === 'rows';
@endphp

<div class="pmmedia" x-data="{
    lightbox: null,
    dragId: null,
    open: false,
    query: '',
    page: 1,
    perPage: 24,
    lastPage: 1,
    total: 0,
    items: [],
    selected: [],
    existing: [],
    loading: false,
    call: $callSchemaComponentMethod,
    openModal() { this.open = true; this.query = ''; this.page = 1; this.selected = []; this.fetchResults(); },
    async fetchResults() { this.loading = true; try { const r = await this.call('searchMediaLibrary', { query: this.query, page: this.page }, { async: true }); this.items = r?.items ?? []; this.total = r?.total ?? 0; this.page = r?.page ?? 1; this.perPage = r?.perPage ?? this.perPage; this.lastPage = r?.lastPage ?? 1; this.existing = (r?.existing ?? []).map(String); } finally { this.loading = false; } },
    toggle(id) { id = String(id); if (this.existing.includes(id)) { return; } this.selected = this.selected.includes(id) ? this.selected.filter(s => s !== id) : [...this.selected, id]; },
    async confirm() { if (this.selected.length === 0 || this.loading) { return; } this.loading = true; try { await this.call('addMediaLibraryItems', { ids: this.selected }); this.selected = []; this.open = false; } finally { this.loading = false; } },
}">
    <style>
        .pmmedia { --pm-line: #e4e1dc; --pm-ink: #231f20; --pm-muted: #77706f; --pm-accent: #0f298f; --pm-bg: #fff; }
        .pmmedia [x-cloak] { display: none !important; }
        .pmmedia-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(9.5rem, 1fr)); gap: .75rem; }
        .pmmedia-single { max-width: 34rem; }
        .pmmedia-card { position: relative; border: 1px solid var(--pm-line); border-radius: .5rem; background: var(--pm-bg); overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 1px 2px rgb(0 0 0 / .05); }
        .pmmedia-card[draggable="true"] { cursor: grab; }
        .pmmedia-card[draggable="true"]:active { cursor: grabbing; }
        .pmmedia-thumb { position: relative; display: block; width: 100%; aspect-ratio: 4 / 3; background: #f3f4f6; border: 0; padding: 0; cursor: zoom-in; overflow: hidden; }
        .pmmedia-single .pmmedia-thumb { aspect-ratio: 16 / 10; }
        .pmmedia-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .pmmedia-body { padding: .4rem .5rem .5rem; display: flex; flex-direction: column; gap: .15rem; min-width: 0; }
        .pmmedia-title { font-size: .72rem; font-weight: 600; color: var(--pm-ink); line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pmmedia-meta { font-size: .65rem; color: var(--pm-muted); }
        .pmmedia-remove { position: absolute; top: .3rem; right: .3rem; width: 1.5rem; height: 1.5rem; border-radius: 9999px; border: 0; background: rgb(17 24 39 / .72); color: #fff; font-size: .85rem; line-height: 1; cursor: pointer; display: flex; align-items: center; justify-content: center; }
        .pmmedia-remove:hover { background: rgb(185 28 28 / .85); }
        .pmmedia-card-missing { border: 1px dashed #f59e0b; background: #fffbeb; border-radius: .5rem; padding: .75rem; font-size: .75rem; color: #92400e; display: flex; flex-direction: column; gap: .5rem; }
        .pmmedia-toolbar { display: flex; align-items: center; gap: .5rem; margin-top: .5rem; flex-wrap: wrap; }
        .pmmedia-btn { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; border-radius: .375rem; padding: .4rem .75rem; border: 1px solid transparent; cursor: pointer; }
        .pmmedia-btn-primary { background: var(--pm-accent); color: #fff; border-color: var(--pm-accent); }
        .pmmedia-btn-primary:hover { background: #1e40af; }
        .pmmedia-btn-secondary { background: #fff; color: var(--pm-ink); border-color: #d1d5db; }
        .pmmedia-btn-secondary:hover { background: #f9fafb; }
        .pmmedia-btn[disabled] { opacity: .5; cursor: not-allowed; }
        .pmmedia-hint { font-size: .7rem; color: var(--pm-muted); width: 100%; }
        .pmmedia-empty { border: 1px dashed var(--pm-line); border-radius: .5rem; padding: 1rem; text-align: center; font-size: .78rem; color: var(--pm-muted); background: #fafafa; }
        .pmmedia-pdf { display: flex; align-items: center; gap: .6rem; border: 1px solid var(--pm-line); border-radius: .5rem; padding: .5rem .65rem; background: #fff; }
        .pmmedia-pdf-icon { flex: 0 0 auto; width: 2rem; height: 2.5rem; border-radius: .25rem; background: #b91c1c; color: #fff; display: flex; align-items: center; justify-content: center; font-size: .55rem; font-weight: 800; }
        .pmmedia-pdf-main { min-width: 0; flex: 1 1 auto; }
        .pmmedia-pdf-actions { display: flex; align-items: center; gap: .35rem; flex: 0 0 auto; }
        .pmmedia-icon-btn { border: 1px solid var(--pm-line); background: #fff; color: var(--pm-ink); border-radius: .375rem; min-width: 1.75rem; height: 1.75rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; text-decoration: none; padding: 0 .35rem; font-size: .8rem; }
        .pmmedia-icon-btn:hover { background: #f3f4f6; }
        .pmmedia-icon-btn-danger:hover { color: #b91c1c; border-color: #fca5a5; }
        .pmmedia-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .pmmedia-backdrop { position: absolute; inset: 0; background: rgb(17 24 39 / .55); }
        .pmmedia-dialog { position: relative; background: #fff; border-radius: .75rem; box-shadow: 0 20px 50px rgb(0 0 0 / .3); width: min(56rem, 100%); max-height: 88vh; display: flex; flex-direction: column; overflow: hidden; }
        .pmmedia-dialog-header { display: flex; align-items: center; justify-content: space-between; padding: .65rem .9rem; border-bottom: 1px solid var(--pm-line); }
        .pmmedia-dialog-title { font-size: .85rem; font-weight: 700; }
        .pmmedia-dialog-body { padding: .75rem .9rem; overflow-y: auto; flex: 1 1 auto; }
        .pmmedia-dialog-footer { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .6rem .9rem; border-top: 1px solid var(--pm-line); flex-wrap: wrap; }
        .pmmedia-search { width: 100%; border: 1px solid var(--pm-line); border-radius: .375rem; padding: .45rem .6rem; font-size: .8rem; margin-bottom: .6rem; box-sizing: border-box; }
        .pmmedia-library-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(7.5rem, 1fr)); gap: .6rem; }
        .pmmedia-lib-card { position: relative; border: 2px solid transparent; border-radius: .5rem; overflow: hidden; background: #f3f4f6; cursor: pointer; padding: 0; text-align: left; display: flex; flex-direction: column; }
        .pmmedia-lib-card img { width: 100%; aspect-ratio: 1 / 1; object-fit: cover; display: block; }
        .pmmedia-lib-card-name { font-size: .65rem; padding: .3rem .35rem; background: #fff; color: var(--pm-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width: 100%; }
        .pmmedia-lib-card-selected { border-color: var(--pm-accent); }
        .pmmedia-lib-check { position: absolute; top: .3rem; right: .3rem; width: 1.4rem; height: 1.4rem; border-radius: 9999px; background: var(--pm-accent); color: #fff; display: none; align-items: center; justify-content: center; font-size: .8rem; }
        .pmmedia-lib-card-selected .pmmedia-lib-check { display: flex; }
        .pmmedia-lib-existing { position: absolute; top: .3rem; left: .3rem; font-size: .55rem; font-weight: 700; background: rgb(17 24 39 / .65); color: #fff; border-radius: .25rem; padding: .1rem .3rem; }
        .pmmedia-lib-doc { aspect-ratio: 1 / 1; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #b91c1c; background: #fef2f2; }
        .pmmedia-spinner { width: 1.1rem; height: 1.1rem; border: 2px solid #d1d5db; border-top-color: var(--pm-accent); border-radius: 9999px; animation: pmmedia-spin .7s linear infinite; display: inline-block; }
        @keyframes pmmedia-spin { to { transform: rotate(360deg); } }
        .pmmedia-lightbox { position: fixed; inset: 0; z-index: 70; background: rgb(0 0 0 / .82); display: flex; align-items: center; justify-content: center; padding: 1.5rem; cursor: zoom-out; }
        .pmmedia-lightbox img { max-width: 100%; max-height: 100%; border-radius: .375rem; box-shadow: 0 10px 40px rgb(0 0 0 / .6); }
        .pmmedia-page-info { font-size: .72rem; color: var(--pm-muted); }
    </style>

    {{-- Selection --}}
    @if (count($cards) === 0)
        <div class="pmmedia-empty">{{ $field->getEmptyText() }}</div>
    @elseif ($kind === 'document')
        <div class="pmmedia-grid" style="grid-template-columns: 1fr;">
            @foreach ($cards as $card)
                @if ($card['missing'])
                    <div class="pmmedia-card-missing">
                        <span>{{ $card['message'] }}</span>
                        <button type="button" class="pmmedia-btn pmmedia-btn-secondary" x-on:click="call('removeMediaItem', { mediaId: {!! \Illuminate\Support\Js::from($card['id']) !!} })">Remove from project</button>
                    </div>
                @else
                    <div class="pmmedia-pdf">
                        <div class="pmmedia-pdf-icon">PDF</div>
                        <div class="pmmedia-pdf-main">
                            <div class="pmmedia-title" title="{{ $card['title'] }}">{{ $card['title'] }}</div>
                            <div class="pmmedia-meta">{{ $card['size'] }}@if ($card['extension']) · {{ $card['extension'] }}@endif</div>
                        </div>
                        <div class="pmmedia-pdf-actions">
                            <a class="pmmedia-icon-btn" href="{{ $card['url'] }}" target="_blank" rel="noopener" title="Preview or download" aria-label="Preview or download {{ $card['title'] }}">⤢</a>
                            <button type="button" class="pmmedia-icon-btn pmmedia-icon-btn-danger" title="Remove from project" aria-label="Remove {{ $card['title'] }} from project" x-on:click="call('removeMediaItem', { mediaId: {!! \Illuminate\Support\Js::from($card['id']) !!} })">✕</button>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @else
        <div class="pmmedia-grid @if ($isSingle) pmmedia-single @endif">
            @foreach ($cards as $card)
                @if ($card['missing'])
                    <div class="pmmedia-card-missing">
                        <span>{{ $card['message'] }}</span>
                        <button type="button" class="pmmedia-btn pmmedia-btn-secondary" x-on:click="call('removeMediaItem', { mediaId: {!! \Illuminate\Support\Js::from($card['id']) !!} })">Remove from project</button>
                    </div>
                @elseif ($card['is_document'])
                    <div class="pmmedia-pdf" style="grid-column: 1 / -1;">
                        <div class="pmmedia-pdf-icon">PDF</div>
                        <div class="pmmedia-pdf-main">
                            <div class="pmmedia-title" title="{{ $card['title'] }}">{{ $card['title'] }}</div>
                            <div class="pmmedia-meta">{{ $card['size'] }}@if ($card['extension']) · {{ $card['extension'] }}@endif</div>
                        </div>
                        <div class="pmmedia-pdf-actions">
                            <a class="pmmedia-icon-btn" href="{{ $card['url'] }}" target="_blank" rel="noopener" title="Preview or download" aria-label="Preview or download {{ $card['title'] }}">⤢</a>
                            <button type="button" class="pmmedia-icon-btn pmmedia-icon-btn-danger" title="Remove from project" aria-label="Remove {{ $card['title'] }} from project" x-on:click="call('removeMediaItem', { mediaId: {!! \Illuminate\Support\Js::from($card['id']) !!} })">✕</button>
                        </div>
                    </div>
                @else
                    <figure class="pmmedia-card" data-media-id="{{ $card['id'] }}" @if ($isRows)
                        draggable="true"
                        x-on:dragstart="dragId = {!! \Illuminate\Support\Js::from($card['id']) !!}"
                        x-on:dragover.prevent
                        x-on:drop.prevent="const ids = [...$el.closest('.pmmedia-grid').querySelectorAll('[data-media-id]')].map(n => n.dataset.mediaId); const from = ids.indexOf(dragId); const to = ids.indexOf({!! \Illuminate\Support\Js::from($card['id']) !!}); if (from !== -1 && to !== -1 && from !== to) { ids.splice(to, 0, ...ids.splice(from, 1)); call('reorderMediaItems', { orderedIds: ids }); }"
                    @endif>
                        <button type="button" class="pmmedia-thumb" x-on:click="lightbox = {!! \Illuminate\Support\Js::from($card['original']) !!}" aria-label="Preview {{ $card['title'] }}">
                            <img src="{{ $card['thumb'] ?: $card['original'] }}" alt="{{ $card['title'] }}" loading="lazy">
                        </button>
                        <div class="pmmedia-body">
                            <div class="pmmedia-title" title="{{ $card['title'] }}">{{ $card['title'] }}</div>
                            <div class="pmmedia-meta">@if ($card['dimensions']){{ $card['dimensions'] }} · @endif{{ $card['size'] }}</div>
                        </div>
                        <button type="button" class="pmmedia-remove" title="Remove from project" aria-label="Remove {{ $card['title'] }} from project" x-on:click="call('removeMediaItem', { mediaId: {!! \Illuminate\Support\Js::from($card['id']) !!} })">✕</button>
                    </figure>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Toolbar --}}
    <div class="pmmedia-toolbar">
        <button type="button" class="pmmedia-btn pmmedia-btn-secondary" x-on:click="openModal()">{{ $field->getLibraryLabel() }}</button>
        <span class="pmmedia-hint">{{ $field->getHint() }}</span>
    </div>

    {{-- Media Library modal --}}
    <div class="pmmedia-modal" x-show="open" x-cloak role="dialog" aria-modal="true" aria-label="Media Library" x-on:keydown.escape.window="open = false">
        <div class="pmmedia-backdrop" x-on:click="open = false"></div>
        <div class="pmmedia-dialog">
            <div class="pmmedia-dialog-header">
                <div class="pmmedia-dialog-title">Media Library</div>
                <button type="button" class="pmmedia-icon-btn" x-on:click="open = false" aria-label="Close">✕</button>
            </div>
            <div class="pmmedia-dialog-body">
                <input class="pmmedia-search" type="search" placeholder="Search by title, file name or alt text…" x-model="query" x-on:input.debounce.300ms="page = 1; fetchResults()" aria-label="Search media">
                <div class="pmmedia-library-grid" x-show="!loading && items.length > 0">
                    <template x-for="item in items" :key="item.id">
                        <button type="button" class="pmmedia-lib-card" :class="{ 'pmmedia-lib-card-selected': selected.includes(item.id) }" x-on:click="toggle(item.id)">
                            <template x-if="item.thumb">
                                <img :src="item.thumb" :alt="item.title" loading="lazy">
                            </template>
                            <template x-if="!item.thumb">
                                <span class="pmmedia-lib-doc">PDF</span>
                            </template>
                            <span class="pmmedia-lib-existing" x-show="existing.includes(item.id)">In project</span>
                            <span class="pmmedia-lib-check">✓</span>
                            <span class="pmmedia-lib-card-name" x-text="item.title" :title="item.title"></span>
                        </button>
                    </template>
                </div>
                <div class="pmmedia-empty" x-show="loading"><span class="pmmedia-spinner"></span></div>
                <div class="pmmedia-empty" x-show="!loading && items.length === 0" x-text="'No results found'"></div>
            </div>
            <div class="pmmedia-dialog-footer">
                <span class="pmmedia-page-info" x-text="'Showing ' + items.length + ' of ' + total + ' items · page ' + page + ' of ' + lastPage"></span>
                <span style="display:flex; gap:.35rem; align-items:center;">
                    <button type="button" class="pmmedia-btn pmmedia-btn-secondary" :disabled="page <= 1 || loading" x-on:click="page = Math.max(1, page - 1); fetchResults()">← Prev</button>
                    <button type="button" class="pmmedia-btn pmmedia-btn-secondary" :disabled="page >= lastPage || loading" x-on:click="page = page + 1; fetchResults()">Next →</button>
                </span>
                <span style="display:flex; gap:.35rem; align-items:center;">
                    <button type="button" class="pmmedia-btn pmmedia-btn-secondary" x-on:click="open = false">Cancel</button>
                    <button type="button" class="pmmedia-btn pmmedia-btn-primary" :disabled="selected.length === 0 || loading" x-on:click="confirm()" x-text="'Add selected (' + selected.length + ')'"></button>
                </span>
            </div>
        </div>
    </div>

    {{-- Lightbox --}}
    <div class="pmmedia-lightbox" x-show="lightbox !== null" x-cloak x-on:click="lightbox = null" x-on:keydown.escape.window="lightbox = null" role="dialog" aria-label="Image preview">
        <img :src="lightbox" alt="">
    </div>
</div>
