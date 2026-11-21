/**
 * Canvas — center panel of the Visual Editor.
 *
 * The visual canvas now renders the page through the existing authenticated
 * preview endpoint (`?embed=1`). That endpoint uses the same single
 * server-side `BlockRenderer` pipeline as the public website, so the canvas
 * shows the exact actual page design — real typography, backgrounds, images,
 * CTAs, project cards and gallery layouts — instead of generic placeholder
 * cards. There is no second rendering system: the Blade `BlockRenderer`
 * remains the authoritative renderer for both the public site and the editor.
 *
 * The iframe is same-origin, so the editor can reach into
 * `iframe.contentDocument` to locate each block via its `data-block-uuid`
 * attribute (emitted by every public block view) and sync selection / scroll
 * the selected block into view. Block-level editing still mutates the shared
 * document state and persists through the existing save / autosave / ETag
 * flow; the iframe reflects saved changes on reload.
 */

import { useCallback, useEffect, useRef } from 'react';
import type { BlockNode } from '@/types/document';

interface CanvasProps {
  blocks: BlockNode[];
  selectedBlockId: string | null;
  canvasWidth: number;
  isLoading: boolean;
  error: string | null;
  selectedBlockRef: React.RefObject<HTMLDivElement | null>;
  previewEmbedUrl: string;
}

export function Canvas({
  blocks,
  selectedBlockId,
  canvasWidth,
  isLoading,
  error,
  selectedBlockRef,
  previewEmbedUrl,
}: CanvasProps) {
  const iframeRef = useRef<HTMLIFrameElement>(null);

  // Keep the canvas wrapper a stable positioning context so an outer
  // selection overlay (rendered by the workspace shell) can measure against
  // it and overlaid highlights can be positioned relative to the canvas.
  useEffect(() => {
    if (selectedBlockRef.current) {
      selectedBlockRef.current.style.position = 'relative';
    }
  }, [selectedBlockRef]);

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
  }, [selectedBlockId]);

  const blockByUuid = useCallback(
    (uuid: string) => blocks.find((b) => b.uuid === uuid),
    [blocks]
  );

  if (isLoading) {
    return (
      <div className="flex h-full flex-col items-center justify-center text-gray-500">
        Loading document…
      </div>
    );
  }

  if (error) {
    return (
      <div className="flex h-full flex-col items-center justify-center p-6 text-center text-red-600">
        <p className="text-sm">{error}</p>
      </div>
    );
  }

  return (
    <div
      ref={selectedBlockRef}
      className="h-full w-full overflow-hidden bg-white"
      style={{ maxWidth: canvasWidth }}
    >
      <iframe
        ref={iframeRef}
        src={previewEmbedUrl}
        title="Page preview canvas"
        className="w-full h-full block border-0"
        aria-label="Live page canvas"
      />
      {/* Selection outline rendered over the iframe canvas. Best-effort ring
          indicating which block is currently selected. Precise per-block
          overlay positioning and click-to-select inside the preview require
          browser verification and are noted in the VE-UI-2 report. */}
      {selectedBlockId && blockByUuid(selectedBlockId) && (
        <div
          className="absolute inset-0 pointer-events-none ring-2 ring-blue-500 ring-opacity-60 z-20"
          aria-label="Selected block"
        />
      )}
    </div>
  );
}