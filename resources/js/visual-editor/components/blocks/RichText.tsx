/**
 * Rich Text block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function RichTextBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = block.config as { content?: string };

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="rich_text"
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
        <p className="text-base text-gray-800">{config.content ?? 'Rich text content'}</p>
        <p className="text-xs text-gray-500 mt-2">Rich Text block</p>
      </div>
    </section>
  );
}
