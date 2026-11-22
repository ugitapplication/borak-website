/**
 * Canvas — center panel of the Visual Editor.
 *
 * The visual canvas renders the page through the existing authenticated
 * preview endpoint (`?embed=1`). That endpoint uses the same single
 * server-side `BlockRenderer` pipeline as the public website, so the
 * canvas shows the exact actual page design — real typography, backgrounds,
 * images, CTAs, project cards and gallery layouts — instead of generic
 * placeholder cards. There is no second rendering system: the Blade
 * `BlockRenderer` remains the authoritative renderer for both the public
 * site and the editor.
 *
 * Canvas height fix (VE-UI-2): the old layout stacked an
 * `absolute inset-0` wrapper, a `flex items-center justify-center`
 * parent and percentage heights (`h-full`) on the canvas div and the
 * iframe, and shared one ref object between the wrapper and the canvas
 * div while a `useEffect` overwrote the wrapper's `position` inline.
 * That chain collapsed: the canvas div shrank to its content height and
 * the iframe fell back to its ~150px default, so the page showed only
 * its top strip (draft banner + site header) with blank space below —
 * exactly what the screenshot showed. This version uses a plain flex
 * column instead: the stage is `flex-1`, the frame is `flex-1 min-h-0`
 * and the iframe is `flex-1 min-h-0`, so no percentage height ever has
 * to resolve against an auto-height parent.
 *
 * Freshness: the iframe renders the last *saved* page. It is remounted
 * (via `reloadKey`) whenever a save completes, so the canvas follows
 * edits as soon as they are saved; the frame header says so plainly
 * while there are unsaved changes.
 */

import { useEffect, useRef, type CSSProperties } from 'react';
import type { BlockNode, EditorViewport } from '@/types/document';

interface CanvasProps {
  blocks: BlockNode[];
  selectedBlockId: string | null;
  canvasWidth: number;
  isLoading: boolean;
  error: string | null;
  previewEmbedUrl: string;
  /** Incremented by the shell after every successful save. */
  reloadKey: number;
  /** True while the document has changes the canvas does not show yet. */
  dirty: boolean;
  pageSlug: string;
  viewport: EditorViewport;
}

const VIEWPORT_LABELS: Record<EditorViewport['device'], string> = {
  desktop: 'Desktop',
  tablet: 'Tablet',
  mobile: 'Mobile',
};

const DOTTED_BACKDROP: CSSProperties = {
  backgroundImage:
    'radial-gradient(circle, #cbd5e1 1px, transparent 1px)',
  backgroundSize: '20px 20px',
};

export function Canvas({
  blocks,
  selectedBlockId,
  canvasWidth,
  isLoading,
  error,
  previewEmbedUrl,
  reloadKey,
  dirty,
  pageSlug,
  viewport,
}: CanvasProps) {
  const iframeRef = useRef<HTMLIFrameElement>(null);

  // Scroll the selected block into view inside the same-origin preview
  // iframe whenever the selection changes. This is the selection ↔ canvas
  // sync point: selecting a layer brings the matching page section into view.
  useEffect(() => {
    const iframe = iframeRef.current;
    const doc = iframe?.contentDocument;
    if (!selectedBlockId || !doc) return;

    const el = doc.querySelector(
      `[data-block-uuid="${selectedBlockId}"]`
    ) as HTMLElement | null;
    el?.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
  }, [selectedBlockId, reloadKey]);

  const selectedBlockExists = selectedBlockId
    ? blocks.some((b) => b.uuid === selectedBlockId)
    : false;

  if (isLoading) {
    return (
      <div className="flex flex-1 flex-col items-center justify-center text-slate-500">
        Loading document…
      </div>
    );
  }

  if (error) {
    return (
      <div className="flex flex-1 flex-col items-center justify-center p-6 text-center text-red-600">
        <p className="text-sm">{error}</p>
      </div>
    );
  }

  return (
    <div
      className="flex-1 min-w-0 min-h-0 flex flex-col items-center overflow-hidden p-4 sm:p-6 lg:p-8"
      style={DOTTED_BACKDROP}
    >
      {/* Responsive canvas frame — full height, never a strip. */}
      <div
        className="flex-1 min-h-0 w-full flex flex-col rounded-xl border border-slate-200/80 bg-white shadow-[0_12px_40px_-10px_rgba(15,23,42,0.14)] overflow-hidden"
        style={{ maxWidth: canvasWidth }}
      >
        {/* Frame chrome: address + device + freshness note. */}
        <div className="flex shrink-0 items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-3 py-2">
          <span className="flex items-center gap-1.5" aria-hidden="true">
            <span className="w-2.5 h-2.5 rounded-full bg-slate-300" />
            <span className="w-2.5 h-2.5 rounded-full bg-slate-300" />
            <span className="w-2.5 h-2.5 rounded-full bg-slate-300" />
          </span>
          <span className="min-w-0 flex-1 truncate rounded-md bg-white border border-slate-200 px-2.5 py-1 text-center font-mono text-[11px] text-slate-500">
            /{pageSlug}
          </span>
          <span className="hidden sm:inline shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
            {VIEWPORT_LABELS[viewport.device]}
          </span>
          <span
            className={`hidden md:inline shrink-0 text-[11px] ${
              dirty ? 'text-amber-600' : 'text-emerald-600'
            }`}
            title={
              dirty
                ? 'The canvas shows the last saved version. Saving refreshes it.'
                : 'The canvas shows the last saved version.'
            }
          >
            {dirty ? 'Unsaved changes — canvas shows last saved version' : 'Canvas up to date'}
          </span>
        </div>

        <iframe
          key={reloadKey}
          ref={iframeRef}
          src={previewEmbedUrl}
          title="Page preview canvas"
          className="w-full flex-1 min-h-0 block border-0 bg-white"
          aria-label="Live page canvas"
        />
      </div>

      {selectedBlockId && !selectedBlockExists && (
        <p className="mt-3 text-xs text-slate-400">
          The selected block is no longer on the page.
        </p>
      )}
    </div>
  );
}
