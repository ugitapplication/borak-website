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
  // Full alignment set for blocks whose PHP rules allow right alignment
  // (heading, button, button_group, image). Hero stays left/center only.
  align_full: {
    key: 'align',
    label: 'Alignment',
    type: 'select' as const,
    options: [
      { label: 'Left', value: 'left' },
      { label: 'Center', value: 'center' },
      { label: 'Right', value: 'right' },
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
      { label: 'Brand', value: 'brand' },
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
    {
      key: 'description',
      label: 'Description',
      type: 'textarea',
      rows: 3,
      maxLength: 500,
      section: 'Content',
    },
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
      required: true,
      maxLength: 200000,
      section: 'Content',
      description: 'Formatted body copy. Images reference the Media Library.',
    },
  ],
  project_grid: [
    {
      key: 'project_ids',
      label: 'Projects',
      type: 'entity',
      entityType: 'project',
      multiple: true,
      required: true,
      max: 12,
      section: 'Content',
      description: 'Search and pick published projects (up to 12).',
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
    // CTA heading/button fields are required with max:160 on the heading —
    // the shared (nullable, max:180) fields do not match this block's PHP.
    {
      key: 'heading',
      label: 'Heading',
      type: 'text',
      placeholder: 'Heading',
      required: true,
      maxLength: 160,
      section: 'Content',
    },
    SHARED.description,
    {
      key: 'button_label',
      label: 'Button label',
      type: 'text',
      placeholder: 'Button label',
      required: true,
      maxLength: 60,
      section: 'Call to Action',
    },
    {
      key: 'button_url',
      label: 'Button URL',
      type: 'text',
      placeholder: 'https://example.com/contact',
      required: true,
      maxLength: 255,
      section: 'Call to Action',
      description: 'http(s), mailto, tel, or a root-relative path.',
    },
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
      required: true,
      maxLength: 200000,
      section: 'Content',
      description: 'Formatted body copy. Images reference the Media Library.',
    },
    SHARED.media_id,
    SHARED.media_position,
    // Editorial tone is default/subtle/dark in PHP — not the brand/info/dark
    // set the notice block uses.
    {
      key: 'tone',
      label: 'Tone',
      type: 'select',
      options: [
        { label: 'Default', value: 'default' },
        { label: 'Subtle', value: 'subtle' },
        { label: 'Dark', value: 'dark' },
      ],
      section: 'Style',
    },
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
  company_intro: [
    SHARED.eyebrow,
    SHARED.heading,
    {
      key: 'body',
      label: 'Body',
      type: 'textarea',
      rows: 8,
      required: true,
      maxLength: 200000,
      section: 'Content',
      description: 'Formatted body copy. Images reference the Media Library.',
    },
    {
      key: 'truncate_body',
      label: 'Short preview with Read more',
      type: 'toggle' as const,
      section: 'Content',
      description: 'On mobile, show the first 3 lines with a “Read more” button that expands the full text. Desktop always shows the full text. Off shows the full text everywhere.',
    },
    {
      key: 'statement',
      label: 'Statement line',
      type: 'textarea',
      rows: 3,
      maxLength: 300,
      section: 'Content',
      description: 'Italic serif line between the copy and the links, with a gold rule. Leave empty to hide it.',
    },
    {
      key: 'media_id',
      label: 'Main image ID',
      type: 'media' as const,
      placeholder: 'Public image ID',
      section: 'Media',
      description: 'Enter a public Media Library image ID.',
    },
    {
      key: 'secondary_media_id',
      label: 'Second image ID',
      type: 'media' as const,
      placeholder: 'Public image ID',
      section: 'Media',
      description: 'Optional: overlaps the main image at the bottom-right. Leave empty for a single image.',
    },
    {
      key: 'image_label',
      label: 'Label on the main image',
      type: 'text',
      placeholder: 'Est. 1991 · Dhaka',
      maxLength: 60,
      section: 'Media',
      description: 'Overlaps the top-left corner of the main image. Leave empty to hide it.',
    },
    {
      key: 'image_caption',
      label: 'Caption inside the main image',
      type: 'text',
      placeholder: 'Illustrative study',
      maxLength: 120,
      section: 'Media',
      description: 'Small white capitals at the bottom-left of the main image. Leave empty to hide it.',
    },
    {
      key: 'image_note',
      label: 'Note below the main image',
      type: 'text',
      placeholder: 'Illustrative imagery · Not a specific Borak development',
      maxLength: 200,
      section: 'Media',
      description: 'Shown below the image with a short gold rule. Clear it once real photos replace the dummy images.',
    },
    {
      key: 'primary_cta_label',
      label: 'First link label',
      type: 'text',
      placeholder: 'Read our story',
      maxLength: 60,
      section: 'Call to Action',
    },
    {
      key: 'primary_cta_url',
      label: 'First link URL',
      type: 'text',
      placeholder: '/company',
      maxLength: 255,
      section: 'Call to Action',
      description: 'http(s), mailto, tel, or a root-relative path.',
    },
    {
      key: 'secondary_cta_label',
      label: 'Second link label',
      type: 'text',
      placeholder: 'Speak with our team',
      maxLength: 60,
      section: 'Call to Action',
    },
    {
      key: 'secondary_cta_url',
      label: 'Second link URL',
      type: 'text',
      placeholder: '/contact',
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
      placeholder: '[{ "title": "Speed", "description": "Fast delivery", "image_media_id": null, "link_label": null, "link_url": null }]',
      section: 'Content',
      description: 'JSON array of { title, description, image_media_id, link_label, link_url } items (max 8).',
      maxLength: 4000,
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
        { label: 'Board of Directors', value: 'board' },
        { label: 'Executive Management', value: 'executive' },
        { label: 'Advisor', value: 'advisor' },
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
      required: true,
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
  // --- Phase 3 blocks (mirrors the PHP block rules) ---
  // Array-of-object fields (buttons, list items, FAQ items) use the same
  // JSON-text presentation as the existing statistics / feature_list items:
  // there is no repeater field type in the inspector yet.
  heading: [
    {
      key: 'text',
      label: 'Heading text',
      type: 'text',
      placeholder: 'Find a home built to last',
      required: true,
      maxLength: 180,
      section: 'Content',
    },
    {
      key: 'level',
      label: 'Heading level',
      type: 'select',
      options: [
        { label: 'Heading 2', value: 'h2' },
        { label: 'Heading 3', value: 'h3' },
        { label: 'Heading 4', value: 'h4' },
      ],
      section: 'Content',
    },
    SHARED.align_full,
  ],
  button: [
    {
      key: 'label',
      label: 'Button label',
      type: 'text',
      placeholder: 'Button label',
      required: true,
      maxLength: 60,
      section: 'Call to Action',
    },
    {
      key: 'url',
      label: 'Button URL',
      type: 'text',
      placeholder: 'https://example.com/contact',
      required: true,
      maxLength: 255,
      section: 'Call to Action',
      description: 'http(s), mailto, tel, or a root-relative path.',
    },
    {
      key: 'variant',
      label: 'Style',
      type: 'select',
      options: [
        { label: 'Primary', value: 'primary' },
        { label: 'Secondary', value: 'secondary' },
        { label: 'Outline', value: 'outline' },
      ],
      section: 'Layout',
    },
    SHARED.align_full,
  ],
  button_group: [
    {
      key: 'buttons',
      label: 'Buttons',
      type: 'text',
      placeholder: '[{ "label": "View projects", "url": "/projects" }]',
      section: 'Call to Action',
      description: 'JSON array of { label, url } buttons (1–3).',
      maxLength: 2000,
    },
    SHARED.align_full,
  ],
  list: [
    {
      key: 'items',
      label: 'List items',
      type: 'text',
      placeholder: '["First item", "Second item"]',
      section: 'Content',
      description: 'JSON array of text items (1–20).',
      maxLength: 4000,
    },
    {
      key: 'style',
      label: 'List style',
      type: 'select',
      options: [
        { label: 'Bullets', value: 'bullet' },
        { label: 'Numbers', value: 'number' },
        { label: 'Check marks', value: 'check' },
      ],
      section: 'Layout',
    },
  ],
  quote: [
    {
      key: 'text',
      label: 'Quote',
      type: 'textarea',
      rows: 3,
      required: true,
      maxLength: 600,
      section: 'Content',
    },
    {
      key: 'attribution',
      label: 'Attribution',
      type: 'text',
      placeholder: 'Who said it',
      maxLength: 120,
      section: 'Content',
    },
    {
      key: 'cite_url',
      label: 'Source URL',
      type: 'text',
      placeholder: 'https://example.com/source',
      maxLength: 255,
      section: 'Content',
      description: 'Optional link to the source of the quote.',
    },
  ],
  divider: [
    {
      key: 'spacing',
      label: 'Spacing',
      type: 'select',
      options: [
        { label: 'Small', value: 'small' },
        { label: 'Medium', value: 'medium' },
        { label: 'Large', value: 'large' },
      ],
      section: 'Layout',
    },
  ],
  spacer: [
    {
      key: 'height',
      label: 'Height (px)',
      type: 'number',
      min: 8,
      max: 160,
      step: 8,
      required: true,
      section: 'Layout',
    },
  ],
  icon: [
    {
      key: 'icon',
      label: 'Icon',
      type: 'select',
      options: [
        { label: 'Check', value: 'check' },
        { label: 'Star', value: 'star' },
        { label: 'Phone', value: 'phone' },
        { label: 'Email', value: 'mail' },
        { label: 'Location', value: 'pin' },
        { label: 'Clock', value: 'clock' },
        { label: 'Shield', value: 'shield' },
        { label: 'Leaf', value: 'leaf' },
      ],
      section: 'Content',
    },
    {
      key: 'label',
      label: 'Label',
      type: 'text',
      maxLength: 120,
      section: 'Content',
    },
    {
      key: 'size',
      label: 'Size',
      type: 'select',
      options: [
        { label: 'Small', value: 'small' },
        { label: 'Medium', value: 'medium' },
        { label: 'Large', value: 'large' },
      ],
      section: 'Layout',
    },
  ],
  image: [
    SHARED.media_id,
    {
      key: 'alt',
      label: 'Alt text',
      type: 'text',
      required: true,
      maxLength: 255,
      section: 'Media',
      description: 'Describes the image for screen readers.',
    },
    {
      key: 'caption',
      label: 'Caption',
      type: 'text',
      maxLength: 300,
      section: 'Media',
    },
    SHARED.align_full,
  ],
  video: [
    {
      key: 'url',
      label: 'Video URL',
      type: 'text',
      placeholder: 'https://example.com/video.mp4',
      required: true,
      maxLength: 255,
      section: 'Media',
      description: 'Public video URL.',
    },
    {
      key: 'title',
      label: 'Title',
      type: 'text',
      maxLength: 180,
      section: 'Media',
    },
    {
      key: 'poster_media_id',
      label: 'Poster image',
      type: 'media',
      placeholder: 'Public image ID',
      section: 'Media',
      description: 'Optional poster image from the Media Library.',
    },
  ],
  map: [
    {
      key: 'address',
      label: 'Address',
      type: 'text',
      placeholder: 'Street address to show on the map',
      required: true,
      maxLength: 255,
      section: 'Content',
    },
    {
      key: 'zoom',
      label: 'Zoom level',
      type: 'number',
      min: 10,
      max: 18,
      step: 1,
      section: 'Layout',
    },
  ],
  section: [
    {
      key: 'background',
      label: 'Background',
      type: 'select',
      options: [
        { label: 'None', value: 'none' },
        { label: 'Light', value: 'light' },
        { label: 'Dark', value: 'dark' },
      ],
      section: 'Layout',
    },
    {
      key: 'padding',
      label: 'Padding',
      type: 'select',
      options: [
        { label: 'Small', value: 'small' },
        { label: 'Medium', value: 'medium' },
        { label: 'Large', value: 'large' },
      ],
      section: 'Layout',
    },
    {
      key: 'anchor_id',
      label: 'Anchor ID',
      type: 'text',
      placeholder: 'about-us',
      maxLength: 100,
      section: 'Layout',
      description: 'Optional ID for linking directly to this section (letters, numbers, hyphens).',
    },
  ],
  columns: [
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
      key: 'gap',
      label: 'Gap',
      type: 'select',
      options: [
        { label: 'Small', value: 'small' },
        { label: 'Medium', value: 'medium' },
        { label: 'Large', value: 'large' },
      ],
      section: 'Layout',
    },
  ],
  // Column has no own properties; it only holds child blocks.
  column: [],
  group: [
    {
      key: 'background',
      label: 'Background',
      type: 'select',
      options: [
        { label: 'None', value: 'none' },
        { label: 'Light', value: 'light' },
      ],
      section: 'Layout',
    },
    {
      key: 'padding',
      label: 'Padding',
      type: 'select',
      options: [
        { label: 'Small', value: 'small' },
        { label: 'Medium', value: 'medium' },
        { label: 'Large', value: 'large' },
      ],
      section: 'Layout',
    },
  ],
  property_search: [
    SHARED.eyebrow,
    {
      key: 'heading',
      label: 'Heading',
      type: 'text',
      placeholder: 'Find a home built to last',
      maxLength: 180,
      section: 'Content',
    },
  ],
  mortgage_calculator: [
    {
      key: 'heading',
      label: 'Heading',
      type: 'text',
      placeholder: 'Find a home built to last',
      maxLength: 180,
      section: 'Content',
    },
  ],
  faq: [
    {
      key: 'heading',
      label: 'Heading',
      type: 'text',
      placeholder: 'Find a home built to last',
      maxLength: 180,
      section: 'Content',
    },
    {
      key: 'items',
      label: 'Questions',
      type: 'text',
      placeholder: '[{ "question": "How do I enquire?", "answer": "Use the enquiry form." }]',
      section: 'Content',
      description: 'JSON array of { question, answer } items (1–20).',
      maxLength: 10000,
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
