import type { BlockComponentProps } from '../BlockRegistry';

export function LeadershipGridBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { people?: Array<{ name?: string; role?: string; image_url?: string }> };
  const people = config.people ?? [];
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="leadership_grid"
      data-selected={isSelected}
      className={`relative p-6 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {people.length === 0 ? (
        <p className="text-gray-400 italic text-center py-4">Empty leadership grid — add people</p>
      ) : (
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
          {people.map((p, i) => (
            <div key={i} className="text-center">
              <div className="w-20 h-20 mx-auto rounded-full bg-gray-200 overflow-hidden">
                {p.image_url ? <img src={p.image_url} alt={p.name ?? ''} className="w-full h-full object-cover" /> : null}
              </div>
              <div className="mt-2 font-semibold text-gray-900 text-sm">{p.name ?? 'Name'}</div>
              {p.role && <div className="text-xs text-gray-500">{p.role}</div>}
            </div>
          ))}
        </div>
      )}
    </section>
  );
}