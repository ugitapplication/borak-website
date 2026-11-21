/**
 * Statistics block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function StatisticsBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = block.config as { items?: Array<{ label?: string; value?: string }> };
  const items = config.items ?? [];

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="statistics"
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
        <p className="text-sm font-semibold text-gray-900">Statistics ({items.length})</p>
        <div className="flex justify-center gap-4 text-xs">
          {items.slice(0, 3).map((item, i) => (
            <div key={i} className="text-center">
              <div className="text-xs font-bold text-gray-900">{item.value ?? '0'}</div>
              <div className="text-[10px] text-gray-500">{item.label ?? 'Stat'}</div>
            </div>
          ))}
        </div>
        <p className="text-[10px] text-gray-400 mt-1">Statistics block</p>
      </div>
    </section>
  );
}
