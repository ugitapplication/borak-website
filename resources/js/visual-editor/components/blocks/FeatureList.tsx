import type { BlockComponentProps } from '../BlockRegistry';

export function FeatureListBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { items?: Array<{ title?: string; description?: string }> };
  const items = config.items ?? [];
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="feature_list"
      data-selected={isSelected}
      className={`relative p-6 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {items.length === 0 ? (
        <p className="text-gray-400 italic text-center py-4">Empty feature list — add items</p>
      ) : (
        <ul className="grid grid-cols-1 md:grid-cols-2 gap-3">
          {items.map((item, i) => (
            <li key={i} className="flex items-start gap-2">
              <span className="mt-1 w-2 h-2 rounded-full bg-amber-500 flex-shrink-0" />
              <div>
                <div className="font-semibold text-gray-900">{item.title ?? 'Feature'}</div>
                {item.description && <div className="text-sm text-gray-600">{item.description}</div>}
              </div>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}