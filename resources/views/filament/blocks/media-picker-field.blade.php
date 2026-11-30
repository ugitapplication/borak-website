@php
    /** @var \App\Filament\Blocks\Components\MediaPickerField $field */
    $card = $field->selectedCard();
    $canUpload = $field->canUpload();
@endphp

<?php ob_start(); ?>
<div class="mpick" x-data="{
    open: false,
    tab: 'library',
    query: '',
    page: 1,
    perPage: 24,
    lastPage: 1,
    total: 0,
    items: [],
    existing: [],
    fetching: false,
    saving: false,
    canUpload: {{ \Illuminate\Support\Js::from($canUpload) }},
    uploadUrl: {{ \Illuminate\Support\Js::from($field->uploadUrl()) }},
    fromUrlEndpoint: {{ \Illuminate\Support\Js::from($field->fromUrlEndpoint()) }},
    uploadError: '',
    uploading: false,
    urlInput: '',
    urlError: '',
    fetchingUrl: false,
    call: $callSchemaComponentMethod,
    csrf() { return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? ''; },
    openModal() { this.open = true; this.tab = 'library'; this.query = ''; this.page = 1; this.uploadError = ''; this.urlError = ''; this.urlInput = ''; this.fetchLibrary(); },
    async fetchLibrary() { this.fetching = true; try { const r = await this.call('searchLibrary', { query: this.query, page: this.page }, { async: true }); this.items = r?.items ?? []; this.total = r?.total ?? 0; this.page = r?.page ?? 1; this.perPage = r?.perPage ?? this.perPage; this.lastPage = r?.lastPage ?? 1; this.existing = r?.existing ?? []; } finally { this.fetching = false; } },
    async pickMedia(id) { if (this.saving) { return; } this.saving = true; try { await this.call('selectMedia', { mediaId: id }, { async: true }); this.open = false; } finally { this.saving = false; } },
    async removeMedia() { await this.call('clearMedia', {}, { async: true }); },
    errorMessage(data, fallback) { if (!data) { return fallback; } if (data.errors) { const first = Object.values(data.errors).flat()[0]; if (first) { return first; } } return data.message || fallback; },
    async uploadFile() {
        const input = this.$refs.fileInput;
        if (!input || !input.files || input.files.length === 0) { this.uploadError = 'Choose an image file first.'; return; }
        this.uploading = true; this.uploadError = '';
        try {
            const form = new FormData();
            form.append('file', input.files[0]);
            const res = await fetch(this.uploadUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' }, body: form, credentials: 'same-origin' });
            const data = await res.json().catch(() => null);
            if (!res.ok) { this.uploadError = this.errorMessage(data, 'The upload failed. Try a JPG, PNG, WebP or GIF under 10 MB.'); return; }
            const id = data?.media?.id;
            if (!id) { this.uploadError = 'The upload succeeded but no image came back. Try again.'; return; }
            await this.pickMedia(id);
        } catch (e) { this.uploadError = 'The upload failed. Check your connection and try again.'; }
        finally { this.uploading = false; }
    },
    async fetchFromUrl() {
        const url = (this.urlInput || '').trim();
        if (!url) { this.urlError = 'Paste an image URL first.'; return; }
        this.fetchingUrl = true; this.urlError = '';
        try {
            const res = await fetch(this.fromUrlEndpoint, { method: 'POST', headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ url }), credentials: 'same-origin' });
            const data = await res.json().catch(() => null);
            if (!res.ok) { this.urlError = this.errorMessage(data, 'That URL could not be used. It must be a public image link.'); return; }
            const id = data?.media?.id;
            if (!id) { this.urlError = 'The image could not be saved. Try another URL.'; return; }
            await this.pickMedia(id);
        } catch (e) { this.urlError = 'That URL could not be reached. Try another one.'; }
        finally { this.fetchingUrl = false; }
    },
}">
    <style>
        .mpick { --mp-line: #e4e1dc; --mp-ink: #231f20; --mp-muted: #77706f; --mp-accent: #0F298F; --mp-bg: #fff; }
        .mpick [x-cloak] { display: none !important; }
        .mpick-trigger { display: flex; align-items: center; gap: .75rem; width: 100%; border: 1px solid var(--mp-line); border-radius: .5rem; background: var(--mp-bg); padding: .5rem .6rem; font-size: .8rem; color: var(--mp-ink); cursor: pointer; text-align: left; }
        .mpick-trigger:hover { background: #f9fafb; }
        .mpick-trigger img { width: 3.5rem; height: 3.5rem; flex: 0 0 auto; border-radius: .375rem; object-fit: cover; background: #f3f4f6; }
        .mpick-trigger-title { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .mpick-trigger-meta { font-size: .72rem; color: var(--mp-muted); margin-top: .15rem; }
        .mpick-trigger-caret { margin-left: auto; color: var(--mp-muted); font-size: .7rem; flex: 0 0 auto; }
        .mpick-trigger-empty { border-style: dashed; color: var(--mp-muted); justify-content: center; padding: .9rem .6rem; }
        .mpick-remove { margin-top: .4rem; border: 0; background: none; padding: 0; font-size: .72rem; color: #b91c1c; cursor: pointer; text-decoration: underline; }
        .mpick-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .mpick-backdrop { position: absolute; inset: 0; background: rgb(17 24 39 / .55); }
        .mpick-dialog { position: relative; background: #fff; border-radius: .75rem; box-shadow: 0 20px 50px rgb(0 0 0 / .3); width: min(56rem, 100%); max-height: 88vh; display: flex; flex-direction: column; overflow: hidden; }
        .mpick-dialog-header { display: flex; align-items: center; justify-content: space-between; padding: .65rem .9rem; border-bottom: 1px solid var(--mp-line); }
        .mpick-dialog-title { font-size: .85rem; font-weight: 700; }
        .mpick-tabs { display: flex; gap: .25rem; padding: .5rem .9rem 0; border-bottom: 1px solid var(--mp-line); }
        .mpick-tab { border: 0; background: none; padding: .45rem .6rem; font-size: .78rem; font-weight: 600; color: var(--mp-muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
        .mpick-tab-active { color: var(--mp-ink); border-bottom-color: var(--mp-accent); }
        .mpick-dialog-body { padding: .75rem .9rem; overflow-y: auto; flex: 1 1 auto; }
        .mpick-search { width: 100%; border: 1px solid var(--mp-line); border-radius: .375rem; padding: .45rem .6rem; font-size: .8rem; margin-bottom: .6rem; box-sizing: border-box; }
        .mpick-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(8.5rem, 1fr)); gap: .6rem; }
        .mpick-card { position: relative; border: 2px solid transparent; border-radius: .5rem; overflow: hidden; background: #f3f4f6; cursor: pointer; padding: 0; text-align: left; display: flex; flex-direction: column; }
        .mpick-card img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; }
        .mpick-card-name { font-size: .65rem; padding: .3rem .35rem 0; background: #fff; color: var(--mp-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width: 100%; }
        .mpick-card-meta { font-size: .62rem; padding: 0 .35rem .3rem; background: #fff; color: var(--mp-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width: 100%; }
        .mpick-card-selected { border-color: var(--mp-accent); }
        .mpick-check { position: absolute; top: .3rem; right: .3rem; width: 1.4rem; height: 1.4rem; border-radius: 9999px; background: var(--mp-accent); color: #fff; display: none; align-items: center; justify-content: center; font-size: .8rem; }
        .mpick-card-selected .mpick-check { display: flex; }
        .mpick-empty { border: 1px dashed var(--mp-line); border-radius: .5rem; padding: 1rem; text-align: center; font-size: .78rem; color: var(--mp-muted); background: #fafafa; }
        .mpick-spinner { width: 1.1rem; height: 1.1rem; border: 2px solid #d1d5db; border-top-color: var(--mp-accent); border-radius: 9999px; animation: mpick-spin .7s linear infinite; display: inline-block; }
        @keyframes mpick-spin { to { transform: rotate(360deg); } }
        .mpick-dialog-footer { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .6rem 0 0; flex-wrap: wrap; }
        .mpick-page-info { font-size: .72rem; color: var(--mp-muted); }
        .mpick-btn { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; border-radius: .375rem; padding: .4rem .75rem; border: 1px solid transparent; cursor: pointer; }
        .mpick-btn-primary { background: var(--mp-accent); color: #fff; }
        .mpick-btn-secondary { background: #fff; color: var(--mp-ink); border-color: #d1d5db; }
        .mpick-btn-secondary:hover { background: #f9fafb; }
        .mpick-btn[disabled] { opacity: .5; cursor: not-allowed; }
        .mpick-icon-btn { border: 1px solid var(--mp-line); background: #fff; color: var(--mp-ink); border-radius: .375rem; min-width: 1.75rem; height: 1.75rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0 .35rem; font-size: .8rem; }
        .mpick-icon-btn:hover { background: #f3f4f6; }
        .mpick-hint { font-size: .72rem; color: var(--mp-muted); margin-top: .6rem; }
        .mpick-hint a { color: var(--mp-accent); }
        .mpick-field-row { display: flex; gap: .5rem; align-items: flex-start; }
        .mpick-field-row input[type='url'], .mpick-field-row input[type='text'] { flex: 1 1 auto; min-width: 0; border: 1px solid var(--mp-line); border-radius: .375rem; padding: .45rem .6rem; font-size: .8rem; box-sizing: border-box; }
        .mpick-error { font-size: .75rem; color: #b91c1c; margin-top: .5rem; }
        .mpick-drop { border: 1px dashed var(--mp-line); border-radius: .5rem; padding: 1.25rem 1rem; text-align: center; }
        .mpick-drop input[type='file'] { font-size: .78rem; }
    </style>

    {{-- Current selection --}}
    <button type="button" class="mpick-trigger @if (! $card) mpick-trigger-empty @endif" x-on:click="openModal()">
        @if ($card)
            <img src="{{ $card['thumb'] }}" alt="">
            <span style="min-width: 0;">
                <span class="mpick-trigger-title" style="display: block;">{{ $card['title'] }}</span>
                <span class="mpick-trigger-meta" style="display: block;">{{ $card['meta'] }}</span>
            </span>
            <span class="mpick-trigger-caret">▾</span>
        @else
            <span>Choose an image…</span>
            <span class="mpick-trigger-caret">▾</span>
        @endif
    </button>

    @if ($card)
        <button type="button" class="mpick-remove" x-on:click="removeMedia()">Remove image</button>
    @endif

    {{-- Picker modal --}}
    <div class="mpick-modal" x-show="open" x-cloak role="dialog" aria-modal="true" aria-label="Choose an image" x-on:keydown.escape.window="open = false">
        <div class="mpick-backdrop" x-on:click="open = false"></div>
        <div class="mpick-dialog">
            <div class="mpick-dialog-header">
                <div class="mpick-dialog-title">Choose an image</div>
                <button type="button" class="mpick-icon-btn" x-on:click="open = false" aria-label="Close">✕</button>
            </div>

            <div class="mpick-tabs">
                <button type="button" class="mpick-tab" :class="{ 'mpick-tab-active': tab === 'library' }" x-on:click="tab = 'library'; fetchLibrary()">Media Library</button>
                <template x-if="canUpload">
                    <button type="button" class="mpick-tab" :class="{ 'mpick-tab-active': tab === 'upload' }" x-on:click="tab = 'upload'">Upload image</button>
                </template>
                <template x-if="canUpload">
                    <button type="button" class="mpick-tab" :class="{ 'mpick-tab-active': tab === 'url' }" x-on:click="tab = 'url'">Insert from URL</button>
                </template>
            </div>

            <div class="mpick-dialog-body">
                <div x-show="tab === 'library'">
                    <input class="mpick-search" type="search" placeholder="Search by title, file name or alt text…" x-model="query" x-on:input.debounce.300ms="page = 1; fetchLibrary()" aria-label="Search media">
                    <div class="mpick-grid" x-show="!fetching && items.length > 0">
                        <template x-for="item in items" :key="item.id">
                            <button type="button" class="mpick-card" :class="{ 'mpick-card-selected': existing.includes(item.id) }" x-on:click="pickMedia(item.id)">
                                <img :src="item.thumb" :alt="item.title" loading="lazy">
                                <span class="mpick-check">✓</span>
                                <span class="mpick-card-name" x-text="item.title" :title="item.title"></span>
                                <span class="mpick-card-meta" x-text="item.meta" :title="item.meta"></span>
                            </button>
                        </template>
                    </div>
                    <div class="mpick-empty" x-show="fetching"><span class="mpick-spinner"></span></div>
                    <div class="mpick-empty" x-show="!fetching && items.length === 0">No images found.</div>
                    <div class="mpick-dialog-footer">
                        <span class="mpick-page-info" x-text="'Showing ' + items.length + ' of ' + total + ' items · page ' + page + ' of ' + lastPage"></span>
                        <span style="display:flex; gap:.35rem; align-items:center;">
                            <button type="button" class="mpick-btn mpick-btn-secondary" :disabled="page <= 1 || fetching" x-on:click="page = Math.max(1, page - 1); fetchLibrary()">← Prev</button>
                            <button type="button" class="mpick-btn mpick-btn-secondary" :disabled="page >= lastPage || fetching" x-on:click="page = page + 1; fetchLibrary()">Next →</button>
                        </span>
                    </div>
                    <p class="mpick-hint">Only public images can be used — SVG files are never accepted. Upload a new image in the <a href="{{ route('filament.admin.resources.media.index') }}" target="_blank" rel="noopener">Media Library</a> first; it appears here right away.</p>
                </div>

                <div x-show="tab === 'upload'" x-cloak>
                    <div class="mpick-drop">
                        <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" x-ref="fileInput" aria-label="Choose an image to upload">
                        <p class="mpick-hint">JPG, PNG, WebP or GIF, up to 10 MB. The image is saved to the Media Library as a public image.</p>
                    </div>
                    <div class="mpick-dialog-footer">
                        <span></span>
                        <button type="button" class="mpick-btn mpick-btn-primary" :disabled="uploading || saving" x-on:click="uploadFile()">
                            <span x-show="uploading" class="mpick-spinner"></span>
                            <span x-text="uploading ? 'Uploading…' : 'Upload and use this image'"></span>
                        </button>
                    </div>
                    <p class="mpick-error" x-show="uploadError" x-text="uploadError"></p>
                </div>

                <div x-show="tab === 'url'" x-cloak>
                    <div class="mpick-field-row">
                        <input type="url" placeholder="https://example.com/photo.jpg" x-model="urlInput" aria-label="Image URL" x-on:keydown.enter.prevent="fetchFromUrl()">
                        <button type="button" class="mpick-btn mpick-btn-primary" :disabled="fetchingUrl || saving" x-on:click="fetchFromUrl()">
                            <span x-show="fetchingUrl" class="mpick-spinner"></span>
                            <span x-text="fetchingUrl ? 'Fetching…' : 'Fetch and use'"></span>
                        </button>
                    </div>
                    <p class="mpick-error" x-show="urlError" x-text="urlError"></p>
                    <p class="mpick-hint">Only a public image link works (http or https). The image is downloaded and saved to the Media Library as a public image.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php echo $field->wrapEmbeddedHtml(ob_get_clean()); ?>
