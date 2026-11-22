"use client";

import React, { useState } from "react";
import {
  Sliders,
  Palette,
  Box,
  FileText,
  AlignLeft,
  AlignCenter,
  AlignRight,
  AlignJustify,
  Image as ImageIcon,
  Plus,
  Trash2,
  Monitor,
  Tablet,
  Smartphone,
  Sparkles,
  RotateCcw,
} from "lucide-react";
import {
  generateBlockId,
  RE_PHOTOS,
  type BlockStyles,
  type PageBlock,
  type PageSettings,
  type FeatureItem,
  type GalleryImage,
  type PricingTier,
  type StatItem,
  type AccordionItem,
  type NavLinkItem,
  type NeighborhoodItem,
  type FloorPlanLevel,
} from "@/lib/blocks";

const COLOR_SWATCHES = [
  "#FFFFFF",
  "#F9FAFB",
  "#F4F4F2",
  "#111827",
  "#1E293B",
  "#2563EB",
  "#4F46E5",
  "#059669",
  "#D97706",
  "#DC2626",
  "#7C3AED",
  "#0EA5E9",
];

const GRADIENT_PRESETS = [
  { label: "None", value: "" },
  { label: "Midnight Slate", value: "linear-gradient(135deg, #0F172A 0%, #1E293B 100%)" },
  { label: "Editorial Sand", value: "linear-gradient(135deg, #FDFBF7 0%, #F3EFE6 100%)" },
  { label: "Cobalt Dusk", value: "linear-gradient(135deg, #1D4ED8 0%, #4338CA 100%)" },
  { label: "Emerald Mist", value: "linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%)" },
  { label: "Sunset Editorial", value: "linear-gradient(135deg, #FFF7ED 0%, #FFEDD5 100%)" },
];

const FONT_OPTIONS = [
  { label: "Default (Page Theme)", value: "" },
  { label: "Inter (Clean Sans)", value: "var(--font-inter), Inter, sans-serif" },
  { label: "Plus Jakarta Sans (Display)", value: "var(--font-jakarta), Plus Jakarta Sans, sans-serif" },
  { label: "Playfair Display (Editorial Serif)", value: "var(--font-playfair), Georgia, serif" },
  { label: "Georgia (Classic Serif)", value: "Georgia, serif" },
  { label: "JetBrains Mono (Code)", value: "var(--font-mono), monospace" },
];

export interface PageMetaState {
  title: string;
  slug: string;
  status: "draft" | "published";
  excerpt: string;
  seoTitle: string;
  seoDescription: string;
  featuredImage: string;
}

interface StyleInspectorSidebarProps {
  selectedBlock: PageBlock | null;
  inspectorMode: "block" | "page";
  setInspectorMode: (m: "block" | "page") => void;
  pageMeta: PageMetaState;
  onUpdatePageMeta: (patch: Partial<PageMetaState>) => void;
  pageSettings: PageSettings;
  onUpdatePageSettings: (patch: Partial<PageSettings>) => void;
  onUpdateBlockProps: (id: string, patch: Record<string, unknown>) => void;
  onUpdateBlockStyles: (id: string, patch: Partial<BlockStyles>) => void;
  onUpdateBlockColumnsCount: (id: string, count: number) => void;
  onOpenMediaPicker: (cb: (asset: { url: string; altText: string }) => void) => void;
}

export function StyleInspectorSidebar({
  selectedBlock,
  inspectorMode,
  setInspectorMode,
  pageMeta,
  onUpdatePageMeta,
  pageSettings,
  onUpdatePageSettings,
  onUpdateBlockProps,
  onUpdateBlockStyles,
  onUpdateBlockColumnsCount,
  onOpenMediaPicker,
}: StyleInspectorSidebarProps) {
  const [blockTab, setBlockTab] = useState<"content" | "style" | "layout">("content");

  const mode = selectedBlock ? inspectorMode : "page";

  return (
    <aside className="w-[316px] shrink-0 bg-white border-l border-slate-200/90 flex flex-col h-full select-none">
      {/* Top Mode Switcher: Block vs Page */}
      <div className="grid grid-cols-2 border-b border-slate-200 bg-slate-50/70 p-1 gap-1">
        <button
          type="button"
          onClick={() => setInspectorMode("block")}
          className={`flex items-center justify-center gap-1.5 py-1.5 rounded-md text-xs font-medium transition-all ${
            mode === "block"
              ? "bg-white text-slate-900 shadow-2xs border border-slate-200/80"
              : "text-slate-500 hover:text-slate-800"
          }`}
        >
          <Sliders className="w-3.5 h-3.5" />
          Block
        </button>
        <button
          type="button"
          onClick={() => setInspectorMode("page")}
          className={`flex items-center justify-center gap-1.5 py-1.5 rounded-md text-xs font-medium transition-all ${
            mode === "page"
              ? "bg-white text-slate-900 shadow-2xs border border-slate-200/80"
              : "text-slate-500 hover:text-slate-800"
          }`}
        >
          <FileText className="w-3.5 h-3.5" />
          Page & SEO
        </button>
      </div>

      {/* BLOCK INSPECTOR */}
      {mode === "block" && selectedBlock && (
        <div className="flex-1 flex flex-col overflow-hidden">
          {/* Active Block Badge */}
          <div className="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between bg-white">
            <div>
              <span className="text-[10px] font-semibold uppercase tracking-wider text-blue-600">
                Selected Block
              </span>
              <h3 className="text-xs font-bold text-slate-900 uppercase tracking-wide">
                {selectedBlock.type}
              </h3>
            </div>
            <span className="text-[10px] font-mono text-slate-400">
              #{selectedBlock.id.slice(0, 8)}
            </span>
          </div>

          {/* Sub-tabs: Content / Style / Layout */}
          <div className="grid grid-cols-3 border-b border-slate-200 px-2 pt-2 bg-slate-50/40">
            {(
              [
                { id: "content", label: "Content", Icon: Sliders },
                { id: "style", label: "Style", Icon: Palette },
                { id: "layout", label: "Layout", Icon: Box },
              ] as const
            ).map((t) => (
              <button
                key={t.id}
                type="button"
                onClick={() => setBlockTab(t.id)}
                className={`flex items-center justify-center gap-1 pb-2 text-[11px] font-semibold border-b-2 transition-colors ${
                  blockTab === t.id
                    ? "border-blue-600 text-blue-600"
                    : "border-transparent text-slate-500 hover:text-slate-800"
                }`}
              >
                <t.Icon className="w-3 h-3" />
                {t.label}
              </button>
            ))}
          </div>

          <div className="flex-1 overflow-y-auto p-4 space-y-5">
            {blockTab === "content" && (
              <BlockContentControls
                block={selectedBlock}
                onUpdateProps={(patch) => onUpdateBlockProps(selectedBlock.id, patch)}
                onUpdateStyles={(patch) => onUpdateBlockStyles(selectedBlock.id, patch)}
                onUpdateColumnsCount={(cnt) => onUpdateBlockColumnsCount(selectedBlock.id, cnt)}
                onOpenMediaPicker={onOpenMediaPicker}
              />
            )}

            {blockTab === "style" && (
              <BlockStyleControls
                block={selectedBlock}
                onUpdateStyles={(patch) => onUpdateBlockStyles(selectedBlock.id, patch)}
                onOpenMediaPicker={onOpenMediaPicker}
              />
            )}

            {blockTab === "layout" && (
              <BlockLayoutControls
                block={selectedBlock}
                onUpdateStyles={(patch) => onUpdateBlockStyles(selectedBlock.id, patch)}
              />
            )}
          </div>
        </div>
      )}

      {/* PAGE INSPECTOR */}
      {mode === "page" && (
        <div className="flex-1 overflow-y-auto p-4 space-y-5">
          <SectionGroup title="Document Settings">
            <Field label="Page Title">
              <input
                type="text"
                value={pageMeta.title}
                onChange={(e) => onUpdatePageMeta({ title: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="URL Slug">
              <div className="flex items-center rounded-lg border border-slate-200 bg-slate-50 overflow-hidden focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/20">
                <span className="px-2.5 text-[11px] font-mono text-slate-400 border-r border-slate-200">
                  /p/
                </span>
                <input
                  type="text"
                  value={pageMeta.slug}
                  onChange={(e) => onUpdatePageMeta({ slug: e.target.value })}
                  className="flex-1 px-2.5 py-1.5 text-xs bg-white focus:outline-none font-mono"
                />
              </div>
            </Field>
            <Field label="Status">
              <div className="grid grid-cols-2 gap-1.5">
                {(["draft", "published"] as const).map((st) => (
                  <button
                    key={st}
                    type="button"
                    onClick={() => onUpdatePageMeta({ status: st })}
                    className={`py-1.5 rounded-lg text-xs font-semibold capitalize border transition-colors ${
                      pageMeta.status === st
                        ? st === "published"
                          ? "bg-emerald-50 border-emerald-500 text-emerald-700"
                          : "bg-amber-50 border-amber-500 text-amber-800"
                        : "bg-white border-slate-200 text-slate-600 hover:bg-slate-50"
                    }`}
                  >
                    {st}
                  </button>
                ))}
              </div>
            </Field>
            <Field label="Featured Cover Image">
              <div className="space-y-2">
                {pageMeta.featuredImage && (
                  <img
                    src={pageMeta.featuredImage}
                    alt="Featured"
                    className="w-full h-28 object-cover rounded-lg border border-slate-200"
                  />
                )}
                <button
                  type="button"
                  onClick={() =>
                    onOpenMediaPicker((a) => onUpdatePageMeta({ featuredImage: a.url }))
                  }
                  className="w-full py-1.5 px-3 rounded-lg text-xs font-medium border border-slate-200 hover:border-blue-500 hover:text-blue-600 flex items-center justify-center gap-1.5 bg-slate-50"
                >
                  <ImageIcon className="w-3.5 h-3.5" />
                  {pageMeta.featuredImage ? "Change Cover Image" : "Choose Cover Image"}
                </button>
              </div>
            </Field>
          </SectionGroup>

          <SectionGroup title="Global Page Theme">
            <Field label="Body Font Family">
              <select
                value={pageSettings.fontFamily}
                onChange={(e) => onUpdatePageSettings({ fontFamily: e.target.value })}
                className={inputCls}
              >
                {FONT_OPTIONS.filter((f) => f.value).map((f) => (
                  <option key={f.label} value={f.value}>
                    {f.label}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Heading Font Family">
              <select
                value={pageSettings.headingFontFamily}
                onChange={(e) => onUpdatePageSettings({ headingFontFamily: e.target.value })}
                className={inputCls}
              >
                {FONT_OPTIONS.filter((f) => f.value).map((f) => (
                  <option key={f.label} value={f.value}>
                    {f.label}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Brand Accent Color">
              <ColorControl
                value={pageSettings.accentColor}
                onChange={(v) => onUpdatePageSettings({ accentColor: v })}
              />
            </Field>
            <Field label="Canvas Background">
              <ColorControl
                value={pageSettings.backgroundColor}
                onChange={(v) => onUpdatePageSettings({ backgroundColor: v })}
              />
            </Field>
            <Field label={`Content Max Width (${pageSettings.contentMaxWidth}px)`}>
              <input
                type="range"
                min={720}
                max={1440}
                step={20}
                value={pageSettings.contentMaxWidth}
                onChange={(e) =>
                  onUpdatePageSettings({ contentMaxWidth: Number(e.target.value) })
                }
                className="w-full accent-blue-600"
              />
            </Field>
          </SectionGroup>

          <SectionGroup title="SEO & Social Metadata">
            <Field label="SEO Meta Title">
              <input
                type="text"
                value={pageMeta.seoTitle}
                onChange={(e) => onUpdatePageMeta({ seoTitle: e.target.value })}
                placeholder="Page title for search engines"
                className={inputCls}
              />
            </Field>
            <Field label="Meta Description">
              <textarea
                rows={3}
                value={pageMeta.seoDescription}
                onChange={(e) => onUpdatePageMeta({ seoDescription: e.target.value })}
                placeholder="Compelling summary shown in search results..."
                className={inputCls}
              />
            </Field>
            <Field label="Page Excerpt">
              <textarea
                rows={2}
                value={pageMeta.excerpt}
                onChange={(e) => onUpdatePageMeta({ excerpt: e.target.value })}
                className={inputCls}
              />
            </Field>
          </SectionGroup>

          <SectionGroup title="Custom Page CSS">
            <textarea
              rows={4}
              value={pageSettings.customCss || ""}
              onChange={(e) => onUpdatePageSettings({ customCss: e.target.value })}
              placeholder=".my-hero { letter-spacing: -0.04em; }"
              className={`${inputCls} font-mono text-[11px]`}
            />
          </SectionGroup>
        </div>
      )}
    </aside>
  );
}

const inputCls =
  "w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500";

function SectionGroup({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <div className="space-y-3 pb-4 border-b border-slate-100 last:border-b-0">
      <h4 className="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">
        {title}
      </h4>
      <div className="space-y-3">{children}</div>
    </div>
  );
}

function Field({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <div>
      <label className="block text-[11px] font-medium text-slate-600 mb-1">
        {label}
      </label>
      {children}
    </div>
  );
}

function ColorControl({
  value,
  onChange,
  allowClear = false,
}: {
  value?: string;
  onChange: (v: string) => void;
  allowClear?: boolean;
}) {
  return (
    <div className="space-y-2">
      <div className="flex items-center gap-2">
        <input
          type="color"
          value={value && value.startsWith("#") ? value : "#111827"}
          onChange={(e) => onChange(e.target.value)}
          className="w-8 h-7 rounded border border-slate-200 cursor-pointer p-0.5 bg-white"
        />
        <input
          type="text"
          value={value || ""}
          onChange={(e) => onChange(e.target.value)}
          placeholder="transparent"
          className={`${inputCls} font-mono flex-1`}
        />
        {allowClear && value && (
          <button
            type="button"
            title="Clear color"
            onClick={() => onChange("")}
            className="p-1.5 rounded border border-slate-200 text-slate-400 hover:text-slate-700"
          >
            <RotateCcw className="w-3 h-3" />
          </button>
        )}
      </div>
      <div className="grid grid-cols-6 gap-1.5">
        {COLOR_SWATCHES.map((c) => (
          <button
            key={c}
            type="button"
            title={c}
            onClick={() => onChange(c)}
            className={`h-5 rounded border transition-transform hover:scale-110 ${
              value?.toLowerCase() === c.toLowerCase()
                ? "ring-2 ring-blue-600 ring-offset-1 border-slate-300"
                : "border-slate-200"
            }`}
            style={{ backgroundColor: c }}
          />
        ))}
      </div>
    </div>
  );
}

function BlockContentControls({
  block,
  onUpdateProps,
  onUpdateStyles,
  onUpdateColumnsCount,
  onOpenMediaPicker,
}: {
  block: PageBlock;
  onUpdateProps: (patch: Record<string, unknown>) => void;
  onUpdateStyles: (patch: Partial<BlockStyles>) => void;
  onUpdateColumnsCount: (count: number) => void;
  onOpenMediaPicker: (cb: (asset: { url: string; altText: string }) => void) => void;
}) {
  const p = block.props;

  switch (block.type) {
    case "property-search":
      return (
        <SectionGroup title="MLS Property Search">
          <Field label="Default Active Tab">
            <select
              value={String(p.defaultTab || "For Sale")}
              onChange={(e) => onUpdateProps({ defaultTab: e.target.value })}
              className={inputCls}
            >
              <option value="All">All Listings</option>
              <option value="For Sale">Buy (For Sale)</option>
              <option value="For Rent">Rent (For Rent)</option>
              <option value="Sold">Recently Sold</option>
            </select>
          </Field>
          <Field label="Search Placeholder">
            <input
              type="text"
              value={String(p.placeholder || "")}
              onChange={(e) => onUpdateProps({ placeholder: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Search Button Label">
            <input
              type="text"
              value={String(p.ctaText || "")}
              onChange={(e) => onUpdateProps({ ctaText: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Target Listings Anchor ID">
            <input
              type="text"
              value={String(p.targetSectionId || "listings")}
              onChange={(e) => onUpdateProps({ targetSectionId: e.target.value })}
              className={`${inputCls} font-mono`}
            />
          </Field>
        </SectionGroup>
      );

    case "property-grid":
      return (
        <SectionGroup title="Property Listings Feed">
          <label className="flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs font-medium text-emerald-900 cursor-pointer">
            <span>Sync Live from CMS Properties</span>
            <input
              type="checkbox"
              checked={p.syncWithCms !== false}
              onChange={(e) => onUpdateProps({ syncWithCms: e.target.checked })}
              className="accent-emerald-600"
            />
          </label>
          <Field label="Default Status Filter">
            <select
              value={String(p.statusFilter || "All")}
              onChange={(e) => onUpdateProps({ statusFilter: e.target.value })}
              className={inputCls}
            >
              <option value="All">All Statuses</option>
              <option value="For Sale">For Sale</option>
              <option value="For Rent">For Rent</option>
              <option value="Pending">Pending</option>
              <option value="Sold">Sold</option>
            </select>
          </Field>
          <div className="grid grid-cols-2 gap-2">
            <Field label="Grid Columns">
              <select
                value={Number(p.columns || 3)}
                onChange={(e) => onUpdateProps({ columns: Number(e.target.value) })}
                className={inputCls}
              >
                <option value={2}>2 Columns</option>
                <option value={3}>3 Columns</option>
              </select>
            </Field>
            <Field label="Max Listings">
              <input
                type="number"
                min={1}
                max={24}
                value={Number(p.maxItems || 6)}
                onChange={(e) => onUpdateProps({ maxItems: Number(e.target.value) })}
                className={inputCls}
              />
            </Field>
          </div>
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={Boolean(p.featuredOnly)}
              onChange={(e) => onUpdateProps({ featuredOnly: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Show Featured Properties Only
          </label>
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={p.showFilterBar !== false}
              onChange={(e) => onUpdateProps({ showFilterBar: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Show Status Filter Pills
          </label>
        </SectionGroup>
      );

    case "featured-property": {
      const images = (p.images as string[]) || [];
      const amenities = (p.amenities as string[]) || [];
      return (
        <SectionGroup title="Property Spotlight">
          <div className="grid grid-cols-2 gap-2">
            <Field label="Badge">
              <input
                type="text"
                value={String(p.badge || "")}
                onChange={(e) => onUpdateProps({ badge: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="Status">
              <select
                value={String(p.status || "For Sale")}
                onChange={(e) => onUpdateProps({ status: e.target.value })}
                className={inputCls}
              >
                <option value="For Sale">For Sale</option>
                <option value="For Rent">For Rent</option>
                <option value="Pending">Pending</option>
                <option value="Sold">Sold</option>
              </select>
            </Field>
          </div>
          <div className="grid grid-cols-3 gap-1.5">
            <Field label="Beds">
              <input
                type="number"
                value={Number(p.bedrooms ?? 5)}
                onChange={(e) => onUpdateProps({ bedrooms: Number(e.target.value) })}
                className={inputCls}
              />
            </Field>
            <Field label="Baths">
              <input
                type="number"
                value={Number(p.bathrooms ?? 6)}
                onChange={(e) => onUpdateProps({ bathrooms: Number(e.target.value) })}
                className={inputCls}
              />
            </Field>
            <Field label="Year">
              <input
                type="text"
                value={String(p.yearBuilt || "2025")}
                onChange={(e) => onUpdateProps({ yearBuilt: e.target.value })}
                className={inputCls}
              />
            </Field>
          </div>
          <div className="grid grid-cols-2 gap-2">
            <Field label="Living Area">
              <input
                type="text"
                value={String(p.sqft || "")}
                onChange={(e) => onUpdateProps({ sqft: e.target.value })}
                className={inputCls}
              />
            </Field>
            <Field label="Lot Size">
              <input
                type="text"
                value={String(p.lotSize || "")}
                onChange={(e) => onUpdateProps({ lotSize: e.target.value })}
                className={inputCls}
              />
            </Field>
          </div>
          <Field label="Amenities (one per line)">
            <textarea
              rows={4}
              value={amenities.join("\n")}
              onChange={(e) =>
                onUpdateProps({
                  amenities: e.target.value.split("\n").filter((l) => l.trim()),
                })
              }
              className={inputCls}
            />
          </Field>
          <Field label={`Gallery Photos (${images.length})`}>
            <button
              type="button"
              onClick={() =>
                onOpenMediaPicker((a) =>
                  onUpdateProps({ images: [...images, a.url] })
                )
              }
              className="w-full py-1.5 px-3 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 flex items-center justify-center gap-1.5"
            >
              <Plus className="w-3.5 h-3.5" /> Add Property Photo
            </button>
          </Field>
        </SectionGroup>
      );
    }

    case "mortgage-calculator":
      return (
        <SectionGroup title="Mortgage Defaults">
          <Field label="Default Home Price ($)">
            <input
              type="number"
              step={25000}
              value={Number(p.defaultHomePrice || 1850000)}
              onChange={(e) => onUpdateProps({ defaultHomePrice: Number(e.target.value) })}
              className={inputCls}
            />
          </Field>
          <div className="grid grid-cols-2 gap-2">
            <Field label="Down Payment (%)">
              <input
                type="number"
                value={Number(p.defaultDownPaymentPercent || 20)}
                onChange={(e) =>
                  onUpdateProps({ defaultDownPaymentPercent: Number(e.target.value) })
                }
                className={inputCls}
              />
            </Field>
            <Field label="Interest Rate (%)">
              <input
                type="number"
                step={0.125}
                value={Number(p.defaultInterestRate || 6.25)}
                onChange={(e) =>
                  onUpdateProps({ defaultInterestRate: Number(e.target.value) })
                }
                className={inputCls}
              />
            </Field>
          </div>
          <div className="grid grid-cols-2 gap-2">
            <Field label="Tax Rate (%/yr)">
              <input
                type="number"
                step={0.05}
                value={Number(p.annualTaxRate ?? 1.15)}
                onChange={(e) => onUpdateProps({ annualTaxRate: Number(e.target.value) })}
                className={inputCls}
              />
            </Field>
            <Field label="Monthly HOA ($)">
              <input
                type="number"
                value={Number(p.monthlyHoa ?? 450)}
                onChange={(e) => onUpdateProps({ monthlyHoa: Number(e.target.value) })}
                className={inputCls}
              />
            </Field>
          </div>
          <Field label="Lender CTA Text">
            <input
              type="text"
              value={String(p.ctaText || "")}
              onChange={(e) => onUpdateProps({ ctaText: e.target.value })}
              className={inputCls}
            />
          </Field>
        </SectionGroup>
      );

    case "agent-grid":
      return (
        <SectionGroup title="Real Estate Agents">
          <label className="flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs font-medium text-emerald-900 cursor-pointer">
            <span>Sync Live from CMS Agents</span>
            <input
              type="checkbox"
              checked={p.syncWithCms !== false}
              onChange={(e) => onUpdateProps({ syncWithCms: e.target.checked })}
              className="accent-emerald-600"
            />
          </label>
          <p className="text-[11px] text-slate-500 leading-relaxed">
            When enabled, agent cards automatically display all advisors managed in your CMS Dashboard &gt; Agents section.
          </p>
        </SectionGroup>
      );

    case "neighborhood-guide": {
      const items = (p.items as NeighborhoodItem[]) || [];
      return (
        <SectionGroup title="Neighborhood Cards">
          <div className="space-y-2.5">
            {items.map((area, idx) => (
              <div
                key={area.id}
                className="p-2.5 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5"
              >
                <div className="flex items-center justify-between gap-1.5">
                  <input
                    type="text"
                    value={area.name}
                    onChange={(e) => {
                      const next = items.map((x, i) =>
                        i === idx ? { ...x, name: e.target.value } : x
                      );
                      onUpdateProps({ items: next });
                    }}
                    className={`${inputCls} font-semibold flex-1`}
                    placeholder="Neighborhood"
                  />
                  <button
                    type="button"
                    onClick={() =>
                      onUpdateProps({ items: items.filter((_, i) => i !== idx) })
                    }
                    className="p-1 text-slate-400 hover:text-red-600"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                  </button>
                </div>
                <div className="grid grid-cols-2 gap-1.5">
                  <input
                    type="text"
                    value={area.avgPrice}
                    onChange={(e) => {
                      const next = items.map((x, i) =>
                        i === idx ? { ...x, avgPrice: e.target.value } : x
                      );
                      onUpdateProps({ items: next });
                    }}
                    placeholder="$4.2M Avg"
                    className={inputCls}
                  />
                  <input
                    type="number"
                    value={area.walkScore}
                    onChange={(e) => {
                      const next = items.map((x, i) =>
                        i === idx ? { ...x, walkScore: Number(e.target.value) } : x
                      );
                      onUpdateProps({ items: next });
                    }}
                    placeholder="Walk Score"
                    className={inputCls}
                  />
                </div>
              </div>
            ))}
            <button
              type="button"
              onClick={() =>
                onUpdateProps({
                  items: [
                    ...items,
                    {
                      id: generateBlockId("nbh"),
                      name: "Pacific Palisades",
                      city: "Los Angeles",
                      avgPrice: "$5.4M Avg",
                      walkScore: 81,
                      listingsCount: 12,
                      description: "Coastal village charm with ocean-view trails and modern family estates.",
                      imageUrl: RE_PHOTOS.modernPool,
                    },
                  ],
                })
              }
              className="w-full py-1.5 rounded-lg border border-dashed border-slate-300 text-xs font-medium text-slate-600 hover:border-blue-500 hover:text-blue-600"
            >
              + Add Neighborhood
            </button>
          </div>
        </SectionGroup>
      );
    }

    case "floorplan-specs": {
      const levels = (p.levels as FloorPlanLevel[]) || [];
      return (
        <SectionGroup title="Floor Plan Levels">
          <div className="space-y-2.5">
            {levels.map((lvl, idx) => (
              <div
                key={lvl.id}
                className="p-2.5 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5"
              >
                <div className="flex items-center gap-1.5">
                  <input
                    type="text"
                    value={lvl.levelName}
                    onChange={(e) => {
                      const next = levels.map((x, i) =>
                        i === idx ? { ...x, levelName: e.target.value } : x
                      );
                      onUpdateProps({ levels: next });
                    }}
                    className={`${inputCls} font-semibold flex-1`}
                  />
                  <input
                    type="text"
                    value={lvl.totalSqft}
                    onChange={(e) => {
                      const next = levels.map((x, i) =>
                        i === idx ? { ...x, totalSqft: e.target.value } : x
                      );
                      onUpdateProps({ levels: next });
                    }}
                    className={`${inputCls} w-24 font-mono`}
                  />
                  <button
                    type="button"
                    onClick={() =>
                      onUpdateProps({ levels: levels.filter((_, i) => i !== idx) })
                    }
                    className="p-1 text-slate-400 hover:text-red-600"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                  </button>
                </div>
                <textarea
                  rows={2}
                  value={lvl.highlights}
                  onChange={(e) => {
                    const next = levels.map((x, i) =>
                      i === idx ? { ...x, highlights: e.target.value } : x
                    );
                    onUpdateProps({ levels: next });
                  }}
                  className={inputCls}
                />
              </div>
            ))}
            <button
              type="button"
              onClick={() =>
                onUpdateProps({
                  levels: [
                    ...levels,
                    {
                      id: generateBlockId("flr"),
                      levelName: "Lower Level / Wellness",
                      totalSqft: "1,400 sq ft",
                      highlights: "Screening room, climate wine vault, and cedar sauna.",
                      rooms: [
                        { name: "Private Cinema", dimensions: "22' x 18'" },
                        { name: "Wine Tasting Room", dimensions: "16' x 12'" },
                      ],
                    },
                  ],
                })
              }
              className="w-full py-1.5 rounded-lg border border-dashed border-slate-300 text-xs font-medium text-slate-600 hover:border-blue-500 hover:text-blue-600"
            >
              + Add Floor Level
            </button>
          </div>
        </SectionGroup>
      );
    }

    case "tour-booking":
      return (
        <SectionGroup title="Schedule Tour Form">
          <Field label="Default Property Name">
            <input
              type="text"
              value={String(p.defaultPropertyTitle || "")}
              onChange={(e) => onUpdateProps({ defaultPropertyTitle: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Listing Advisor Name">
            <input
              type="text"
              value={String(p.agentName || "")}
              onChange={(e) => onUpdateProps({ agentName: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Advisor Role & License">
            <input
              type="text"
              value={String(p.agentRole || "")}
              onChange={(e) => onUpdateProps({ agentRole: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Advisor Direct Phone">
            <input
              type="text"
              value={String(p.agentPhone || "")}
              onChange={(e) => onUpdateProps({ agentPhone: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Advisor Portrait">
            <button
              type="button"
              onClick={() =>
                onOpenMediaPicker((a) => onUpdateProps({ agentPhotoUrl: a.url }))
              }
              className="w-full py-1.5 px-3 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 flex items-center justify-center gap-1.5"
            >
              <ImageIcon className="w-3.5 h-3.5" /> Choose Advisor Photo
            </button>
          </Field>
          <Field label="Submit Button Label">
            <input
              type="text"
              value={String(p.buttonText || "")}
              onChange={(e) => onUpdateProps({ buttonText: e.target.value })}
              className={inputCls}
            />
          </Field>
        </SectionGroup>
      );

    case "heading":
      return (
        <SectionGroup title="Heading Content">
          <Field label="Heading Level">
            <div className="grid grid-cols-6 gap-1">
              {(["h1", "h2", "h3", "h4", "h5", "h6"] as const).map((lvl) => (
                <button
                  key={lvl}
                  type="button"
                  onClick={() => {
                    const sizeMap = { h1: 48, h2: 36, h3: 26, h4: 22, h5: 18, h6: 16 };
                    onUpdateProps({ level: lvl });
                    onUpdateStyles({ fontSize: sizeMap[lvl] });
                  }}
                  className={`py-1.5 rounded text-xs font-semibold uppercase border ${
                    p.level === lvl
                      ? "bg-slate-900 text-white border-slate-900"
                      : "bg-white text-slate-600 border-slate-200 hover:bg-slate-50"
                  }`}
                >
                  {lvl}
                </button>
              ))}
            </div>
          </Field>
          <Field label="Heading Text">
            <textarea
              rows={2}
              value={String(p.text || "")}
              onChange={(e) => onUpdateProps({ text: e.target.value })}
              className={inputCls}
            />
          </Field>
        </SectionGroup>
      );

    case "paragraph":
      return (
        <SectionGroup title="Rich Text">
          <p className="text-[11px] text-slate-500 leading-relaxed bg-blue-50/70 border border-blue-100 rounded-lg p-2.5">
            Tip: Click directly on the paragraph in the canvas to type and use the floating inline rich-text toolbar for bold, italics, links, and lists.
          </p>
          <Field label="HTML Source">
            <textarea
              rows={5}
              value={String(p.html || "")}
              onChange={(e) => onUpdateProps({ html: e.target.value })}
              className={`${inputCls} font-mono text-[11px]`}
            />
          </Field>
        </SectionGroup>
      );

    case "image":
      return (
        <SectionGroup title="Image Asset">
          <Field label="Selected Image">
            <div className="space-y-2">
              {Boolean(p.url) && (
                <img
                  src={String(p.url)}
                  alt={String(p.alt || "")}
                  className="w-full h-32 object-cover rounded-lg border border-slate-200"
                />
              )}
              <button
                type="button"
                onClick={() =>
                  onOpenMediaPicker((asset) =>
                    onUpdateProps({ url: asset.url, alt: asset.altText })
                  )
                }
                className="w-full py-2 px-3 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 transition-colors flex items-center justify-center gap-1.5"
              >
                <ImageIcon className="w-3.5 h-3.5" /> Open Media Library
              </button>
            </div>
          </Field>
          <Field label="Image URL">
            <input
              type="text"
              value={String(p.url || "")}
              onChange={(e) => onUpdateProps({ url: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Alt Text">
            <input
              type="text"
              value={String(p.alt || "")}
              onChange={(e) => onUpdateProps({ alt: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Aspect Ratio">
            <select
              value={String(p.aspectRatio || "16/9")}
              onChange={(e) => onUpdateProps({ aspectRatio: e.target.value })}
              className={inputCls}
            >
              <option value="auto">Original (Auto)</option>
              <option value="16/9">Widescreen (16:9)</option>
              <option value="4/3">Editorial (4:3)</option>
              <option value="1/1">Square (1:1)</option>
              <option value="3/4">Portrait (3:4)</option>
              <option value="21/9">Cinema (21:9)</option>
            </select>
          </Field>
          <Field label={`Width (${Number(p.widthPercent ?? 100)}%)`}>
            <input
              type="range"
              min={30}
              max={100}
              value={Number(p.widthPercent ?? 100)}
              onChange={(e) => onUpdateProps({ widthPercent: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={Boolean(p.showCaption)}
              onChange={(e) => onUpdateProps({ showCaption: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Show Caption
          </label>
          {Boolean(p.showCaption) && (
            <Field label="Caption">
              <input
                type="text"
                value={String(p.caption || "")}
                onChange={(e) => onUpdateProps({ caption: e.target.value })}
                className={inputCls}
              />
            </Field>
          )}
        </SectionGroup>
      );

    case "button":
      return (
        <SectionGroup title="Button Configuration">
          <Field label="Primary Label">
            <input
              type="text"
              value={String(p.text || "")}
              onChange={(e) => onUpdateProps({ text: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Primary Link URL">
            <input
              type="text"
              value={String(p.url || "")}
              onChange={(e) => onUpdateProps({ url: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Variant">
            <div className="grid grid-cols-3 gap-1">
              {(["solid", "outline", "ghost"] as const).map((v) => (
                <button
                  key={v}
                  type="button"
                  onClick={() => onUpdateProps({ variant: v })}
                  className={`py-1.5 rounded text-xs font-medium capitalize border ${
                    p.variant === v
                      ? "bg-slate-900 text-white border-slate-900"
                      : "bg-white text-slate-600 border-slate-200"
                  }`}
                >
                  {v}
                </button>
              ))}
            </div>
          </Field>
          <Field label="Size & Alignment">
            <div className="grid grid-cols-2 gap-2">
              <select
                value={String(p.size || "md")}
                onChange={(e) => onUpdateProps({ size: e.target.value })}
                className={inputCls}
              >
                <option value="sm">Small</option>
                <option value="md">Medium</option>
                <option value="lg">Large</option>
              </select>
              <select
                value={String(p.align || "left")}
                onChange={(e) => onUpdateProps({ align: e.target.value })}
                className={inputCls}
              >
                <option value="left">Align Left</option>
                <option value="center">Center</option>
                <option value="right">Align Right</option>
              </select>
            </div>
          </Field>
          <Field label="Button Fill Color">
            <ColorControl
              value={String(p.buttonColor || "#111827")}
              onChange={(v) => onUpdateProps({ buttonColor: v })}
            />
          </Field>
          <Field label={`Corner Radius (${Number(p.buttonRadius ?? 8)}px)`}>
            <input
              type="range"
              min={0}
              max={40}
              value={Number(p.buttonRadius ?? 8)}
              onChange={(e) => onUpdateProps({ buttonRadius: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
            <input
              type="checkbox"
              checked={Boolean(p.showSecondButton)}
              onChange={(e) => onUpdateProps({ showSecondButton: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Show Secondary Button
          </label>
          {Boolean(p.showSecondButton) && (
            <div className="space-y-2 pt-1">
              <input
                type="text"
                value={String(p.secondText || "")}
                onChange={(e) => onUpdateProps({ secondText: e.target.value })}
                placeholder="Secondary text"
                className={inputCls}
              />
              <input
                type="text"
                value={String(p.secondUrl || "")}
                onChange={(e) => onUpdateProps({ secondUrl: e.target.value })}
                placeholder="Secondary URL"
                className={inputCls}
              />
            </div>
          )}
        </SectionGroup>
      );

    case "columns": {
      const colCount = block.columns?.length || 2;
      return (
        <SectionGroup title="Columns Grid">
          <Field label="Number of Columns">
            <div className="grid grid-cols-3 gap-1.5">
              {[2, 3, 4].map((n) => (
                <button
                  key={n}
                  type="button"
                  onClick={() => onUpdateColumnsCount(n)}
                  className={`py-1.5 rounded-lg text-xs font-semibold border ${
                    colCount === n
                      ? "bg-slate-900 text-white border-slate-900"
                      : "bg-white text-slate-600 border-slate-200 hover:bg-slate-50"
                  }`}
                >
                  {n} Cols
                </button>
              ))}
            </div>
          </Field>
          {colCount === 2 && (
            <Field label="Column Proportion">
              <div className="grid grid-cols-3 gap-1.5">
                {["1:1", "2:1", "1:2"].map((r) => (
                  <button
                    key={r}
                    type="button"
                    onClick={() => onUpdateProps({ ratio: r })}
                    className={`py-1.5 rounded-lg text-xs font-mono border ${
                      p.ratio === r
                        ? "bg-blue-600 text-white border-blue-600"
                        : "bg-white text-slate-600 border-slate-200"
                    }`}
                  >
                    {r}
                  </button>
                ))}
              </div>
            </Field>
          )}
          <Field label={`Column Gap (${Number(p.gap ?? 24)}px)`}>
            <input
              type="range"
              min={0}
              max={64}
              step={4}
              value={Number(p.gap ?? 24)}
              onChange={(e) => onUpdateProps({ gap: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
          <Field label="Vertical Alignment">
            <select
              value={String(p.verticalAlign || "top")}
              onChange={(e) => onUpdateProps({ verticalAlign: e.target.value })}
              className={inputCls}
            >
              <option value="top">Top</option>
              <option value="center">Middle</option>
              <option value="bottom">Bottom</option>
            </select>
          </Field>
        </SectionGroup>
      );
    }

    case "section":
      return (
        <SectionGroup title="Section Container">
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={p.boxed !== false}
              onChange={(e) => onUpdateProps({ boxed: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Constrain inner content width
          </label>
          {p.boxed !== false && (
            <Field label={`Inner Width (${Number(p.contentWidth || 1080)}px)`}>
              <input
                type="range"
                min={640}
                max={1400}
                step={20}
                value={Number(p.contentWidth || 1080)}
                onChange={(e) => onUpdateProps({ contentWidth: Number(e.target.value) })}
                className="w-full accent-blue-600"
              />
            </Field>
          )}
          <p className="text-[11px] text-slate-500">
            Switch to the <strong>Style</strong> tab to configure background images, overlays, gradients, or borders for this section.
          </p>
        </SectionGroup>
      );

    case "hero":
      return (
        <SectionGroup title="Hero Banner">
          <Field label="Background Photo">
            <button
              type="button"
              onClick={() =>
                onOpenMediaPicker((a) => onUpdateStyles({ backgroundImage: a.url }))
              }
              className="w-full py-2 px-3 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 flex items-center justify-center gap-1.5"
            >
              <ImageIcon className="w-3.5 h-3.5" /> Change Hero Photo
            </button>
          </Field>
          <Field label={`Minimum Height (${Number(p.minHeight || 480)}px)`}>
            <input
              type="range"
              min={300}
              max={780}
              step={20}
              value={Number(p.minHeight || 480)}
              onChange={(e) => onUpdateProps({ minHeight: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
          <Field label="Content Alignment">
            <div className="grid grid-cols-3 gap-1">
              {(["left", "center", "right"] as const).map((a) => (
                <button
                  key={a}
                  type="button"
                  onClick={() => onUpdateProps({ contentAlign: a })}
                  className={`py-1.5 rounded text-xs capitalize border ${
                    p.contentAlign === a
                      ? "bg-slate-900 text-white border-slate-900"
                      : "bg-white text-slate-600 border-slate-200"
                  }`}
                >
                  {a}
                </button>
              ))}
            </div>
          </Field>
          <Field label="Primary Button URL">
            <input
              type="text"
              value={String(p.primaryButtonUrl || "")}
              onChange={(e) => onUpdateProps({ primaryButtonUrl: e.target.value })}
              className={inputCls}
            />
          </Field>
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={Boolean(p.showSecondaryButton)}
              onChange={(e) => onUpdateProps({ showSecondaryButton: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Show Secondary CTA Button
          </label>
          {Boolean(p.showSecondaryButton) && (
            <Field label="Secondary Button URL">
              <input
                type="text"
                value={String(p.secondaryButtonUrl || "")}
                onChange={(e) => onUpdateProps({ secondaryButtonUrl: e.target.value })}
                className={inputCls}
              />
            </Field>
          )}
        </SectionGroup>
      );

    case "media-text":
      return (
        <SectionGroup title="Media & Text Split">
          <Field label="Media Placement">
            <div className="grid grid-cols-2 gap-1.5">
              {(["left", "right"] as const).map((pos) => (
                <button
                  key={pos}
                  type="button"
                  onClick={() => onUpdateProps({ mediaPosition: pos })}
                  className={`py-1.5 rounded-lg text-xs font-medium capitalize border ${
                    p.mediaPosition === pos
                      ? "bg-slate-900 text-white border-slate-900"
                      : "bg-white text-slate-600 border-slate-200"
                  }`}
                >
                  Image {pos}
                </button>
              ))}
            </div>
          </Field>
          <Field label="Feature Image">
            <button
              type="button"
              onClick={() =>
                onOpenMediaPicker((a) =>
                  onUpdateProps({ imageUrl: a.url, imageAlt: a.altText })
                )
              }
              className="w-full py-2 px-3 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 flex items-center justify-center gap-1.5"
            >
              <ImageIcon className="w-3.5 h-3.5" /> Pick From Media Library
            </button>
          </Field>
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={Boolean(p.showButton)}
              onChange={(e) => onUpdateProps({ showButton: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Show CTA Button
          </label>
          {Boolean(p.showButton) && (
            <Field label="Button Link URL">
              <input
                type="text"
                value={String(p.buttonUrl || "")}
                onChange={(e) => onUpdateProps({ buttonUrl: e.target.value })}
                className={inputCls}
              />
            </Field>
          )}
        </SectionGroup>
      );

    case "feature-grid": {
      const items = (p.items as FeatureItem[]) || [];
      return (
        <SectionGroup title="Feature Cards">
          <Field label="Columns & Card Style">
            <div className="grid grid-cols-2 gap-2">
              <select
                value={Number(p.columns || 3)}
                onChange={(e) => onUpdateProps({ columns: Number(e.target.value) })}
                className={inputCls}
              >
                <option value={2}>2 Columns</option>
                <option value={3}>3 Columns</option>
                <option value={4}>4 Columns</option>
              </select>
              <select
                value={String(p.cardStyle || "bordered")}
                onChange={(e) => onUpdateProps({ cardStyle: e.target.value })}
                className={inputCls}
              >
                <option value="bordered">Bordered</option>
                <option value="elevated">Elevated</option>
                <option value="minimal">Minimal</option>
              </select>
            </div>
          </Field>
          <div className="space-y-2">
            <div className="flex items-center justify-between">
              <span className="text-[11px] font-medium text-slate-600">
                Cards ({items.length})
              </span>
              <button
                type="button"
                onClick={() =>
                  onUpdateProps({
                    items: [
                      ...items,
                      {
                        id: generateBlockId("ftr"),
                        icon: "Sparkles",
                        title: "New Capability",
                        description: "Describe how this feature delights your audience.",
                      },
                    ],
                  })
                }
                className="inline-flex items-center gap-1 text-[11px] font-semibold text-blue-600 hover:text-blue-700"
              >
                <Plus className="w-3 h-3" /> Add Card
              </button>
            </div>
            {items.map((it, idx) => (
              <div
                key={it.id}
                className="p-2.5 rounded-lg border border-slate-200 bg-slate-50/70 space-y-1.5"
              >
                <div className="flex items-center justify-between gap-2">
                  <select
                    value={it.icon}
                    onChange={(e) => {
                      const next = items.map((x, i) =>
                        i === idx ? { ...x, icon: e.target.value } : x
                      );
                      onUpdateProps({ items: next });
                    }}
                    className="text-[11px] px-1.5 py-1 rounded border border-slate-200 bg-white"
                  >
                    {["Layers", "Palette", "Zap", "Shield", "Sparkles", "Globe", "Compass", "Feather"].map(
                      (ic) => (
                        <option key={ic} value={ic}>
                          {ic}
                        </option>
                      )
                    )}
                  </select>
                  <button
                    type="button"
                    onClick={() =>
                      onUpdateProps({ items: items.filter((_, i) => i !== idx) })
                    }
                    className="p-1 text-slate-400 hover:text-red-600"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                  </button>
                </div>
                <input
                  type="text"
                  value={it.title}
                  onChange={(e) => {
                    const next = items.map((x, i) =>
                      i === idx ? { ...x, title: e.target.value } : x
                    );
                    onUpdateProps({ items: next });
                  }}
                  className={inputCls}
                />
              </div>
            ))}
          </div>
        </SectionGroup>
      );
    }

    case "gallery": {
      const images = (p.images as GalleryImage[]) || [];
      return (
        <SectionGroup title="Photo Gallery">
          <div className="grid grid-cols-2 gap-2">
            <Field label="Columns">
              <select
                value={Number(p.columns || 3)}
                onChange={(e) => onUpdateProps({ columns: Number(e.target.value) })}
                className={inputCls}
              >
                <option value={2}>2 Columns</option>
                <option value={3}>3 Columns</option>
                <option value={4}>4 Columns</option>
              </select>
            </Field>
            <Field label="Aspect Ratio">
              <select
                value={String(p.aspectRatio || "4/3")}
                onChange={(e) => onUpdateProps({ aspectRatio: e.target.value })}
                className={inputCls}
              >
                <option value="4/3">4:3</option>
                <option value="1/1">1:1 Square</option>
                <option value="16/9">16:9 Wide</option>
                <option value="3/4">3:4 Portrait</option>
              </select>
            </Field>
          </div>
          <button
            type="button"
            onClick={() =>
              onOpenMediaPicker((asset) => {
                onUpdateProps({
                  images: [
                    ...images,
                    {
                      id: generateBlockId("gal"),
                      url: asset.url,
                      alt: asset.altText,
                      caption: asset.altText,
                    },
                  ],
                });
              })
            }
            className="w-full py-2 px-3 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 flex items-center justify-center gap-1.5"
          >
            <Plus className="w-3.5 h-3.5" /> Add Photo from Media Library
          </button>
          <div className="space-y-2">
            {images.map((img, idx) => (
              <div
                key={img.id}
                className="flex items-center gap-2 p-1.5 rounded-lg border border-slate-200 bg-slate-50"
              >
                <img
                  src={img.url}
                  alt={img.alt}
                  className="w-10 h-10 rounded object-cover shrink-0"
                />
                <input
                  type="text"
                  value={img.caption || ""}
                  onChange={(e) => {
                    const next = images.map((im, i) =>
                      i === idx ? { ...im, caption: e.target.value } : im
                    );
                    onUpdateProps({ images: next });
                  }}
                  placeholder="Caption..."
                  className={`${inputCls} flex-1`}
                />
                <button
                  type="button"
                  onClick={() =>
                    onUpdateProps({ images: images.filter((_, i) => i !== idx) })
                  }
                  className="p-1 text-slate-400 hover:text-red-600"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                </button>
              </div>
            ))}
          </div>
        </SectionGroup>
      );
    }

    case "testimonial":
      return (
        <SectionGroup title="Testimonial">
          <Field label="Author Portrait">
            <button
              type="button"
              onClick={() =>
                onOpenMediaPicker((a) => onUpdateProps({ avatarUrl: a.url }))
              }
              className="w-full py-2 px-3 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 flex items-center justify-center gap-1.5"
            >
              <ImageIcon className="w-3.5 h-3.5" /> Select Author Photo
            </button>
          </Field>
          <Field label={`Star Rating (${Number(p.rating ?? 5)} / 5)`}>
            <input
              type="range"
              min={1}
              max={5}
              value={Number(p.rating ?? 5)}
              onChange={(e) => onUpdateProps({ rating: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
        </SectionGroup>
      );

    case "stats": {
      const items = (p.items as StatItem[]) || [];
      return (
        <SectionGroup title="Metrics">
          <div className="space-y-2">
            {items.map((st, idx) => (
              <div
                key={st.id}
                className="p-2.5 rounded-lg border border-slate-200 bg-slate-50 space-y-1.5"
              >
                <div className="flex items-center gap-1.5">
                  <input
                    type="text"
                    value={st.value}
                    onChange={(e) => {
                      const next = items.map((x, i) =>
                        i === idx ? { ...x, value: e.target.value } : x
                      );
                      onUpdateProps({ items: next });
                    }}
                    placeholder="140+"
                    className={`${inputCls} w-20 font-bold`}
                  />
                  <input
                    type="text"
                    value={st.label}
                    onChange={(e) => {
                      const next = items.map((x, i) =>
                        i === idx ? { ...x, label: e.target.value } : x
                      );
                      onUpdateProps({ items: next });
                    }}
                    placeholder="Label"
                    className={`${inputCls} flex-1`}
                  />
                  <button
                    type="button"
                    onClick={() =>
                      onUpdateProps({ items: items.filter((_, i) => i !== idx) })
                    }
                    className="p-1 text-slate-400 hover:text-red-600"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            ))}
            <button
              type="button"
              onClick={() =>
                onUpdateProps({
                  items: [
                    ...items,
                    { id: generateBlockId("st"), value: "99%", label: "New Metric", sublabel: "" },
                  ],
                })
              }
              className="w-full py-1.5 rounded-lg border border-dashed border-slate-300 text-xs font-medium text-slate-600 hover:border-blue-500 hover:text-blue-600"
            >
              + Add Metric
            </button>
          </div>
        </SectionGroup>
      );
    }

    case "pricing": {
      const tiers = (p.tiers as PricingTier[]) || [];
      return (
        <SectionGroup title="Pricing Tiers">
          <div className="space-y-3">
            {tiers.map((tier, idx) => (
              <div
                key={tier.id}
                className="p-3 rounded-xl border border-slate-200 bg-slate-50/80 space-y-2"
              >
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-slate-800">{tier.name}</span>
                  <div className="flex items-center gap-2">
                    <label className="flex items-center gap-1 text-[10px] text-slate-600 cursor-pointer">
                      <input
                        type="checkbox"
                        checked={Boolean(tier.highlighted)}
                        onChange={(e) => {
                          const next = tiers.map((t, i) =>
                            i === idx ? { ...t, highlighted: e.target.checked } : t
                          );
                          onUpdateProps({ tiers: next });
                        }}
                      />
                      Highlight
                    </label>
                    <button
                      type="button"
                      onClick={() =>
                        onUpdateProps({ tiers: tiers.filter((_, i) => i !== idx) })
                      }
                      className="text-slate-400 hover:text-red-600"
                    >
                      <Trash2 className="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
                <div className="grid grid-cols-2 gap-1.5">
                  <input
                    type="text"
                    value={tier.name}
                    onChange={(e) => {
                      const next = tiers.map((t, i) =>
                        i === idx ? { ...t, name: e.target.value } : t
                      );
                      onUpdateProps({ tiers: next });
                    }}
                    className={inputCls}
                    placeholder="Plan name"
                  />
                  <input
                    type="text"
                    value={tier.price}
                    onChange={(e) => {
                      const next = tiers.map((t, i) =>
                        i === idx ? { ...t, price: e.target.value } : t
                      );
                      onUpdateProps({ tiers: next });
                    }}
                    className={inputCls}
                    placeholder="$49"
                  />
                </div>
                <textarea
                  rows={3}
                  value={tier.features.join("\n")}
                  onChange={(e) => {
                    const next = tiers.map((t, i) =>
                      i === idx
                        ? { ...t, features: e.target.value.split("\n").filter(Boolean) }
                        : t
                    );
                    onUpdateProps({ tiers: next });
                  }}
                  placeholder="One feature per line"
                  className={`${inputCls} text-[11px]`}
                />
              </div>
            ))}
            <button
              type="button"
              onClick={() =>
                onUpdateProps({
                  tiers: [
                    ...tiers,
                    {
                      id: generateBlockId("prc"),
                      name: "Custom Plan",
                      price: "$99",
                      period: "/month",
                      description: "Tailored plan for your needs.",
                      highlighted: false,
                      features: ["Unlimited pages", "Priority support"],
                      buttonText: "Get Started",
                      buttonUrl: "#contact",
                    },
                  ],
                })
              }
              className="w-full py-1.5 rounded-lg border border-dashed border-slate-300 text-xs font-medium text-slate-600 hover:border-blue-500 hover:text-blue-600"
            >
              + Add Pricing Tier
            </button>
          </div>
        </SectionGroup>
      );
    }

    case "accordion": {
      const items = (p.items as AccordionItem[]) || [];
      return (
        <SectionGroup title="FAQ Items">
          <div className="space-y-2.5">
            {items.map((item, idx) => (
              <div
                key={item.id}
                className="p-2.5 rounded-lg border border-slate-200 bg-slate-50 space-y-1.5"
              >
                <div className="flex items-center gap-1.5">
                  <input
                    type="text"
                    value={item.question}
                    onChange={(e) => {
                      const next = items.map((x, i) =>
                        i === idx ? { ...x, question: e.target.value } : x
                      );
                      onUpdateProps({ items: next });
                    }}
                    className={`${inputCls} font-semibold flex-1`}
                  />
                  <button
                    type="button"
                    onClick={() =>
                      onUpdateProps({ items: items.filter((_, i) => i !== idx) })
                    }
                    className="p-1 text-slate-400 hover:text-red-600"
                  >
                    <Trash2 className="w-3.5 h-3.5" />
                  </button>
                </div>
                <textarea
                  rows={2}
                  value={item.answer}
                  onChange={(e) => {
                    const next = items.map((x, i) =>
                      i === idx ? { ...x, answer: e.target.value } : x
                    );
                    onUpdateProps({ items: next });
                  }}
                  className={inputCls}
                />
              </div>
            ))}
            <button
              type="button"
              onClick={() =>
                onUpdateProps({
                  items: [
                    ...items,
                    {
                      id: generateBlockId("faq"),
                      question: "New Frequently Asked Question?",
                      answer: "Write a clear, helpful answer here.",
                    },
                  ],
                })
              }
              className="w-full py-1.5 rounded-lg border border-dashed border-slate-300 text-xs font-medium text-slate-600 hover:border-blue-500 hover:text-blue-600"
            >
              + Add FAQ Question
            </button>
          </div>
        </SectionGroup>
      );
    }

    case "navbar":
    case "footer": {
      const links = (p.links as NavLinkItem[]) || [];
      return (
        <SectionGroup title={block.type === "navbar" ? "Navigation Links" : "Footer Links"}>
          {block.type === "navbar" && (
            <>
              <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input
                  type="checkbox"
                  checked={Boolean(p.showCta)}
                  onChange={(e) => onUpdateProps({ showCta: e.target.checked })}
                  className="rounded accent-blue-600"
                />
                Show Right CTA Button
              </label>
              {Boolean(p.showCta) && (
                <div className="grid grid-cols-2 gap-1.5">
                  <input
                    type="text"
                    value={String(p.ctaText || "")}
                    onChange={(e) => onUpdateProps({ ctaText: e.target.value })}
                    placeholder="CTA label"
                    className={inputCls}
                  />
                  <input
                    type="text"
                    value={String(p.ctaUrl || "")}
                    onChange={(e) => onUpdateProps({ ctaUrl: e.target.value })}
                    placeholder="#contact"
                    className={inputCls}
                  />
                </div>
              )}
            </>
          )}
          <div className="space-y-1.5">
            {links.map((lnk, idx) => (
              <div key={lnk.id} className="flex items-center gap-1.5">
                <input
                  type="text"
                  value={lnk.label}
                  onChange={(e) => {
                    const next = links.map((l, i) =>
                      i === idx ? { ...l, label: e.target.value } : l
                    );
                    onUpdateProps({ links: next });
                  }}
                  className={`${inputCls} w-24`}
                />
                <input
                  type="text"
                  value={lnk.url}
                  onChange={(e) => {
                    const next = links.map((l, i) =>
                      i === idx ? { ...l, url: e.target.value } : l
                    );
                    onUpdateProps({ links: next });
                  }}
                  className={`${inputCls} flex-1 font-mono`}
                />
                <button
                  type="button"
                  onClick={() =>
                    onUpdateProps({ links: links.filter((_, i) => i !== idx) })
                  }
                  className="p-1 text-slate-400 hover:text-red-600"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                </button>
              </div>
            ))}
            <button
              type="button"
              onClick={() =>
                onUpdateProps({
                  links: [...links, { id: generateBlockId("lnk"), label: "New Link", url: "#" }],
                })
              }
              className="w-full py-1.5 rounded-lg border border-dashed border-slate-300 text-xs font-medium text-slate-600 hover:border-blue-500 hover:text-blue-600"
            >
              + Add Link
            </button>
          </div>
        </SectionGroup>
      );
    }

    case "callout":
      return (
        <SectionGroup title="Callout Style">
          <Field label="Tone">
            <div className="grid grid-cols-2 gap-1.5">
              {(["info", "tip", "success", "warning"] as const).map((t) => (
                <button
                  key={t}
                  type="button"
                  onClick={() => onUpdateProps({ tone: t })}
                  className={`py-1.5 rounded-lg text-xs font-medium capitalize border ${
                    p.tone === t
                      ? "bg-slate-900 text-white border-slate-900"
                      : "bg-white text-slate-600 border-slate-200"
                  }`}
                >
                  {t}
                </button>
              ))}
            </div>
          </Field>
        </SectionGroup>
      );

    case "video":
      return (
        <SectionGroup title="Video Embed">
          <Field label="YouTube or Vimeo URL">
            <input
              type="text"
              value={String(p.url || "")}
              onChange={(e) => onUpdateProps({ url: e.target.value })}
              placeholder="https://www.youtube.com/watch?v=..."
              className={inputCls}
            />
          </Field>
          <Field label="Aspect Ratio">
            <select
              value={String(p.aspectRatio || "16/9")}
              onChange={(e) => onUpdateProps({ aspectRatio: e.target.value })}
              className={inputCls}
            >
              <option value="16/9">16:9 Widescreen</option>
              <option value="4/3">4:3 Standard</option>
              <option value="21/9">21:9 Cinema</option>
            </select>
          </Field>
          <Field label="Caption">
            <input
              type="text"
              value={String(p.caption || "")}
              onChange={(e) => onUpdateProps({ caption: e.target.value })}
              className={inputCls}
            />
          </Field>
        </SectionGroup>
      );

    case "form":
      return (
        <SectionGroup title="Form Fields">
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={Boolean(p.showNameField)}
              onChange={(e) => onUpdateProps({ showNameField: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Include Full Name Field
          </label>
          <label className="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
            <input
              type="checkbox"
              checked={Boolean(p.showMessageField)}
              onChange={(e) => onUpdateProps({ showMessageField: e.target.checked })}
              className="rounded accent-blue-600"
            />
            Include Message Textarea
          </label>
          <Field label="Submit Button Text">
            <input
              type="text"
              value={String(p.buttonText || "")}
              onChange={(e) => onUpdateProps({ buttonText: e.target.value })}
              className={inputCls}
            />
          </Field>
          <Field label="Success Message">
            <textarea
              rows={2}
              value={String(p.successMessage || "")}
              onChange={(e) => onUpdateProps({ successMessage: e.target.value })}
              className={inputCls}
            />
          </Field>
        </SectionGroup>
      );

    case "divider":
      return (
        <SectionGroup title="Divider Line">
          <Field label="Line Style">
            <div className="grid grid-cols-3 gap-1">
              {(["solid", "dashed", "dotted"] as const).map((st) => (
                <button
                  key={st}
                  type="button"
                  onClick={() => onUpdateProps({ style: st })}
                  className={`py-1.5 rounded text-xs capitalize border ${
                    p.style === st
                      ? "bg-slate-900 text-white border-slate-900"
                      : "bg-white text-slate-600 border-slate-200"
                  }`}
                >
                  {st}
                </button>
              ))}
            </div>
          </Field>
          <Field label={`Thickness (${Number(p.thickness ?? 1)}px)`}>
            <input
              type="range"
              min={1}
              max={8}
              value={Number(p.thickness ?? 1)}
              onChange={(e) => onUpdateProps({ thickness: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
          <Field label={`Width (${Number(p.widthPercent ?? 100)}%)`}>
            <input
              type="range"
              min={10}
              max={100}
              value={Number(p.widthPercent ?? 100)}
              onChange={(e) => onUpdateProps({ widthPercent: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
          <Field label="Line Color">
            <ColorControl
              value={String(p.color || "#E5E7EB")}
              onChange={(v) => onUpdateProps({ color: v })}
            />
          </Field>
        </SectionGroup>
      );

    case "spacer":
      return (
        <SectionGroup title="Spacer Height">
          <Field label={`Vertical Space (${Number(p.height ?? 48)}px)`}>
            <input
              type="range"
              min={8}
              max={240}
              step={4}
              value={Number(p.height ?? 48)}
              onChange={(e) => onUpdateProps({ height: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
        </SectionGroup>
      );

    case "html":
      return (
        <SectionGroup title="Custom HTML Snippet">
          <Field label="HTML Markup">
            <textarea
              rows={9}
              value={String(p.code || "")}
              onChange={(e) => onUpdateProps({ code: e.target.value })}
              className={`${inputCls} font-mono text-[11px]`}
            />
          </Field>
        </SectionGroup>
      );
  }
}

function BlockStyleControls({
  block,
  onUpdateStyles,
  onOpenMediaPicker,
}: {
  block: PageBlock;
  onUpdateStyles: (patch: Partial<BlockStyles>) => void;
  onOpenMediaPicker: (cb: (asset: { url: string; altText: string }) => void) => void;
}) {
  const s = block.styles || {};
  return (
    <>
      <SectionGroup title="Typography">
        <Field label="Font Family">
          <select
            value={s.fontFamily || ""}
            onChange={(e) => onUpdateStyles({ fontFamily: e.target.value || undefined })}
            className={inputCls}
          >
            {FONT_OPTIONS.map((f) => (
              <option key={f.label} value={f.value}>
                {f.label}
              </option>
            ))}
          </select>
        </Field>
        <div className="grid grid-cols-2 gap-2">
          <Field label="Size (px)">
            <input
              type="number"
              min={10}
              max={120}
              value={s.fontSize ?? ""}
              placeholder="Auto"
              onChange={(e) =>
                onUpdateStyles({
                  fontSize: e.target.value ? Number(e.target.value) : undefined,
                })
              }
              className={inputCls}
            />
          </Field>
          <Field label="Weight">
            <select
              value={s.fontWeight || ""}
              onChange={(e) => onUpdateStyles({ fontWeight: e.target.value || undefined })}
              className={inputCls}
            >
              <option value="">Default</option>
              <option value="300">Light (300)</option>
              <option value="400">Regular (400)</option>
              <option value="500">Medium (500)</option>
              <option value="600">Semibold (600)</option>
              <option value="700">Bold (700)</option>
              <option value="800">Extrabold (800)</option>
            </select>
          </Field>
        </div>
        <Field label="Text Alignment">
          <div className="grid grid-cols-4 gap-1">
            {(
              [
                { v: "left", Icon: AlignLeft },
                { v: "center", Icon: AlignCenter },
                { v: "right", Icon: AlignRight },
                { v: "justify", Icon: AlignJustify },
              ] as const
            ).map(({ v, Icon }) => (
              <button
                key={v}
                type="button"
                onClick={() => onUpdateStyles({ textAlign: v })}
                className={`py-1.5 rounded border flex items-center justify-center ${
                  s.textAlign === v
                    ? "bg-slate-900 text-white border-slate-900"
                    : "bg-white text-slate-600 border-slate-200 hover:bg-slate-50"
                }`}
              >
                <Icon className="w-3.5 h-3.5" />
              </button>
            ))}
          </div>
        </Field>
        <Field label="Text Color">
          <ColorControl
            value={s.textColor}
            allowClear
            onChange={(v) => onUpdateStyles({ textColor: v || undefined })}
          />
        </Field>
      </SectionGroup>

      <SectionGroup title="Background & Surface">
        <Field label="Background Color">
          <ColorControl
            value={s.backgroundColor}
            allowClear
            onChange={(v) =>
              onUpdateStyles({ backgroundColor: v || undefined, backgroundGradient: undefined })
            }
          />
        </Field>
        <Field label="Gradient Presets">
          <div className="grid grid-cols-3 gap-1.5">
            {GRADIENT_PRESETS.map((g) => (
              <button
                key={g.label}
                type="button"
                onClick={() => onUpdateStyles({ backgroundGradient: g.value || undefined })}
                className={`px-2 py-1.5 rounded-lg text-[10px] font-medium border truncate ${
                  (s.backgroundGradient || "") === g.value
                    ? "border-blue-600 ring-1 ring-blue-600"
                    : "border-slate-200"
                }`}
                style={{
                  backgroundImage: g.value || undefined,
                  color:
                    g.label === "Midnight Slate" || g.label === "Cobalt Dusk"
                      ? "#fff"
                      : "#334155",
                }}
              >
                {g.label}
              </button>
            ))}
          </div>
        </Field>
        <Field label="Background Image">
          <div className="flex items-center gap-1.5">
            <button
              type="button"
              onClick={() =>
                onOpenMediaPicker((a) =>
                  onUpdateStyles({
                    backgroundImage: a.url,
                    overlayOpacity: s.overlayOpacity ?? 0.45,
                  })
                )
              }
              className="flex-1 py-1.5 px-2.5 rounded-lg text-xs font-medium border border-slate-200 bg-slate-50 hover:border-blue-500 hover:text-blue-600 flex items-center justify-center gap-1.5"
            >
              <Sparkles className="w-3.5 h-3.5" />
              {s.backgroundImage ? "Change Image" : "Set BG Image"}
            </button>
            {s.backgroundImage && (
              <button
                type="button"
                onClick={() => onUpdateStyles({ backgroundImage: undefined })}
                className="p-1.5 rounded-lg border border-slate-200 text-red-500 hover:bg-red-50"
              >
                <Trash2 className="w-3.5 h-3.5" />
              </button>
            )}
          </div>
        </Field>
        {s.backgroundImage && (
          <Field label={`Image Overlay Opacity (${Math.round((s.overlayOpacity ?? 0.45) * 100)}%)`}>
            <input
              type="range"
              min={0}
              max={0.9}
              step={0.05}
              value={s.overlayOpacity ?? 0.45}
              onChange={(e) => onUpdateStyles({ overlayOpacity: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
        )}
      </SectionGroup>

      <SectionGroup title="Borders & Elevation">
        <div className="grid grid-cols-2 gap-2">
          <Field label={`Border (${s.borderWidth ?? 0}px)`}>
            <input
              type="range"
              min={0}
              max={8}
              value={s.borderWidth ?? 0}
              onChange={(e) => onUpdateStyles({ borderWidth: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
          <Field label={`Radius (${s.borderRadius ?? 0}px)`}>
            <input
              type="range"
              min={0}
              max={48}
              value={s.borderRadius ?? 0}
              onChange={(e) => onUpdateStyles({ borderRadius: Number(e.target.value) })}
              className="w-full accent-blue-600"
            />
          </Field>
        </div>
        {(s.borderWidth ?? 0) > 0 && (
          <Field label="Border Color">
            <ColorControl
              value={s.borderColor || "#E5E7EB"}
              onChange={(v) => onUpdateStyles({ borderColor: v })}
            />
          </Field>
        )}
        <Field label="Drop Shadow">
          <div className="grid grid-cols-5 gap-1">
            {(["none", "sm", "md", "lg", "xl"] as const).map((sh) => (
              <button
                key={sh}
                type="button"
                onClick={() => onUpdateStyles({ boxShadow: sh })}
                className={`py-1.5 rounded text-[11px] font-medium uppercase border ${
                  (s.boxShadow || "none") === sh
                    ? "bg-slate-900 text-white border-slate-900"
                    : "bg-white text-slate-600 border-slate-200"
                }`}
              >
                {sh}
              </button>
            ))}
          </div>
        </Field>
        <Field label={`Opacity (${s.opacity ?? 100}%)`}>
          <input
            type="range"
            min={10}
            max={100}
            value={s.opacity ?? 100}
            onChange={(e) => onUpdateStyles({ opacity: Number(e.target.value) })}
            className="w-full accent-blue-600"
          />
        </Field>
      </SectionGroup>
    </>
  );
}

function BlockLayoutControls({
  block,
  onUpdateStyles,
}: {
  block: PageBlock;
  onUpdateStyles: (patch: Partial<BlockStyles>) => void;
}) {
  const s = block.styles || {};
  return (
    <>
      <SectionGroup title="Spacing Box Model (px)">
        {/* Interactive Visual Box Model */}
        <div className="rounded-xl border border-dashed border-amber-300 bg-amber-50/40 p-3 space-y-2">
          <div className="flex items-center justify-between text-[10px] font-mono text-amber-700">
            <span>MARGIN</span>
            <div className="flex items-center gap-1">
              <span>T:</span>
              <input
                type="number"
                value={s.marginTop ?? 0}
                onChange={(e) => onUpdateStyles({ marginTop: Number(e.target.value) })}
                className="w-12 px-1 py-0.5 text-center bg-white border border-amber-200 rounded text-[11px]"
              />
              <span>B:</span>
              <input
                type="number"
                value={s.marginBottom ?? 0}
                onChange={(e) => onUpdateStyles({ marginBottom: Number(e.target.value) })}
                className="w-12 px-1 py-0.5 text-center bg-white border border-amber-200 rounded text-[11px]"
              />
            </div>
          </div>

          <div className="rounded-lg border border-blue-200 bg-blue-50/50 p-3">
            <div className="text-[10px] font-mono text-blue-700 mb-2">PADDING</div>
            <div className="grid grid-cols-2 gap-2">
              <label className="text-[10px] text-slate-500 flex items-center justify-between bg-white px-2 py-1 rounded border border-blue-100">
                <span>Top</span>
                <input
                  type="number"
                  min={0}
                  max={240}
                  value={s.paddingTop ?? 0}
                  onChange={(e) => onUpdateStyles({ paddingTop: Number(e.target.value) })}
                  className="w-12 text-right font-mono text-slate-900 focus:outline-none"
                />
              </label>
              <label className="text-[10px] text-slate-500 flex items-center justify-between bg-white px-2 py-1 rounded border border-blue-100">
                <span>Bottom</span>
                <input
                  type="number"
                  min={0}
                  max={240}
                  value={s.paddingBottom ?? 0}
                  onChange={(e) => onUpdateStyles({ paddingBottom: Number(e.target.value) })}
                  className="w-12 text-right font-mono text-slate-900 focus:outline-none"
                />
              </label>
              <label className="text-[10px] text-slate-500 flex items-center justify-between bg-white px-2 py-1 rounded border border-blue-100">
                <span>Left</span>
                <input
                  type="number"
                  min={0}
                  max={240}
                  value={s.paddingLeft ?? 0}
                  onChange={(e) => onUpdateStyles({ paddingLeft: Number(e.target.value) })}
                  className="w-12 text-right font-mono text-slate-900 focus:outline-none"
                />
              </label>
              <label className="text-[10px] text-slate-500 flex items-center justify-between bg-white px-2 py-1 rounded border border-blue-100">
                <span>Right</span>
                <input
                  type="number"
                  min={0}
                  max={240}
                  value={s.paddingRight ?? 0}
                  onChange={(e) => onUpdateStyles({ paddingRight: Number(e.target.value) })}
                  className="w-12 text-right font-mono text-slate-900 focus:outline-none"
                />
              </label>
            </div>
          </div>
        </div>
      </SectionGroup>

      <SectionGroup title="Container Width">
        <Field label="Max Width">
          <select
            value={s.maxWidth || "100%"}
            onChange={(e) =>
              onUpdateStyles({ maxWidth: e.target.value === "100%" ? undefined : e.target.value })
            }
            className={inputCls}
          >
            <option value="100%">Full Width (100%)</option>
            <option value="1280px">Wide (1280px)</option>
            <option value="1024px">Standard (1024px)</option>
            <option value="780px">Editorial Reading (780px)</option>
            <option value="560px">Narrow (560px)</option>
          </select>
        </Field>
      </SectionGroup>

      <SectionGroup title="Responsive Visibility">
        <div className="space-y-2">
          <label className="flex items-center justify-between p-2 rounded-lg border border-slate-200 text-xs cursor-pointer hover:bg-slate-50">
            <span className="flex items-center gap-2 text-slate-700">
              <Monitor className="w-3.5 h-3.5 text-slate-400" /> Hide on Desktop
            </span>
            <input
              type="checkbox"
              checked={Boolean(s.hideOnDesktop)}
              onChange={(e) => onUpdateStyles({ hideOnDesktop: e.target.checked })}
              className="accent-blue-600"
            />
          </label>
          <label className="flex items-center justify-between p-2 rounded-lg border border-slate-200 text-xs cursor-pointer hover:bg-slate-50">
            <span className="flex items-center gap-2 text-slate-700">
              <Tablet className="w-3.5 h-3.5 text-slate-400" /> Hide on Tablet
            </span>
            <input
              type="checkbox"
              checked={Boolean(s.hideOnTablet)}
              onChange={(e) => onUpdateStyles({ hideOnTablet: e.target.checked })}
              className="accent-blue-600"
            />
          </label>
          <label className="flex items-center justify-between p-2 rounded-lg border border-slate-200 text-xs cursor-pointer hover:bg-slate-50">
            <span className="flex items-center gap-2 text-slate-700">
              <Smartphone className="w-3.5 h-3.5 text-slate-400" /> Hide on Mobile
            </span>
            <input
              type="checkbox"
              checked={Boolean(s.hideOnMobile)}
              onChange={(e) => onUpdateStyles({ hideOnMobile: e.target.checked })}
              className="accent-blue-600"
            />
          </label>
        </div>
      </SectionGroup>

      <SectionGroup title="Advanced HTML">
        <Field label="HTML Anchor ID (for #links)">
          <input
            type="text"
            value={s.anchorId || ""}
            onChange={(e) => onUpdateStyles({ anchorId: e.target.value })}
            placeholder="e.g. pricing"
            className={`${inputCls} font-mono`}
          />
        </Field>
        <Field label="Additional CSS Class">
          <input
            type="text"
            value={s.customClass || ""}
            onChange={(e) => onUpdateStyles({ customClass: e.target.value })}
            placeholder="e.g. shadow-2xl custom-card"
            className={`${inputCls} font-mono`}
          />
        </Field>
      </SectionGroup>
    </>
  );
}
