/**
 * Editorial block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function EditorialBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = block.config as { heading?: string };

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="editorial"
      data-selected={isSelected}
      className={`
        relative p-6 border-2 rounded-lg min-h-[80px] flex items-center justify-center
        ${isSelected ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-transparent hover:border-gray-300'}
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
        <p className="text-base text-gray-800 italic">{config.heading ?? 'Editorial content'}</p>
        <p className="text-xs text-gray-500 mt-2">Editorial block</p>
      </div>
    </section>
  );
}
