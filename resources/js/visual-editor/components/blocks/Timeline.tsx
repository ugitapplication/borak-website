import type { BlockComponentProps } from '../BlockRegistry';

type TimelineItem = { year?: string; title?: string; description?: string };

export function TimelineBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { heading?: string; intro?: string; items?: TimelineItem[] };
  const items = config.items ?? [];
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="timeline"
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
      {config.intro && <p className="text-gray-700 leading-relaxed mb-4">{config.intro}</p>}
      {items.length > 0 ? (
        <ol className="space-y-3 border-l-2 border-gray-200 pl-4">
          {items.map((item, index) => (
            <li key={index} className="text-gray-700 leading-relaxed">
              {item.year && <span className="font-semibold text-gray-900">{item.year}</span>}
              {item.title && <span> — {item.title}</span>}
              {item.description && <span className="block text-sm text-gray-500">{item.description}</span>}
            </li>
          ))}
        </ol>
      ) : (
        <p className="text-gray-400 italic">Milestones come from the company profile — click to edit</p>
      )}
    </section>
  );
}
