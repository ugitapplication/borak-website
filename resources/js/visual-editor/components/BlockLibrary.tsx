/**
 * BlockLibrary — left panel of the Visual Editor, in the Demo 2
 * (EstateCraft) style: a tab switcher (Blocks / Patterns / Layers), a
 * search box, and a two-column card grid of blocks — icon tile, name and
 * short description per card, grouped by category. Click a card to append
 * the block to the end of the page. Drag-and-drop onto the canvas is not
 * offered: the canvas is a server-rendered iframe, so there is no drop
 * target to receive a drag.
 *
 * Patterns keep the existing insert flow, restyled as demo cards.
 * Layers reuses the LayerTree (document outline).
 */

import { useMemo, useState } from 'react';
import type {
  BlockManifestEntry,
  BlockNode,
  PatternDef,
} from '@/types/document';
import { sortCategories } from '@/lib/blockLabels';
import { BlockIcon, Icon } from './BlockIcon';
import { LayerTree } from './LayerTree';

export type LeftTab = 'blocks' | 'patterns' | 'layers';

const LEFT_TABS: Array<{ id: LeftTab; label: string; icon: string }> = [
  { id: 'blocks', label: 'Blocks', icon: 'plus-full' },
  { id: 'patterns', label: 'Patterns', icon: 'layout-template' },
  { id: 'layers', label: 'Layers', icon: 'layers' },
];

interface BlockLibraryProps {
  leftTab: LeftTab;
  onLeftTabChange: (tab: LeftTab) => void;
  manifestBlocks: BlockManifestEntry[];
  manifestPatterns: PatternDef[];
  manifestStarters: PatternDef[];
  blocks: BlockNode[];
  childrenByParent: Map<string | null, BlockNode[]>;
  selectedBlockId: string | null;
  onSelectBlock: (uuid: string) => void;
  onRemoveBlock: (uuid: string) => void;
  onMoveBlock: (uuid: string, direction: 'up' | 'down') => void;
  onAddBlock: (blockType: string) => void;
  onInsertPattern: (pattern: PatternDef) => void;
}

export function BlockLibrary({
  leftTab,
  onLeftTabChange,
  manifestBlocks,
  manifestPatterns,
  manifestStarters,
  blocks,
  childrenByParent,
  selectedBlockId,
  onSelectBlock,
  onRemoveBlock,
  onMoveBlock,
  onAddBlock,
  onInsertPattern,
}: BlockLibraryProps) {
  const [search, setSearch] = useState('');

  // Group manifest blocks by category, preserving manifest order.
  // 'column' is excluded from quick-add: it is only valid inside a Columns
  // block, and this list always inserts at root. It stays available in the
  // Add block modal, where a parent can be chosen.
  const blocksByCategory = useMemo(() => {
    const query = search.trim().toLowerCase();
    const groups = new Map<string, BlockManifestEntry[]>();
    for (const entry of manifestBlocks) {
      if (entry.type === 'column') {
        continue;
      }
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
  }, [manifestBlocks, search]);

  return (
    <aside className="w-[288px] shrink-0 bg-white border-r border-slate-200/90 flex flex-col h-full select-none">
      {/* Top tab switcher */}
      <div className="grid grid-cols-3 border-b border-slate-200 bg-slate-50/70 p-1 gap-1">
        {LEFT_TABS.map((tab) => {
          const active = leftTab === tab.id;
          return (
            <button
              key={tab.id}
              type="button"
              role="tab"
              aria-selected={active}
              onClick={() => onLeftTabChange(tab.id)}
              className={`flex items-center justify-center gap-1.5 py-1.5 rounded-md text-xs font-medium transition-all ${
                active
                  ? 'bg-white text-slate-900 shadow-2xs border border-slate-200/80'
                  : 'text-slate-500 hover:text-slate-800'
              }`}
            >
              <Icon name={tab.icon} className="w-3.5 h-3.5" />
              {tab.label}
            </button>
          );
        })}
      </div>

      {/* Blocks tab */}
      {leftTab === 'blocks' && (
        <div className="flex-1 flex flex-col overflow-hidden">
          <div className="p-3 border-b border-slate-100">
            <div className="relative">
              <Icon
                name="search"
                className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5"
              />
              <input
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder={`Search ${manifestBlocks.length} blocks…`}
                aria-label="Search blocks"
                className="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>
            <p className="text-[10px] text-slate-400 mt-2 px-0.5">
              Click a card to append it to the page
            </p>
          </div>

          <div className="flex-1 overflow-y-auto p-3 space-y-5">
            {blocksByCategory.length === 0 && (
              <p className="p-2 text-sm text-slate-400 text-center">
                {search.trim() !== ''
                  ? 'No blocks match your search.'
                  : 'No blocks in the manifest.'}
              </p>
            )}
            {blocksByCategory.map((group) => (
              <div key={group.category}>
                <h3 className="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400 mb-2 px-1">
                  {group.category}
                </h3>
                <div className="grid grid-cols-2 gap-2">
                  {group.entries.map((entry) => (
                    <button
                      key={entry.type}
                      type="button"
                      onClick={() => onAddBlock(entry.type)}
                      title={`${entry.label} — ${entry.description}`}
                      className="group relative flex flex-col items-start gap-1.5 p-2.5 rounded-xl border border-slate-200/90 bg-white hover:border-blue-500 hover:bg-blue-50/30 hover:shadow-xs cursor-pointer transition-all text-left"
                    >
                      <span className="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors">
                        <BlockIcon
                          blockType={entry.type}
                          className="w-4 h-4"
                        />
                      </span>
                      <span>
                        <span className="text-xs font-semibold text-slate-800 leading-tight block">
                          {entry.label}
                        </span>
                        <span className="text-[10px] text-slate-400 leading-snug line-clamp-1 mt-0.5 block">
                          {entry.description}
                        </span>
                      </span>
                      <Icon
                        name="grip-vertical"
                        className="w-3 h-3 text-slate-300 absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity"
                      />
                    </button>
                  ))}
                </div>
              </div>
            ))}
            <p className="px-2 text-[10px] text-slate-400">
              Column blocks live inside a Columns block — use Add block to
              place one under a Columns parent.
            </p>
          </div>
        </div>
      )}

      {/* Patterns tab */}
      {leftTab === 'patterns' && (
        <div className="flex-1 overflow-y-auto p-3 space-y-3">
          <p className="text-[11px] text-slate-500 px-1">
            Drop complete pre-styled multi-block sections with one click.
          </p>
          {manifestStarters.length > 0 && (
            <div className="space-y-3">
              <h3 className="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400 px-1">
                Starters
              </h3>
              <p className="px-1 text-[11px] text-slate-500">
                Starters are designed for an empty page.
                {blocks.length === 0
                  ? ' This page is empty, so inserting a starter fills it.'
                  : ' This page already has blocks, so a starter is inserted like a normal pattern.'}
              </p>
              {manifestStarters.map((pattern) => (
                <div
                  key={pattern.key}
                  className="p-3.5 rounded-xl border border-blue-200 bg-blue-50/50 space-y-2"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-100 text-blue-700">
                      Starter
                    </span>
                    <button
                      type="button"
                      onClick={() => onInsertPattern(pattern)}
                      className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-900 text-white hover:bg-blue-600 transition-colors"
                    >
                      <Icon name="plus-full" className="w-3 h-3" /> Insert
                    </button>
                  </div>
                  <h4 className="text-xs font-semibold text-slate-900">
                    {pattern.label}
                  </h4>
                  <p className="text-[11px] text-slate-500 leading-relaxed">
                    {pattern.description}
                  </p>
                </div>
              ))}
            </div>
          )}
          {manifestPatterns.map((pattern) => (
            <div
              key={pattern.key}
              className="p-3.5 rounded-xl border border-slate-200 bg-white hover:border-blue-500 hover:shadow-sm transition-all space-y-2"
            >
              <div className="flex items-center justify-between">
                <span className="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-50 text-blue-700">
                  Pattern
                </span>
                <button
                  type="button"
                  onClick={() => onInsertPattern(pattern)}
                  className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-900 text-white hover:bg-blue-600 transition-colors"
                >
                  <Icon name="plus-full" className="w-3 h-3" /> Insert
                </button>
              </div>
              <h4 className="text-xs font-semibold text-slate-900">
                {pattern.label}
              </h4>
              <p className="text-[11px] text-slate-500 leading-relaxed">
                {pattern.description}
              </p>
            </div>
          ))}
          {manifestStarters.length === 0 && manifestPatterns.length === 0 && (
            <p className="p-2 text-sm text-slate-400 text-center">
              No patterns available.
            </p>
          )}
        </div>
      )}

      {/* Layers tab */}
      {leftTab === 'layers' && (
        <LayerTree
          blocks={blocks}
          childrenByParent={childrenByParent}
          selectedBlockId={selectedBlockId}
          onSelect={onSelectBlock}
          onRemove={onRemoveBlock}
          onMove={onMoveBlock}
          manifest={manifestBlocks}
        />
      )}
    </aside>
  );
}
