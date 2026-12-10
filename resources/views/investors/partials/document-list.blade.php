{{--
    Public document list. The meta line names the fiscal year and the
    period, so a row reads correctly without its group heading. A
    document without an attached file still lists, honestly marked as
    awaiting its file, so an admin can see the gap and a visitor is
    never sent to a dead download.
--}}
<ul class="document-list">
    @foreach ($documents as $document)
        @php
            $file = $document->file;
            $meta = collect([
                $document->fiscalYearLabel(),
                $document->periodDisplay(),
                $document->is_gated ? 'Sign-in required' : null,
            ])->filter()->implode(' · ');
        @endphp
        <li class="document-row">
            @if ($file)
                <a
                    class="document-row__link"
                    href="{{ $document->downloadUrl() }}"
                    download="{{ $file->original_name }}"
                >
                    {{ $document->title }}
                </a>
            @else
                <span class="document-row__link">{{ $document->title }}</span>
            @endif

            @if (filled($meta))
                <span class="document-row__meta">{{ $meta }}</span>
            @endif

            @if ($file)
                <div class="document-row__actions">
                    <a
                        class="document-row__preview"
                        href="{{ $document->previewUrl() }}"
                        target="_blank"
                        rel="noopener"
                        aria-label="Preview {{ $file->original_name }}"
                    >
                        <svg class="document-row__action-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>Preview</span>
                    </a>
                    <a
                        class="document-row__download"
                        href="{{ $document->downloadUrl() }}"
                        download="{{ $file->original_name }}"
                        aria-label="Download {{ $file->original_name }}"
                    >
                        <svg class="document-row__action-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M4 21h16"/></svg>
                        <span>Download</span>
                    </a>
                </div>
            @endif

            @if (filled($document->summary))
                <p class="document-row__summary">{{ $document->summary }}</p>
            @endif

            @if (! $file)
                <p class="document-row__summary">File to be published.</p>
            @endif
        </li>
    @endforeach
</ul>
