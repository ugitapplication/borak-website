/**
 * Project Grid block component for the Visual Editor canvas.
 */

import type { BlockComponentProps } from '../BlockRegistry';

export function ProjectGridBlock({ block, isSelected, onSelect }: BlockComponentProps) {
  const config = block.config as { project_ids?: number[]; columns?: number };
  const count = config.project_ids?.length ?? 0;

  return (
    <section
      data-block-uuid={block.uuid}
      data-block-type="project_grid"
      data-selected={isSelected}
      className={`
        relative p-6 border-2 rounded-lg min-h-[96px] flex items-center justify-center
        ${isSelected ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-transparent hover:border-gray-300'}
      `}
      onClick={() => onSelect(block.uuid)}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          onSelect(block.uuid);
        }
      }}
    >
      <div className="text-center space-y-1">
        <p className="text-sm font-semibold text-gray-900">Project Grid ({count})</p>
        <p className="text-xs text-gray-500">{config.columns ?? 3} columns</p>
        <p className="text-[10px] text-gray-400 mt-1">Project Grid block</p>
      </div>
    </section>
  );
}
