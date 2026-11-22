/**
 * EditorShell — the Visual Editor workspace layout, in the Demo 2
 * (EstateCraft) style: a slim top bar, a card-based block library on the
 * left, a full-height canvas in the center, and a Block / Page & SEO
 * inspector on the right.
 *
 * Wiring is unchanged from the previous shell: document/manifest loading,
 * save, autosave, preview snapshot, review workflow, revisions and
 * restore all call the same endpoints with the same payloads.
 *
 * Two behaviour fixes ride along with the redesign:
 *  - Autosave actually saves now. The old `scheduleAutosave` only armed
 *    a timer that cleared itself, so edits silently never autosaved and
 *    the canvas (which renders the saved page) never showed them.
 *  - The canvas remounts after every successful save, so it shows the
 *    page as saved instead of staying frozen on its first load.
 */

import { useCallback, useEffect, useMemo, useState } from 'react';
import type {
  BlockManifest,
  BlockManifestEntry,
  BlockNode,
  EditorViewport,
  PatternBlock,
  PatternDef,
  ReviewStatus,
} from '@/types/document';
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
import { Canvas } from './Canvas';
import { Inspector } from './inspector/PropertyInspector';
import { AddBlockMenu } from './AddBlockMenu';
import { BlockLibrary, type LeftTab } from './BlockLibrary';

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
  previewEmbedUrl: string;
  reviewStatusUrl: string;
  mediaUrl?: string;
  revisionsUrl?: string;
  restoreUrl?: string;
  entitiesUrl?: string;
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
  previewEmbedUrl,
  reviewStatusUrl,
  mediaUrl,
  revisionsUrl,
  restoreUrl,
  entitiesUrl,
}: EditorShellProps) {
  const {
    document: editorDocument,
    blocks,
    childrenByParent,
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
    moveBlock,
    updateBlockConfig,
    updateBlockEnabled,
    canUndo,
    canRedo,
    undo,
    redo,
    // VE-5 save
    saveStatus,
    dirty,
    save,
    autosave,
    scheduleAutosave,
    clearConflict,
  } = useDocument();

  const [viewport, setViewport] = useState<EditorViewport>({
    device: 'desktop',
  });
  const [zoom, setZoom] = useState(100);
  const [leftTab, setLeftTab] = useState<LeftTab>('blocks');
  const [leftOpen, setLeftOpen] = useState(true);
  const [rightOpen, setRightOpen] = useState(true);
  const [addMenuOpen, setAddMenuOpen] = useState(false);
  const [manifest, setManifest] = useState<BlockManifest | null>(null);
  // VE-5 workflow state
  const [reviewStatus, setReviewStatus] = useState<ReviewStatus | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isApproving, setIsApproving] = useState(false);
  const [isRequestingChanges, setIsRequestingChanges] = useState(false);
  const [isPublishing, setIsPublishing] = useState(false);
  const [publishError, setPublishError] = useState<string | null>(null);
  // Incremented after every successful save so the canvas iframe remounts
  // and renders the page as saved.
  const [canvasReloadKey, setCanvasReloadKey] = useState(0);

  const canvasWidth = Math.round((VIEWPORT_SIZES[viewport.device] * zoom) / 100);

  const manifestBlocks: BlockManifestEntry[] = manifest?.blocks ?? [];
  const manifestPatterns: PatternDef[] = manifest?.patterns ?? [];
  const manifestStarters: PatternDef[] = manifest?.starters ?? [];

  // Warn before leaving with unsaved changes. The listener is only
  // attached while the document is dirty and removed on unmount.
  useEffect(() => {
    if (!dirty) {
      return;
    }
    const handleBeforeUnload = (event: BeforeUnloadEvent) => {
      event.preventDefault();
      event.returnValue = '';
    };
    window.addEventListener('beforeunload', handleBeforeUnload);
    return () => {
      window.removeEventListener('beforeunload', handleBeforeUnload);
    };
  }, [dirty]);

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
          setManifest(manifestData);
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

  // VE-5: Autosave — debounced save when the document changes. The
  // callback runs the actual save when the timer fires, then refreshes
  // the canvas so it shows the page as saved.
  useEffect(() => {
    if (!dirty || saveStatus.saving || saveStatus.conflict || !documentLoaded) {
      return;
    }

    scheduleAutosave(() => {
      void autosave(saveUrl, saveStatus.etag ?? null).then((ok) => {
        if (ok) {
          setCanvasReloadKey((k) => k + 1);
        }
      });
    });
  }, [
    dirty,
    saveStatus.saving,
    saveStatus.conflict,
    saveStatus.etag,
    scheduleAutosave,
    documentLoaded,
    autosave,
    saveUrl,
  ]);

  const handleSave = useCallback(async () => {
    if (saveStatus.saving || saveStatus.conflict) {
      return;
    }
    const ok = await save(saveUrl, saveStatus.etag ?? null);
    if (ok) {
      setCanvasReloadKey((k) => k + 1);
    }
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
          // Sent for completeness; the snapshot endpoint validates only
          // its known page keys and ignores the status.
          status: editorDocument.page.status,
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

  // Re-fetch the document from the backend and replace local state (used
  // after a revision restore, which rewrites the draft server-side).
  const handleReloadDocument = useCallback(async () => {
    const docData = await fetchDocument(documentUrl);
    loadDocument(docData);
    setCanvasReloadKey((k) => k + 1);
  }, [documentUrl, loadDocument]);

  // Insert one pattern block (and its children, recursively) using the
  // normal addBlock flow, then apply the pattern's config over the block
  // defaults. Returns the new block's uuid.
  function insertPatternBlock(
    patternBlock: PatternBlock,
    parentUuid: string | null
  ): string {
    const defaults =
      (BLOCK_DEFAULTS as Record<string, BlockNode['config']>)[
        patternBlock.type
      ] ?? {};
    const uuid = crypto.randomUUID();
    const block: BlockNode = {
      uuid,
      parent_uuid: parentUuid,
      block_type: patternBlock.type,
      sort_order: blocks.length,
      schema_version: 1,
      config: defaults,
      design: null,
      label: null,
      is_enabled: true,
    };
    addBlock(block, parentUuid);
    updateBlockConfig(uuid, { ...defaults, ...patternBlock.config });
    for (const child of patternBlock.children ?? []) {
      insertPatternBlock(child, uuid);
    }
    return uuid;
  }

  function handleInsertPattern(pattern: PatternDef) {
    let firstUuid: string | null = null;
    for (const patternBlock of pattern.blocks) {
      const uuid = insertPatternBlock(patternBlock, null);
      if (!firstUuid) {
        firstUuid = uuid;
      }
    }
    if (firstUuid) {
      selectBlock(firstUuid);
    }
  }

  const handleToggleLeft = useCallback(
    (tab: LeftTab) => {
      if (leftOpen && leftTab === tab) {
        setLeftOpen(false);
      } else {
        setLeftTab(tab);
        setLeftOpen(true);
      }
    },
    [leftOpen, leftTab]
  );

  const pageStatus = editorDocument?.page.status ?? 'draft';
  const pageSlug = editorDocument?.page.slug ?? '';

  return (
    <div className="flex flex-col h-screen w-screen overflow-hidden bg-[#F4F4F2]">
      <Toolbar
        pageTitle={pageTitle}
        pageStatus={pageStatus}
        saveStatus={saveStatus}
        dirty={dirty}
        viewport={viewport}
        onViewportChange={(v) => setViewport(v)}
        zoom={zoom}
        onZoomChange={setZoom}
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
        revisionsUrl={revisionsUrl}
        restoreUrl={restoreUrl}
        onReloadDocument={handleReloadDocument}
        leftTab={leftTab}
        leftOpen={leftOpen}
        onToggleLeft={handleToggleLeft}
        rightOpen={rightOpen}
        onToggleRight={() => setRightOpen((v) => !v)}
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
        manifest={manifestBlocks}
        availableParents={availableParents}
      />

      <div className="flex-1 flex overflow-hidden relative">
        {leftOpen && (
          <BlockLibrary
            leftTab={leftTab}
            onLeftTabChange={setLeftTab}
            manifestBlocks={manifestBlocks}
            manifestPatterns={manifestPatterns}
            manifestStarters={manifestStarters}
            blocks={blocks}
            childrenByParent={childrenByParent}
            selectedBlockId={selection.blockId ?? null}
            onSelectBlock={selectBlock}
            onRemoveBlock={removeBlock}
            onMoveBlock={moveBlock}
            onAddBlock={(type) => handleAddBlock(type, null)}
            onInsertPattern={handleInsertPattern}
          />
        )}

        <main
          className="flex-1 min-w-0 flex flex-col"
          onClick={() => selectBlock(null)}
        >
          <Canvas
            blocks={blocks}
            selectedBlockId={selection.blockId ?? null}
            canvasWidth={canvasWidth}
            isLoading={isLoading}
            error={error}
            previewEmbedUrl={previewEmbedUrl}
            reloadKey={canvasReloadKey}
            dirty={dirty}
            pageSlug={pageSlug}
            viewport={viewport}
          />
        </main>

        {rightOpen && (
          <aside className="w-[316px] shrink-0 flex flex-col z-10">
            <Inspector
              selectedBlock={selectedBlock ?? null}
              onUpdateConfig={updateBlockConfig}
              onUpdateEnabled={updateBlockEnabled}
              mediaUrl={mediaUrl}
              entitiesUrl={entitiesUrl}
              manifest={manifestBlocks}
              page={editorDocument?.page ?? null}
            />
          </aside>
        )}
      </div>
    </div>
  );
}
