/**
 * Top toolbar for the Visual Editor, in the Demo 2 (EstateCraft) style:
 * a slim 56px white bar — back link, Blocks/Layers toggles, undo/redo,
 * page title with status dot, viewport switcher, Preview, save state,
 * Save, workflow actions, Revisions, and the inspector toggle.
 *
 * Every handler and workflow rule is unchanged from the previous toolbar:
 * save/preview/submit/approve/request-changes/publish and the revisions
 * dropdown behave exactly as before; only the layout and styling moved.
 */

import { useState } from 'react';
import type {
  SaveStatus,
  EditorViewport,
  ReviewStatus,
} from '@/types/document';
import { VIEWPORT_SIZES } from '@/types/document';
import {
  fetchRevisions,
  restoreRevision,
  type RevisionListItem,
} from '@/lib/api';
import { Icon } from './BlockIcon';
import type { LeftTab } from './BlockLibrary';

interface ToolbarProps {
  pageTitle: string;
  pageStatus: string;
  saveStatus: SaveStatus;
  dirty: boolean;
  viewport: EditorViewport;
  onViewportChange: (viewport: EditorViewport) => void;
  zoom: number;
  onZoomChange: (zoom: number) => void;
  onPreview: () => void;
  onSave: () => void;
  onSubmit: () => void;
  onPublish: () => void;
  onUndo: () => void;
  onRedo: () => void;
  canUndo: boolean;
  canRedo: boolean;
  onAddBlock: () => void;
  reviewStatus: ReviewStatus | null;
  canPublish: boolean;
  canSubmit: boolean;
  canApprove: boolean;
  canRequestChanges: boolean;
  onApprove?: () => void;
  onRequestChanges?: () => void;
  onClearConflict?: () => void;
  revisionsUrl?: string;
  restoreUrl?: string;
  onReloadDocument?: () => Promise<void>;
  leftTab: LeftTab;
  leftOpen: boolean;
  onToggleLeft: (tab: LeftTab) => void;
  rightOpen: boolean;
  onToggleRight: () => void;
}

const ZOOM_OPTIONS = [50, 75, 100, 125];

const DEVICE_LABELS: Record<EditorViewport['device'], string> = {
  desktop: 'Desktop',
  tablet: 'Tablet (768px)',
  mobile: 'Mobile (390px)',
};

const DEVICE_ICONS: Record<EditorViewport['device'], string> = {
  desktop: 'monitor',
  tablet: 'tablet',
  mobile: 'smartphone',
};

export function Toolbar({
  pageTitle,
  pageStatus,
  saveStatus,
  viewport,
  onViewportChange,
  zoom,
  onZoomChange,
  onPreview,
  onSave,
  onSubmit,
  onPublish,
  onUndo,
  onRedo,
  canUndo,
  canRedo,
  onAddBlock,
  reviewStatus,
  dirty,
  canPublish,
  canSubmit,
  canApprove,
  canRequestChanges,
  onApprove,
  onRequestChanges,
  onClearConflict,
  revisionsUrl,
  restoreUrl,
  onReloadDocument,
  leftTab,
  leftOpen,
  onToggleLeft,
  rightOpen,
  onToggleRight,
}: ToolbarProps) {
  const isDirty = dirty || !saveStatus.saved;
  const hasConflict = saveStatus.conflict;
  const saveDisabled = !isDirty || saveStatus.saving || hasConflict;

  // Revisions dropdown state. The list is fetched lazily when the dropdown
  // is opened; restoring reloads the document via the shell.
  const [revisionsOpen, setRevisionsOpen] = useState(false);
  const [revisions, setRevisions] = useState<RevisionListItem[]>([]);
  const [revisionsLoading, setRevisionsLoading] = useState(false);
  const [revisionsError, setRevisionsError] = useState<string | null>(null);
  const [restoringId, setRestoringId] = useState<number | null>(null);
  const [restoreMessage, setRestoreMessage] = useState<string | null>(null);

  const handleToggleRevisions = async () => {
    if (revisionsOpen) {
      setRevisionsOpen(false);
      return;
    }
    setRevisionsOpen(true);
    setRestoreMessage(null);
    if (!revisionsUrl) {
      return;
    }
    setRevisionsLoading(true);
    setRevisionsError(null);
    try {
      setRevisions(await fetchRevisions(revisionsUrl));
    } catch (err) {
      setRevisionsError(
        err instanceof Error ? err.message : 'Failed to load revisions.'
      );
    } finally {
      setRevisionsLoading(false);
    }
  };

  const handleRestore = async (revision: RevisionListItem) => {
    if (!restoreUrl || !onReloadDocument) {
      return;
    }
    setRestoringId(revision.id);
    setRestoreMessage(null);
    setRevisionsError(null);
    try {
      await restoreRevision(restoreUrl, revision.id);
      await onReloadDocument();
      setRestoreMessage(`Restored revision #${revision.revision_number}.`);
    } catch (err) {
      setRevisionsError(
        err instanceof Error ? err.message : 'Restore failed.'
      );
    } finally {
      setRestoringId(null);
    }
  };

  const statusDot =
    pageStatus === 'published'
      ? 'bg-emerald-500'
      : pageStatus === 'scheduled'
        ? 'bg-sky-500'
        : 'bg-amber-400';

  return (
    <header className="h-14 shrink-0 bg-white border-b border-slate-200/90 px-3 flex items-center justify-between gap-3 z-30">
      {/* Left controls */}
      <div className="flex items-center gap-1.5 min-w-0">
        <a
          href="/admin/pages"
          title="Back to Pages"
          className="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors"
        >
          <span className="w-6 h-6 rounded-md bg-slate-900 text-white flex items-center justify-center">
            <Icon name="arrow-left" className="w-3.5 h-3.5" />
          </span>
          <span className="hidden lg:inline">Pages</span>
        </a>

        <div className="w-px h-5 bg-slate-200 mx-1" />

        <button
          type="button"
          onClick={() => onToggleLeft('blocks')}
          title="Toggle block library"
          className={`inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all ${
            leftOpen && leftTab === 'blocks'
              ? 'bg-blue-600 text-white shadow-xs'
              : 'bg-slate-100 text-slate-800 hover:bg-slate-200'
          }`}
        >
          <Icon name="plus-full" className="w-4 h-4" />
          <span className="hidden sm:inline">Blocks</span>
        </button>

        <button
          type="button"
          onClick={() => onToggleLeft('layers')}
          title="Document outline / Layers"
          className={`p-2 rounded-lg transition-colors ${
            leftOpen && leftTab === 'layers'
              ? 'bg-slate-900 text-white'
              : 'text-slate-600 hover:bg-slate-100'
          }`}
        >
          <Icon name="layers" className="w-4 h-4" />
        </button>

        <div className="w-px h-5 bg-slate-200 mx-0.5" />

        <button
          type="button"
          disabled={!canUndo}
          onClick={onUndo}
          title="Undo (Ctrl/Cmd+Z)"
          className="p-2 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed"
        >
          <Icon name="undo" className="w-4 h-4" />
        </button>
        <button
          type="button"
          disabled={!canRedo}
          onClick={onRedo}
          title="Redo (Ctrl/Cmd+Shift+Z / Ctrl+Y)"
          className="p-2 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed"
        >
          <Icon name="redo" className="w-4 h-4" />
        </button>
      </div>

      {/* Center: page title + viewport switcher */}
      <div className="flex items-center gap-3 min-w-0">
        <div
          className="hidden md:flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-50 border border-slate-200/80 max-w-[260px]"
          title={`${pageTitle} — ${reviewStatus?.label ?? 'Draft'}`}
        >
          <span className="text-xs font-semibold text-slate-900 truncate">
            {pageTitle}
          </span>
          <span
            className={`shrink-0 w-2 h-2 rounded-full ${statusDot}`}
            title={pageStatus}
          />
        </div>

        <div className="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/70">
          {(
            Object.keys(VIEWPORT_SIZES) as Array<EditorViewport['device']>
          ).map((id) => (
            <button
              key={id}
              type="button"
              title={DEVICE_LABELS[id]}
              onClick={() => onViewportChange({ device: id })}
              className={`p-1.5 rounded-md transition-all ${
                viewport.device === id
                  ? 'bg-white text-slate-900 shadow-2xs'
                  : 'text-slate-500 hover:text-slate-800'
              }`}
            >
              <Icon name={DEVICE_ICONS[id]} className="w-3.5 h-3.5" />
            </button>
          ))}
        </div>

        <select
          value={zoom}
          onChange={(e) => onZoomChange(Number(e.target.value))}
          className="hidden sm:block text-xs text-slate-700 bg-slate-100 border border-slate-200/70 rounded-lg px-1.5 py-1.5 outline-none"
          aria-label="Zoom"
          title="Canvas zoom"
        >
          {ZOOM_OPTIONS.map((option) => (
            <option key={option} value={option}>
              {option}%
            </option>
          ))}
        </select>

        <button
          type="button"
          onClick={onPreview}
          disabled={!saveStatus.saved || saveStatus.saving}
          title="Preview (saved draft only)"
          className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium border bg-white text-slate-700 border-slate-200 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
        >
          <Icon name="eye" className="w-3.5 h-3.5" />
          <span className="hidden sm:inline">Preview</span>
        </button>
      </div>

      {/* Right controls */}
      <div className="flex items-center gap-1.5">
        <button
          type="button"
          onClick={onAddBlock}
          title="Add a block"
          className="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-800 hover:bg-slate-200 transition-colors"
        >
          <Icon name="plus-full" className="w-3.5 h-3.5" />
          Add block
        </button>

        {revisionsUrl && restoreUrl && (
          <div className="relative">
            <button
              type="button"
              onClick={handleToggleRevisions}
              aria-expanded={revisionsOpen}
              title="View and restore earlier revisions"
              className="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
            >
              <Icon name="history" className="w-4 h-4" />
            </button>
            {revisionsOpen && (
              <div className="absolute right-0 top-full mt-1 w-80 max-h-96 overflow-y-auto bg-white border border-slate-200 rounded-lg shadow-lg z-30 text-left">
                <div className="px-3 py-2 border-b border-slate-200 flex items-center justify-between">
                  <h2 className="text-xs font-semibold text-slate-700">
                    Revisions
                  </h2>
                  <button
                    type="button"
                    className="text-xs text-slate-400 hover:text-slate-600"
                    onClick={() => setRevisionsOpen(false)}
                    aria-label="Close revisions"
                  >
                    <Icon name="x" className="w-3.5 h-3.5" />
                  </button>
                </div>
                {revisionsLoading && (
                  <p className="px-3 py-2 text-xs text-slate-400">Loading…</p>
                )}
                {revisionsError && (
                  <p className="px-3 py-2 text-xs text-red-600">
                    {revisionsError}
                  </p>
                )}
                {restoreMessage && (
                  <p className="px-3 py-2 text-xs text-green-600">
                    {restoreMessage}
                  </p>
                )}
                {!revisionsLoading &&
                  !revisionsError &&
                  revisions.length === 0 && (
                    <p className="px-3 py-2 text-xs text-slate-400">
                      No revisions yet.
                    </p>
                  )}
                {revisions.map((revision) => (
                  <div
                    key={revision.id}
                    className="px-3 py-2 border-b border-slate-100 last:border-b-0 flex items-start gap-2"
                  >
                    <div className="flex-1 min-w-0">
                      <p className="text-xs font-medium text-slate-900">
                        Revision #{revision.revision_number}
                      </p>
                      <p className="text-[11px] text-slate-500 truncate">
                        {revision.note ?? 'No note'}
                      </p>
                      <p className="text-[11px] text-slate-400">
                        {revision.author_name ?? 'Unknown author'}
                        {revision.created_at
                          ? ` • ${new Date(revision.created_at).toLocaleString()}`
                          : ''}
                      </p>
                    </div>
                    <button
                      type="button"
                      disabled={restoringId !== null}
                      className="px-2 py-1 text-[11px] border border-slate-300 rounded-md text-slate-700 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed"
                      onClick={() => handleRestore(revision)}
                      title={`Restore revision #${revision.revision_number}`}
                    >
                      {restoringId === revision.id ? 'Restoring…' : 'Restore'}
                    </button>
                  </div>
                ))}
              </div>
            )}
          </div>
        )}

        <span className="hidden xl:inline text-[11px] text-slate-400 px-1.5">
          {saveStatus.saving
            ? 'Saving…'
            : saveStatus.conflict
              ? 'Conflict'
              : saveStatus.saved
                ? 'Saved'
                : 'Unsaved changes'}
        </span>

        <button
          type="button"
          disabled={saveDisabled}
          className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors disabled:opacity-50 disabled:cursor-not-allowed ${
            saveStatus.saved
              ? 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
              : 'border-blue-600 bg-blue-600 text-white hover:bg-blue-700'
          }`}
          onClick={onSave}
          title={
            saveStatus.saving
              ? 'Saving…'
              : saveStatus.saved
                ? 'All changes saved'
                : 'Save changes'
          }
        >
          <Icon
            name={saveStatus.saving ? 'history' : 'save'}
            className={`w-3.5 h-3.5 ${saveStatus.saving ? 'animate-spin' : ''}`}
          />
          <span className="hidden sm:inline">
            {saveStatus.saving ? 'Saving…' : 'Save'}
          </span>
        </button>

        {canSubmit && (
          <button
            type="button"
            disabled={saveStatus.saving || !saveStatus.saved || hasConflict}
            className="px-3 py-1.5 text-xs font-medium text-slate-600 hover:text-slate-900 disabled:opacity-50 disabled:cursor-not-allowed"
            onClick={onSubmit}
            title="Submit for review"
          >
            Submit
          </button>
        )}

        {canApprove && (
          <button
            type="button"
            disabled={saveStatus.saving || hasConflict}
            className="px-3 py-1.5 text-xs font-medium text-green-600 hover:text-green-800 disabled:opacity-50 disabled:cursor-not-allowed"
            onClick={onApprove}
            title="Approve submission"
          >
            Approve
          </button>
        )}
        {canRequestChanges && (
          <button
            type="button"
            disabled={saveStatus.saving || hasConflict}
            className="px-3 py-1.5 text-xs font-medium text-orange-600 hover:text-orange-800 disabled:opacity-50 disabled:cursor-not-allowed"
            onClick={onRequestChanges}
            title="Request changes"
          >
            Request changes
          </button>
        )}

        {canPublish && (
          <button
            type="button"
            disabled={
              saveStatus.saving || !saveStatus.saved || hasConflict
            }
            className="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
            onClick={onPublish}
            title="Publish approved revision"
          >
            <Icon name="check" className="w-3.5 h-3.5" />
            Publish
          </button>
        )}

        {hasConflict && (
          <span
            className="text-xs text-red-600 flex items-center gap-1"
            title={saveStatus.conflictMessage ?? ''}
          >
            ⚠ Conflict
            <button
              type="button"
              className="ml-1 text-xs underline"
              onClick={onClearConflict}
              title="Dismiss conflict"
            >
              Dismiss
            </button>
          </span>
        )}
        {saveStatus.error && !hasConflict && (
          <span
            className="text-xs text-red-600"
            title={saveStatus.error ?? ''}
          >
            ⚠ Save failed
          </span>
        )}

        <button
          type="button"
          onClick={onToggleRight}
          title="Toggle inspector"
          className={`p-2 rounded-lg transition-colors ${
            rightOpen
              ? 'bg-slate-100 text-slate-900'
              : 'text-slate-500 hover:bg-slate-100'
          }`}
        >
          <Icon name="panel-right" className="w-4 h-4" />
        </button>
      </div>
    </header>
  );
}
