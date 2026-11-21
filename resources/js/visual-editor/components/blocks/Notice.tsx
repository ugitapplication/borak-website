import type { BlockComponentProps } from '../BlockRegistry';

export function NoticeBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { heading?: string; body?: string; tone?: string };
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="notice"
      data-selected={isSelected}
      className={`relative p-4 rounded-md border-l-4 cursor-pointer transition-all ${
        config.tone === 'warning' ? 'bg-amber-50 border-amber-500' : 'bg-blue-50 border-blue-500'
      } ${isSelected ? 'ring-1 ring-blue-500/40' : ''}`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {config.heading && <div className="font-semibold text-gray-900">{config.heading}</div>}
      {config.body && <div className="text-sm text-gray-700 mt-1">{config.body}</div>}
      {!config.heading && !config.body && <p className="text-gray-400 italic">Empty notice — click to edit</p>}
    </section>
  );
}