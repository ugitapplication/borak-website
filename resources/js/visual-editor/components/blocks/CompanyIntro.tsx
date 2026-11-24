import type { BlockComponentProps } from '../BlockRegistry';

export function CompanyIntroBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as {
    eyebrow?: string;
    heading?: string;
    body?: string;
    truncate_body?: boolean;
    media_id?: number | null;
    secondary_media_id?: number | null;
    image_label?: string;
    image_caption?: string;
    image_note?: string;
    statement?: string;
    primary_cta_label?: string;
    secondary_cta_label?: string;
  };
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="company_intro"
      data-selected={isSelected}
      className={`relative p-8 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {config.eyebrow && <p className="text-xs font-semibold uppercase tracking-[0.2em] text-gray-500 mb-2">{config.eyebrow}</p>}
      {config.heading && <h2 className="text-2xl font-semibold text-gray-900 mb-3">{config.heading}</h2>}
      {config.body && <div className="text-gray-700 leading-relaxed">{config.body}</div>}
      {config.statement && <p className="mt-4 pl-3 border-l-2 border-amber-700 italic text-gray-800">{config.statement}</p>}
      {config.truncate_body && <p className="mt-2 text-sm text-gray-500">Short preview (mobile only): 3 lines + Read more</p>}
      {config.media_id != null && (
        <p className="mt-3 text-sm text-gray-500">
          Main image #{config.media_id}
          {config.secondary_media_id != null ? ` · second image #${config.secondary_media_id}` : ' · single image'}
          {config.image_label ? ` · label “${config.image_label}”` : ' · no label'}
          {config.image_caption ? ` · caption “${config.image_caption}”` : ''}
          {config.image_note ? ` · note “${config.image_note}”` : ''}
        </p>
      )}
      {(config.primary_cta_label || config.secondary_cta_label) && (
        <p className="mt-3 text-sm font-medium text-gray-900">
          {[config.primary_cta_label, config.secondary_cta_label].filter(Boolean).join(' · ')}
        </p>
      )}
      {!config.heading && !config.body && <p className="text-gray-400 italic">Empty company intro — click to edit</p>}
    </section>
  );
}
