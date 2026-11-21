/**
 * EditorShell — the Visual Editor workspace layout.
 *
 * Three-panel enterprise editor interface:
 *   - Left: Layer tree
 *   - Center: Canvas with block rendering and selection
 *   - Right: Inspector (working property editor)
 *   - Top: Toolbar with undo/redo, viewport controls, add block,
 *     save/autosave, preview, submit for review, publish, review status
 *
 * VE-5: Connects local editing to the Laravel CMS via authenticated API
 * endpoints. Save, autosave, preview snapshot, review workflow and
 * publication are all real backend actions.
 */

import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import type { BlockNode, EditorViewport, ReviewStatus } from '@/types/document';
import { VIEWPORT_SIZES, BLOCK_DEFAULTS } from '@/types/document';
import { useDocument } from '@/hooks/useDocument';
import {
  fetchDocument,
  fetchManifest,
  createPreviewSnapshot,
  submitForReview,
  approveReview,
  requestChanges as apiRequestChanges,
  publishPage,
  fetchReviewStatus,
} from '@/lib/api';
import { Toolbar } from './Toolbar';
import { LayerTree } from './LayerTree';
import { Canvas } from './Canvas';
import { Inspector } from './inspector/PropertyInspector';
import { AddBlockMenu } from './AddBlockMenu';

interface EditorShellProps {
  documentUrl: string;
  manifestUrl: string;
  pageTitle: string;
  saveUrl: string;
  submitUrl: string;
  approveUrl: string;
  requestChangesUrl: string;
  publishUrl: string;
  previewSnapshotUrl: string;
  reviewStatusUrl: string;
}

export function EditorShell({
  documentUrl,
  manifestUrl,
  pageTitle,
  saveUrl,
  submitUrl,
  approveUrl,
  requestChangesUrl,
  publishUrl,
  previewSnapshotUrl,
  reviewStatusUrl,
}: EditorShellProps) {
  const {
    document: editorDocument,
    blocks,
    selection,
    selectedBlock,
    isLoading,
    error,
    loadDocument,
    setLoading,
    setError,
    selectBlock,
    addBlock,
    removeBlock,
    updateBlockConfig,
    updateBlockDesign,
    updateBlockEnabled,
    reorderBlocks,
    canUndo,
    canRedo,
    undo,
    redo,
    // VE-5 save
    saveStatus,
    dirty,
    save,
    scheduleAutosave,
    clearConflict,
  } = useDocument();

  const [viewport, setViewport] = useState<EditorViewport>({
    device: 'desktop',
  });
  const [addMenuOpen, setAddMenuOpen] = useState(false);
  const [manifest, setManifest] = useState<
    Array<{ type: string; label: string; category: string; description: string }>
  >([]);
  // VE-5 workflow state
  const [reviewStatus, setReviewStatus] = useState<ReviewStatus | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isApproving, setIsApproving] = useState(false);
  const [isRequestingChanges, setIsRequestingChanges] = useState(false);
  const [isPublishing, setIsPublishing] = useState(false);
  const [publishError, setPublishError] = useState<string | null>(null);
  const selectedBlockRef = useRef<HTMLDivElement>(null);

  const canvasWidth = VIEWPORT_SIZES[viewport.device];

  // Load document and manifest on mount.
  useEffect(() => {
    let cancelled = false;

    async function load() {
      setLoading(true);
      try {
        const [documentData, manifestData] = await Promise.all([
          fetchDocument(documentUrl),
          fetchManifest(manifestUrl),
        ]);
        if (!cancelled) {
          loadDocument(documentData);
          setManifest(
            manifestData.blocks.map((b) => ({
              type: b.type,
              label: b.label,
              category: b.category,
              description: b.description,
            }))
          );
          // Fetch review status after document is loaded.
          try {
            const status = await fetchReviewStatus(reviewStatusUrl);
            setReviewStatus(status);
          } catch {
            // Review status is non-fatal; editor continues without it.
          }
        }
      } catch (err) {
        if (!cancelled) {
          setError(
            err instanceof Error ? err.message : 'Failed to load editor data.'
          );
        }
      } finally {
        if (!cancelled) {
          setLoading(false);
        }
      }
    }

    load();

    return () => {
      cancelled = true;
    };
  }, [documentUrl, manifestUrl, loadDocument, setLoading, setError, reviewStatusUrl]);

  // Track whether the document has been loaded (for autosave gating).
  const [documentLoaded, setDocumentLoaded] = useState(false);
  useEffect(() => {
    if (blocks.length > 0) {
      setDocumentLoaded(true);
    }
  }, [blocks]);

  // VE-5: Autosave — debounced save when the document changes.
  // Runs after every render where dirty is true; the debounce in
  // scheduleAutosave coalesces rapid changes. We only trigger the
  // actual save when the timer fires, not on every change.
  useEffect(() => {
    if (!dirty || saveStatus.saving || saveStatus.conflict || !documentLoaded) {
      return;
    }

    scheduleAutosave();
  }, [dirty, saveStatus.saving, saveStatus.conflict, scheduleAutosave, documentLoaded]);

  const handleSave = useCallback(async () => {
    if (saveStatus.saving || saveStatus.conflict) {
      return;
    }
    await save(saveUrl, saveStatus.etag ?? null);
  }, [save, saveUrl, saveStatus.saving, saveStatus.conflict, saveStatus.etag]);

  // VE-5: Handle submit for review.
  const handleSubmit = useCallback(async () => {
    if (isSubmitting) return;
    setIsSubmitting(true);
    try {
      await submitForReview(submitUrl);
      setIsSubmitting(false);
      // Refresh review status after submit.
      try {
        const status = await fetchReviewStatus(reviewStatusUrl);
        setReviewStatus(status);
      } catch {
        // Non-fatal.
      }
    } catch (err: any) {
      setIsSubmitting(false);
      const msg = err?.response?.data?.message || err?.message || 'Submit failed.';
      setPublishError(msg);
    }
  }, [submitUrl, isSubmitting, fetchReviewStatus, reviewStatusUrl]);

  // VE-5: Handle approve.
  const handleApprove = useCallback(async () => {
    if (isApproving) return;
    setIsApproving(true);
    try {
      await approveReview(approveUrl);
      setIsApproving(false);
      try {
        const status = await fetchReviewStatus(reviewStatusUrl);
        setReviewStatus(status);
      } catch {
        // Non-fatal.
      }
    } catch (err: any) {
      setIsApproving(false);
      const msg = err?.response?.data?.message || err?.message || 'Approve failed.';
      setPublishError(msg);
    }
  }, [approveUrl, isApproving, fetchReviewStatus, reviewStatusUrl]);

  // VE-5: Handle request changes.
  const handleRequestChanges = useCallback(async () => {
    if (isRequestingChanges) return;
    setIsRequestingChanges(true);
    try {
      // Prompt for feedback — in a real implementation this would open a
      // dialog. For VE-5 we use a simple prompt.
      const comments = window.prompt('Describe what needs to change:');
      if (!comments) {
        setIsRequestingChanges(false);
        return;
      }
      await apiRequestChanges(requestChangesUrl, { comments });
      setIsRequestingChanges(false);
      try {
        const status = await fetchReviewStatus(reviewStatusUrl);
        setReviewStatus(status);
      } catch {
        // Non-fatal.
      }
    } catch (err: any) {
      setIsRequestingChanges(false);
      const msg = err?.response?.data?.message || err?.message || 'Request changes failed.';
      setPublishError(msg);
    }
  }, [requestChangesUrl, isRequestingChanges, apiRequestChanges, fetchReviewStatus, reviewStatusUrl]);

  // VE-5: Handle publish.
  const handlePublish = useCallback(async () => {
    if (isPublishing) return;
    setIsPublishing(true);
    setPublishError(null);
    try {
      await publishPage(publishUrl);
      setIsPublishing(false);
      // Refresh the document and review status after successful publish.
      try {
        const [docData, status] = await Promise.all([
          fetchDocument(documentUrl),
          fetchReviewStatus(reviewStatusUrl),
        ]);
        loadDocument(docData);
        setReviewStatus(status);
      } catch {
        // Non-fatal.
      }
    } catch (err: any) {
      setIsPublishing(false);
      const msg = err?.response?.data?.message || err?.message || 'Publish failed.';
      setPublishError(msg);
    }
  }, [publishUrl, isPublishing, documentUrl, loadDocument, fetchReviewStatus, reviewStatusUrl]);

  // VE-5: Handle preview — create a snapshot, then open the preview URL.
  const handlePreview = useCallback(async () => {
    if (!editorDocument) return;
    try {
      const { preview_url } = await createPreviewSnapshot(previewSnapshotUrl, {
        page: {
          id: editorDocument.page.id,
          title: editorDocument.page.title,
          slug: editorDocument.page.slug,
          content_type: editorDocument.page.content_type,
          content_version: editorDocument.page.content_version,
          template: editorDocument.page.template,
        },
        blocks: editorDocument.blocks,
      });
      // Open preview in a new tab or modal. Here we open in a new tab.
      window.open(preview_url, '_blank');
    } catch (err: any) {
      setPublishError(
        err?.response?.data?.message || err?.message || 'Preview failed.'
      );
    }
  }, [previewSnapshotUrl, editorDocument]);

  // Listen for global undo/redo keyboard shortcuts dispatched by App.
  useEffect(() => {
    const handleUndo = () => undo();
    const handleRedo = () => redo();

    window.addEventListener('ve:undo', handleUndo);
    window.addEventListener('ve:redo', handleRedo);

    return () => {
      window.removeEventListener('ve:undo', handleUndo);
      window.removeEventListener('ve:redo', handleRedo);
    };
  }, [undo, redo]);

  const availableParents = useMemo(() => {
    return blocks
      .filter((b) => !b.parent_uuid)
      .map((b) => ({
        uuid: b.uuid,
        label: b.label ?? b.block_type,
        blockType: b.block_type,
      }));
  }, [blocks]);

  const canPublish = reviewStatus?.status === 'approved' && reviewStatus?.current;
  const canSubmit = reviewStatus?.status === 'draft' || reviewStatus?.status === 'changes_requested';
  const canApprove = reviewStatus?.status === 'in_review';
  const canRequestChanges = reviewStatus?.status === 'in_review';

  function handleAddBlock(blockType: string, parentUuid: string | null) {
    const defaults =
      (BLOCK_DEFAULTS as Record<string, BlockNode['config']>)[blockType] ?? {};
    const block: BlockNode = {
      uuid: crypto.randomUUID(),
      parent_uuid: parentUuid,
      block_type: blockType,
      sort_order: blocks.length,
      schema_version: 1,
      config: defaults,
      design: null,
      label: null,
      is_enabled: true,
    };
    addBlock(block, parentUuid);
    setAddMenuOpen(false);
  }

  return (
    <div className="flex flex-col h-screen bg-gray-100">
      <Toolbar
        pageTitle={pageTitle}
        saveStatus={saveStatus}
        dirty={dirty}
        viewport={viewport}
        onViewportChange={(v) => setViewport(v)}
        onPreview={handlePreview}
        onSave={handleSave}
        onSubmit={handleSubmit}
        onPublish={handlePublish}
        onUndo={undo}
        onRedo={redo}
        canUndo={canUndo}
        canRedo={canRedo}
        onAddBlock={() => setAddMenuOpen(true)}
        reviewStatus={reviewStatus}
        canPublish={canPublish}
        canSubmit={canSubmit}
        canApprove={canApprove}
        canRequestChanges={canRequestChanges}
        onApprove={handleApprove}
        onRequestChanges={handleRequestChanges}
        onClearConflict={clearConflict}
      />

      {publishError && (
        <div className="px-4 py-2 bg-red-50 border border-red-200 text-red-800 text-sm">
          {publishError}
        </div>
      )}

      <AddBlockMenu
        isOpen={addMenuOpen}
        onClose={() => setAddMenuOpen(false)}
        onAdd={handleAddBlock}
        manifest={manifest as unknown as Array<{ type: string; label: string; category: string; description: string; schema_version: number; is_container: boolean; allowed_child_types: string[]; max_child_count: number; child_wrapper_view: string | null; view: string }>}
        availableParents={availableParents}
      />

      <div className="flex-1 flex overflow-hidden">
        <aside className="w-72 border-r border-gray-200 bg-white flex flex-col z-10">
          <LayerTree
            selectedBlockId={selection.blockId ?? null}
            onSelect={selectBlock}
            onRemove={removeBlock}
          />
        </aside>

        <main className="flex-1 relative min-w-0 bg-white">
          <div
            ref={selectedBlockRef}
            className="absolute inset-0 flex items-center justify-center"
          >
            <Canvas
              blocks={blocks}
              selectedBlockId={selection.blockId ?? null}
              onSelect={selectBlock}
              onRemoveBlock={removeBlock}
              onUpdateConfig={updateBlockConfig}
              onUpdateDesign={updateBlockDesign}
              onReorder={reorderBlocks}
              canvasWidth={canvasWidth}
              isLoading={isLoading}
              error={error}
              selectedBlockRef={selectedBlockRef}
            />
          </div>
        </main>

        <aside className="w-80 border-l border-gray-200 bg-white flex flex-col z-10">
          <Inspector
            selectedBlock={selectedBlock ?? null}
            onUpdateConfig={updateBlockConfig}
            onUpdateEnabled={updateBlockEnabled}
          />
        </aside>
      </div>
    </div>
  );
}
