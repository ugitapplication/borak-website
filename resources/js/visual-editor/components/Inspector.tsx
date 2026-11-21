/**
 * Inspector placeholder panel (right panel).
 * Shows the selected block's name, type, and current properties.
 * Foundation for VE-4 property editing — no full inspector yet.
 */

import type { BlockNode } from '@/types/document';

interface InspectorProps {
  selectedBlock: BlockNode | null;
}

export function Inspector({ selectedBlock }: InspectorProps) {
  if (!selectedBlock) {
    return (
      <div className="h-full flex flex-col">
        <div className="px-4 py-3 border-b border-gray-200">
          <h2 className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Inspector</h2>
        </div>
        <div className="flex-1 p-6 bg-gray-50 text-center text-gray-400 text-sm">
          Select a block to inspect
        </div>
      </div>
    );
  }

  return (
    <div className="h-full flex flex-col">
      <div className="px-4 py-3 border-b border-gray-200">
        <h2 className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Inspector</h2>
      </div>
      <div className="flex-1 overflow-y-auto p-4 space-y-4">
        <div className="space-y-2">
          <div>
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-1">
              Name
            </label>
            <p className="text-sm text-gray-900 truncate">{selectedBlock.label ?? selectedBlock.uuid}</p>
          </div>
          <div>
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-1">
              Type
            </label>
            <p className="text-sm text-gray-900 font-mono">{selectedBlock.block_type}</p>
          </div>
          <div>
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-1">
              Parent
            </label>
            <p className="text-sm text-gray-900">
              {selectedBlock.parent_uuid ?? 'Root'}
            </p>
          </div>
          <div>
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-1">
              Sort Order
            </label>
            <p className="text-sm text-gray-900">{selectedBlock.sort_order}</p>
          </div>
          <div>
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-1">
              Enabled
            </label>
            <p className={`text-sm ${selectedBlock.is_enabled ? 'text-green-600' : 'text-gray-500'}`}>
              {selectedBlock.is_enabled ? 'Yes' : 'No'}
            </p>
          </div>
        </div>

        <div className="border-t border-gray-200 pt-4">
          <h3 className="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Properties</h3>
          <p className="text-xs text-gray-400 text-center py-4">
            Property editor coming in VE-4
          </p>
        </div>

        <div className="border-t border-gray-200 pt-4 mt-4">
          <h3 className="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-3">Design</h3>
          <p className="text-xs text-gray-400 text-center py-4">
            Design controls coming in VE-4
          </p>
        </div>
      </div>
    </div>
  );
}
