/**
 * Canvas — center panel of the Visual Editor.
 *
 * Renders the document's block tree using the block component registry.
 * Supports block selection, hover states, nested container boundaries,
 * drag-and-drop reordering, and viewport-aware canvas sizing.
 */

import {
  DndContext,
  closestCenter,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import {
  SortableContext,
  verticalListSortingStrategy,
  useSortable,
} from '@dnd-kit/sortable';
import { Children, useCallback, useEffect, useRef } from 'react';
import type { BlockNode } from '@/types/document';
import { getBlockComponent } from './BlockRegistry';
import { UnknownBlock } from './blocks/Unknown';
import './blocks/index'; // registers block components

interface CanvasProps {
  blocks: BlockNode[];
  selectedBlockId: string | null;
  onSelect: (uuid: string) => void;
  onRemoveBlock: (uuid: string) => void;
  onUpdateConfig: (uuid: string, config: BlockNode['config']) => void;
  onUpdateDesign: (uuid: string, design: BlockNode['design']) => void;
  onReorder: (blocks: BlockNode[]) => void;
  canvasWidth: number;
  isLoading: boolean;
  error: string | null;
  selectedBlockRef: React.RefObject<HTMLDivElement | null>;
}

interface CanvasBlockProps {
  block: BlockNode;
  isSelected: boolean;
  children: React.ReactNode;
  onSelect: (uuid: string) => void;
  onRemove: (uuid: string) => void;
  onUpdateConfig: (uuid: string, config: BlockNode['config']) => void;
  onUpdateDesign: (uuid: string, design: BlockNode['design']) => void;
}

const CANVAS_BLOCK = 'canvas-block';

function CanvasBlock({
  block,
  isSelected,
  children,
  onSelect,
  onRemove,
  onUpdateConfig,
  onUpdateDesign,
}: CanvasBlockProps) {
  const { isDragging, setNodeRef, listeners } = useSortable({
    id: block.uuid,
    data: {
      blockType: block.block_type,
      parentUuid: block.parent_uuid,
      sortable: CANVAS_BLOCK,
    },
  });

  const BlockComponent = getBlockComponent(block.block_type) ?? UnknownBlock;

  const hasChildren = Children.count(children) > 0;

  return (
    <div
      ref={setNodeRef}
      {...listeners}
      data-block-uuid={block.uuid}
      data-selected={isSelected}
      data-dragging={isDragging}
      className={`
        relative mb-2 rounded-lg border transition-all duration-150 overflow-hidden
        ${isDragging ? 'opacity-50 scale-95' : ''}
        ${isSelected
          ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500/50'
          : 'border-transparent hover:border-gray-300'}
      `}
    >
      <div
        className={`
          flex items-center justify-between px-3 py-2 bg-white border-b border-gray-100
          ${isSelected ? 'bg-blue-50/50' : 'hover:bg-gray-50'}
        `}
        onClick={(e) => {
          e.stopPropagation();
          onSelect(block.uuid);
        }}
      >
        <span className="text-[10px] font-medium text-gray-400 uppercase tracking-wider">
          {block.block_type}
        </span>
        <button
          type="button"
          className="p-1 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded"
          onClick={(e) => {
            e.stopPropagation();
            onRemove(block.uuid);
          }}
          title="Remove block"
          aria-label="Remove block"
        >
          <span className="text-[10px]">×</span>
        </button>
      </div>
      <div
        className="px-3 py-2"
        onClick={(e) => {
          e.stopPropagation();
          onSelect(block.uuid);
        }}
      >
        <BlockComponent
          block={block}
          isSelected={isSelected}
          onSelect={onSelect}
          onUpdateConfig={onUpdateConfig}
          onUpdateDesign={onUpdateDesign}
        />
      </div>
      {hasChildren && (
        <div
          className={`ml-4 border-l-2 ${
            isSelected ? 'border-blue-300' : 'border-gray-200'
          } pl-2`}
        >
          {children}
        </div>
      )}
    </div>
  );
}

function renderBlockTree(
  blocks: BlockNode[],
  selectedBlockId: string | null,
  onSelect: (uuid: string) => void,
  onRemove: (uuid: string) => void,
  onUpdateConfig: (uuid: string, config: BlockNode['config']) => void,
  onUpdateDesign: (uuid: string, design: BlockNode['design']) => void,
  depth = 0
): React.ReactNode {
  return (
    <div className="space-y-2">
      {blocks.map((block) => {
        const childrenBlocks = blocks.filter((b) => b.parent_uuid === block.uuid);
        const isSelected = block.uuid === selectedBlockId;

        return (
          <CanvasBlock
            key={block.uuid}
            block={block}
            isSelected={isSelected}
            onSelect={onSelect}
            onRemove={onRemove}
            onUpdateConfig={onUpdateConfig}
            onUpdateDesign={onUpdateDesign}
          >
            {renderBlockTree(
              childrenBlocks,
              selectedBlockId,
              onSelect,
              onRemove,
              onUpdateConfig,
              onUpdateDesign,
              depth + 1
            )}
          </CanvasBlock>
        );
      })}
      {blocks.length === 0 && depth === 0 && (
        <div className="w-full py-4 border border-dashed border-gray-300 rounded-lg text-center text-sm text-gray-400">
          Empty canvas — use the toolbar to add a block
        </div>
      )}
    </div>
  );
}

export function Canvas({
  blocks,
  selectedBlockId,
  onSelect,
  onRemoveBlock,
  onUpdateConfig,
  onUpdateDesign,
  onReorder,
  canvasWidth,
  isLoading,
  error,
  selectedBlockRef,
}: CanvasProps) {
  const sensors = useSensors(
    useSensor(PointerSensor),
    useSensor(KeyboardSensor)
  );

  const dndRef = useRef<HTMLDivElement>(null);

  // Scroll the selected block into view when selection changes.
  // Called unconditionally every render — hooks must not be gated behind
  // early returns, or React's hook order is violated (error #310).
  useEffect(() => {
    if (selectedBlockId && selectedBlockRef.current) {
      const blockEl = selectedBlockRef.current.querySelector(
        `[data-block-uuid="${selectedBlockId}"]`
      );
      blockEl?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }
  }, [selectedBlockId, selectedBlockRef]);

  const validateDrop = useCallback(
    (activeId: string, overId: string): boolean => {
      if (!overId || overId === activeId) return false;

      const activeBlock = blocks.find((b) => b.uuid === activeId);
      const overBlock = blocks.find((b) => b.uuid === overId);
      if (!activeBlock || !overBlock) return false;

      // Prevent self-parenting: a block cannot be moved under itself.
      // Since we only reorder siblings (not nest), this is mostly about
      // ensuring we don't create circular references.
      return true;
    },
    [blocks]
  );

  if (isLoading) {
    return (
      <div className="flex h-full flex-col items-center justify-center text-gray-500">
        Loading document…
      </div>
    );
  }

  if (error) {
    return (
      <div className="flex h-full flex-col items-center justify-center p-6 text-center text-red-600">
        <p className="text-sm">{error}</p>
      </div>
    );
  }

  return (
    <DndContext
      sensors={sensors}
      collisionDetection={closestCenter}
      onDragStart={(event) => {
        // Drag start tracked for potential VE-4 reorder visual feedback.
        void event;
      }}
      onDragOver={() => {
        // Drag over tracked for potential VE-4 reorder visual feedback.
      }}
      onDragEnd={(event) => {
        const activeId = event.active.id as string;
        const overId = event.over?.id as string | undefined;

        if (!overId || overId === activeId) return;

        if (!validateDrop(activeId, overId)) return;

        const activeBlock = blocks.find((b) => b.uuid === activeId);
        const overBlock = blocks.find((b) => b.uuid === overId);
        if (!activeBlock || !overBlock) return;

        // Reorder: move active block to be a sibling after the over block.
        // Since no blocks are containers in the current schema, we do not
        // support nesting. Parent remains unchanged for root blocks.
        const newBlocks = [...blocks];
        const activeIndex = newBlocks.findIndex((b) => b.uuid === activeId);
        const overIndex = newBlocks.findIndex((b) => b.uuid === overId);

        if (activeIndex === -1 || overIndex === -1) return;

        const [removed] = newBlocks.splice(activeIndex, 1);
        newBlocks.splice(overIndex, 0, removed);

        onReorder(newBlocks);
      }}
    >
      <div
        ref={dndRef}
        className={`h-full overflow-y-auto p-4 bg-gray-50 min-h-full`}
        style={{ maxWidth: canvasWidth }}
      >
        <SortableContext
          items={blocks.map((b) => b.uuid)}
          strategy={verticalListSortingStrategy}
        >
          <div className="mx-auto space-y-2">
            {renderBlockTree(
              blocks.filter((b) => !b.parent_uuid),
              selectedBlockId,
              onSelect,
              onRemoveBlock,
              onUpdateConfig,
              onUpdateDesign
            )}
          </div>
        </SortableContext>
      </div>
    </DndContext>
  );
}
