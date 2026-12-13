{{--
    Meeting table for the AGM hub — one row per meeting. A meeting
    without a notice or login link renders an honest dash, never a
    dead link.
--}}
<div class="meeting-table-wrap">
    @php
        $showLoginColumn = $documents->contains(fn ($document) => filled($document->login_process_url));
    @endphp
    <table class="meeting-table">
        <thead>
            <tr>
                <th scope="col">Sl.No.</th>
                <th scope="col">Meeting No.</th>
                <th scope="col">Meeting Date</th>
                <th scope="col">Documents</th>
                <th scope="col">Notice</th>
                @if ($showLoginColumn)
                    <th scope="col">Log In Process</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($documents as $index => $document)
                @php
                    $file = $document->file;
                    $notice = $document->noticeFile;
                @endphp
                <tr>
                    <td class="meeting-table__no">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    <td class="meeting-table__meeting">{{ $document->meetingNoDisplay() }}</td>
                    <td class="meeting-table__date">{{ $document->meetingDateDisplay()?->format('d M Y') ?? '—' }}</td>
                    <td class="meeting-table__file">
                        @if ($file)
                            <a
                                class="meeting-table__link"
                                href="{{ $document->previewUrl() }}"
                                target="_blank"
                                rel="noopener"
                                title="{{ $file->original_name }}"
                            >{{ $file->original_name }}</a>
                        @else
                            <span class="meeting-table__empty">—</span>
                        @endif
                    </td>
                    <td class="meeting-table__file">
                        @if ($notice)
                            <a
                                class="meeting-table__link"
                                href="{{ $document->noticePreviewUrl() }}"
                                target="_blank"
                                rel="noopener"
                                title="{{ $notice->original_name }}"
                            >{{ $notice->original_name }}</a>
                        @else
                            <span class="meeting-table__empty">—</span>
                        @endif
                    </td>
                    @if ($showLoginColumn)
                        <td class="meeting-table__login">
                            @if (filled($document->login_process_url))
                                <a
                                    class="meeting-table__link"
                                    href="{{ $document->login_process_url }}"
                                    target="_blank"
                                    rel="noopener"
                                >Login AGM</a>
                            @else
                                <span class="meeting-table__empty">—</span>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
