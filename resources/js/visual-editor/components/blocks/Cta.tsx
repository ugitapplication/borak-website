/**
 * CTA block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function CtaBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = block.config as { heading?: string; button_label?: string; button_url?: string };

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="cta"
      data-selected={isSelected}
      className={`
        relative p-6 border-2 rounded-lg min-h-[64px] flex items-center justify-center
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
        <h3 className="text-base font-semibold text-gray-900">{config.heading ?? 'CTA'}</h3>
        <p className="text-xs text-gray-500 mt-1">{config.button_label ?? 'Button'}</p>
      </div>
    </section>
  );
}
