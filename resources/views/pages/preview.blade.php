<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Preview — {{ $page->title }}</title>
    <style>
        :root {
            --ink: #141414;
            --line: #e3e1dc;
            --surface: #faf9f7;
            --surface-subtle: #f1efec;
            --accent: #8a6d3b;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: var(--surface-subtle);
            color: var(--ink);
        }

        .preview-toolbar {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.6rem 1rem;
            background: var(--ink);
            color: var(--surface);
            flex-wrap: wrap;
        }

        .preview-toolbar .page-title {
            font-size: 0.875rem;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 32ch;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.2rem 0.6rem;
            border: 1px solid var(--accent);
            border-radius: 9999px;
            color: #e8d9b5;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .state-note {
            font-size: 0.75rem;
            color: #c8c5bd;
            white-space: nowrap;
        }

        .spacer { flex: 1; }

        .devices {
            display: inline-flex;
            gap: 0.35rem;
        }

        .devices button,
        .back-link {
            font: inherit;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.4rem 0.9rem;
            border-radius: 6px;
            border: 1px solid transparent;
            color: var(--surface);
            background: transparent;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s ease;
        }

        .devices button:hover,
        .back-link:hover { background: rgba(255, 255, 255, 0.12); }

        .devices button[aria-pressed="true"] {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }

        .preview-stage {
            flex: 1;
            display: flex;
            justify-content: center;
            padding: 1rem;
            overflow: auto;
        }

        .preview-frame {
            width: 100%;
            max-width: 100%;
            height: calc(100vh - 4.5rem);
            min-height: 480px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 4px;
            transition: width 0.2s ease;
        }
    </style>
</head>
<body>
    @php
        $embedUrl = route('admin.pages.preview', array_filter([
            'page' => $pageId,
            'embed' => 1,
            'state' => $state,
        ]));
    @endphp

    <header class="preview-toolbar">
        <span class="badge">Draft preview</span>
        <span class="page-title" title="{{ $page->title }}">{{ $page->title }}</span>

        @if ($usingSnapshot)
            <span class="state-note">Unsaved changes</span>
        @elseif ($requestedSnapshot)
            <span class="state-note">Preview link expired — showing the last saved version</span>
        @else
            <span class="state-note">Last saved version</span>
        @endif

        <span class="spacer"></span>

        <div class="devices" role="group" aria-label="Preview width">
            <button type="button" data-width="100%" aria-pressed="true">Desktop</button>
            <button type="button" data-width="768px" aria-pressed="false">Tablet</button>
            <button type="button" data-width="390px" aria-pressed="false">Mobile</button>
        </div>

        <a class="back-link" href="{{ $editUrl }}">Back to editor</a>
    </header>

    <main class="preview-stage">
        {{-- The iframe loads the real public template, so authentic public
             media queries apply at the chosen width. Drafts resolve here only
             behind the same authentication and policy as this shell. --}}
        <iframe
            id="preview-frame"
            class="preview-frame"
            src="{{ $embedUrl }}"
            title="Page preview — {{ $page->title }}"
        ></iframe>
    </main>

    <script>
        (function () {
            var frame = document.getElementById('preview-frame');
            var buttons = Array.prototype.slice.call(document.querySelectorAll('.devices button'));

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    frame.style.width = button.dataset.width;
                    frame.style.maxWidth = button.dataset.width;

                    buttons.forEach(function (other) {
                        other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
                    });
                });
            });
        })();
    </script>
</body>
</html>
