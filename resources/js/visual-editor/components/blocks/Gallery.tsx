import type { BlockComponentProps } from '../BlockRegistry';

export function GalleryBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { images?: Array<{ url?: string; alt?: string }> };
  const images = config.images ?? [];
  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="gallery"
      data-selected={isSelected}
      className={`relative p-4 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {images.length === 0 ? (
        <p className="text-gray-400 italic text-center py-8">Empty gallery — add images</p>
      ) : (
        <div className="grid grid-cols-3 gap-2">
          {images.map((img, i) => (
            <div key={i} className="aspect-square bg-gray-200 rounded overflow-hidden">
              {img.url ? (
                <img src={img.url} alt={img.alt ?? ''} className="w-full h-full object-cover" />
              ) : (
                <div className="w-full h-full flex items-center justify-center text-gray-400 text-xs">No image</div>
              )}
            </div>
          ))}
        </div>
      )}
    </section>
  );
}