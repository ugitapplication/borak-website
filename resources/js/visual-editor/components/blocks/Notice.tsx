/**
 * Notice block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function NoticeBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = block.config as { heading?: string };

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="notice"
      data-selected={isSelected}
      className={`
        relative p-6 border-2 border-dashed rounded-lg min-h-[64px] flex items-center justify-center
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
        <p className="text-base text-gray-700">{config.heading ?? 'Notice'}</p>
        <p className="text-xs text-gray-500 mt-2">Notice block</p>
      </div>
    </section>
  );
}
