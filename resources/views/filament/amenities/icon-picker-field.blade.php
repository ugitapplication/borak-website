@php
    /** @var \App\Filament\Amenities\Components\IconPickerField $field */
    $icons = $field->icons();
    $selected = $field->selectedIcon();
    $custom = $field->customIconCard();
    $catalog = $field->catalog();
@endphp

<div class="amicon" x-data="{
    open: false,
    tab: 'icons',
    iconQuery: '',
    query: '',
    page: 1,
    perPage: 24,
    lastPage: 1,
    total: 0,
    items: [],
    existing: [],
    fetching: false,
    saving: false,
    call: $callSchemaComponentMethod,
    openModal() { this.open = true; this.tab = 'icons'; this.iconQuery = ''; this.query = ''; this.page = 1; this.filterIcons(''); this.fetchLibrary(); },
    filterIcons(value) {
        const needle = (value || '').trim().toLowerCase();
        let visible = 0;
        this.$refs.iconGrid.querySelectorAll('[data-icon-search]').forEach((el) => {
            const match = needle === '' || el.dataset.iconSearch.toLowerCase().includes(needle);
            el.style.display = match ? '' : 'none';
            if (match) { visible++; }
        });
        if (this.$refs.iconCount) { this.$refs.iconCount.textContent = visible; }
    },
    async fetchLibrary() { this.fetching = true; try { const r = await this.call('searchCustomIconLibrary', { query: this.query, page: this.page }, { async: true }); this.items = r?.items ?? []; this.total = r?.total ?? 0; this.page = r?.page ?? 1; this.perPage = r?.perPage ?? this.perPage; this.lastPage = r?.lastPage ?? 1; this.existing = r?.existing ?? []; } finally { this.fetching = false; } },
    async pickIcon(value) { if (this.saving) { return; } this.saving = true; try { await this.call('selectIcon', { value }, { async: true }); this.open = false; } finally { this.saving = false; } },
    async pickCustom(id) { if (this.saving) { return; } this.saving = true; try { await this.call('selectCustomIcon', { mediaId: id }, { async: true }); this.open = false; } finally { this.saving = false; } },
    async removeCustom() { await this.call('clearCustomIcon', {}, { async: true }); },
    goToUpload() {
        this.open = false;
        this.$nextTick(() => {
            const el = document.getElementById('amenity-icon-upload');
            if (! el) { return; }
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.querySelector('input[type=file]')?.focus();
        });
    },
}">
    <style>
        .amicon { --am-line: #e4e1dc; --am-ink: #231f20; --am-muted: #77706f; --am-accent: #0f298f; --am-bg: #fff; }
        .amicon [x-cloak] { display: none !important; }
        .amicon-trigger { display: inline-flex; align-items: center; gap: .5rem; width: 100%; border: 1px solid var(--am-line); border-radius: .375rem; background: var(--am-bg); padding: .45rem .6rem; font-size: .8rem; color: var(--am-ink); cursor: pointer; text-align: left; }
        .amicon-trigger:hover { background: #f9fafb; }
        .amicon-trigger svg { width: 1.25rem; height: 1.25rem; flex: 0 0 auto; color: #0F298F; }
        .amicon-trigger img { width: 1.5rem; height: 1.5rem; flex: 0 0 auto; border-radius: .25rem; object-fit: cover; }
        .amicon-trigger-placeholder { color: var(--am-muted); }
        .amicon-trigger-note { margin-left: auto; font-size: .65rem; color: var(--am-muted); white-space: nowrap; }
        .amicon-trigger-caret { margin-left: auto; color: var(--am-muted); font-size: .7rem; }
        .amicon-remove { margin-top: .4rem; border: 0; background: none; padding: 0; font-size: .72rem; color: #b91c1c; cursor: pointer; text-decoration: underline; }
        .amicon-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .amicon-backdrop { position: absolute; inset: 0; background: rgb(17 24 39 / .55); }
        .amicon-dialog { position: relative; background: #fff; border-radius: .75rem; box-shadow: 0 20px 50px rgb(0 0 0 / .3); width: min(44rem, 100%); max-height: 88vh; display: flex; flex-direction: column; overflow: hidden; }
        .amicon-dialog-header { display: flex; align-items: center; justify-content: space-between; padding: .65rem .9rem; border-bottom: 1px solid var(--am-line); }
        .amicon-dialog-title { font-size: .85rem; font-weight: 700; }
        .amicon-tabs { display: flex; gap: .25rem; padding: .5rem .9rem 0; border-bottom: 1px solid var(--am-line); }
        .amicon-tab { border: 0; background: none; padding: .45rem .6rem; font-size: .78rem; font-weight: 600; color: var(--am-muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
        .amicon-tab-active { color: var(--am-ink); border-bottom-color: var(--am-accent); }
        .amicon-dialog-body { padding: .75rem .9rem; overflow-y: auto; flex: 1 1 auto; }
        .amicon-search { width: 100%; border: 1px solid var(--am-line); border-radius: .375rem; padding: .45rem .6rem; font-size: .8rem; margin-bottom: .6rem; box-sizing: border-box; }
        .amicon-icon-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(7.5rem, 1fr)); gap: .6rem; }
        .amicon-icon-card { position: relative; display: flex; flex-direction: column; align-items: center; gap: .35rem; border: 1px solid var(--am-line); border-radius: .5rem; background: #fff; padding: .7rem .4rem .55rem; cursor: pointer; font-size: .68rem; color: var(--am-ink); }
        .amicon-icon-card:hover { background: #f9fafb; }
        .amicon-icon-card svg { width: 1.5rem; height: 1.5rem; color: #0F298F; }
        .amicon-icon-card-selected { border-color: var(--am-accent); box-shadow: 0 0 0 1px var(--am-accent); }
        .amicon-check { position: absolute; top: .3rem; right: .3rem; width: 1.2rem; height: 1.2rem; border-radius: 9999px; background: var(--am-accent); color: #fff; display: flex; align-items: center; justify-content: center; font-size: .7rem; }
        .amicon-library-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(7.5rem, 1fr)); gap: .6rem; }
        .amicon-lib-card { position: relative; border: 2px solid transparent; border-radius: .5rem; overflow: hidden; background: #f3f4f6; cursor: pointer; padding: 0; text-align: left; display: flex; flex-direction: column; }
        .amicon-lib-card img { width: 100%; aspect-ratio: 1 / 1; object-fit: cover; display: block; }
        .amicon-lib-card-name { font-size: .65rem; padding: .3rem .35rem; background: #fff; color: var(--am-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width: 100%; }
        .amicon-lib-card-selected { border-color: var(--am-accent); }
        .amicon-lib-check { position: absolute; top: .3rem; right: .3rem; width: 1.4rem; height: 1.4rem; border-radius: 9999px; background: var(--am-accent); color: #fff; display: none; align-items: center; justify-content: center; font-size: .8rem; }
        .amicon-lib-card-selected .amicon-lib-check { display: flex; }
        .amicon-empty { border: 1px dashed var(--am-line); border-radius: .5rem; padding: 1rem; text-align: center; font-size: .78rem; color: var(--am-muted); background: #fafafa; }
        .amicon-spinner { width: 1.1rem; height: 1.1rem; border: 2px solid #d1d5db; border-top-color: var(--am-accent); border-radius: 9999px; animation: amicon-spin .7s linear infinite; display: inline-block; }
        @keyframes amicon-spin { to { transform: rotate(360deg); } }
        .amicon-dialog-footer { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .6rem 0 0; flex-wrap: wrap; }
        .amicon-page-info { font-size: .72rem; color: var(--am-muted); }
        .amicon-btn { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; border-radius: .375rem; padding: .4rem .75rem; border: 1px solid transparent; cursor: pointer; }
        .amicon-btn-secondary { background: #fff; color: var(--am-ink); border-color: #d1d5db; }
        .amicon-btn-secondary:hover { background: #f9fafb; }
        .amicon-btn-primary { background: var(--am-accent); color: #fff; }
        .amicon-btn-primary:hover { background: #1e40af; }
        .amicon-upload-cta { display: flex; align-items: center; justify-content: space-between; gap: .75rem; border: 1px dashed #bfd3f5; background: #f5f8ff; border-radius: .5rem; padding: .6rem .75rem; margin-bottom: .7rem; }
        .amicon-upload-cta-title { font-size: .78rem; font-weight: 700; color: var(--am-ink); margin: 0; }
        .amicon-upload-cta-text { font-size: .72rem; color: var(--am-muted); margin: .1rem 0 0; }
        .amicon-btn[disabled] { opacity: .5; cursor: not-allowed; }
        .amicon-icon-btn { border: 1px solid var(--am-line); background: #fff; color: var(--am-ink); border-radius: .375rem; min-width: 1.75rem; height: 1.75rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0 .35rem; font-size: .8rem; }
        .amicon-icon-btn:hover { background: #f3f4f6; }
        .amicon-hint { font-size: .72rem; color: var(--am-muted); margin-top: .6rem; }
        .amicon-hint a { color: var(--am-accent); }
    </style>

    {{-- Current selection --}}
    <button type="button" class="amicon-trigger" x-on:click="openModal()">
        @if ($custom)
            <img src="{{ $custom['thumb'] }}" alt="">
            <span>{{ $custom['title'] }}</span>
            <span class="amicon-trigger-note">Custom image</span>
        @elseif ($selected)
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $selected->svgBody() !!}</svg>
            <span>{{ $selected->label() }}</span>
            <span class="amicon-trigger-caret">▾</span>
        @else
            <span class="amicon-trigger-placeholder">Select an icon…</span>
            <span class="amicon-trigger-caret">▾</span>
        @endif
    </button>

    @if ($custom)
        <button type="button" class="amicon-remove" x-on:click="removeCustom()">Remove custom image</button>
    @endif

    {{-- Picker modal --}}
    <div class="amicon-modal" x-show="open" x-cloak role="dialog" aria-modal="true" aria-label="Choose an icon" x-on:keydown.escape.window="open = false">
        <div class="amicon-backdrop" x-on:click="open = false"></div>
        <div class="amicon-dialog">
            <div class="amicon-dialog-header">
                <div class="amicon-dialog-title">Choose an icon</div>
                <button type="button" class="amicon-icon-btn" x-on:click="open = false" aria-label="Close">✕</button>
            </div>

            <div class="amicon-tabs">
                <button type="button" class="amicon-tab" :class="{ 'amicon-tab-active': tab === 'icons' }" x-on:click="tab = 'icons'">Curated icons</button>
                <button type="button" class="amicon-tab" :class="{ 'amicon-tab-active': tab === 'custom' }" x-on:click="tab = 'custom'; fetchLibrary()">Custom image</button>
            </div>

            <div class="amicon-dialog-body">
                <div x-show="tab === 'icons'">
                    <input class="amicon-search" type="search" placeholder="Search icons…" x-model="iconQuery" x-on:input="filterIcons($event.target.value)" aria-label="Search icons">
                    <div class="amicon-icon-grid" x-ref="iconGrid">
                        @foreach ($icons as $icon)
                            <button type="button" class="amicon-icon-card @if ($selected && $selected->value === $icon['value']) amicon-icon-card-selected @endif" data-icon-search="{{ $icon['search'] }}" x-on:click="pickIcon({{ \Illuminate\Support\Js::from($icon['value']) }})" title="{{ $icon['label'] }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon['svg'] !!}</svg>
                                <span>{{ $icon['label'] }}</span>
                                @if ($selected && $selected->value === $icon['value'])
                                    <span class="amicon-check">✓</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                    <div class="amicon-dialog-footer">
                        <span class="amicon-page-info"><span x-ref="iconCount">{{ count($icons) }}</span> of {{ $catalog['count'] }} {{ $catalog['source'] }} icons ({{ $catalog['license'] }} licence) — safe to render on the public site.</span>
                        <button type="button" class="amicon-btn amicon-btn-secondary" x-on:click="pickIcon(null)">No icon</button>
                    </div>
                </div>

                <div x-show="tab === 'custom'" x-cloak>
                    <div class="amicon-upload-cta">
                        <div>
                            <p class="amicon-upload-cta-title">Need a brand-new image?</p>
                            <p class="amicon-upload-cta-text">Upload it right here — no need to visit the Media Library first.</p>
                        </div>
                        <button type="button" class="amicon-btn amicon-btn-primary" x-on:click="goToUpload()">Upload image</button>
                    </div>
                    <input class="amicon-search" type="search" placeholder="Search by title, file name or alt text…" x-model="query" x-on:input.debounce.300ms="page = 1; fetchLibrary()" aria-label="Search media">
                    <div class="amicon-library-grid" x-show="!fetching && items.length > 0">
                        <template x-for="item in items" :key="item.id">
                            <button type="button" class="amicon-lib-card" :class="{ 'amicon-lib-card-selected': existing.includes(item.id) }" x-on:click="pickCustom(item.id)">
                                <img :src="item.thumb" :alt="item.title" loading="lazy">
                                <span class="amicon-lib-check">✓</span>
                                <span class="amicon-lib-card-name" x-text="item.title" :title="item.title"></span>
                            </button>
                        </template>
                    </div>
                    <div class="amicon-empty" x-show="fetching"><span class="amicon-spinner"></span></div>
                    <div class="amicon-empty" x-show="!fetching && items.length === 0">No images found.</div>
                    <div class="amicon-dialog-footer">
                        <span class="amicon-page-info" x-text="'Showing ' + items.length + ' of ' + total + ' items · page ' + page + ' of ' + lastPage"></span>
                        <span style="display:flex; gap:.35rem; align-items:center;">
                            <button type="button" class="amicon-btn amicon-btn-secondary" :disabled="page <= 1 || fetching" x-on:click="page = Math.max(1, page - 1); fetchLibrary()">← Prev</button>
                            <button type="button" class="amicon-btn amicon-btn-secondary" :disabled="page >= lastPage || fetching" x-on:click="page = page + 1; fetchLibrary()">Next →</button>
                        </span>
                    </div>
                    <p class="amicon-hint">Only public images can be used, and SVG files are never accepted. A custom image overrides the curated icon on the public site. New uploads are stored as public media and reused from the <a href="{{ route('filament.admin.resources.media.index') }}" target="_blank" rel="noopener">Media Library</a>.</p>
                </div>
            </div>
        </div>
    </div>
</div>
