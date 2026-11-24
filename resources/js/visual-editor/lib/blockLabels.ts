/**
 * blockLabels — human-readable names for block types.
 *
 * The document payload stores an optional custom `label` per block; when
 * it is empty the UI must never fall back to the raw uuid. Resolution
 * order: custom label → backend manifest label → the static map below →
 * the raw block type. The uuid is never shown as a name anywhere.
 */

import type { BlockManifestEntry, BlockNode } from '@/types/document';

/** Fallback labels for every registered block type. */
export const BLOCK_TYPE_LABELS: Record<string, string> = {
  hero: 'Hero',
  rich_text: 'Rich Text',
  project_grid: 'Project Grid',
  statistics: 'Statistics',
  cta: 'CTA',
  gallery: 'Gallery',
  editorial: 'Editorial',
  company_intro: 'Company Introduction',
  feature_list: 'Feature List',
  leadership_grid: 'Leadership Grid',
  notice: 'Notice',
  heading: 'Heading',
  button: 'Button',
  button_group: 'Button Group',
  list: 'List',
  quote: 'Quote',
  divider: 'Divider',
  spacer: 'Spacer',
  icon: 'Icon',
  image: 'Image',
  video: 'Video',
  map: 'Map',
  section: 'Section',
  columns: 'Columns',
  column: 'Column',
  group: 'Group',
  property_search: 'Property Search',
  mortgage_calculator: 'Mortgage Calculator',
  faq: 'FAQ',
};

/**
 * Human label for a block type, preferring the backend manifest (the
 * registry is the source of truth) and falling back to the static map.
 */
export function blockTypeLabel(
  blockType: string,
  manifest?: BlockManifestEntry[]
): string {
  const entry = manifest?.find((m) => m.type === blockType);
  if (entry?.label) {
    return entry.label;
  }
  return BLOCK_TYPE_LABELS[blockType] ?? blockType;
}

/**
 * Display name for a concrete block: the editor-set custom label when
 * one exists, otherwise the human label for its type. Never a uuid.
 */
export function blockDisplayLabel(
  block: BlockNode,
  manifest?: BlockManifestEntry[]
): string {
  if (block.label && block.label.trim() !== '') {
    return block.label;
  }
  return blockTypeLabel(block.block_type, manifest);
}

/** Preferred display order for the block library groups. */
export const CATEGORY_ORDER = [
  'Real estate',
  'Projects',
  'Content',
  'Media',
  'Layout',
  'Conversion',
];

/**
 * Sort category groups: known categories first in the preferred order,
 * anything else after them in first-seen order.
 */
export function sortCategories(categories: string[]): string[] {
  return [...categories].sort((a, b) => {
    const ai = CATEGORY_ORDER.indexOf(a);
    const bi = CATEGORY_ORDER.indexOf(b);
    if (ai === -1 && bi === -1) {
      return 0;
    }
    if (ai === -1) {
      return 1;
    }
    if (bi === -1) {
      return -1;
    }
    return ai - bi;
  });
}
