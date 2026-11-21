/**
 * Add Block menu — displays block types available in the manifest and lets
 * the user insert a new block at a chosen position.
 */

import { useCallback, useMemo, useState } from 'react';
import type { BlockManifestEntry } from '@/types/document';

interface AddBlockMenuProps {
  isOpen: boolean;
  onClose: () => void;
  onAdd: (blockType: string, parentUuid: string | null) => void;
  manifest: BlockManifestEntry[];
  availableParents: Array<{ uuid: string; label: string; blockType: string }>;
}

interface InsertionPosition {
  uuid: string | null;
  label: string;
  blockType: string;
}

export function AddBlockMenu({
  isOpen,
  onClose,
  onAdd,
  manifest,
  availableParents,
}: AddBlockMenuProps) {
  const [insertionPosition, setInsertionPosition] = useState<InsertionPosition>({
    uuid: null,
    label: 'Root (end of page)',
    blockType: 'root',
  });

  const blockTypes = useMemo(() => manifest.map((b) => b.type), [manifest]);

  const handleAdd = useCallback(
    (blockType: string) => {
      // The actual BlockNode is created by addBlock in the parent component,
      // which applies defaults and generates the UUID. Here we just signal
      // the type and insertion position.
      onAdd(blockType, insertionPosition.uuid);
      onClose();
    },
    [insertionPosition, onAdd, onClose]
  );

  if (!isOpen) {
    return null;
  }

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center"
      role="dialog"
      aria-modal="true"
      aria-label="Add block"
    >
      {/* Backdrop */}
      <button
        type="button"
        className="absolute inset-0 bg-gray-900/40 backdrop-blur-sm"
        onClick={onClose}
        aria-label="Close"
      />

      {/* Panel */}
      <div className="relative w-full max-w-md bg-white rounded-lg shadow-lg border border-gray-200 mx-4">
        <div className="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h2 className="text-sm font-semibold text-gray-900">Add block</h2>
          <button
            type="button"
            className="p-1 text-gray-400 hover:text-gray-600"
            onClick={onClose}
            aria-label="Close"
          >
            <span className="text-[10px]">×</span>
          </button>
        </div>

        <div className="px-4 py-3 border-b border-gray-200">
          <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-2">
            Insert at
          </label>
          <select
            value={insertionPosition.uuid ?? 'root'}
            className="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-md bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none"
            onChange={(e) => {
              const uuid = e.target.value === 'root' ? null : e.target.value;
              const parent = availableParents.find((p) => p.uuid === uuid);
              setInsertionPosition({
                uuid: uuid ?? null,
                label: parent?.label ?? 'Root (end of page)',
                blockType: parent?.blockType ?? 'root',
              });
            }}
          >
            <option value="root">Root (end of page)</option>
            {availableParents.map((parent) => (
              <option key={parent.uuid} value={parent.uuid}>
                {parent.blockType} • {parent.label}
              </option>
            ))}
          </select>
        </div>

        <div className="px-4 py-4 max-h-[60vh] overflow-y-auto">
          <p className="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">
            Block types
          </p>
          <div className="space-y-1">
            {blockTypes.map((type) => {
              const entry = manifest.find((m) => m.type === type);
              return (
                <button
                  key={type}
                  type="button"
                  className="w-full flex items-center gap-3 px-3 py-2 text-left rounded-md border border-transparent hover:bg-gray-50 hover:border-gray-200 transition-colors"
                  onClick={() => handleAdd(type)}
                >
                  <div className="flex-1 min-w-0">
                    <div className="flex items-center gap-1">
                      <span className="text-sm font-medium text-gray-900 truncate">
                        {entry?.label ?? type}
                      </span>
                      <span className="text-[10px] text-gray-400">
                        {entry?.category}
                      </span>
                    </div>
                    <p className="text-[10px] text-gray-500 truncate mt-0.5">
                      {entry?.description ?? ''}
                    </p>
                  </div>
                  <span className="text-[10px] text-gray-400 font-mono">
                    {type}
                  </span>
                </button>
              );
            })}
          </div>
        </div>

        <div className="px-4 py-3 border-t border-gray-200">
          <p className="text-[10px] text-gray-400 text-center">
            Container rules and default properties are applied from the
            registered block definitions.
          </p>
        </div>
      </div>
    </div>
  );
}
