/**
 * Document state management for the Visual Editor.
 *
 * VE-5 adds authenticated persistence: save, autosave, conflict handling,
 * and save status. All mutations remain local until saved to the backend.
 *
 * Undo/redo history is maintained locally. Document-changing operations
 * (property changes, block add/remove, reorder) push the prior state onto
 * a history stack. Selection and viewport changes do not create history
 * entries and do not trigger autosave.
 */

import {
  useCallback,
  useMemo,
  useReducer,
  useRef,
} from 'react';
import type {
  BlockNode,
  PageDocument,
  EditorSelection,
  EditorHistory,
  SaveStatus,
} from '@/types/document';
import { HISTORY_LIMIT, TEXT_EDIT_DEBOUNCE_MS } from '@/types/document';
import {
  saveDraft as apiSaveDraft,
  type SaveDraftRequest,
} from '@/lib/api';

interface DocumentState {
  document: PageDocument | null;
  selection: EditorSelection;
  isLoading: boolean;
  error: string | null;
  history: EditorHistory;
  // Save state (VE-5)
  saveStatus: SaveStatus;
  dirty: boolean;
  lastSavedDocument: PageDocument | null;
  autosaveTimer: ReturnType<typeof setTimeout> | null;
}

type DocumentAction =
  | { type: 'DOCUMENT_LOADED'; payload: PageDocument }
  | { type: 'DOCUMENT_LOAD_ERROR'; payload: string }
  | { type: 'SET_LOADING'; payload: boolean }
  | { type: 'SELECT_BLOCK'; payload: string | null }
  | { type: 'ADD_BLOCK'; payload: { block: BlockNode; parentUuid: string | null } }
  | { type: 'REMOVE_BLOCK'; payload: string }
  | { type: 'UPDATE_BLOCK_CONFIG'; payload: { uuid: string; config: BlockNode['config'] } }
  | { type: 'UPDATE_BLOCK_DESIGN'; payload: { uuid: string; design: BlockNode['design'] } }
  | { type: 'UPDATE_BLOCK_ENABLED'; payload: { uuid: string; is_enabled: boolean } }
  | { type: 'REORDER_BLOCKS'; payload: BlockNode[] }
  | { type: 'HISTORY_PUSH' }
  | { type: 'UNDO' }
  | { type: 'REDO' }
  // VE-5 save actions
  | { type: 'SAVE_START' }
  | { type: 'SAVE_SUCCESS'; payload: { revision_id: number; branch_id: string | null; content_version: number; etag: string } }
  | { type: 'SAVE_FAILURE'; payload: string }
  | { type: 'SAVE_CONFLICT'; payload: { message: string } }
  | { type: 'CLEAR_CONFLICT' }
  | { type: 'CLEAR_ERROR' }
  | { type: 'SET_AUTOSAVE_TIMER'; payload: ReturnType<typeof setTimeout> | null }
  | { type: 'RESET_DIRTY' };

const initialSaveStatus: SaveStatus = {
  saved: false,
  saving: false,
  error: null,
  conflict: false,
  conflictMessage: null,
  lastSavedAt: null,
  etag: null,
  branchId: null,
  revisionId: null,
};

function snapshot(state: DocumentState): PageDocument | null {
  return state.document;
}

function initialState(): DocumentState {
  return {
    document: null,
    selection: { blockId: null },
    isLoading: true,
    error: null,
    history: { past: [], future: [] },
    saveStatus: { ...initialSaveStatus },
    dirty: false,
    lastSavedDocument: null,
    autosaveTimer: null,
  };
}

function documentReducer(state: DocumentState, action: DocumentAction): DocumentState {
  switch (action.type) {
    case 'DOCUMENT_LOADED':
      return {
        ...state,
        document: action.payload,
        isLoading: false,
        error: null,
        history: { past: [], future: [] },
        saveStatus: {
          ...state.saveStatus,
          saved: true,
          error: null,
          conflict: false,
          conflictMessage: null,
          lastSavedAt: new Date().toISOString(),
          etag: null, // populated after first save
        },
        dirty: false,
        lastSavedDocument: action.payload,
      };
    case 'DOCUMENT_LOAD_ERROR':
      return { ...state, isLoading: false, error: action.payload };
    case 'SET_LOADING':
      return { ...state, isLoading: action.payload };
    case 'SELECT_BLOCK':
      return { ...state, selection: { blockId: action.payload } };
    case 'ADD_BLOCK': {
      if (!state.document) return state;
      const { block, parentUuid } = action.payload;
      const sortOrder = state.document.blocks.length;
      return {
        ...state,
        document: {
          ...state.document,
          blocks: [...state.document.blocks, { ...block, parent_uuid: parentUuid, sort_order: sortOrder }],
        },
      };
    }
    case 'REMOVE_BLOCK': {
      if (!state.document) return state;
      const uuid = action.payload;

      // Find descendants to remove (cascading delete).
      const removeUuids = new Set<string>([uuid]);
      let changed = true;
      while (changed) {
        changed = false;
        for (const block of state.document.blocks) {
          if (block.parent_uuid && removeUuids.has(block.parent_uuid) && !removeUuids.has(block.uuid)) {
            removeUuids.add(block.uuid);
            changed = true;
          }
        }
      }

      const newBlocks = state.document.blocks.filter((b) => !removeUuids.has(b.uuid));

      // Re-sort remaining blocks.
      newBlocks.sort((a, b) => a.sort_order - b.sort_order);

      return {
        ...state,
        document: {
          ...state.document,
          blocks: newBlocks.map((b, i) => ({ ...b, sort_order: i })),
        },
        selection: state.selection.blockId === uuid ? { blockId: null } : state.selection,
      };
    }
    case 'UPDATE_BLOCK_CONFIG': {
      if (!state.document) return state;
      return {
        ...state,
        document: {
          ...state.document,
          blocks: state.document.blocks.map((b) =>
            b.uuid === action.payload.uuid ? { ...b, config: action.payload.config } : b
          ),
        },
      };
    }
    case 'UPDATE_BLOCK_ENABLED': {
      if (!state.document) return state;
      return {
        ...state,
        document: {
          ...state.document,
          blocks: state.document.blocks.map((b) =>
            b.uuid === action.payload.uuid
              ? { ...b, is_enabled: action.payload.is_enabled }
              : b
          ),
        },
      };
    }
    case 'UPDATE_BLOCK_DESIGN': {
      if (!state.document) return state;
      return {
        ...state,
        document: {
          ...state.document,
          blocks: state.document.blocks.map((b) =>
            b.uuid === action.payload.uuid ? { ...b, design: action.payload.design } : b
          ),
        },
      };
    }
    case 'REORDER_BLOCKS': {
      if (!state.document) return state;
      const sorted = [...action.payload].sort((a, b) => a.sort_order - b.sort_order);
      return {
        ...state,
        document: {
          ...state.document,
          blocks: sorted.map((b, i) => ({ ...b, sort_order: i })),
        },
      };
    }
    case 'HISTORY_PUSH': {
      const current = snapshot(state);
      if (!current) return state;

      // Don't push if the latest past entry is identical to the current state.
      const latestPast = state.history.past[state.history.past.length - 1];
      if (latestPast && JSON.stringify(latestPast.blocks) === JSON.stringify(current.blocks)) {
        return state;
      }

      const newPast = [...state.history.past, current].slice(-HISTORY_LIMIT);

      return {
        ...state,
        history: {
          past: newPast,
          future: [], // New action invalidates redo stack.
        },
      };
    }
    case 'UNDO': {
      if (state.history.past.length === 0) return state;

      const previous = state.history.past[state.history.past.length - 1];
      const newPast = state.history.past.slice(0, -1);

      return {
        ...state,
        document: previous,
        history: {
          past: newPast,
          future: (() => {
            const current = snapshot(state);
            return current
              ? [current, ...state.history.future].slice(-HISTORY_LIMIT)
              : state.history.future;
          })(),
        },
        // Preserve selection if the selected block still exists.
        selection: previous
          ? { blockId: state.selection.blockId && previous.blocks.some((b) => b.uuid === state.selection.blockId)
              ? state.selection.blockId
              : null }
          : { blockId: null },
      };
    }
    case 'REDO': {
      if (state.history.future.length === 0) return state;

      const next = state.history.future[0];
      const newFuture = state.history.future.slice(1);

      return {
        ...state,
        document: next,
        history: {
          past: (() => {
            const current = snapshot(state);
            return current
              ? [...state.history.past, current].slice(-HISTORY_LIMIT)
              : state.history.past;
          })(),
          future: newFuture,
        },
        selection: next
          ? { blockId: state.selection.blockId && next.blocks.some((b) => b.uuid === state.selection.blockId)
              ? state.selection.blockId
              : null }
          : { blockId: null },
      };
    }
    // VE-5 save actions
    case 'SAVE_START':
      return {
        ...state,
        saveStatus: {
          ...state.saveStatus,
          saving: true,
          error: null,
          conflict: false,
          conflictMessage: null,
        },
      };
    case 'SAVE_SUCCESS':
      return {
        ...state,
        saveStatus: {
          ...state.saveStatus,
          saving: false,
          saved: true,
          error: null,
          conflict: false,
          conflictMessage: null,
          lastSavedAt: new Date().toISOString(),
          etag: action.payload.etag,
          branchId: action.payload.branch_id,
          revisionId: action.payload.revision_id,
        },
        dirty: false,
        lastSavedDocument: state.document,
      };
    case 'SAVE_FAILURE':
      return {
        ...state,
        saveStatus: {
          ...state.saveStatus,
          saving: false,
          saved: false,
          error: action.payload,
          conflict: false,
          conflictMessage: null,
        },
        // Preserve dirty so the user can retry — changes are not discarded.
        dirty: true,
      };
    case 'SAVE_CONFLICT':
      return {
        ...state,
        saveStatus: {
          ...state.saveStatus,
          saving: false,
          saved: false,
          error: null,
          conflict: true,
          conflictMessage: action.payload.message,
        },
        // Preserve dirty and the local document — user's work is kept.
        dirty: true,
      };
    case 'CLEAR_CONFLICT':
      return {
        ...state,
        saveStatus: {
          ...state.saveStatus,
          conflict: false,
          conflictMessage: null,
        },
      };
    case 'CLEAR_ERROR':
      return {
        ...state,
        saveStatus: {
          ...state.saveStatus,
          error: null,
        },
      };
    case 'SET_AUTOSAVE_TIMER':
      return {
        ...state,
        autosaveTimer: action.payload,
      };
    case 'RESET_DIRTY':
      return {
        ...state,
        dirty: false,
        lastSavedDocument: state.document,
      };
    default:
      return state;
  }
}

export function useDocument() {
  const [state, dispatch] = useReducer(documentReducer, initialState() as DocumentState);

  // Debounce ref for text-edit history pushes. Consecutive text edits within
  // TEXT_EDIT_DEBOUNCE_MS are coalesced into a single history entry.
  const textDebounceRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  // Autosave debounce ref. When the document changes, a timer is scheduled.
  // When it fires, a save is attempted if there are unsaved changes and no
  // save is already in flight.
  const autosaveRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const AUTOSAVE_DEBOUNCE_MS = 1400;

  // In-flight save guard: prevents duplicate concurrent requests and ensures
  // an older response cannot overwrite newer local state.
  const saveInFlightRef = useRef(false);

  const blocks = useMemo(() => state.document?.blocks ?? [], [state.document]);

  // Build a parent → children map for the layer tree.
  const childrenByParent = useMemo(() => {
    const map = new Map<string | null, BlockNode[]>();
    for (const block of blocks) {
      const parent = block.parent_uuid ?? null;
      if (!map.has(parent)) {
        map.set(parent, []);
      }
      map.get(parent)!.push(block);
    }
    // Sort each children list by sort_order.
    for (const children of map.values()) {
      children.sort((a, b) => a.sort_order - b.sort_order);
    }
    return map;
  }, [blocks]);

  const rootBlocks = useMemo(() => childrenByParent.get(null) ?? [], [childrenByParent]);

  const blockByUuid = useMemo(() => {
    const map = new Map<string, BlockNode>();
    for (const block of blocks) {
      map.set(block.uuid, block);
    }
    return map;
  }, [blocks]);

  // Determine whether the current document differs from the last saved one.
  // Selection/viewport changes are not part of the document, so they don't
  // make it dirty.
  const dirty = useMemo(() => {
    if (!state.document || !state.lastSavedDocument) {
      return false;
    }
    return JSON.stringify(state.document.blocks) !== JSON.stringify(state.lastSavedDocument.blocks);
  }, [state.document, state.lastSavedDocument]);

  const loadDocument = useCallback(async (document: PageDocument) => {
    dispatch({ type: 'DOCUMENT_LOADED', payload: document });
  }, []);

  const setLoading = useCallback((loading: boolean) => {
    dispatch({ type: 'SET_LOADING', payload: loading });
  }, []);

  const setError = useCallback((error: string) => {
    dispatch({ type: 'DOCUMENT_LOAD_ERROR', payload: error });
  }, []);

  const selectBlock = useCallback((blockId: string | null) => {
    dispatch({ type: 'SELECT_BLOCK', payload: blockId });
  }, []);

  const addBlock = useCallback(
    (block: BlockNode, parentUuid: string | null) => {
      dispatch({ type: 'HISTORY_PUSH' });
      dispatch({ type: 'ADD_BLOCK', payload: { block, parentUuid } });
    },
    []
  );

  const removeBlock = useCallback((uuid: string) => {
    dispatch({ type: 'HISTORY_PUSH' });
    dispatch({ type: 'REMOVE_BLOCK', payload: uuid });
  }, []);

  /**
   * Update a block's configuration and push the prior state to history.
   * For text inputs, callers should use `updateBlockConfigDebounced` instead
   * to avoid one history entry per keystroke.
   */
  const updateBlockConfig = useCallback((uuid: string, config: BlockNode['config']) => {
    dispatch({ type: 'HISTORY_PUSH' });
    dispatch({ type: 'UPDATE_BLOCK_CONFIG', payload: { uuid, config } });
  }, []);

  /**
   * Debounced config update for text inputs. Cancels any pending debounce and
   * schedules a new one. When the debounce fires, a single history entry is
   * pushed for the final value.
   */
  const updateBlockConfigDebounced = useCallback(
    (uuid: string, config: BlockNode['config']) => {
      if (textDebounceRef.current) {
        clearTimeout(textDebounceRef.current);
      }

      // Apply the document change immediately so the canvas stays in sync.
      dispatch({ type: 'UPDATE_BLOCK_CONFIG', payload: { uuid, config } });

      textDebounceRef.current = setTimeout(() => {
        dispatch({ type: 'HISTORY_PUSH' });
        textDebounceRef.current = null;
      }, TEXT_EDIT_DEBOUNCE_MS);
    },
    []
  );

  const updateBlockDesign = useCallback((uuid: string, design: BlockNode['design']) => {
    dispatch({ type: 'HISTORY_PUSH' });
    dispatch({ type: 'UPDATE_BLOCK_DESIGN', payload: { uuid, design } });
  }, []);

  const updateBlockEnabled = useCallback((uuid: string, isEnabled: boolean) => {
    dispatch({ type: 'HISTORY_PUSH' });
    dispatch({ type: 'UPDATE_BLOCK_ENABLED', payload: { uuid, is_enabled: isEnabled } });
  }, []);

  const reorderBlocks = useCallback((blocks: BlockNode[]) => {
    dispatch({ type: 'HISTORY_PUSH' });
    dispatch({ type: 'REORDER_BLOCKS', payload: blocks });
  }, []);

  /**
   * Keyboard alternative to drag-and-drop reordering (Phase 4, WCAG 2.2
   * AA): move one block a single step among its siblings (same parent).
   * The swapped pair gets fresh sequential sort orders before the
   * reorder dispatch, because REORDER_BLOCKS sorts its payload by
   * sort_order — passing the old orders back would undo the swap.
   */
  const moveBlock = useCallback((uuid: string, direction: 'up' | 'down') => {
    const blocks = state.document?.blocks;
    if (!blocks) return;

    const sorted = [...blocks].sort((a, b) => a.sort_order - b.sort_order);
    const index = sorted.findIndex((b) => b.uuid === uuid);
    if (index < 0) return;

    const parentUuid = sorted[index].parent_uuid ?? null;
    const siblingIndices = sorted
      .map((b, i) => ({ block: b, index: i }))
      .filter(({ block }) => (block.parent_uuid ?? null) === parentUuid);
    const position = siblingIndices.findIndex(({ block }) => block.uuid === uuid);
    const target = direction === 'up' ? position - 1 : position + 1;
    if (target < 0 || target >= siblingIndices.length) return;

    const swapIndex = siblingIndices[target].index;
    const next = [...sorted];
    [next[index], next[swapIndex]] = [next[swapIndex], next[index]];
    reorderBlocks(next.map((b, i) => ({ ...b, sort_order: i })));
  }, [state.document, reorderBlocks]);

  const undo = useCallback(() => {
    if (textDebounceRef.current) {
      clearTimeout(textDebounceRef.current);
      textDebounceRef.current = null;
      // Flush the pending debounced change into history before undoing.
      dispatch({ type: 'HISTORY_PUSH' });
    }
    dispatch({ type: 'UNDO' });
  }, []);

  const redo = useCallback(() => {
    if (textDebounceRef.current) {
      clearTimeout(textDebounceRef.current);
      textDebounceRef.current = null;
      dispatch({ type: 'HISTORY_PUSH' });
    }
    dispatch({ type: 'REDO' });
  }, []);

  // VE-5: Save the current document to the backend.
  const save = useCallback(async (saveUrl: string, etag: string | null): Promise<boolean> => {
    if (!state.document) {
      return false;
    }

    // Prevent duplicate concurrent requests.
    if (saveInFlightRef.current) {
      return false;
    }

    saveInFlightRef.current = true;
    dispatch({ type: 'SAVE_START' });

    const body: SaveDraftRequest = {
      blocks: state.document.blocks,
      etag: etag || undefined,
    };

    try {
      const result = await apiSaveDraft(saveUrl, body);
      dispatch({
        type: 'SAVE_SUCCESS',
        payload: {
          revision_id: result.revision_id,
          branch_id: result.branch_id,
          content_version: result.content_version,
          etag: result.etag,
        },
      });
      // Clear any pending autosave timer since we just saved.
      if (autosaveRef.current) {
        clearTimeout(autosaveRef.current);
        autosaveRef.current = null;
        dispatch({ type: 'SET_AUTOSAVE_TIMER', payload: null });
      }
      return true;
    } catch (err: any) {
      saveInFlightRef.current = false;

      if (err.status === 409) {
        // Conflict: preserve local work, show conflict UI.
        dispatch({
          type: 'SAVE_CONFLICT',
          payload: {
            message: err.data?.message ?? 'Document has been modified by another session. Re-fetch and retry.',
          },
        });
        return false;
      }

      dispatch({
        type: 'SAVE_FAILURE',
        payload: err.message ?? 'Save failed.',
      });
      return false;
    } finally {
      saveInFlightRef.current = false;
    }
  }, [state.document]);

  // VE-5: Clear the conflict state so the user can retry after re-fetching.
  const clearConflict = useCallback(() => {
    dispatch({ type: 'CLEAR_CONFLICT' });
  }, []);

  // VE-5: Clear save error.
  const clearError = useCallback(() => {
    dispatch({ type: 'CLEAR_ERROR' });
  }, []);

  // VE-5: Schedule an autosave when the document changes. Selection and
  // viewport changes do not trigger autosave because they are not part of
  // the document state.
  //
  // The caller passes the save callback (`() => autosave(saveUrl, etag)`)
  // because this hook does not know the save URL. The callback is invoked
  // when the debounce fires — earlier versions of this function only
  // cleared the timer and never saved, so edits silently never autosaved
  // and the canvas (which renders the saved page) never showed them.
  const scheduleAutosave = useCallback((onAutosave: () => void) => {
    if (autosaveRef.current) {
      clearTimeout(autosaveRef.current);
    }

    autosaveRef.current = setTimeout(() => {
      autosaveRef.current = null;
      dispatch({ type: 'SET_AUTOSAVE_TIMER', payload: null });
      onAutosave();
    }, AUTOSAVE_DEBOUNCE_MS);

    dispatch({ type: 'SET_AUTOSAVE_TIMER', payload: autosaveRef.current });
  }, []);

  // VE-5: Perform the actual autosave (called externally with the save URL
  // and current etag). Safe to call repeatedly — it no-ops when there's
  // nothing to save or a save is already in flight.
  const autosave = useCallback(async (saveUrl: string, etag: string | null): Promise<boolean> => {
    if (!dirty || state.saveStatus.saving || state.saveStatus.conflict) {
      return false;
    }
    return save(saveUrl, etag);
  }, [dirty, state.saveStatus.saving, state.saveStatus.conflict, save]);

  const canUndo = state.history.past.length > 0;
  const canRedo = state.history.future.length > 0;

  const selectedBlock = useMemo(
    () => blockByUuid.get(state.selection.blockId ?? '') ?? null,
    [state.selection.blockId, blockByUuid]
  );

  return {
    // State
    document: state.document,
    blocks,
    selection: state.selection,
    selectedBlock,
    isLoading: state.isLoading,
    error: state.error,
    // Save state (VE-5)
    saveStatus: state.saveStatus,
    dirty,
    // History
    canUndo,
    canRedo,
    undo,
    redo,
    // Tree helpers
    rootBlocks,
    childrenByParent,
    blockByUuid,
    // Actions
    loadDocument,
    setLoading,
    setError,
    selectBlock,
    addBlock,
    removeBlock,
    updateBlockConfig,
    updateBlockConfigDebounced,
    updateBlockDesign,
    updateBlockEnabled,
    reorderBlocks,
    moveBlock,
    // VE-5 save actions
    save,
    autosave,
    scheduleAutosave,
    clearConflict,
    clearError,
  };
}
