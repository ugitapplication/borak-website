{{--
    Public document list. A document without an attached file still lists,
    honestly marked as awaiting its file, so an admin can see the gap and a
    visitor is never sent to a dead download.
--}}
<ul class="document-list">
    @foreach ($documents as $document)
        @php
            $meta = collect([
                $document->year,
                $document->period_label,
                $document->is_gated ? 'Sign-in required' : null,
            ])->filter()->implode(' · ');
        @endphp
        <li class="document-row">
            @if ($document->file)
                <a class="document-row__link" href="{{ $document->downloadUrl() }}">
                    {{ $document->title }}
                </a>
            @else
                <span class="document-row__link">{{ $document->title }}</span>
            @endif

            @if (filled($meta))
                <span class="document-row__meta">{{ $meta }}</span>
            @endif

            @if (filled($document->summary))
                <p class="document-row__summary">{{ $document->summary }}</p>
            @endif

            @if (! $document->file)
                <p class="document-row__summary">File to be published.</p>
            @endif
        </li>
    @endforeach
</ul>
