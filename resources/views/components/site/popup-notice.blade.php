{{--
    Popup notice (one at a time, native <dialog>).

    The live notice for this page is resolved by the model: published,
    active, inside its display window, newest first. An admin preview
    (?preview_popup_notice=<id>) renders that notice instead — only for
    a signed-in user who can view it — bypassing the live gates, so a
    draft can be checked before publishing. A guest guessing an id sees
    nothing extra: the check falls through to the live notice, if any.

    Without JavaScript the dialog never opens (app.js calls showModal),
    so a no-JS visitor simply never sees the popup. The dialog is only
    included on public pages, never on draft previews or admin pages.
--}}
@php
    use App\Enums\PopupNoticeContentType;
    use App\Support\Media\MediaUrlResolver;

    $previewId = request()->query('preview_popup_notice');
    $notice = null;
    $isPreview = false;

    if (filled($previewId) && is_numeric($previewId)) {
        $candidate = \App\Models\PopupNotice::query()->find((int) $previewId);

        if ($candidate !== null && auth()->user()?->can('view', $candidate)) {
            $notice = $candidate;
            $isPreview = true;
        }
    }

    if ($notice === null) {
        $notice = \App\Models\PopupNotice::currentForPage(request()->is('/'));
    }

    $isImageNotice = $notice !== null && $notice->content_type === PopupNoticeContentType::Image;
    $isCleanNotice = $isImageNotice && blank($notice->title) && blank($notice->label);
@endphp

@if ($notice !== null)
    <dialog
        class="popup-notice{{ $isImageNotice ? ' popup-notice--wide' : '' }}{{ $isCleanNotice ? ' popup-notice--clean' : '' }}"
        data-popup-notice
        data-popup-notice-id="{{ $notice->getKey() }}"
        @if ($isPreview) data-popup-preview @endif
        data-lenis-prevent
        tabindex="-1"
        @if (filled($notice->title)) aria-labelledby="popup-notice-title" @else aria-label="Popup notice" @endif
    >
        <button type="button" class="popup-notice__close" data-popup-notice-close aria-label="Close notice">
            <span aria-hidden="true">&times;</span>
        </button>

        @if (filled($notice->label))
            <p class="u-eyebrow">{{ $notice->label }}</p>
        @endif

        @if (filled($notice->title))
            <h2 id="popup-notice-title" class="popup-notice__title">{{ $notice->title }}</h2>
        @endif

        @if ($notice->content_type === PopupNoticeContentType::Text)
            <div class="popup-notice__body">{!! $notice->bodyHtml() !!}</div>
        @elseif ($notice->content_type === PopupNoticeContentType::Image && $notice->image !== null)
            <img
                class="popup-notice__image"
                src="{{ app(MediaUrlResolver::class)->absoluteUrl($notice->image) }}"
                alt="{{ filled($notice->title) ? $notice->title : ($notice->image?->title ?? '') }}"
            >
        @elseif ($notice->content_type === PopupNoticeContentType::Pdf && $notice->pdfFile !== null)
            <iframe
                class="popup-notice__pdf"
                src="{{ $isPreview ? $notice->adminPreviewUrl() : $notice->previewUrl() }}"
                title="{{ $notice->title }}"
            ></iframe>
        @endif

        @if (($notice->content_type === PopupNoticeContentType::Pdf && $notice->pdfFile !== null) || (filled($notice->link_label) && filled($notice->link_url)))
            <div class="popup-notice__actions">
                @if ($notice->content_type === PopupNoticeContentType::Pdf && $notice->pdfFile !== null)
                    <a class="contact-era__btn" href="{{ $isPreview ? $notice->adminDownloadUrl() : $notice->downloadUrl() }}">
                        <span class="contact-era__btn-fill" aria-hidden="true"></span>
                        <span class="contact-era__btn-label">
                            <span>Download PDF</span>
                            <span aria-hidden="true">Download PDF</span>
                        </span>
                    </a>
                @endif

                @if (filled($notice->link_label) && filled($notice->link_url))
                    <a class="contact-era__btn" href="{{ $notice->link_url }}" target="_blank" rel="noopener">
                        <span class="contact-era__btn-fill" aria-hidden="true"></span>
                        <span class="contact-era__btn-label">
                            <span>{{ $notice->link_label }}</span>
                            <span aria-hidden="true">{{ $notice->link_label }}</span>
                        </span>
                    </a>
                @endif
            </div>
        @endif
    </dialog>
@endif
