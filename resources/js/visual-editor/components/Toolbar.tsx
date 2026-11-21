/**
 * Top toolbar for the Visual Editor.
 *
 * Page name, editor mode, viewport selectors, undo/redo, add block,
 * save status and workflow actions (save, preview, submit for review,
 * publish, review status).
 */

import type {
  SaveStatus,
  EditorViewport,
  ReviewStatus,
} from '@/types/document';
import { VIEWPORT_SIZES } from '@/types/document';

interface ToolbarProps {
  pageTitle: string;
  saveStatus: SaveStatus;
  dirty: boolean;
  viewport: EditorViewport;
  onViewportChange: (viewport: EditorViewport) => void;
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
}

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
}: ToolbarProps) {
  const isDirty = dirty || !saveStatus.saved;
  const hasConflict = saveStatus.conflict;
  const saveDisabled = !isDirty || saveStatus.saving || hasConflict;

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
