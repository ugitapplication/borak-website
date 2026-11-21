/**
 * Fallback block component for unknown or unsupported block types.
 * Renders fail-closed — nothing executable, just a placeholder.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function UnknownBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type={block.block_type}
      data-selected={isSelected}
      className={`
        relative p-6 border-2 border-dashed border-gray-400 rounded-lg min-h-[64px]
        flex items-center justify-center bg-gray-50
        ${isSelected ? 'border-blue-500 bg-blue-50 shadow-sm' : ''}
      `}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          onSelect(block.uuid);
        }
      }}
    >
      <div className="text-center">
        <p className="text-sm text-gray-500 font-mono">{block.block_type}</p>
        <p className="text-[10px] text-gray-400 mt-1">Unsupported block type</p>
      </div>
    </section>
  );
}
