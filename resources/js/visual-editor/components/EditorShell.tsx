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
  previewEmbedUrl: string;
  reviewStatusUrl: string;
  mediaUrl?: string;
  revisionsUrl?: string;
  restoreUrl?: string;
  entitiesUrl?: string;
}

type LeftTab = 'blocks' | 'patterns' | 'layers';

const LEFT_TABS: Array<{ id: LeftTab; label: string }> = [
  { id: 'blocks', label: 'Blocks' },
  { id: 'patterns', label: 'Patterns' },
  { id: 'layers', label: 'Layers' },
];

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
    scheduleAutosave,
    clearConflict,
  } = useDocument();

  const [viewport, setViewport] = useState<EditorViewport>({
    device: 'desktop',
  });
  const [zoom, setZoom] = useState(100);
  const [leftTab, setLeftTab] = useState<LeftTab>('blocks');
  const [addMenuOpen, setAddMenuOpen] = useState(false);
  const [manifest, setManifest] = useState<BlockManifest | null>(null);
  // VE-5 workflow state
  const [reviewStatus, setReviewStatus] = useState<ReviewStatus | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isApproving, setIsApproving] = useState(false);
  const [isRequestingChanges, setIsRequestingChanges] = useState(false);
  const [isPublishing, setIsPublishing] = useState(false);
  const [publishError, setPublishError] = useState<string | null>(null);
  const selectedBlockRef = useRef<HTMLDivElement>(null);

  const canvasWidth = Math.round((VIEWPORT_SIZES[viewport.device] * zoom) / 100);

  const manifestBlocks: BlockManifestEntry[] = manifest?.blocks ?? [];
  const manifestPatterns: PatternDef[] = manifest?.patterns ?? [];
  const manifestStarters: PatternDef[] = manifest?.starters ?? [];

  // Group manifest blocks by category, preserving manifest order.
  // 'column' is excluded from quick-add: it is only valid inside a Columns
  // block, and this list always inserts at root. It stays available in the
  // Add block modal, where a parent can be chosen.
  const blocksByCategory = useMemo(() => {
    const groups: Array<{ category: string; entries: BlockManifestEntry[] }> = [];
    for (const entry of manifestBlocks) {
      if (entry.type === 'column') {
        continue;
      }
      let group = groups.find((g) => g.category === entry.category);
      if (!group) {
        group = { category: entry.category, entries: [] };
        groups.push(group);
      }
      group.entries.push(entry);
    }
    return groups;
  }, [manifestBlocks]);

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

  // Re-fetch the document from the backend and replace local state (used
  // after a revision restore, which rewrites the draft server-side).
  const handleReloadDocument = useCallback(async () => {
    const docData = await fetchDocument(documentUrl);
    loadDocument(docData);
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

  return (
    <div className="flex flex-col h-screen bg-gray-100">
      <Toolbar
        pageTitle={pageTitle}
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

      <div className="flex-1 flex overflow-hidden">
        <aside className="w-72 border-r border-gray-200 bg-white flex flex-col z-10">
          <div className="flex border-b border-gray-200" role="tablist">
            {LEFT_TABS.map((tab) => (
              <button
                key={tab.id}
                type="button"
                role="tab"
                aria-selected={leftTab === tab.id}
                onClick={() => setLeftTab(tab.id)}
                className={`flex-1 px-2 py-2 text-xs font-medium ${
                  leftTab === tab.id
                    ? 'text-blue-700 border-b-2 border-blue-600'
                    : 'text-gray-500 hover:text-gray-700'
                }`}
              >
                {tab.label}
              </button>
            ))}
          </div>

          <div className="flex-1 overflow-y-auto min-h-0">
            {leftTab === 'layers' && (
              <LayerTree
                blocks={blocks}
                childrenByParent={childrenByParent}
                selectedBlockId={selection.blockId ?? null}
                onSelect={selectBlock}
                onRemove={removeBlock}
                onMove={moveBlock}
              />
            )}

            {leftTab === 'blocks' && (
              <div className="p-2 space-y-4">
                {blocksByCategory.length === 0 && (
                  <p className="p-2 text-sm text-gray-400 text-center">
                    No blocks in the manifest.
                  </p>
                )}
                {blocksByCategory.map((group) => (
                  <div key={group.category}>
                    <p className="px-2 py-1 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                      {group.category}
                    </p>
                    <div className="space-y-1">
                      {group.entries.map((entry) => (
                        <button
                          key={entry.type}
                          type="button"
                          className="w-full flex items-center gap-3 px-3 py-2 text-left rounded-md border border-transparent hover:bg-gray-50 hover:border-gray-200 transition-colors"
                          onClick={() => handleAddBlock(entry.type, null)}
                          title={entry.description}
                        >
                          <div className="flex-1 min-w-0">
                            <span className="text-sm font-medium text-gray-900 truncate block">
                              {entry.label}
                            </span>
                            <p className="text-[10px] text-gray-500 truncate mt-0.5">
                              {entry.description}
                            </p>
                          </div>
                          <span className="text-[10px] text-gray-400 font-mono">
                            {entry.type}
                          </span>
                        </button>
                      ))}
                    </div>
                  </div>
                ))}
                <p className="px-2 text-[10px] text-gray-400">
                  Column blocks live inside a Columns block — use Add block
                  to place one under a Columns parent.
                </p>
              </div>
            )}

            {leftTab === 'patterns' && (
              <div className="p-2 space-y-4">
                {manifestStarters.length > 0 && (
                  <div>
                    <p className="px-2 py-1 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                      Starters
                    </p>
                    <p className="px-2 pb-2 text-[11px] text-gray-500">
                      Starters are designed for an empty page.
                      {blocks.length === 0
                        ? ' This page is empty, so inserting a starter fills it.'
                        : ' This page already has blocks, so a starter is inserted like a normal pattern.'}
                    </p>
                    <div className="space-y-2">
                      {manifestStarters.map((pattern) => (
                        <div
                          key={pattern.key}
                          className="border border-blue-200 bg-blue-50/50 rounded-md p-3"
                        >
                          <p className="text-sm font-medium text-gray-900">
                            {pattern.label}
                            <span className="ml-2 text-[10px] font-semibold uppercase tracking-wide text-blue-700">
                              Starter
                            </span>
                          </p>
                          <p className="text-[11px] text-gray-500 mt-0.5">
                            {pattern.description}
                          </p>
                          <button
                            type="button"
                            className="mt-2 px-2.5 py-1 text-xs bg-blue-600 text-white rounded-md hover:bg-blue-700"
                            onClick={() => handleInsertPattern(pattern)}
                          >
                            Insert
                          </button>
                        </div>
                      ))}
                    </div>
                  </div>
                )}
                {manifestPatterns.length > 0 && (
                  <div>
                    <p className="px-2 py-1 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                      Patterns
                    </p>
                    <div className="space-y-2">
                      {manifestPatterns.map((pattern) => (
                        <div
                          key={pattern.key}
                          className="border border-gray-200 rounded-md p-3"
                        >
                          <p className="text-sm font-medium text-gray-900">
                            {pattern.label}
                          </p>
                          <p className="text-[11px] text-gray-500 mt-0.5">
                            {pattern.description}
                          </p>
                          <button
                            type="button"
                            className="mt-2 px-2.5 py-1 text-xs bg-white border border-gray-300 text-gray-700 rounded-md hover:bg-gray-50"
                            onClick={() => handleInsertPattern(pattern)}
                          >
                            Insert
                          </button>
                        </div>
                      ))}
                    </div>
                  </div>
                )}
                {manifestStarters.length === 0 &&
                  manifestPatterns.length === 0 && (
                    <p className="p-2 text-sm text-gray-400 text-center">
                      No patterns available.
                    </p>
                  )}
              </div>
            )}
          </div>
        </aside>

        <main className="flex-1 relative min-w-0 bg-white">
          <div
            ref={selectedBlockRef}
            className="absolute inset-0 flex items-center justify-center"
          >
            <Canvas
              blocks={blocks}
              selectedBlockId={selection.blockId ?? null}
              canvasWidth={canvasWidth}
              isLoading={isLoading}
              error={error}
              selectedBlockRef={selectedBlockRef}
              previewEmbedUrl={previewEmbedUrl}
            />
          </div>
        </main>

        <aside className="w-80 border-l border-gray-200 bg-white flex flex-col z-10">
          <Inspector
            selectedBlock={selectedBlock ?? null}
            onUpdateConfig={updateBlockConfig}
            onUpdateEnabled={updateBlockEnabled}
            mediaUrl={mediaUrl}
            entitiesUrl={entitiesUrl}
          />
        </aside>
      </div>
    </div>
  );
}
