{{--
    Shared editor styles (Pages + People).

    Rendered at the top of the Pages and People edit/create forms. The
    page-editor rules stay scoped under .borak-page-editor (Pages only);
    the status-card rules (.borak-status-card) and the pill buttons
    (.borak-pill-btn) are shared — both editors show the same one-status
    card and the same pills. The rules restyle Filament components; they
    never change behaviour.
--}}
<style>
/* Editor grid and right rail gaps match the demo spacing. */
.borak-page-editor {
    gap: 14px;
}

.borak-page-editor-rail {
    gap: 14px;
}

/* Top level panels: white, 1px border, 10px radius, demo padding.
   The class sits on the section itself, so no grid wrapper can break
   the selector. */
.borak-panel > .fi-section {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    box-shadow: none;
}

.borak-panel > .fi-section > .fi-section-header {
    padding: 14px 16px 0;
}

.borak-panel > .fi-section .fi-section-header-heading {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: #6b7280;
}

.borak-panel > .fi-section .fi-section-header-description {
    font-size: 12.5px;
    color: #6b7280;
}

.borak-panel > .fi-section > .fi-section-content-ctn {
    border-top: 0;
    background: transparent;
    box-shadow: none;
}

.borak-panel > .fi-section .fi-section-content {
    padding: 12px 16px 16px;
}

/* Status card: one row, green left border, dot, text, one button. */
.borak-status-card > .fi-section {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    padding: 13px 16px;
    border-left: 4px solid #16a34a;
}

.borak-status-card:has(.borak-status--warn) > .fi-section {
    border-left-color: #d97706;
}

.borak-status-card > .fi-section > .fi-section-content-ctn {
    display: contents;
}

.borak-status-card .fi-section-content-ctn > :first-child {
    flex: 1 1 auto;
    min-width: 0;
}

.borak-status-card .fi-section-content {
    padding: 0;
}

.borak-status-card .fi-section-footer {
    border-top: 0;
    padding: 0;
}

.borak-status {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}

.borak-status-dot {
    width: 10px;
    height: 10px;
    flex: 0 0 10px;
    border-radius: 50%;
    background: #16a34a;
}

.borak-status--warn .borak-status-dot {
    background: #d97706;
}

.borak-status-text {
    flex: 1;
    min-width: 0;
}

.borak-status-title {
    margin: 0;
    font-size: 13.5px;
    font-weight: 600;
    color: #111827;
}

.borak-status-sub {
    margin: 2px 0 0;
    font-size: 12.5px;
    color: #6b7280;
}

.borak-status-card .fi-section-footer .fi-btn {
    border-radius: 999px;
}

/* Section cards: compact, 10px radius, demo spacing between cards. */
.borak-page-editor .fi-fo-builder-items {
    gap: 10px;
}

.borak-page-editor .fi-fo-builder-item {
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    box-shadow: none;
}

.borak-page-editor .fi-fo-builder-item-header {
    padding: 12px;
    gap: 12px;
}

.borak-page-editor .fi-fo-builder-item-header-label {
    font-size: 13.5px;
    color: #111827;
}

/* Colour thumbnail: the block icon becomes a colour tile carrying the
   per-category colour set on the item. */
.borak-page-editor .fi-fo-builder-item-header-icon {
    flex: 0 0 84px;
    width: 84px;
    height: 62px;
    padding: 17px 30px;
    border-radius: 8px;
    background: var(--borak-block-color, #0f298f);
    color: #fff;
    box-sizing: border-box;
}

@media (max-width: 640px) {
    .borak-page-editor .fi-fo-builder-item-header-icon {
        flex-basis: 56px;
        width: 56px;
        height: 44px;
        padding: 10px 16px;
    }
}

/* Add a section: dashed, brand blue text, full width. The picker is
   fit-content by default, so it needs a full width too. */
.borak-page-editor .fi-fo-builder > .fi-fo-builder-block-picker {
    display: block;
    width: 100%;
}

.borak-page-editor .fi-fo-builder > .fi-fo-builder-block-picker .fi-dropdown-trigger {
    display: block;
}

.fi-btn.borak-add-section {
    width: 100%;
    justify-content: center;
    padding: 11px;
    border: 1.5px dashed #c3cad6;
    border-width: 1.5px;
    border-radius: 10px;
    background: #fff;
    color: #0f298f;
    font-size: 13px;
    font-weight: 600;
}

.fi-btn.borak-add-section:hover {
    border-color: #0f298f;
    background: #f5f7ff;
}

/* Topbar pills: Preview and Save as 999px pills. */
.fi-btn.borak-pill-btn {
    border-radius: 999px;
    padding-inline: 16px;
}
</style>
