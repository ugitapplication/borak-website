/**
 * Feature List block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function FeatureListBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = block.config as { items?: Array<{ label?: string }> };
  const items = config.items ?? [];

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="feature_list"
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
        <p className="text-sm font-semibold text-gray-900">Features ({items.length})</p>
        <ul className="flex justify-center gap-2 text-xs">
          {items.slice(0, 3).map((item, i) => (
            <li key={i} className="px-2 py-1 bg-gray-100 rounded text-gray-700">
              {item.label ?? 'Feature'}
            </li>
          ))}
        </ul>
        <p className="text-[10px] text-gray-400 mt-1">Feature List block</p>
      </div>
    </section>
  );
}
