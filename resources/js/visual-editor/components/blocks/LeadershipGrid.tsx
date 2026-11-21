/**
 * Leadership Grid block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function LeadershipGridBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="leadership_grid"
      data-selected={isSelected}
      className={`
        relative p-6 border-2 rounded-lg min-h-[96px] flex items-center justify-center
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
      <div className="text-center space-y-1">
        <p className="text-sm font-semibold text-gray-900">Leadership Grid</p>
        <div className="flex justify-center gap-2">
          {[1, 2, 3].map((i) => (
            <div key={i} className="w-8 h-8 rounded-full bg-gray-200" />
          ))}
        </div>
        <p className="text-[10px] text-gray-400 mt-1">Leadership Grid block</p>
      </div>
    </section>
  );
}
