/**
 * Layer Tree — document outline in the left panel.
 *
 * Hierarchical block tree showing the document's actual structure, in
 * the demo's style: an icon and the block's human label per row, hover
 * actions (move up/down, remove), and expand/collapse for containers.
 * Labels come from blockLabels so a raw uuid is never shown as a name.
 */

import { useMemo, useState, type ReactNode } from 'react';
import type { BlockManifestEntry, BlockNode } from '@/types/document';
import { blockDisplayLabel } from '@/lib/blockLabels';
import { BlockIcon, Icon } from './BlockIcon';

interface LayerTreeProps {
  blocks: BlockNode[];
  childrenByParent: Map<string | null, BlockNode[]>;
  selectedBlockId: string | null;
  onSelect: (uuid: string) => void;
  onRemove: (uuid: string) => void;
  onMove: (uuid: string, direction: 'up' | 'down') => void;
  manifest?: BlockManifestEntry[];
}

interface LayerNodeProps {
  block: BlockNode;
  children: BlockNode[];
  depth: number;
  selectedBlockId: string | null;
  onSelect: (uuid: string) => void;
  onRemove: (uuid: string) => void;
  onMove: (uuid: string, direction: 'up' | 'down') => void;
  canMoveUp: boolean;
  canMoveDown: boolean;
  collapsed: boolean;
  onToggleCollapse: (uuid: string) => void;
  renderChildren: (block: BlockNode, depth: number) => ReactNode;
  manifest?: BlockManifestEntry[];
}

function LayerNode({
  block,
  children,
  depth,
  selectedBlockId,
  onSelect,
  onRemove,
  onMove,
  canMoveUp,
  canMoveDown,
  collapsed,
  onToggleCollapse,
  renderChildren,
  manifest,
}: LayerNodeProps) {
  const isSelected = block.uuid === selectedBlockId;
  const hasChildren = children.length > 0;
  const label = blockDisplayLabel(block, manifest);

  return (
    <div>
      <div
        onClick={() => onSelect(block.uuid)}
        style={{ paddingLeft: `${depth * 14 + 6}px` }}
        className={`group flex items-center gap-1 pr-1.5 py-1.5 rounded-lg cursor-pointer text-xs transition-colors ${
          isSelected
            ? 'bg-blue-50 text-blue-700 font-medium'
            : 'text-slate-700 hover:bg-slate-100'
        }`}
        role="treeitem"
        aria-selected={isSelected}
      >
        <div className="flex items-center gap-1.5 min-w-0 flex-1">
          {hasChildren ? (
            <button
              type="button"
              className="p-0.5 text-slate-400 hover:text-slate-700 shrink-0"
              onClick={(e) => {
                e.stopPropagation();
                onToggleCollapse(block.uuid);
              }}
              aria-expanded={!collapsed}
              aria-label={collapsed ? `Expand ${label}` : `Collapse ${label}`}
            >
              <Icon
                name={collapsed ? 'chevron-right' : 'chevron-down'}
                className="w-3 h-3"
              />
            </button>
          ) : (
            <span className="w-4 shrink-0" />
          )}
          <BlockIcon
            blockType={block.block_type}
            className={`w-3.5 h-3.5 shrink-0 ${
              isSelected ? 'text-blue-600' : 'text-slate-400'
            }`}
          />
          <span className="truncate">{label}</span>
        </div>

        <div className="opacity-0 group-hover:opacity-100 flex items-center gap-0.5 shrink-0">
          <button
            type="button"
            className="p-1 text-slate-400 hover:text-slate-700 disabled:opacity-30"
            disabled={!canMoveUp}
            onClick={(e) => {
              e.stopPropagation();
              onMove(block.uuid, 'up');
            }}
            title="Move layer up"
            aria-label={`Move ${label} up`}
          >
            <span className="text-[10px]" aria-hidden="true">
              ↑
            </span>
          </button>
          <button
            type="button"
            className="p-1 text-slate-400 hover:text-slate-700 disabled:opacity-30"
            disabled={!canMoveDown}
            onClick={(e) => {
              e.stopPropagation();
              onMove(block.uuid, 'down');
            }}
            title="Move layer down"
            aria-label={`Move ${label} down`}
          >
            <span className="text-[10px]" aria-hidden="true">
              ↓
            </span>
          </button>
          <button
            type="button"
            className="p-1 text-slate-400 hover:text-red-600"
            onClick={(e) => {
              e.stopPropagation();
              onRemove(block.uuid);
            }}
            title="Remove layer"
            aria-label={`Remove ${label}`}
          >
            <Icon name="trash" className="w-3 h-3" />
          </button>
        </div>
      </div>

      {hasChildren && !collapsed && renderChildren(block, depth + 1)}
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
  manifest,
}: LayerTreeProps) {
  const [collapsedUuids, setCollapsedUuids] = useState<ReadonlySet<string>>(
    () => new Set()
  );

  const toggleCollapse = (uuid: string) => {
    setCollapsedUuids((prev) => {
      const next = new Set(prev);
      if (next.has(uuid)) {
        next.delete(uuid);
      } else {
        next.add(uuid);
      }
      return next;
    });
  };

  const rootBlocks = useMemo(
    () =>
      blocks
        .filter((b) => !b.parent_uuid)
        .sort((a, b) => a.sort_order - b.sort_order),
    [blocks]
  );

  const renderChildren = (parent: BlockNode, depth: number): ReactNode => {
    const children = (childrenByParent.get(parent.uuid) ?? []).sort(
      (a, b) => a.sort_order - b.sort_order
    );
    return (
      <div>
        {children.map((child) => renderNode(child, depth))}
      </div>
    );
  };

  const renderNode = (block: BlockNode, depth: number): ReactNode => {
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
        depth={depth}
        selectedBlockId={selectedBlockId}
        onSelect={onSelect}
        onRemove={onRemove}
        onMove={onMove}
        canMoveUp={position > 0}
        canMoveDown={position >= 0 && position < siblings.length - 1}
        collapsed={collapsedUuids.has(block.uuid)}
        onToggleCollapse={toggleCollapse}
        renderChildren={renderChildren}
        manifest={manifest}
      />
    );
  };

  return (
    <div className="flex-1 overflow-y-auto p-2.5">
      <div className="flex items-center justify-between px-1.5 pb-2 mb-1 border-b border-slate-100">
        <span className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
          Document Outline
        </span>
        <span className="text-[10px] font-mono text-slate-400">
          {rootBlocks.length} top-level
        </span>
      </div>
      {blocks.length === 0 ? (
        <p className="text-xs text-slate-400 text-center py-8 px-4">
          Your page is empty. Switch to Blocks to add elements to the canvas.
        </p>
      ) : (
        <div className="space-y-0.5">
          {rootBlocks.map((block) => renderNode(block, 0))}
        </div>
      )}
    </div>
  );
}
