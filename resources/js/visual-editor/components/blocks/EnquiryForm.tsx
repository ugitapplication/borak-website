import type { BlockComponentProps } from '../BlockRegistry';

export function EnquiryFormBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { eyebrow?: string; heading?: string; description?: string; submit_label?: string };
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="enquiry_form"
      data-selected={isSelected}
      className={`relative p-8 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      <div className="grid gap-6 md:grid-cols-2 md:items-start">
        <div>
          {config.eyebrow && <p className="text-xs font-semibold uppercase tracking-widest text-gray-500">{config.eyebrow}</p>}
          <h3 className="text-2xl font-bold text-gray-900">{config.heading ?? 'Enquiry form'}</h3>
          {config.description && <p className="mt-2 text-gray-600">{config.description}</p>}
        </div>
        <div className="border border-gray-200 bg-white p-4">
          <p className="text-sm text-gray-500">Name · Phone · Email · Purpose · Message</p>
          <button className="mt-4 w-full px-6 py-2.5 rounded-md bg-blue-600 text-white font-semibold">
            {config.submit_label ?? 'Send enquiry'}
          </button>
        </div>
      </div>
    </section>
  );
}
