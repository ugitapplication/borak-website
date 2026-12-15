@php
    /** @var \App\Filament\Blocks\Components\MediaPickerField $field */
    $card = $field->selectedCard();
    $canUpload = $field->canUpload();
    $files = $field->isFilesMode();
    $maxMb = (int) (config('media.max_file_size', 50 * 1024 * 1024) / 1024 / 1024);
@endphp

<?php ob_start(); ?>
<div class="mpick" x-data="{
    open: false,
    tab: 'library',
    query: '',
    filter: 'all',
    filters: [],
    page: 1,
    perPage: 24,
    lastPage: 1,
    total: 0,
    items: [],
    existing: [],
    pendingId: null,
    pendingTitle: '',
    fetching: false,
    saving: false,
    canUpload: {{ \Illuminate\Support\Js::from($canUpload) }},
    uploadUrl: {{ \Illuminate\Support\Js::from($field->uploadUrl()) }},
    fromUrlEndpoint: {{ \Illuminate\Support\Js::from($field->fromUrlEndpoint()) }},
    initialSelected: {{ \Illuminate\Support\Js::from($card['id'] ?? null) }},
    initialTitle: {{ \Illuminate\Support\Js::from($card['title'] ?? '') }},
    uploadError: '',
    uploading: false,
    uploadProgress: 0,
    uploadName: '',
    dragOver: false,
    urlInput: '',
    urlError: '',
    fetchingUrl: false,
    call: $callSchemaComponentMethod,
    csrf() { return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? ''; },
    openModal() { this.open = true; this.tab = 'library'; this.query = ''; this.filter = 'all'; this.page = 1; this.pendingId = this.initialSelected; this.pendingTitle = this.initialTitle; this.uploadError = ''; this.urlError = ''; this.urlInput = ''; this.uploadProgress = 0; this.fetchLibrary(); },
    async fetchLibrary() { this.fetching = true; try { const r = await this.call('searchLibrary', { query: this.query, page: this.page, filter: this.filter }, { async: true }); this.items = r?.items ?? []; this.total = r?.total ?? 0; this.page = r?.page ?? 1; this.perPage = r?.perPage ?? this.perPage; this.lastPage = r?.lastPage ?? 1; this.filter = r?.filter ?? this.filter; this.filters = r?.filters ?? []; this.existing = r?.existing ?? []; } finally { this.fetching = false; } },
    selectTile(item) { this.pendingId = item.id; this.pendingTitle = item.title; },
    async applySelection() { if (this.saving || !this.pendingId) { return; } this.saving = true; try { await this.call('selectMedia', { mediaId: this.pendingId }, { async: true }); this.open = false; } finally { this.saving = false; } },
    async removeMedia() { await this.call('clearMedia', {}, { async: true }); },
    errorMessage(data, fallback) { if (!data) { return fallback; } if (data.errors) { const first = Object.values(data.errors).flat()[0]; if (first) { return first; } } return data.message || fallback; },
    uploadFiles(fileList) {
        if (!fileList || fileList.length === 0) { return; }
        const file = fileList[0];
        this.uploading = true; this.uploadError = ''; this.uploadProgress = 0; this.uploadName = file.name;
        const form = new FormData();
        form.append('file', file);
        const xhr = new XMLHttpRequest();
        xhr.open('POST', this.uploadUrl, true);
        xhr.setRequestHeader('X-CSRF-TOKEN', this.csrf());
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.upload.onprogress = (e) => { if (e.lengthComputable) { this.uploadProgress = Math.round((e.loaded / e.total) * 100); } };
        xhr.onload = async () => {
            let data = null; try { data = JSON.parse(xhr.responseText); } catch (e) {}
            if (xhr.status < 200 || xhr.status >= 300) { this.uploadError = this.errorMessage(data, 'The upload failed. Try a {{ $files ? 'PDF, JPG, PNG, WebP or GIF' : 'JPG, PNG, WebP or GIF' }} under {{ $maxMb }} MB.'); this.uploading = false; return; }
            const id = data?.media?.id;
            if (!id) { this.uploadError = 'The upload succeeded but no {{ $files ? 'file' : 'image' }} came back. Try again.'; this.uploading = false; return; }
            this.filter = 'all'; this.query = ''; this.page = 1;
            await this.fetchLibrary();
            this.pendingId = String(id);
            this.pendingTitle = data.media.title || data.media.original_name || this.uploadName;
            this.uploading = false; this.uploadProgress = 0;
            if (this.$refs.fileInput) { this.$refs.fileInput.value = ''; }
        };
        xhr.onerror = () => { this.uploadError = 'The upload failed. Check your connection and try again.'; this.uploading = false; };
        xhr.send(form);
    },
    async fetchFromUrl() {
        const url = (this.urlInput || '').trim();
        if (!url) { this.urlError = 'Paste a {{ $files ? 'file' : 'image' }} URL first.'; return; }
        this.fetchingUrl = true; this.urlError = '';
        try {
            const res = await fetch(this.fromUrlEndpoint, { method: 'POST', headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ url }), credentials: 'same-origin' });
            const data = await res.json().catch(() => null);
            if (!res.ok) { this.urlError = this.errorMessage(data, 'That URL could not be used. It must be a public {{ $files ? 'file link (PDF or image)' : 'image link' }}.'); return; }
            const id = data?.media?.id;
            if (!id) { this.urlError = 'The {{ $files ? 'file' : 'image' }} could not be saved. Try another URL.'; return; }
            await this.pickMedia(id);
        } catch (e) { this.urlError = 'That URL could not be reached. Try another one.'; }
        finally { this.fetchingUrl = false; }
    },
    async pickMedia(id) { if (this.saving) { return; } this.saving = true; try { await this.call('selectMedia', { mediaId: id }, { async: true }); this.open = false; } finally { this.saving = false; } },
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
        .mpick-trigger-empty { border-style: dashed; padding: .7rem .6rem; }
        .mpick-trigger-empty-icon { width: 3.5rem; height: 3.5rem; flex: 0 0 auto; border: 1px dashed #d1d5db; border-radius: .375rem; background: #f3f4f6; color: #9ca3af; display: flex; align-items: center; justify-content: center; }
        .mpick-trigger-empty-icon svg { display: block; }
        .mpick-trigger:hover .mpick-trigger-empty-icon { border-color: var(--mp-accent); color: var(--mp-accent); background: #f5f7ff; }
        .mpick-trigger-empty-title { display: block; font-weight: 600; color: var(--mp-ink); }
        .mpick-trigger-empty-sub { display: block; font-size: .72rem; color: var(--mp-muted); margin-top: .15rem; }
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
        .mpick-chips { display: flex; gap: .4rem; flex-wrap: wrap; margin-bottom: .6rem; }
        .mpick-chip { border: 1px solid #d1d5db; background: #fff; border-radius: 9999px; padding: .3rem .7rem; font-size: .72rem; font-weight: 600; color: #374151; cursor: pointer; }
        .mpick-chip:hover { border-color: var(--mp-accent); }
        .mpick-chip-on { background: var(--mp-accent); border-color: var(--mp-accent); color: #fff; }
        .mpick-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(8.5rem, 1fr)); gap: .6rem; }
        .mpick-card { position: relative; border: 2px solid transparent; border-radius: .5rem; overflow: hidden; background: #f3f4f6; cursor: pointer; padding: 0; text-align: left; display: flex; flex-direction: column; }
        .mpick-card img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; }
        .mpick-doc-tile { width: 100%; aspect-ratio: 4 / 3; display: flex; align-items: center; justify-content: center; background: #eef1fa; color: #0F298F; font-weight: 700; font-size: 1.1rem; letter-spacing: .05em; }
        .mpick-doc-tile-trigger { width: 3.5rem; height: 3.5rem; flex: 0 0 auto; aspect-ratio: auto; border-radius: .375rem; font-size: .8rem; }
        .mpick-card-name { font-size: .65rem; padding: .3rem .35rem 0; background: #fff; color: var(--mp-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width: 100%; }
        .mpick-card-meta { font-size: .62rem; padding: 0 .35rem .3rem; background: #fff; color: var(--mp-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width: 100%; }
        .mpick-card-selected { border-color: var(--mp-accent); box-shadow: 0 0 0 3px rgb(15 41 143 / .15); }
        .mpick-check { position: absolute; top: .3rem; right: .3rem; width: 1.4rem; height: 1.4rem; border-radius: 9999px; background: var(--mp-accent); color: #fff; display: none; align-items: center; justify-content: center; font-size: .8rem; }
        .mpick-card-selected .mpick-check { display: flex; }
        .mpick-current { position: absolute; top: .3rem; left: .3rem; font-size: .6rem; font-weight: 700; letter-spacing: .04em; background: rgb(255 255 255 / .92); color: var(--mp-ink); border-radius: 9999px; padding: .15rem .45rem; }
        .mpick-empty { border: 1px dashed var(--mp-line); border-radius: .5rem; padding: 1rem; text-align: center; font-size: .78rem; color: var(--mp-muted); background: #fafafa; }
        .mpick-spinner { width: 1.1rem; height: 1.1rem; border: 2px solid #d1d5db; border-top-color: var(--mp-accent); border-radius: 9999px; animation: mpick-spin .7s linear infinite; display: inline-block; }
        @keyframes mpick-spin { to { transform: rotate(360deg); } }
        .mpick-dialog-footer { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .6rem 0 0; flex-wrap: wrap; }
        .mpick-confirm-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .7rem 0 0; margin-top: .7rem; border-top: 1px solid var(--mp-line); flex-wrap: wrap; }
        .mpick-selected-label { font-size: .75rem; color: var(--mp-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 55%; }
        .mpick-page-info { font-size: .72rem; color: var(--mp-muted); }
        .mpick-btn { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 600; border-radius: .375rem; padding: .4rem .75rem; border: 1px solid transparent; cursor: pointer; }
        .mpick-btn-primary { background: var(--mp-accent); color: #fff; }
        .mpick-btn-secondary { background: #fff; color: var(--mp-ink); border-color: #d1d5db; }
        .mpick-btn-secondary:hover { background: #f9fafb; }
        .mpick-btn[disabled] { opacity: .5; cursor: not-allowed; }
        .mpick-icon-btn { border: 1px solid var(--mp-line); background: #fff; color: var(--mp-ink); border-radius: .375rem; min-width: 1.75rem; height: 1.75rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; padding: 0 .35rem; font-size: .8rem; }
        .mpick-icon-btn:hover { background: #f3f4f6; }
        .mpick-hint { font-size: .72rem; color: var(--mp-muted); margin-top: .6rem; }
        .mpick-field-row { display: flex; gap: .5rem; align-items: flex-start; }
        .mpick-field-row input[type='url'], .mpick-field-row input[type='text'] { flex: 1 1 auto; min-width: 0; border: 1px solid var(--mp-line); border-radius: .375rem; padding: .45rem .6rem; font-size: .8rem; box-sizing: border-box; }
        .mpick-error { font-size: .75rem; color: #b91c1c; margin-top: .5rem; }
        .mpick-dropzone { border: 1.5px dashed #c3cad6; border-radius: .625rem; padding: 1rem; text-align: center; cursor: pointer; margin-bottom: .6rem; background: #f8fafc; }
        .mpick-dropzone:hover { border-color: var(--mp-accent); background: #f5f7ff; }
        .mpick-dropzone-over { border-color: var(--mp-accent); background: #eef2ff; }
        .mpick-dropzone b { display: block; font-size: .8rem; color: var(--mp-ink); }
        .mpick-drop-sub { display: block; font-size: .72rem; color: var(--mp-muted); margin-top: .15rem; }
        .mpick-file-input { display: none; }
        .mpick-progress-wrap { display: flex; flex-direction: column; gap: .5rem; align-items: stretch; font-size: .75rem; font-weight: 600; color: var(--mp-ink); }
        .mpick-progress { display: block; height: .35rem; background: #dbe2f0; border-radius: 9999px; overflow: hidden; }
        .mpick-progress i { display: block; height: 100%; background: var(--mp-accent); border-radius: 9999px; transition: width .2s ease; }
    </style>

    {{-- Current selection --}}
    <button type="button" class="mpick-trigger @if (! $card) mpick-trigger-empty @endif" x-on:click="openModal()">
        @if ($card)
            @if ($card['thumb'])
                <img src="{{ $card['thumb'] }}" alt="">
            @else
                <span class="mpick-doc-tile mpick-doc-tile-trigger" aria-hidden="true">{{ $card['kind'] === 'document' ? 'PDF' : 'FILE' }}</span>
            @endif
            <span style="min-width: 0;">
                <span class="mpick-trigger-title" style="display: block;">{{ $card['title'] }}</span>
                <span class="mpick-trigger-meta" style="display: block;">{{ $card['meta'] }}</span>
            </span>
            <span class="mpick-trigger-caret">▾</span>
        @else
            <span class="mpick-trigger-empty-icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" /><circle cx="9" cy="9" r="2" /><path d="m21 15-3.5-3.5a2 2 0 0 0-2.8 0L6 20" /></svg>
            </span>
            <span style="min-width: 0;">
                <span class="mpick-trigger-empty-title">Choose {{ $files ? 'a file' : 'an image' }}</span>
                <span class="mpick-trigger-empty-sub">Opens the media picker — upload or pick from the library</span>
            </span>
            <span class="mpick-trigger-caret">▾</span>
        @endif
    </button>

    @if ($card)
        <button type="button" class="mpick-remove" x-on:click="removeMedia()">Remove {{ $files ? 'file' : 'image' }}</button>
    @endif

    {{-- Picker modal --}}
    <div class="mpick-modal" x-show="open" x-cloak role="dialog" aria-modal="true" aria-label="Choose {{ $files ? 'a file' : 'an image' }}" x-on:keydown.escape.window="open = false">
        <div class="mpick-backdrop" x-on:click="open = false"></div>
        <div class="mpick-dialog">
            <div class="mpick-dialog-header">
                <div class="mpick-dialog-title">Choose {{ $files ? 'a file' : 'an image' }}</div>
                <button type="button" class="mpick-icon-btn" x-on:click="open = false" aria-label="Close">✕</button>
            </div>

            <div class="mpick-tabs">
                <button type="button" class="mpick-tab" :class="{ 'mpick-tab-active': tab === 'library' }" x-on:click="tab = 'library'; fetchLibrary()">Media Library</button>
                <template x-if="canUpload">
                    <button type="button" class="mpick-tab" :class="{ 'mpick-tab-active': tab === 'url' }" x-on:click="tab = 'url'">Insert from URL</button>
                </template>
            </div>

            <div class="mpick-dialog-body">
                <div x-show="tab === 'library'">
                    <div class="mpick-dropzone" :class="{ 'mpick-dropzone-over': dragOver }" x-show="canUpload"
                        role="button" tabindex="0"
                        x-on:click="$refs.fileInput.click()"
                        x-on:keydown.enter.prevent="$refs.fileInput.click()"
                        x-on:dragover.prevent="dragOver = true"
                        x-on:dragleave="dragOver = false"
                        x-on:drop.prevent="dragOver = false; uploadFiles($event.dataTransfer.files)">
                        <input type="file" accept="{{ $files ? 'application/pdf,image/jpeg,image/png,image/webp,image/gif' : 'image/jpeg,image/png,image/webp,image/gif' }}" x-ref="fileInput" class="mpick-file-input" x-on:change="uploadFiles($event.target.files)" aria-label="Choose {{ $files ? 'a file' : 'an image' }} to upload">
                        <template x-if="!uploading">
                            <span>
                                <b>Drop {{ $files ? 'a file' : 'an image' }} here</b>
                                <span class="mpick-drop-sub">or click to browse — {{ $files ? 'PDF, JPG, PNG, WebP or GIF' : 'JPG, PNG, WebP or GIF' }}, up to {{ $maxMb }} MB. It is saved to the Media Library as a public {{ $files ? 'file' : 'image' }}.</span>
                            </span>
                        </template>
                        <template x-if="uploading">
                            <span class="mpick-progress-wrap">
                                <span x-text="'Uploading ' + uploadName + ' — ' + uploadProgress + '%'"></span>
                                <span class="mpick-progress"><i :style="'width: ' + uploadProgress + '%'"></i></span>
                            </span>
                        </template>
                    </div>
                    <p class="mpick-error" x-show="uploadError" x-text="uploadError"></p>
                    <input class="mpick-search" type="search" placeholder="Search by title, file name or alt text…" x-model="query" x-on:input.debounce.300ms="page = 1; fetchLibrary()" aria-label="Search media">
                    <div class="mpick-chips" x-show="filters.length > 1">
                        <template x-for="f in filters" :key="f.value">
                            <button type="button" class="mpick-chip" :class="{ 'mpick-chip-on': filter === f.value }" x-on:click="filter = f.value; page = 1; fetchLibrary()" x-text="f.value === 'all' ? f.label : f.label + ' (' + f.count + ')'"></button>
                        </template>
                    </div>
                    <div class="mpick-grid" x-show="!fetching && items.length > 0">
                        <template x-for="item in items" :key="item.id">
                            <button type="button" class="mpick-card" :class="{ 'mpick-card-selected': pendingId === item.id }" x-on:click="selectTile(item)">
                                <template x-if="item.thumb">
                                    <img :src="item.thumb" :alt="item.title" loading="lazy">
                                </template>
                                <template x-if="!item.thumb">
                                    <span class="mpick-doc-tile" x-text="item.extension || 'PDF'"></span>
                                </template>
                                <span class="mpick-check">✓</span>
                                <span class="mpick-current" x-show="existing.includes(item.id) && pendingId !== item.id">Current</span>
                                <span class="mpick-card-name" x-text="item.title" :title="item.title"></span>
                                <span class="mpick-card-meta" x-text="item.meta" :title="item.meta"></span>
                            </button>
                        </template>
                    </div>
                    <div class="mpick-empty" x-show="fetching"><span class="mpick-spinner"></span></div>
                    <div class="mpick-empty" x-show="!fetching && items.length === 0">No {{ $files ? 'files' : 'images' }} found.</div>
                    <div class="mpick-dialog-footer">
                        <span class="mpick-page-info" x-text="'Showing ' + items.length + ' of ' + total + ' items · page ' + page + ' of ' + lastPage"></span>
                        <span style="display:flex; gap:.35rem; align-items:center;">
                            <button type="button" class="mpick-btn mpick-btn-secondary" :disabled="page <= 1 || fetching" x-on:click="page = Math.max(1, page - 1); fetchLibrary()">← Prev</button>
                            <button type="button" class="mpick-btn mpick-btn-secondary" :disabled="page >= lastPage || fetching" x-on:click="page = page + 1; fetchLibrary()">Next →</button>
                        </span>
                    </div>
                    <div class="mpick-confirm-row">
                        <span class="mpick-selected-label" x-text="pendingId ? pendingTitle : 'No {{ $files ? 'file' : 'image' }} selected'"></span>
                        <span style="display:flex; gap:.5rem;">
                            <button type="button" class="mpick-btn mpick-btn-secondary" x-on:click="open = false">Cancel</button>
                            <button type="button" class="mpick-btn mpick-btn-primary" :disabled="!pendingId || saving" x-on:click="applySelection()">Use this {{ $files ? 'file' : 'image' }}</button>
                        </span>
                    </div>
                    <p class="mpick-hint">Only public {{ $files ? 'PDFs and images' : 'images' }} can be used — SVG files are never accepted.</p>
                </div>

                <div x-show="tab === 'url'" x-cloak>
                    <div class="mpick-field-row">
                        <input type="url" placeholder="{{ $files ? 'https://example.com/document.pdf' : 'https://example.com/photo.jpg' }}" x-model="urlInput" aria-label="{{ $files ? 'File URL' : 'Image URL' }}" x-on:keydown.enter.prevent="fetchFromUrl()">
                        <button type="button" class="mpick-btn mpick-btn-primary" :disabled="fetchingUrl || saving" x-on:click="fetchFromUrl()">
                            <span x-show="fetchingUrl" class="mpick-spinner"></span>
                            <span x-text="fetchingUrl ? 'Fetching…' : 'Fetch and use'"></span>
                        </button>
                    </div>
                    <p class="mpick-error" x-show="urlError" x-text="urlError"></p>
                    <p class="mpick-hint">Only a public {{ $files ? 'file link works (PDF or image, http or https). The file is downloaded and saved to the Media Library as a public file.' : 'image link works (http or https). The image is downloaded and saved to the Media Library as a public image.' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php echo $field->wrapEmbeddedHtml(ob_get_clean()); ?>
