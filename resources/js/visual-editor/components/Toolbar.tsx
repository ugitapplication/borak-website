/**
 * Top toolbar for the Visual Editor.
 *
 * Page name, editor mode, viewport selectors, undo/redo, add block,
 * save status and workflow actions (save, preview, submit for review,
 * publish, review status).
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

interface ToolbarProps {
  pageTitle: string;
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
}

const ZOOM_OPTIONS = [50, 75, 100, 125];

const DEVICE_LABELS: Record<EditorViewport['device'], string> = {
  desktop: 'Desktop',
  tablet: 'Tablet',
  mobile: 'Mobile',
};

const DEVICE_ICONS: Record<EditorViewport['device'], string> = {
  desktop: '↗',
  tablet: '▱',
  mobile: '▭',
};

export function Toolbar({
  pageTitle,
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

  return (
    <header className="sticky top-0 z-20 flex items-center justify-between gap-3 px-4 py-3 bg-gray-50 border-b border-gray-200">
      <div className="flex items-center gap-4">
        <div className="flex-1 min-w-0">
          <h1 className="text-sm font-semibold text-gray-900 truncate">
            {pageTitle}
          </h1>
          <p className="text-xs text-gray-500 truncate">
            Visual Editor • {reviewStatus?.label ?? 'Draft'}
          </p>
        </div>
      </div>

      <div className="flex items-center gap-2">
        <div className="flex items-center gap-1 px-2 py-1.5 bg-white border border-gray-300 rounded-md text-xs">
          <span className="font-medium text-gray-700">Mode:</span>
          <span className="ml-1 text-gray-500">Edit</span>
        </div>

        <div className="flex items-center gap-1 px-2 py-1.5 bg-white border border-gray-300 rounded-md">
          <span className="text-xs font-medium text-gray-700">View:</span>
          <div className="flex -space-x-px ml-1">
            {Object.entries(VIEWPORT_SIZES).map(([device, width]) => {
              const id = device as EditorViewport['device'];
              return (
                <button
                  key={id}
                  type="button"
                  aria-label={DEVICE_LABELS[id]}
                  className={`p-1.5 rounded-md transition-colors ${
                    viewport.device === id
                      ? 'bg-blue-600 text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                  }`}
                  onClick={() => onViewportChange({ device: id })}
                  title={`${DEVICE_LABELS[id]} (${width}px)`}
                >
                  <span className="w-4 h-4">{DEVICE_ICONS[id]}</span>
                </button>
              );
            })}
          </div>
        </div>

        <div className="flex items-center gap-1 px-2 py-1.5 bg-white border border-gray-300 rounded-md">
          <span className="text-xs font-medium text-gray-700">Zoom:</span>
          <select
            value={zoom}
            onChange={(e) => onZoomChange(Number(e.target.value))}
            className="text-xs text-gray-700 bg-white outline-none"
            aria-label="Zoom"
            title="Canvas zoom"
          >
            {ZOOM_OPTIONS.map((option) => (
              <option key={option} value={option}>
                {option}%
              </option>
            ))}
          </select>
        </div>

        <div className="h-4 w-px bg-gray-300 mx-1" />

        <div className="flex items-center gap-2">
          <button
            type="button"
            disabled={!canUndo}
            className={`p-1.5 rounded-md text-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed ${
              canUndo
                ? 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50'
                : 'bg-gray-100 border border-gray-200 text-gray-400'
            }`}
            onClick={onUndo}
            title="Undo (Ctrl+Z / Cmd+Z)"
          >
            <span className="w-4 h-4">↶</span>
          </button>
          <button
            type="button"
            disabled={!canRedo}
            className={`p-1.5 rounded-md text-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed ${
              canRedo
                ? 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50'
                : 'bg-gray-100 border border-gray-200 text-gray-400'
            }`}
            onClick={onRedo}
            title="Redo (Ctrl+Shift+Z / Cmd+Shift+Z / Ctrl+Y)"
          >
            <span className="w-4 h-4">↷</span>
          </button>
        </div>

        <div className="h-4 w-px bg-gray-300 mx-1" />

        <button
          type="button"
          className="px-3 py-1.5 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 flex items-center gap-1.5"
          onClick={onAddBlock}
        >
          <span className="w-4 h-4">+</span>
          <span>Add block</span>
        </button>

        {/* Manual Save */}
        <button
          type="button"
          disabled={saveDisabled}
          className={`px-3 py-1.5 text-sm rounded-md font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed ${
            saveStatus.saving
              ? 'bg-gray-200 text-gray-400'
              : saveStatus.saved
                ? 'bg-green-600 text-white hover:bg-green-700'
                : 'bg-blue-600 text-white hover:bg-blue-700'
          }`}
          onClick={onSave}
          title={saveStatus.saving ? 'Saving…' : saveStatus.saved ? 'All changes saved' : 'Save changes'}
        >
          {saveStatus.saving ? (
            <span className="flex items-center gap-1.5">
              <span className="w-4 h-4 animate-spin">⟳</span>
              <span>Saving…</span>
            </span>
          ) : saveStatus.saved ? (
            <span className="flex items-center gap-1.5">
              <span className="w-4 h-4">✓</span>
              <span>Saved</span>
            </span>
          ) : (
            <span className="flex items-center gap-1.5">
              <span className="w-4 h-4">💾</span>
              <span>Save</span>
            </span>
          )}
        </button>

        {/* Preview — only enabled when saved */}
        <button
          type="button"
          disabled={!saveStatus.saved || saveStatus.saving}
          className="px-3 py-1.5 text-sm text-gray-600 hover:text-gray-900 disabled:opacity-50 disabled:cursor-not-allowed"
          onClick={onPreview}
          title="Preview (saved draft only)"
        >
          Preview
        </button>

        {/* Revisions — hidden until the backend exposes the routes */}
        {revisionsUrl && restoreUrl && (
          <div className="relative">
            <button
              type="button"
              className="px-3 py-1.5 text-sm text-gray-600 hover:text-gray-900"
              onClick={handleToggleRevisions}
              aria-expanded={revisionsOpen}
              title="View and restore earlier revisions"
            >
              Revisions
            </button>
            {revisionsOpen && (
              <div className="absolute right-0 top-full mt-1 w-80 max-h-96 overflow-y-auto bg-white border border-gray-200 rounded-md shadow-lg z-30 text-left">
                <div className="px-3 py-2 border-b border-gray-200 flex items-center justify-between">
                  <h2 className="text-xs font-semibold text-gray-700">
                    Revisions
                  </h2>
                  <button
                    type="button"
                    className="text-xs text-gray-400 hover:text-gray-600"
                    onClick={() => setRevisionsOpen(false)}
                    aria-label="Close revisions"
                  >
                    ×
                  </button>
                </div>
                {revisionsLoading && (
                  <p className="px-3 py-2 text-xs text-gray-400">Loading…</p>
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
                {!revisionsLoading && !revisionsError && revisions.length === 0 && (
                  <p className="px-3 py-2 text-xs text-gray-400">
                    No revisions yet.
                  </p>
                )}
                {revisions.map((revision) => (
                  <div
                    key={revision.id}
                    className="px-3 py-2 border-b border-gray-100 last:border-b-0 flex items-start gap-2"
                  >
                    <div className="flex-1 min-w-0">
                      <p className="text-xs font-medium text-gray-900">
                        Revision #{revision.revision_number}
                      </p>
                      <p className="text-[11px] text-gray-500 truncate">
                        {revision.note ?? 'No note'}
                      </p>
                      <p className="text-[11px] text-gray-400">
                        {revision.author_name ?? 'Unknown author'}
                        {revision.created_at
                          ? ` • ${new Date(revision.created_at).toLocaleString()}`
                          : ''}
                      </p>
                    </div>
                    <button
                      type="button"
                      disabled={restoringId !== null}
                      className="px-2 py-1 text-[11px] border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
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

        {/* Submit for review */}
        {canSubmit && (
          <button
            type="button"
            disabled={saveStatus.saving || !saveStatus.saved || hasConflict}
            className="px-3 py-1.5 text-sm text-gray-600 hover:text-gray-900 disabled:opacity-50 disabled:cursor-not-allowed"
            onClick={onSubmit}
            title="Submit for review"
          >
            Submit
          </button>
        )}

        {/* Approve / Request changes (reviewer actions) */}
        {canApprove && (
          <button
            type="button"
            disabled={saveStatus.saving || hasConflict}
            className="px-3 py-1.5 text-sm text-green-600 hover:text-green-800 disabled:opacity-50 disabled:cursor-not-allowed"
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
            className="px-3 py-1.5 text-sm text-orange-600 hover:text-orange-800 disabled:opacity-50 disabled:cursor-not-allowed"
            onClick={onRequestChanges}
            title="Request changes"
          >
            Request changes
          </button>
        )}

        {/* Publish */}
        {canPublish && (
          <button
            type="button"
            disabled={
              saveStatus.saving ||
              !saveStatus.saved ||
              hasConflict ||
              !canPublish
            }
            className={`px-3 py-1.5 text-sm rounded-md font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed ${
              saveStatus.saving || !saveStatus.saved || hasConflict || !canPublish
                ? 'bg-gray-200 text-gray-400'
                : 'bg-purple-600 text-white hover:bg-purple-700'
            }`}
            onClick={onPublish}
            title="Publish approved revision"
          >
            Publish
          </button>
        )}

        <div className="flex items-center gap-2 px-3 py-1.5">
          <span className={`text-xs font-medium ${
            saveStatus.saving ? 'text-blue-600 animate-pulse' : saveStatus.saved ? 'text-green-600' : 'text-gray-600'
          }`}>
            {saveStatus.saving ? 'Saving…' : saveStatus.saved ? 'Saved' : 'Unsaved'}
          </span>
          {hasConflict && (
            <span className="text-xs text-red-600 flex items-center gap-1" title={saveStatus.conflictMessage ?? ''}>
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
            <span className="text-xs text-red-600" title={saveStatus.error ?? ''}>
              ⚠ Save failed
            </span>
          )}
        </div>
      </div>
    </header>
  );
}
