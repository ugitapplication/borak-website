<section class="nav-preview" data-navigation-preview aria-label="Menu preview">
    <div class="nav-preview__head">
        <h2 class="nav-preview__title">Preview — how visitors see it</h2>
        <p class="nav-preview__help">This is the live menu, not a copy. It updates as soon as you change anything above.</p>
    </div>

    <div class="nav-preview__tabs" role="tablist" aria-label="Preview">
        <button
            type="button"
            role="tab"
            aria-selected="{{ $previewTab === 'header' ? 'true' : 'false' }}"
            class="nav-preview__tab"
            data-active="{{ $previewTab === 'header' ? 'true' : 'false' }}"
            wire:click="$set('previewTab', 'header')"
        >Header</button>
        <button
            type="button"
            role="tab"
            aria-selected="{{ $previewTab === 'overlay' ? 'true' : 'false' }}"
            class="nav-preview__tab"
            data-active="{{ $previewTab === 'overlay' ? 'true' : 'false' }}"
            wire:click="$set('previewTab', 'overlay')"
        >Menu overlay</button>
        <button
            type="button"
            role="tab"
            aria-selected="{{ $previewTab === 'footer' ? 'true' : 'false' }}"
            class="nav-preview__tab"
            data-active="{{ $previewTab === 'footer' ? 'true' : 'false' }}"
            wire:click="$set('previewTab', 'footer')"
        >Footer</button>
    </div>

    @if ($previewTab === 'header')
        <div class="nav-preview__panel" data-preview-panel="header">
            @if ($headerPrimary['projects'] === null && $headerPrimary['about'] === null)
                <p class="nav-preview__empty">No links show in the header yet. Add a Projects or About link to the header menu and it will appear here.</p>
            @else
                <p class="nav-preview__caption">Links visitors see at the top of every page:</p>
                <ul class="nav-preview__links">
                    @foreach (['projects' => $headerPrimary['projects'], 'about' => $headerPrimary['about']] as $item)
                        @if ($item !== null)
                            <li>
                                <a href="{{ $item->resolvedUrl() }}" @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif>{{ $item->label }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            @endif

            @if ($headerPreview->isEmpty())
                <p class="nav-preview__empty">The Menu button does not appear when the header menu is empty.</p>
            @else
                <p class="nav-preview__caption">Visitors open the full menu with the Menu button. See the Menu overlay tab.</p>
            @endif
        </div>
    @elseif ($previewTab === 'overlay')
        <div class="nav-preview__panel nav-preview__overlay" data-preview-panel="overlay">
            @if ($headerPreview->isEmpty())
                <p class="nav-preview__empty">The menu overlay is empty. Add an item to the header menu and it will appear here.</p>
            @else
                <x-site.navigation-tree :items="$headerPreview" />
            @endif
        </div>
    @else
        <div class="nav-preview__panel" data-preview-panel="footer">
            @if ($footerGroups === [])
                <p class="nav-preview__empty">The footer has no links yet. Add an item to the footer menu and it will appear here.</p>
            @else
                @foreach ($footerGroups as $groupLabel => $groupItems)
                    <div class="nav-preview__group">
                        <h3 class="nav-preview__group-title">{{ $groupLabel }}</h3>
                        <ul class="nav-preview__links">
                            @foreach ($groupItems as $item)
                                <li>
                                    <a href="{{ $item->resolvedUrl() }}" @if ($item->opensInNewTab()) target="_blank" rel="noopener noreferrer" @endif>{{ $item->label }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @endif
        </div>
    @endif
</section>
