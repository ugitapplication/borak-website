/**
 * Property inspector panel (right panel), in the Demo 2 (EstateCraft)
 * style: a Block / Page & SEO mode switcher on top.
 *
 * Block mode shows the selected block's human label as its heading —
 * never a raw uuid — plus its editable property sections (unchanged
 * behaviour, restyled).
 *
 * Page & SEO mode shows the document settings. The editor's save API
 * persists blocks only, so page details are read-only here: the values
 * shown (title, slug, status) come from the loaded document, and every
 * control is disabled with a short note pointing at the Pages list in
 * the admin panel. Nothing is invented and no storage is faked.
 */

import { useMemo, useState, type ReactNode } from 'react';
import type {
  BlockManifestEntry,
  BlockNode,
  PageDocument,
} from '@/types/document';
import {
  getPropertyFields,
  getPropertySections,
  getFieldsForSection,
} from './propertySchemas';
import { PropertyFieldEditor } from './PropertyFieldEditor';
import { blockDisplayLabel, blockTypeLabel } from '@/lib/blockLabels';
import { Icon } from '../BlockIcon';

interface InspectorProps {
  selectedBlock: BlockNode | null;
  onUpdateConfig: (uuid: string, config: BlockNode['config']) => void;
  onUpdateEnabled: (uuid: string, isEnabled: boolean) => void;
  mediaUrl?: string;
  entitiesUrl?: string;
  manifest?: BlockManifestEntry[];
  page: PageDocument['page'] | null;
}

export type { InspectorProps };

type InspectorMode = 'block' | 'page';
type BlockTab = 'content' | 'style' | 'layout';

const inputCls =
  'w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 disabled:bg-slate-50 disabled:text-slate-500';

function SectionGroup({
  title,
  children,
}: {
  title: string;
  children: ReactNode;
}) {
  return (
    <div className="space-y-3 pb-4 border-b border-slate-100 last:border-b-0">
      <h4 className="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">
        {title}
      </h4>
      <div className="space-y-3">{children}</div>
    </div>
  );
}

function Field({
  label,
  children,
  note,
}: {
  label: string;
  children: ReactNode;
  note?: string;
}) {
  return (
    <div>
      <label className="block text-[11px] font-medium text-slate-600 mb-1">
        {label}
      </label>
      {children}
      {note && (
        <p className="text-[10px] text-slate-400 mt-1 leading-snug">{note}</p>
      )}
    </div>
  );
}

const STATUS_OPTIONS = ['draft', 'scheduled', 'published'] as const;

export function Inspector({
  selectedBlock,
  onUpdateConfig,
  onUpdateEnabled,
  mediaUrl,
  entitiesUrl,
  manifest,
  page,
}: InspectorProps) {
  const [inspectorMode, setInspectorMode] = useState<InspectorMode>('block');
  const [blockTab, setBlockTab] = useState<BlockTab>('content');

  // Hooks must be called unconditionally every render — before any early
  // return — to avoid React hook-order violations (error #310).
  const fields = useMemo(
    () => (selectedBlock ? getPropertyFields(selectedBlock.block_type) : []),
    [selectedBlock?.block_type]
  );

  const sections = useMemo(
    () => (selectedBlock ? getPropertySections(selectedBlock.block_type) : []),
    [selectedBlock?.block_type]
  );

  const handleFieldChange = (key: string, value: unknown) => {
    if (!selectedBlock) return;
    const nextConfig = {
      ...selectedBlock.config,
      [key]: value,
    };
    onUpdateConfig(selectedBlock.uuid, nextConfig);
  };

  // Without a selection the inspector always shows the page settings,
  // like the demo.
  const mode: InspectorMode = selectedBlock ? inspectorMode : 'page';
  const pageStatus = page?.status ?? 'draft';

  return (
    <div className="h-full flex flex-col border-l border-slate-200/90 bg-white">
      {/* Top mode switcher: Block vs Page */}
      <div className="grid grid-cols-2 border-b border-slate-200 bg-slate-50/70 p-1 gap-1">
        <button
          type="button"
          onClick={() => setInspectorMode('block')}
          disabled={!selectedBlock}
          className={`flex items-center justify-center gap-1.5 py-1.5 rounded-md text-xs font-medium transition-all disabled:opacity-40 disabled:cursor-not-allowed ${
            mode === 'block'
              ? 'bg-white text-slate-900 shadow-2xs border border-slate-200/80'
              : 'text-slate-500 hover:text-slate-800'
          }`}
        >
          <Icon name="sliders" className="w-3.5 h-3.5" />
          Block
        </button>
        <button
          type="button"
          onClick={() => setInspectorMode('page')}
          className={`flex items-center justify-center gap-1.5 py-1.5 rounded-md text-xs font-medium transition-all ${
            mode === 'page'
              ? 'bg-white text-slate-900 shadow-2xs border border-slate-200/80'
              : 'text-slate-500 hover:text-slate-800'
          }`}
        >
          <Icon name="file-text" className="w-3.5 h-3.5" />
          Page & SEO
        </button>
      </div>

      {/* BLOCK INSPECTOR */}
      {mode === 'block' && selectedBlock && (
        <div className="flex-1 flex flex-col overflow-hidden">
          <div className="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between bg-white">
            <div className="min-w-0">
              <span className="text-[10px] font-semibold uppercase tracking-wider text-blue-600">
                Selected Block
              </span>
              <h3 className="text-xs font-bold text-slate-900 uppercase tracking-wide truncate">
                {blockDisplayLabel(selectedBlock, manifest)}
              </h3>
            </div>
            <span className="text-[10px] font-mono text-slate-400 shrink-0">
              #{selectedBlock.uuid.slice(0, 8)}
            </span>
          </div>

          <div className="grid grid-cols-3 border-b border-slate-200 px-2 pt-2 bg-slate-50/40">
            {(
              [
                { id: 'content', label: 'Content', icon: 'sliders' },
                { id: 'style', label: 'Style', icon: 'palette' },
                { id: 'layout', label: 'Layout', icon: 'box' },
              ] as const
            ).map((t) => (
              <button
                key={t.id}
                type="button"
                onClick={() => setBlockTab(t.id)}
                className={`flex items-center justify-center gap-1 pb-2 text-[11px] font-semibold border-b-2 transition-colors ${
                  blockTab === t.id
                    ? 'border-blue-600 text-blue-600'
                    : 'border-transparent text-slate-500 hover:text-slate-800'
                }`}
              >
                <Icon name={t.icon} className="w-3 h-3" />
                {t.label}
              </button>
            ))}
          </div>

          <div className="flex-1 overflow-y-auto p-4 space-y-5">
            {/* Block info (read-only). The name is the human label —
                a uuid is never shown as the block's name. */}
            <SectionGroup title="Block">
              <div className="space-y-2 text-sm">
                <div className="flex items-baseline justify-between gap-2">
                  <span className="text-[11px] font-medium text-slate-500">
                    Name
                  </span>
                  <span className="text-xs text-slate-900 truncate">
                    {blockDisplayLabel(selectedBlock, manifest)}
                  </span>
                </div>
                <div className="flex items-baseline justify-between gap-2">
                  <span className="text-[11px] font-medium text-slate-500">
                    Type
                  </span>
                  <span className="text-xs text-slate-900 font-mono">
                    {selectedBlock.block_type}
                  </span>
                </div>
                <div className="flex items-baseline justify-between gap-2">
                  <span className="text-[11px] font-medium text-slate-500">
                    Parent
                  </span>
                  <span className="text-xs text-slate-900 truncate">
                    {selectedBlock.parent_uuid
                      ? 'Nested block'
                      : 'Root'}
                  </span>
                </div>
                <div className="flex items-baseline justify-between gap-2">
                  <span className="text-[11px] font-medium text-slate-500">
                    Sort order
                  </span>
                  <span className="text-xs text-slate-900">
                    {selectedBlock.sort_order}
                  </span>
                </div>
                <div className="flex items-center justify-between gap-2">
                  <span className="text-[11px] font-medium text-slate-500">
                    Enabled
                  </span>
                  <button
                    type="button"
                    role="switch"
                    aria-checked={selectedBlock.is_enabled}
                    aria-label={`Toggle ${blockDisplayLabel(selectedBlock, manifest)} enabled`}
                    className={`relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 ${
                      selectedBlock.is_enabled
                        ? 'bg-blue-600 border-blue-600'
                        : 'bg-slate-200 border-slate-300'
                    }`}
                    onClick={() => {
                      onUpdateEnabled(
                        selectedBlock.uuid,
                        !selectedBlock.is_enabled
                      );
                    }}
                  >
                    <span
                      className={`block h-3 w-3 rounded-full bg-white shadow ring-0 transition-transform ${
                        selectedBlock.is_enabled
                          ? 'translate-x-6'
                          : 'translate-x-1'
                      }`}
                    />
                  </button>
                </div>
              </div>
            </SectionGroup>

            {/* Property sections. The tabs filter the schema's own
                sections: Content shows everything except Layout, Layout
                shows the Layout section, and Style matches style/design
                sections — the schema currently defines none, so the Style
                tab honestly reports that instead of faking controls. */}
            {fields.length > 0 ? (
              sections
                .filter((section) => {
                  const name = section.toLowerCase();
                  if (blockTab === 'layout') {
                    return name.includes('layout');
                  }
                  if (blockTab === 'style') {
                    return (
                      name.includes('style') || name.includes('design')
                    );
                  }
                  return !name.includes('layout');
                })
                .map((section) => {
                  const sectionFields = getFieldsForSection(
                    selectedBlock.block_type,
                    section
                  );
                  return (
                    <SectionGroup key={section} title={section}>
                      <div className="space-y-3">
                        {sectionFields.map((field) => (
                          <PropertyFieldEditor
                            key={field.key}
                            field={field}
                            value={selectedBlock.config[field.key]}
                            onChange={handleFieldChange}
                            mediaUrl={mediaUrl}
                            entitiesUrl={entitiesUrl}
                          />
                        ))}
                      </div>
                    </SectionGroup>
                  );
                })
            ) : (
              <div className="bg-slate-50 rounded-lg p-3 text-center">
                <p className="text-xs text-slate-400">
                  No editable properties for{' '}
                  {blockTypeLabel(selectedBlock.block_type, manifest)}.
                </p>
              </div>
            )}
            {fields.length > 0 &&
              blockTab !== 'content' &&
              !sections.some((s) => {
                const name = s.toLowerCase();
                return blockTab === 'style'
                  ? name.includes('style') || name.includes('design')
                  : name.includes('layout');
              }) && (
                <div className="bg-slate-50 rounded-lg p-3 text-center">
                  <p className="text-xs text-slate-400">
                    {blockTab === 'style'
                      ? 'Block styling (background, borders, spacing) is not editable here yet — switch to Content to edit this block.'
                      : 'This block has no layout settings — switch to Content to edit it.'}
                  </p>
                </div>
              )}
          </div>
        </div>
      )}

      {/* PAGE INSPECTOR */}
      {mode === 'page' && (
        <div className="flex-1 overflow-y-auto p-4 space-y-5">
          <SectionGroup title="Document Settings">
            <Field
              label="Page Title"
              note="Edit the title from the Pages list in the admin panel — the editor saves blocks only."
            >
              <input
                type="text"
                value={page?.title ?? ''}
                disabled
                className={inputCls}
              />
            </Field>
            <Field
              label="URL Slug"
              note="Edit the slug from the Pages list in the admin panel."
            >
              <div className="flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden">
                <span className="px-2.5 text-[11px] font-mono text-slate-400 border-r border-slate-200">
                  /
                </span>
                <input
                  type="text"
                  value={page?.slug ?? ''}
                  disabled
                  className="flex-1 px-2.5 py-1.5 text-xs bg-slate-50 text-slate-500 focus:outline-none font-mono"
                />
              </div>
            </Field>
            <Field
              label="Status"
              note="Status changes through the review workflow — submit, approve, then publish."
            >
              <div className="grid grid-cols-3 gap-1.5">
                {STATUS_OPTIONS.map((st) => (
                  <button
                    key={st}
                    type="button"
                    disabled
                    aria-pressed={pageStatus === st}
                    className={`py-1.5 rounded-lg text-xs font-semibold capitalize border transition-colors disabled:cursor-not-allowed ${
                      pageStatus === st
                        ? st === 'published'
                          ? 'bg-emerald-50 border-emerald-500 text-emerald-700'
                          : st === 'scheduled'
                            ? 'bg-sky-50 border-sky-500 text-sky-700'
                            : 'bg-amber-50 border-amber-500 text-amber-800'
                        : 'bg-white border-slate-200 text-slate-600'
                    }`}
                  >
                    {st}
                  </button>
                ))}
              </div>
            </Field>
            <Field
              label="Featured Cover Image"
              note="No cover image is set on this page. Choose one from the page settings in the admin panel."
            >
              <button
                type="button"
                disabled
                className="w-full py-1.5 px-3 rounded-lg text-xs font-medium border border-slate-200 bg-slate-50 text-slate-400 flex items-center justify-center gap-1.5 disabled:cursor-not-allowed"
              >
                <Icon name="image" className="w-3.5 h-3.5" />
                Choose Cover Image
              </button>
            </Field>
          </SectionGroup>

          <SectionGroup title="Global Page Theme">
            <Field
              label="Body Font Family"
              note="Page theme is not stored yet — these controls will be enabled once theme settings are added."
            >
              <select disabled className={inputCls}>
                <option>Instrument Sans (site default)</option>
              </select>
            </Field>
            <Field
              label="Heading Font Family"
              note="Page theme is not stored yet — these controls will be enabled once theme settings are added."
            >
              <select disabled className={inputCls}>
                <option>Instrument Serif (site default)</option>
              </select>
            </Field>
            <Field
              label="Brand Accent Color"
              note="Site default (brass). Page theme is not stored yet."
            >
              <div className="flex items-center gap-2">
                <span
                  className="w-8 h-7 rounded border border-slate-200 shrink-0"
                  style={{ backgroundColor: '#8a6d3b' }}
                  aria-label="Site accent color"
                />
                <input
                  type="text"
                  value="#8A6D3B"
                  disabled
                  className={`${inputCls} font-mono flex-1`}
                />
              </div>
            </Field>
          </SectionGroup>

          <SectionGroup title="SEO & Social Metadata">
            <Field
              label="SEO Meta Title"
              note="Edit SEO fields from the Pages list in the admin panel."
            >
              <input
                type="text"
                value=""
                disabled
                placeholder="Page title for search engines"
                className={inputCls}
              />
            </Field>
            <Field
              label="Meta Description"
              note="Edit SEO fields from the Pages list in the admin panel."
            >
              <textarea
                rows={3}
                value=""
                disabled
                placeholder="Compelling summary shown in search results…"
                className={inputCls}
              />
            </Field>
            <Field
              label="Page Excerpt"
              note="Edit the excerpt from the Pages list in the admin panel."
            >
              <textarea
                rows={2}
                value=""
                disabled
                className={inputCls}
              />
            </Field>
          </SectionGroup>
        </div>
      )}
    </div>
  );
}
