import type { BlockComponentProps } from '../BlockRegistry';

export function RichTextBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = (block.config ?? {}) as { content?: string };
  const content = config.content ?? '';

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="rich_text"
      data-selected={isSelected}
      className={`relative p-6 cursor-pointer border-2 transition-all ${
        isSelected ? 'border-blue-500 ring-1 ring-blue-500/40 bg-blue-50/30' : 'border-transparent hover:border-gray-300'
      }`}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); onSelect(block.uuid); } }}
    >
      {content ? (
        <div className="prose prose-sm max-w-none text-gray-800" dangerouslySetInnerHTML={{ __html: content }} />
      ) : (
        <p className="text-gray-400 italic">Empty rich text — click to edit</p>
      )}
    </section>
  );
}