/**
 * Hero block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function HeroBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const heading = (block.config as { heading?: string })?.heading ?? 'Hero';

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="hero"
      data-selected={isSelected}
      className={`
        relative p-8 border-2 rounded-lg min-h-[80px] flex items-center justify-center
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
        <h2 className="text-xl font-semibold text-gray-900">{heading}</h2>
        <p className="text-sm text-gray-500 mt-2">Hero block</p>
      </div>
    </section>
  );
}
