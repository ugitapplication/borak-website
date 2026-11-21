/**
 * Property inspector field schemas for each supported block type.
 *
 * Mirrors the backend block `rules()` and `defaultConfig()` — the Laravel
 * BlockRegistry remains the authoritative source for validation. These
 * schemas describe how each configurable property should be presented in
 * the editor inspector.
 */

import type { PropertyField } from '@/types/document';

/**
 * Shared field definitions reused across block types.
 * Typed as a concrete object so TypeScript can validate each field.
 */
const SHARED = {
  eyebrow: {
    key: 'eyebrow',
    label: 'Eyebrow',
    type: 'text' as const,
    placeholder: 'Eyebrow text',
    maxLength: 120,
    section: 'Content',
    description: 'Small uppercase label above the heading.',
  } satisfies PropertyField,
  heading: {
    key: 'heading',
    label: 'Heading',
    type: 'text' as const,
    placeholder: 'Heading',
    required: true,
    maxLength: 180,
    section: 'Content',
  } satisfies PropertyField,
  description: {
    key: 'description',
    label: 'Description',
    type: 'textarea' as const,
    rows: 2,
    maxLength: 300,
    section: 'Content',
  } satisfies PropertyField,
  cta_label: {
    key: 'cta_label',
    label: 'Button label',
    type: 'text' as const,
    placeholder: 'Button label',
    maxLength: 60,
    section: 'Call to Action',
  } satisfies PropertyField,
  cta_url: {
    key: 'cta_url',
    label: 'Button URL',
    type: 'text' as const,
    placeholder: 'https://example.com/contact',
    maxLength: 255,
    section: 'Call to Action',
    description: 'http(s), mailto, tel, or a root-relative path.',
  } satisfies PropertyField,
  align: {
    key: 'align',
    label: 'Alignment',
    type: 'select' as const,
    options: [
      { label: 'Left', value: 'left' },
      { label: 'Center', value: 'center' },
    ],
    section: 'Layout',
  } satisfies PropertyField,
  media_position: {
    key: 'media_position',
    label: 'Image position',
    type: 'select' as const,
    options: [
      { label: 'Right', value: 'right' },
      { label: 'Left', value: 'left' },
    ],
    section: 'Layout',
  } satisfies PropertyField,
  tone: {
    key: 'tone',
    label: 'Tone',
    type: 'select' as const,
    options: [
      { label: 'Brass', value: 'brass' },
      { label: 'Information', value: 'info' },
      { label: 'Dark', value: 'dark' },
    ],
    section: 'Style',
  } satisfies PropertyField,
  columns: {
    key: 'columns',
    label: 'Columns',
    type: 'select' as const,
    options: [
      { label: '2 columns', value: 2 },
      { label: '3 columns', value: 3 },
      { label: '4 columns', value: 4 },
    ],
    section: 'Layout',
  } satisfies PropertyField,
  limit: {
    key: 'limit',
    label: 'Maximum items',
    type: 'number' as const,
    min: 1,
    max: 12,
    step: 1,
    section: 'Layout',
  } satisfies PropertyField,
  show_excerpt: {
    key: 'show_excerpt',
    label: 'Show project summary',
    type: 'toggle' as const,
    section: 'Layout',
  } satisfies PropertyField,
  show_link: {
    key: 'show_link',
    label: 'Link to full page',
    type: 'toggle' as const,
    section: 'Layout',
  } satisfies PropertyField,
  media_id: {
    key: 'media_id',
    label: 'Media ID',
    type: 'media' as const,
    placeholder: 'Public image ID',
    section: 'Media',
    description: 'Enter a public Media Library image ID.',
  } satisfies PropertyField,
  background_media_id: {
    key: 'background_media_id',
    label: 'Background image ID',
    type: 'media' as const,
    placeholder: 'Public image ID',
    section: 'Media',
    description: 'Enter a public Media Library image ID.',
  } satisfies PropertyField,
};

export const PROPERTY_SCHEMAS: Record<string, PropertyField[]> = {
  hero: [
    SHARED.eyebrow,
    SHARED.heading,
    SHARED.description,
    SHARED.background_media_id,
    SHARED.cta_label,
    SHARED.cta_url,
    SHARED.align,
  ],
  rich_text: [
    {
      key: 'content',
      label: 'Content',
      type: 'textarea',
      rows: 8,
      maxLength: 200000,
      section: 'Content',
      description: 'Formatted body copy. Images reference the Media Library.',
    },
  ],
  project_grid: [
    {
      key: 'project_ids',
      label: 'Project IDs',
      type: 'text',
      placeholder: '1, 2, 3',
      section: 'Content',
      description: 'Comma-separated published project IDs.',
    },
    SHARED.columns,
    {
      key: 'limit',
      label: 'Maximum projects',
      type: 'number',
      min: 1,
      max: 12,
      step: 1,
      section: 'Layout',
    },
    SHARED.show_excerpt,
  ],
  statistics: [
    {
      key: 'items',
      label: 'Statistics items',
      type: 'text',
      placeholder: '[{ "label": "Revenue", "value": "1,200+" }]',
      section: 'Content',
      description: 'JSON array of { label, value, description } items (max 6).',
      maxLength: 2000,
    },
  ],
  cta: [
    SHARED.heading,
    SHARED.description,
    SHARED.cta_label,
    SHARED.cta_url,
  ],
  gallery: [
    {
      key: 'images',
      label: 'Image IDs',
      type: 'text',
      placeholder: '1, 2, 3',
      section: 'Media',
      description: 'Comma-separated public Media Library image IDs (max 24).',
      maxLength: 200,
    },
    {
      key: 'columns',
      label: 'Columns',
      type: 'select',
      options: [
        { label: '2 columns', value: 2 },
        { label: '3 columns', value: 3 },
        { label: '4 columns', value: 4 },
      ],
      section: 'Layout',
    },
    {
      key: 'aspect',
      label: 'Image shape',
      type: 'select',
      options: [
        { label: 'Landscape (4:3)', value: 'landscape' },
        { label: 'Square (1:1)', value: 'square' },
        { label: 'Portrait (3:4)', value: 'portrait' },
      ],
      section: 'Layout',
    },
  ],
  editorial: [
    SHARED.eyebrow,
    SHARED.heading,
    {
      key: 'body',
      label: 'Body',
      type: 'textarea',
      rows: 8,
      maxLength: 200000,
      section: 'Content',
      description: 'Formatted body copy. Images reference the Media Library.',
    },
    SHARED.media_id,
    SHARED.media_position,
    SHARED.tone,
    {
      key: 'cta_label',
      label: 'Link label',
      type: 'text',
      placeholder: 'Link label',
      maxLength: 60,
      section: 'Call to Action',
    },
    {
      key: 'cta_url',
      label: 'Link URL',
      type: 'text',
      placeholder: 'https://example.com/contact',
      maxLength: 255,
      section: 'Call to Action',
      description: 'http(s), mailto, tel, or a root-relative path.',
    },
  ],
  feature_list: [
    SHARED.eyebrow,
    SHARED.heading,
    {
      key: 'intro',
      label: 'Introduction',
      type: 'textarea',
      rows: 2,
      maxLength: 600,
      section: 'Content',
    },
    {
      key: 'items',
      label: 'Feature items',
      type: 'text',
      placeholder: '[{ "title": "Speed", "description": "Fast delivery" }]',
      section: 'Content',
      description: 'JSON array of { title, description } items (max 8).',
      maxLength: 2000,
    },
    {
      key: 'columns',
      label: 'Columns',
      type: 'select',
      options: [
        { label: '2 columns', value: 2 },
        { label: '3 columns', value: 3 },
      ],
      section: 'Layout',
    },
  ],
  leadership_grid: [
    SHARED.eyebrow,
    SHARED.heading,
    {
      key: 'intro',
      label: 'Introduction',
      type: 'textarea',
      rows: 2,
      maxLength: 600,
      section: 'Content',
    },
    {
      key: 'type',
      label: 'Leadership group',
      type: 'select',
      options: [
        { label: 'All published people', value: 'all' },
      ],
      section: 'Content',
    },
    {
      key: 'limit',
      label: 'Maximum people',
      type: 'number',
      min: 1,
      max: 12,
      step: 1,
      section: 'Layout',
    },
    SHARED.show_link,
  ],
  notice: [
    SHARED.eyebrow,
    {
      key: 'body',
      label: 'Body',
      type: 'textarea',
      rows: 3,
      maxLength: 600,
      section: 'Content',
    },
    SHARED.tone,
    {
      key: 'cta_label',
      label: 'Link label',
      type: 'text',
      placeholder: 'Link label',
      maxLength: 60,
      section: 'Call to Action',
    },
    {
      key: 'cta_url',
      label: 'Link URL',
      type: 'text',
      placeholder: 'https://example.com/contact',
      maxLength: 255,
      section: 'Call to Action',
      description: 'http(s), mailto, tel, or a root-relative path.',
    },
  ],
};

/**
 * Blocks with no editable properties beyond the common administrative fields.
 */
export const READ_ONLY_BLOCK_TYPES: string[] = [];

/**
 * Returns the property fields for a block type, or an empty array if the
 * block has no editable properties.
 */
export function getPropertyFields(blockType: string): PropertyField[] {
  return PROPERTY_SCHEMAS[blockType] ?? [];
}

/**
 * Returns the sections for a block type's property fields, in order.
 */
export function getPropertySections(blockType: string): string[] {
  const fields = getPropertyFields(blockType);
  const seen = new Set<string>();
  const sections: string[] = [];

  for (const field of fields) {
    if (field.section && !seen.has(field.section)) {
      seen.add(field.section);
      sections.push(field.section);
    }
  }

  return sections;
}

/**
 * Returns the fields for a given section.
 */
export function getFieldsForSection(
  blockType: string,
  section: string
): PropertyField[] {
  return getPropertyFields(blockType).filter((f) => f.section === section);
}
