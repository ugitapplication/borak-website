import type { BlockComponentProps } from '../BlockRegistry';

export function CtaBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { heading?: string; body?: string; button_label?: string; button_url?: string };
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="cta"
      data-selected={isSelected}
      className={`relative p-8 text-center cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      <h3 className="text-2xl font-bold text-gray-900">{config.heading ?? 'Call to Action'}</h3>
      {config.body && <p className="mt-2 text-gray-600">{config.body}</p>}
      {config.button_label && (
        <button className="mt-4 px-6 py-2.5 rounded-md bg-blue-600 text-white font-semibold hover:bg-blue-700 transition">
          {config.button_label}
        </button>
      )}
    </section>
  );
}