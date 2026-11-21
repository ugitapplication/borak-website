import type { BlockComponentProps } from '../BlockRegistry';

export function StatisticsBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { items?: Array<{ label?: string; value?: string }> };
  const items = config.items ?? [];
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="statistics"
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
        <p className="text-gray-400 italic text-center py-4">Empty statistics — add items</p>
      ) : (
        <div className="grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
          {items.map((item, i) => (
            <div key={i}>
              <div className="text-3xl font-bold text-gray-900">{item.value ?? '0'}</div>
              <div className="text-sm text-gray-500 mt-1">{item.label ?? 'Stat'}</div>
            </div>
          ))}
        </div>
      )}
    </section>
  );
}