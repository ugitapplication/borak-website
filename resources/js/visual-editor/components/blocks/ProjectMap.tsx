import type { BlockComponentProps } from '../BlockRegistry';

export function ProjectMapBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { eyebrow?: string; heading?: string; intro?: string };
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="project_map"
      data-selected={isSelected}
      className={`relative p-8 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {config.eyebrow && <p className="text-xs font-semibold uppercase tracking-widest text-gray-500">{config.eyebrow}</p>}
      <h3 className="text-2xl font-bold text-gray-900">{config.heading ?? 'Project map'}</h3>
      {config.intro && <p className="mt-2 text-gray-600">{config.intro}</p>}
      <div className="mt-4 flex h-40 items-center justify-center border border-dashed border-gray-300 bg-gray-50 text-sm text-gray-500">
        Google Map — every published project with coordinates appears as a pin
      </div>
    </section>
  );
}
