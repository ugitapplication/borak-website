/**
 * Property inspector panel (right panel).
 *
 * Displays editable properties for the currently selected block and updates
 * the local document immediately when a property changes. Inspector and
 * Canvas stay in sync through the shared document state.
 *
 * Groups properties into understandable sections based on the block's
 * registered schema. Preserves unknown or unsupported properties when
 * editing other fields.
 */

import { useCallback, useMemo } from 'react';
import type { BlockNode } from '@/types/document';
import {
  getPropertyFields,
  getPropertySections,
  getFieldsForSection,
} from './propertySchemas';
import { PropertyFieldEditor } from './PropertyFieldEditor';

interface InspectorProps {
  selectedBlock: BlockNode | null;
  onUpdateConfig: (uuid: string, config: BlockNode['config']) => void;
  onUpdateEnabled: (uuid: string, isEnabled: boolean) => void;
  mediaUrl?: string;
  entitiesUrl?: string;
}

export type { InspectorProps };

export function Inspector({
  selectedBlock,
  onUpdateConfig,
  onUpdateEnabled,
  mediaUrl,
  entitiesUrl,
}: InspectorProps) {
  // Hooks must be called unconditionally every render — before any early
  // return — to avoid React hook-order violations (error #310).
  const fields = useMemo(
    () => (selectedBlock ? getPropertyFields(selectedBlock.block_type) : []),
    [selectedBlock?.block_type]
  );

  const sections = useMemo(
    () => (selectedBlock ? getPropertySections(selectedBlock.block_type) : []),
    [selectedBlock?.block_type]
  );

  const handleFieldChange = useCallback(
    (key: string, value: unknown) => {
      if (!selectedBlock) return;
      const nextConfig = {
        ...selectedBlock.config,
        [key]: value,
      };
      onUpdateConfig(selectedBlock.uuid, nextConfig);
    },
    [selectedBlock, onUpdateConfig]
  );

  if (!selectedBlock) {
    return (
      <div className="h-full flex flex-col border-l border-gray-200 bg-white">
        <div className="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h2 className="text-xs font-semibold text-gray-500 uppercase tracking-wider">
            Inspector
          </h2>
        </div>
        <div className="flex-1 p-6 bg-gray-50 text-center text-sm text-gray-400">
          Select a block to inspect
        </div>
      </div>
    );
  }

  return (
    <div className="h-full flex flex-col border-l border-gray-200 bg-white z-10">
      <div className="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
        <h2 className="text-xs font-semibold text-gray-500 uppercase tracking-wider">
          Inspector
        </h2>
        <span className="text-[10px] text-gray-400 font-mono">
          {selectedBlock.block_type}
        </span>
      </div>

      <div className="flex-1 overflow-y-auto p-4 space-y-4">
        {/* Block info (read-only) */}
        <div className="space-y-2">
          <div>
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-1">
              Name
            </label>
            <p className="text-sm text-gray-900 truncate">
              {selectedBlock.label ?? selectedBlock.uuid}
            </p>
          </div>
          <div>
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-1">
              Type
            </label>
            <p className="text-sm text-gray-900 font-mono">
              {selectedBlock.block_type}
            </p>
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
              Sort order
            </label>
            <p className="text-sm text-gray-900">
              {selectedBlock.sort_order}
            </p>
          </div>
          <div className="flex items-center gap-2">
            <label className="text-xs font-medium text-gray-500 uppercase tracking-wider block mb-0">
              Enabled
            </label>
            <button
              type="button"
              role="switch"
              aria-checked={selectedBlock.is_enabled}
              className={`relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 ${
                selectedBlock.is_enabled
                  ? 'bg-blue-600 border-blue-600'
                  : 'bg-gray-200 border-gray-300'
              }`}
              onClick={() => {
                onUpdateEnabled(selectedBlock.uuid, !selectedBlock.is_enabled);
              }}
              onKeyDown={(e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                  e.preventDefault();
                }
              }}
            >
              <span
                className={`block h-3 w-3 rounded-full bg-white shadow ring-0 transition-transform ${
                  selectedBlock.is_enabled ? 'translate-x-6' : 'translate-x-1'
                }`}
              />
            </button>
          </div>
        </div>

        {/* Property sections */}
        {fields.length > 0 ? (
          sections.map((section) => {
            const sectionFields = getFieldsForSection(
              selectedBlock.block_type,
              section
            );
            return (
              <div
                key={section}
                className="space-y-2 border-t border-gray-200 pt-3"
              >
                <h3 className="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">
                  {section}
                </h3>
                <div className="space-y-2">
                  {sectionFields.map((field) => (
                    <PropertyFieldEditor
                      key={field.key}
                      field={field}
                      value={selectedBlock.config[field.key]}
                      onChange={handleFieldChange}
                      mediaUrl={mediaUrl}
                      entitiesUrl={entitiesUrl}
                    />
                  ))}
                </div>
              </div>
            );
          })
        ) : (
          <div className="bg-gray-50 rounded p-3 text-center">
            <p className="text-xs text-gray-400">
              No editable properties
            </p>
          </div>
        )}
      </div>
    </div>
  );
}
