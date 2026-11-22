/**
 * Add Block menu — quick-insert modal in the demo's card style.
 *
 * Displays block types available in the manifest as a two-column card
 * grid (icon + name + description) and lets the user insert a new block
 * at a chosen position. The actual BlockNode is created by addBlock in
 * the parent component, which applies defaults and generates the UUID.
 */

import { useCallback, useMemo, useState } from 'react';
import type { BlockManifestEntry } from '@/types/document';
import { sortCategories } from '@/lib/blockLabels';
import { BlockIcon, Icon } from './BlockIcon';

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
  const [search, setSearch] = useState('');

  const grouped = useMemo(() => {
    const query = search.trim().toLowerCase();
    const groups = new Map<string, BlockManifestEntry[]>();
    for (const entry of manifest) {
      if (
        query !== '' &&
        !entry.label.toLowerCase().includes(query) &&
        !entry.description.toLowerCase().includes(query) &&
        !entry.category.toLowerCase().includes(query)
      ) {
        continue;
      }
      const list = groups.get(entry.category) ?? [];
      list.push(entry);
      groups.set(entry.category, list);
    }
    return sortCategories([...groups.keys()]).map((category) => ({
      category,
      entries: groups.get(category) ?? [],
    }));
  }, [manifest, search]);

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
        className="absolute inset-0 bg-slate-900/40 backdrop-blur-sm"
        onClick={onClose}
        aria-label="Close"
      />

      {/* Panel */}
      <div className="relative w-full max-w-2xl bg-white rounded-xl shadow-lg border border-slate-200 mx-4 max-h-[85vh] flex flex-col overflow-hidden">
        <div className="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
          <h2 className="text-sm font-semibold text-slate-900">Add block</h2>
          <button
            type="button"
            className="p-1 text-slate-400 hover:text-slate-600"
            onClick={onClose}
            aria-label="Close"
          >
            <Icon name="x" className="w-4 h-4" />
          </button>
        </div>

        <div className="px-4 py-3 border-b border-slate-100 flex flex-col gap-2 sm:flex-row sm:items-center">
          <div className="flex-1">
            <label className="text-[11px] font-medium text-slate-500 block mb-1">
              Insert at
            </label>
            <select
              value={insertionPosition.uuid ?? 'root'}
              className="w-full px-2 py-1.5 text-xs border border-slate-300 rounded-lg bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none"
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
          <div className="flex-1">
            <label className="text-[11px] font-medium text-slate-500 block mb-1">
              Search blocks
            </label>
            <div className="relative">
              <Icon
                name="search"
                className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2"
              />
              <input
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search blocks…"
                aria-label="Search blocks"
                className="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>
          </div>
        </div>

        <div className="px-4 py-4 flex-1 overflow-y-auto space-y-5">
          {grouped.length === 0 && (
            <p className="p-2 text-sm text-slate-400 text-center">
              No blocks match your search.
            </p>
          )}
          {grouped.map((group) => (
            <div key={group.category}>
              <h3 className="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400 mb-2 px-1">
                {group.category}
              </h3>
              <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
                {group.entries.map((entry) => (
                  <button
                    key={entry.type}
                    type="button"
                    onClick={() => handleAdd(entry.type)}
                    title={`${entry.label} — ${entry.description}`}
                    className="group relative flex flex-col items-start gap-1.5 p-2.5 rounded-xl border border-slate-200/90 bg-white hover:border-blue-500 hover:bg-blue-50/30 hover:shadow-xs cursor-pointer transition-all text-left"
                  >
                    <span className="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors">
                      <BlockIcon blockType={entry.type} className="w-4 h-4" />
                    </span>
                    <span>
                      <span className="text-xs font-semibold text-slate-800 leading-tight block">
                        {entry.label}
                      </span>
                      <span className="text-[10px] text-slate-400 leading-snug line-clamp-1 mt-0.5 block">
                        {entry.description}
                      </span>
                    </span>
                  </button>
                ))}
              </div>
            </div>
          ))}
        </div>

        <div className="px-4 py-3 border-t border-slate-100">
          <p className="text-[10px] text-slate-400 text-center">
            Container rules and default properties are applied from the
            registered block definitions.
          </p>
        </div>
      </div>
    </div>
  );
}
