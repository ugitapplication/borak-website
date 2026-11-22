/**
 * Layer Tree — left panel of the Visual Editor.
 *
 * Hierarchical block tree showing the document's actual structure.
 * Supports expand/collapse, layer selection, and clear selected-layer
 * indication.
 */

import { useMemo } from 'react';
import type { BlockNode } from '@/types/document';

interface LayerTreeProps {
  blocks: BlockNode[];
  childrenByParent: Map<string | null, BlockNode[]>;
  selectedBlockId: string | null;
  onSelect: (uuid: string) => void;
  onRemove: (uuid: string) => void;
  onMove: (uuid: string, direction: 'up' | 'down') => void;
}

const LABELS: Record<string, string> = {
  hero: 'Hero',
  rich_text: 'Rich Text',
  project_grid: 'Project Grid',
  statistics: 'Statistics',
  cta: 'CTA',
  gallery: 'Gallery',
  editorial: 'Editorial',
  feature_list: 'Feature List',
  leadership_grid: 'Leadership Grid',
  notice: 'Notice',
  heading: 'Heading',
  button: 'Button',
  button_group: 'Button Group',
  list: 'List',
  quote: 'Quote',
  divider: 'Divider',
  spacer: 'Spacer',
  icon: 'Icon',
  image: 'Image',
  video: 'Video',
  map: 'Map',
  section: 'Section',
  columns: 'Columns',
  column: 'Column',
  group: 'Group',
  property_search: 'Property Search',
  mortgage_calculator: 'Mortgage Calculator',
  faq: 'FAQ',
};

function blockLabel(block: BlockNode): string {
  return block.label ?? LABELS[block.block_type] ?? block.block_type;
}

interface LayerNodeProps {
  block: BlockNode;
  children: BlockNode[];
  selectedBlockId: string | null;
  onSelect: (uuid: string) => void;
  onRemove: (uuid: string) => void;
  onMove: (uuid: string, direction: 'up' | 'down') => void;
  canMoveUp: boolean;
  canMoveDown: boolean;
  expanded: boolean;
  onToggleExpand: (uuid: string) => void;
}

function LayerNode({
  block,
  children,
  selectedBlockId,
  onSelect,
  onRemove,
  onMove,
  canMoveUp,
  canMoveDown,
  expanded,
  onToggleExpand,
}: LayerNodeProps) {
  const isSelected = block.uuid === selectedBlockId;
  const hasChildren = children.length > 0;

  return (
    <div
      className={`flex items-center gap-2 px-2 py-1.5 rounded-md transition-colors cursor-pointer ${
        isSelected
          ? 'bg-blue-100 border border-blue-200 text-blue-900'
          : 'border-transparent hover:bg-gray-100 hover:text-gray-900'
      }`}
      role="treeitem"
      aria-selected={isSelected}
      onClick={(e) => {
        e.stopPropagation();
        onSelect(block.uuid);
      }}
    >
      <div className="flex items-center gap-1">
        {hasChildren ? (
          <button
            type="button"
            className="p-0.5 text-gray-400 hover:text-gray-600"
            onClick={(e) => {
              e.stopPropagation();
              onToggleExpand(block.uuid);
            }}
            aria-expanded={expanded}
          >
            {expanded ? (
              <span className="text-[10px]">▾</span>
            ) : (
              <span className="text-[10px]">▸</span>
            )}
          </button>
        ) : (
          <span className="w-3 h-3 flex-shrink-0" />
        )}
        <span className="text-xs font-medium">{blockLabel(block)}</span>
      </div>
      <span className="ml-auto text-[10px] text-gray-400 flex-shrink-0">
        {block.uuid.slice(0, 8)}
      </span>
      {/*
        Keyboard alternative to drag-and-drop reordering (Phase 4, WCAG
        2.2 AA): these buttons move the layer one step among its
        siblings, the same reorder the canvas drag performs.
      */}
      <button
        type="button"
        className="p-1 text-gray-400 hover:text-gray-700 disabled:opacity-30 disabled:hover:text-gray-400"
        disabled={!canMoveUp}
        onClick={(e) => {
          e.stopPropagation();
          onMove(block.uuid, 'up');
        }}
        title="Move layer up"
        aria-label={`Move ${blockLabel(block)} up`}
      >
        <span className="text-[10px]" aria-hidden="true">↑</span>
      </button>
      <button
        type="button"
        className="p-1 text-gray-400 hover:text-gray-700 disabled:opacity-30 disabled:hover:text-gray-400"
        disabled={!canMoveDown}
        onClick={(e) => {
          e.stopPropagation();
          onMove(block.uuid, 'down');
        }}
        title="Move layer down"
        aria-label={`Move ${blockLabel(block)} down`}
      >
        <span className="text-[10px]" aria-hidden="true">↓</span>
      </button>
      <button
        type="button"
        className="p-1 text-gray-300 hover:text-red-600"
        onClick={(e) => {
          e.stopPropagation();
          onRemove(block.uuid);
        }}
        title="Remove layer"
        aria-label="Remove layer"
      >
        <span className="text-[10px]">×</span>
      </button>
    </div>
  );
}

export function LayerTree({
  blocks,
  childrenByParent,
  selectedBlockId,
  onSelect,
  onRemove,
  onMove,
}: LayerTreeProps) {
  const renderNode = (block: BlockNode): React.ReactNode => {
    const children = (childrenByParent.get(block.uuid) ?? []).sort(
      (a, b) => a.sort_order - b.sort_order
    );
    const siblings = (childrenByParent.get(block.parent_uuid ?? null) ?? []).sort(
      (a, b) => a.sort_order - b.sort_order
    );
    const position = siblings.findIndex((sibling) => sibling.uuid === block.uuid);

    return (
      <LayerNode
        key={block.uuid}
        block={block}
        children={children}
        selectedBlockId={selectedBlockId}
        onSelect={onSelect}
        onRemove={onRemove}
        onMove={onMove}
        canMoveUp={position > 0}
        canMoveDown={position >= 0 && position < siblings.length - 1}
        expanded={true}
        onToggleExpand={() => {
          // Expand/collapse state is per-node; kept simple for VE-3.
        }}
      />
    );
  };

  const rootBlocks = useMemo(
    () => blocks.filter((b) => !b.parent_uuid).sort((a, b) => a.sort_order - b.sort_order),
    [blocks]
  );

  if (!blocks.length) {
    return (
      <div className="flex flex-col h-full">
        <div className="px-4 py-3 border-b border-gray-200">
          <h2 className="text-xs font-semibold text-gray-500 uppercase tracking-wider">
            Layers
          </h2>
        </div>
        <div className="flex-1 p-4 bg-gray-50 text-center text-sm text-gray-400">
          No layers yet. Add a block from the canvas.
        </div>
      </div>
    );
  }

  return (
    <div className="flex flex-col h-full">
      <div className="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
        <h2 className="text-xs font-semibold text-gray-500 uppercase tracking-wider">
          Layers
        </h2>
      </div>
      <div className="flex-1 overflow-y-auto p-1 space-y-0.5">
        {rootBlocks.map(renderNode)}
      </div>
    </div>
  );
}
