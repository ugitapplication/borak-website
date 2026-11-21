import type { BlockComponentProps } from '../BlockRegistry';

export function EditorialBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { heading?: string; body?: string };
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="editorial"
      data-selected={isSelected}
      className={`relative p-8 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {config.heading && <h2 className="text-2xl font-semibold text-gray-900 mb-3">{config.heading}</h2>}
      {config.body && <div className="text-gray-700 leading-relaxed">{config.body}</div>}
      {!config.heading && !config.body && <p className="text-gray-400 italic">Empty editorial — click to edit</p>}
    </section>
  );
}