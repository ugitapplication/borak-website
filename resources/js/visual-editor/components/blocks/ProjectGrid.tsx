import type { BlockComponentProps } from '../BlockRegistry';

export function ProjectGridBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { columns?: number; project_ids?: number[] };
  const columns = config.columns ?? 3;
  const count = config.project_ids?.length ?? 0;
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="project_grid"
      data-selected={isSelected}
      className={`relative p-6 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {count === 0 ? (
        <p className="text-gray-400 italic text-center py-4">Empty project grid — select projects</p>
      ) : (
        <div className={`grid gap-4`} style={{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }}>
          {Array.from({ length: count }).map((_, i) => (
            <div key={i} className="rounded-lg overflow-hidden border border-gray-200 bg-white">
              <div className="aspect-video bg-gray-200" />
              <div className="p-3">
                <div className="font-semibold text-gray-900 text-sm">Project {i + 1}</div>
                <div className="text-xs text-gray-500 mt-1">Location</div>
              </div>
            </div>
          ))}
        </div>
      )}
    </section>
  );
}