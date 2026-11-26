/**
 * Visual Editor document types.
 *
 * Mirrors the canonical document schema from VE-1 architecture:
 * - `props` (stored as `config` column) ↔ block configuration
 * - `design` ↔ design tokens (responsive, color, spacing, etc.)
 * - `parent_uuid` ↔ self-referencing tree link
 * - `sort_order` ↔ deterministic sibling ordering
 */

export type BlockType = string;

export interface BlockDesign {
  color?: string;
  spacing?: string;
  responsive?: Record<string, unknown>;
  [key: string]: unknown;
}

export interface BlockConfig {
  [key: string]: unknown;
}

export interface BlockNode {
  uuid: string;
  parent_uuid: string | null;
  block_type: BlockType;
  sort_order: number;
  schema_version: number;
  config: BlockConfig;
  design: BlockDesign | null;
  label: string | null;
  is_enabled: boolean;
}

export interface PageDocument {
  page: {
    id: number;
    title: string;
    slug: string;
    content_type: string;
    content_version: number;
    template: string | null;
    /** Publication status from the backend (`draft` | `scheduled` | `published`). */
    status: string;
  };
  blocks: BlockNode[];
}

export interface BlockManifestEntry {
  type: string;
  label: string;
  category: string;
  description: string;
  schema_version: number;
  is_container: boolean;
  allowed_child_types: string[];
  max_child_count: number;
  child_wrapper_view: string | null;
  view: string;
}

export interface BlockManifest {
  blocks: BlockManifestEntry[];
  patterns?: PatternDef[];
  starters?: PatternDef[];
}

/**
 * A reusable group of blocks served by the backend manifest. Inserted into
 * the document in order; `children` nest under their parent block.
 */
export interface PatternBlock {
  type: string;
  config: Record<string, unknown>;
  children?: PatternBlock[];
}

export interface PatternDef {
  key: string;
  label: string;
  description: string;
  blocks: PatternBlock[];
}

export interface EditorSelection {
  blockId: string | null;
}

export interface EditorViewport {
  device: 'desktop' | 'tablet' | 'mobile';
}

export interface SaveStatus {
  saved: boolean;
  saving: boolean;
  error: string | null;
  conflict: boolean;
  conflictMessage: string | null;
  lastSavedAt: string | null;
  etag: string | null;
  branchId: string | null;
  revisionId: number | null;
}

/**
 * Review workflow status summary returned by the backend.
 */
export interface ReviewStatus {
  status: 'draft' | 'in_review' | 'changes_requested' | 'approved';
  label: string;
  current: boolean;
  submitted_revision: number | null;
  approved_revision: number | null;
}

/**
 * Publication state of the page.
 */
export interface PublishState {
  status: string;
  published_at: string | null;
  canPublish: boolean;
  publishError: string | null;
  publishing: boolean;
}

/**
 * Undo/redo history stack. Each entry is a full document snapshot.
 */
export interface EditorHistory {
  past: PageDocument[];
  future: PageDocument[];
}

/**
 * Standard preview canvas widths (CSS pixels). Centralised so they can be
 * adjusted in one place. Only the preview canvas changes dimensions — the
 * editor chrome is unaffected.
 */
export const VIEWPORT_SIZES: Record<EditorViewport['device'], number> = {
  desktop: 1200,
  tablet: 768,
  mobile: 375,
};

/**
 * Maximum number of history entries to keep. Older entries are discarded.
 */
export const HISTORY_LIMIT = 80;

/**
 * Debounce delay (ms) for consecutive text edits before a new history entry
 * is created. Prevents one history entry per keystroke.
 */
export const TEXT_EDIT_DEBOUNCE_MS = 300;

/**
 * Property field descriptor for the Inspector. Describes a single editable
 * property of a block's configuration.
 */
export interface PropertyField {
  key: string;
  label: string;
  type: 'text' | 'textarea' | 'number' | 'toggle' | 'select' | 'media' | 'entity';
  options?: Array<{ label: string; value: string | number }>;
  placeholder?: string;
  min?: number;
  max?: number;
  step?: number;
  required?: boolean;
  maxLength?: number;
  description?: string;
  section?: string;
  rows?: number;
  /**
   * Only for `type: 'entity'`: which kind of record the picker searches.
   */
  entityType?: 'project' | 'person';
  /**
   * Only for `type: 'entity'`: allow picking several records (stored as an
   * array of ids) instead of exactly one.
   */
  multiple?: boolean;
}

/**
 * Default configuration for each block type, mirroring the backend
 * `defaultConfig()`. Used when inserting a new block.
 */
export interface BlockDefaults {
  [blockType: string]: BlockConfig;
}

export const BLOCK_DEFAULTS: BlockDefaults = {
  hero: {
    eyebrow: null,
    heading: 'Add a headline here.',
    description: null,
    background_media_id: null,
    cta_label: null,
    cta_url: null,
    align: 'left',
  },
  rich_text: {
    // Placeholder copy: a fresh block must save cleanly, so the default is
    // valid copy the author replaces (mirrors the backend defaultConfig()).
    content: 'Add your text here.',
  },
  project_grid: {
    project_ids: [],
    columns: 3,
    limit: 6,
    show_excerpt: true,
  },
  statistics: {
    items: [{ label: 'Add a label here.', value: '0', description: null }],
  },
  cta: {
    heading: 'Add a heading here.',
    description: null,
    button_label: 'Learn more',
    button_url: '/contact',
  },
  gallery: {
    images: [],
    columns: 3,
    aspect: 'landscape',
  },
  editorial: {
    eyebrow: null,
    heading: 'Add a heading here.',
    body: 'Add your editorial copy here.',
    media_id: null,
    media_position: 'right',
    cta_label: null,
    cta_url: null,
    tone: 'default',
  },
  company_intro: {
    eyebrow: null,
    heading: 'Building Dhaka since 1991.',
    body: 'Add your company introduction here.',
    truncate_body: false,
    media_id: null,
    secondary_media_id: null,
    image_label: 'Est. 1991 · Dhaka',
    image_caption: 'Illustrative study',
    image_note: 'Illustrative imagery · Not a specific Borak development',
    statement: 'It exemplifies innovation, integrity, quality, performance, perfection and service above all.',
    primary_cta_label: 'Read our story',
    primary_cta_url: '/company',
    secondary_cta_label: 'Speak with our team',
    secondary_cta_url: '/contact',
  },
  feature_list: {
    eyebrow: null,
    heading: 'Add a heading here.',
    intro: null,
    items: [{ title: 'Add your first feature here.', description: null }],
    columns: 3,
  },
  timeline: {
    eyebrow: null,
    heading: 'Our history.',
    intro: null,
    items: [],
  },
  leadership_grid: {
    eyebrow: null,
    heading: 'Leadership',
    intro: null,
    type: 'all',
    limit: 4,
    show_link: true,
  },
  notice: {
    eyebrow: null,
    body: 'Add an important notice here.',
    tone: 'brand',
    cta_label: null,
    cta_url: null,
  },
  heading: {
    text: 'Add a heading here.',
    level: 'h2',
    align: 'left',
  },
  button: {
    label: 'Learn more',
    url: '/contact',
    variant: 'primary',
    align: 'left',
  },
  button_group: {
    buttons: [{ label: 'Learn more', url: '/contact' }],
    align: 'left',
  },
  list: {
    items: ['Add your first item here.'],
    style: 'bullet',
  },
  quote: {
    text: 'Add a customer quote here.',
    attribution: null,
    cite_url: null,
  },
  divider: {
    spacing: 'medium',
  },
  spacer: {
    height: 32,
  },
  icon: {
    icon: 'check',
    label: null,
    size: 'medium',
  },
  image: {
    media_id: null,
    alt: '',
    caption: null,
    align: 'left',
  },
  video: {
    url: '',
    title: null,
    poster_media_id: null,
  },
  map: {
    address: 'Dhaka, Bangladesh',
    zoom: 15,
  },
  section: {
    background: 'none',
    padding: 'medium',
    anchor_id: null,
  },
  columns: {
    columns: 2,
    gap: 'medium',
  },
  column: {},
  group: {
    background: 'none',
    padding: 'medium',
  },
  property_search: {
    heading: null,
    eyebrow: null,
  },
  mortgage_calculator: {
    heading: null,
  },
  faq: {
    heading: null,
    items: [
      { question: 'Add your first question here.', answer: 'Add the answer here.' },
    ],
  },
};
