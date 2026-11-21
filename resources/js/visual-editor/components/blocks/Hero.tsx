import type { BlockComponentProps } from '../BlockRegistry';

export function HeroBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { heading?: string; subheading?: string; button_label?: string; image_url?: string };
  const heading = config.heading ?? 'Hero';
  const subheading = config.subheading ?? '';
  const buttonLabel = config.button_label ?? '';
  const imageUrl = config.image_url;

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="hero"
      data-selected={isSelected}
      className={`relative min-h-[260px] flex items-center justify-center overflow-hidden cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40' : 'border-transparent hover:border-gray-300'
      }`}
      style={imageUrl ? { backgroundImage: `url(${imageUrl})`, backgroundSize: 'cover', backgroundPosition: 'center' } : { background: 'linear-gradient(135deg,#1e293b,#0f172a)' }}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      <div className="absolute inset-0 bg-black/40" />
      <div className="relative z-10 text-center px-6 py-10 max-w-3xl">
        <h1 className="text-3xl md:text-5xl font-bold text-white leading-tight">{heading}</h1>
        {subheading && <p className="mt-4 text-lg text-white/80">{subheading}</p>}
        {buttonLabel && (
          <button className="mt-6 px-6 py-3 rounded-md bg-amber-500 text-white font-semibold hover:bg-amber-600 transition">
            {buttonLabel}
          </button>
        )}
      </div>
    </section>
  );
}