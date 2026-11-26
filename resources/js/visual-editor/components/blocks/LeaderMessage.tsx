import type { BlockComponentProps } from '../BlockRegistry';

export function LeaderMessageBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { photo_side?: string; anchor_id?: string };
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="leader_message"
      data-selected={isSelected}
      className={`relative p-8 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      <div className={`flex gap-6 ${config.photo_side === 'right' ? 'flex-row-reverse' : ''}`}>
        <div className="flex h-40 w-32 shrink-0 items-center justify-center border border-dashed border-gray-300 bg-gray-50 text-xs text-gray-500">
          Portrait
        </div>
        <div>
          <p className="text-xs font-semibold uppercase tracking-widest text-gray-500">Leader message</p>
          <h3 className="mt-1 text-2xl font-bold text-gray-900">Full message from the chosen leader</h3>
          <p className="mt-2 text-gray-600">
            Name, photo, quote and message text come from the person&rsquo;s record under People.
          </p>
          {config.anchor_id && <p className="mt-2 text-xs text-gray-400">Anchor: #{config.anchor_id}</p>}
        </div>
      </div>
    </section>
  );
}
