"use client";

import React, { useState } from "react";
import {
  GripVertical,
  ArrowUp,
  ArrowDown,
  Copy,
  Trash2,
  Plus,
  Check,
  ChevronDown,
  Star,
  Layers,
  Palette,
  Zap,
  Shield,
  Sparkles,
  Globe,
  Compass,
  Feather,
  Info,
  AlertTriangle,
  CheckCircle2,
  Lightbulb,
  Image as ImageIcon,
} from "lucide-react";
import type {
  PageBlock,
  PageSettings,
  DropTarget,
  FeatureItem,
  GalleryImage,
  PricingTier,
  StatItem,
  AccordionItem,
  NavLinkItem,
} from "@/lib/blocks";
import { getShadowCss, parseVideoEmbedUrl } from "@/lib/blocks";
import { EditableText } from "@/components/editor/EditableText";
import { RealEstateBlockRenderer } from "@/components/blocks/RealEstateBlocks";

const FEATURE_ICON_MAP: Record<string, React.ComponentType<{ className?: string }>> = {
  Layers,
  Palette,
  Zap,
  Shield,
  Sparkles,
  Globe,
  Compass,
  Feather,
};

export interface EditorCallbacks {
  selectedBlockId: string | null;
  viewport: "desktop" | "tablet" | "mobile";
  onSelect: (id: string) => void;
  onUpdateProps: (id: string, patch: Record<string, unknown>) => void;
  onMove: (id: string, dir: "up" | "down") => void;
  onDuplicate: (id: string) => void;
  onDelete: (id: string) => void;
  onOpenMediaPicker: (callback: (asset: { url: string; altText: string }) => void) => void;
  onDropAtTarget: (target: DropTarget, e: React.DragEvent) => void;
  onQuickAddAtTarget: (target: DropTarget) => void;
  onStartDragBlock: (blockId: string, e: React.DragEvent) => void;
  activeDropKey: string | null;
  setActiveDropKey: (key: string | null) => void;
}

interface BlockListProps {
  blocks: PageBlock[];
  pageSettings: PageSettings;
  mode: "edit" | "live";
  editor?: EditorCallbacks;
  containerTarget:
    | { kind: "root" }
    | { kind: "section"; sectionId: string }
    | { kind: "column"; columnsBlockId: string; columnId: string };
}

function makeDropKey(target: DropTarget): string {
  if (target.kind === "root") return `root:${target.index}`;
  if (target.kind === "section") return `sec:${target.sectionId}:${target.index}`;
  return `col:${target.columnsBlockId}:${target.columnId}:${target.index}`;
}

export function BlockList({
  blocks,
  pageSettings,
  mode,
  editor,
  containerTarget,
}: BlockListProps) {
  const buildTarget = (index: number): DropTarget => {
    if (containerTarget.kind === "root") return { kind: "root", index };
    if (containerTarget.kind === "section") {
      return { kind: "section", sectionId: containerTarget.sectionId, index };
    }
    return {
      kind: "column",
      columnsBlockId: containerTarget.columnsBlockId,
      columnId: containerTarget.columnId,
      index,
    };
  };

  const renderDropZone = (index: number, isEmptyContainer = false) => {
    if (mode !== "edit" || !editor) return null;
    const target = buildTarget(index);
    const key = makeDropKey(target);
    const isActive = editor.activeDropKey === key;

    if (isEmptyContainer) {
      return (
        <div
          key={`empty-${key}`}
          onDragOver={(e) => {
            e.preventDefault();
            e.stopPropagation();
            if (editor.activeDropKey !== key) editor.setActiveDropKey(key);
          }}
          onDragLeave={(e) => {
            e.stopPropagation();
            if (editor.activeDropKey === key) editor.setActiveDropKey(null);
          }}
          onDrop={(e) => {
            e.preventDefault();
            e.stopPropagation();
            editor.setActiveDropKey(null);
            editor.onDropAtTarget(target, e);
          }}
          className={`min-h-[104px] rounded-xl border-2 border-dashed flex flex-col items-center justify-center gap-2 p-4 text-center transition-all ${
            isActive
              ? "border-blue-600 bg-blue-50/70 text-blue-700"
              : "border-slate-300/80 bg-slate-50/50 text-slate-400 hover:border-slate-400"
          }`}
        >
          <p className="text-xs font-medium">
            {isActive ? "Release to drop block here" : "Drop a block here"}
          </p>
          <button
            type="button"
            onClick={(e) => {
              e.stopPropagation();
              editor.onQuickAddAtTarget(target);
            }}
            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-medium bg-white border border-slate-200 text-slate-700 hover:border-blue-500 hover:text-blue-600 shadow-2xs"
          >
            <Plus className="w-3 h-3" /> Add Block
          </button>
        </div>
      );
    }

    return (
      <div
        key={`dz-${key}`}
        onDragOver={(e) => {
          e.preventDefault();
          e.stopPropagation();
          if (editor.activeDropKey !== key) editor.setActiveDropKey(key);
        }}
        onDragLeave={(e) => {
          e.stopPropagation();
          if (editor.activeDropKey === key) editor.setActiveDropKey(null);
        }}
        onDrop={(e) => {
          e.preventDefault();
          e.stopPropagation();
          editor.setActiveDropKey(null);
          editor.onDropAtTarget(target, e);
        }}
        className={`relative group/dz transition-all ${
          isActive ? "h-5 my-1" : "h-2 -my-1"
        }`}
      >
        <div
          className={`absolute inset-x-0 top-1/2 -translate-y-1/2 transition-all rounded-full ${
            isActive
              ? "h-1 bg-blue-600 shadow-[0_0_0_3px_rgba(37,99,235,0.2)]"
              : "h-0.5 bg-transparent group-hover/dz:bg-blue-400/50"
          }`}
        />
        {isActive && (
          <span className="absolute left-1/2 -translate-x-1/2 -top-2.5 px-2 py-0.5 rounded-full bg-blue-600 text-[10px] font-semibold text-white shadow">
            Drop Here
          </span>
        )}
      </div>
    );
  };

  if (blocks.length === 0) {
    return <>{renderDropZone(0, true)}</>;
  }

  return (
    <>
      {renderDropZone(0)}
      {blocks.map((block, index) => (
        <React.Fragment key={block.id}>
          <BlockItem
            block={block}
            pageSettings={pageSettings}
            mode={mode}
            editor={editor}
          />
          {renderDropZone(index + 1)}
        </React.Fragment>
      ))}
    </>
  );
}

interface BlockItemProps {
  block: PageBlock;
  pageSettings: PageSettings;
  mode: "edit" | "live";
  editor?: EditorCallbacks;
}

export function BlockItem({ block, pageSettings, mode, editor }: BlockItemProps) {
  const isEdit = mode === "edit" && !!editor;
  const isSelected = isEdit && editor.selectedBlockId === block.id;
  const s = block.styles || {};

  // Responsive visibility handling
  if (mode === "edit" && editor) {
    const hiddenInCurrentViewport =
      (editor.viewport === "desktop" && s.hideOnDesktop) ||
      (editor.viewport === "tablet" && s.hideOnTablet) ||
      (editor.viewport === "mobile" && s.hideOnMobile);

    if (hiddenInCurrentViewport && !isSelected) {
      return (
        <div
          onClick={(e) => {
            e.stopPropagation();
            editor.onSelect(block.id);
          }}
          className="my-1 px-3 py-1.5 rounded border border-dashed border-slate-300 bg-slate-100/70 text-[11px] text-slate-500 flex items-center justify-between cursor-pointer hover:border-blue-400"
        >
          <span>
            Hidden on {editor.viewport}: <strong className="uppercase">{block.type}</strong>
          </span>
          <span className="text-[10px] text-blue-600">Click to inspect</span>
        </div>
      );
    }
  }

  const visibilityClasses =
    mode === "live"
      ? [
          s.hideOnMobile ? "hidden sm:block" : "",
          s.hideOnTablet ? "md:hidden lg:block" : "",
          s.hideOnDesktop ? "lg:hidden" : "",
        ]
          .filter(Boolean)
          .join(" ")
      : "";

  const wrapperStyle: React.CSSProperties = {
    fontFamily: s.fontFamily || undefined,
    color: s.textColor || undefined,
    backgroundColor: s.backgroundColor || undefined,
    backgroundImage: s.backgroundGradient
      ? s.backgroundGradient
      : s.backgroundImage
      ? `url(${s.backgroundImage})`
      : undefined,
    backgroundSize: s.backgroundImage ? "cover" : undefined,
    backgroundPosition: s.backgroundImage ? "center" : undefined,
    paddingTop: s.paddingTop !== undefined ? `${s.paddingTop}px` : undefined,
    paddingRight: s.paddingRight !== undefined ? `${s.paddingRight}px` : undefined,
    paddingBottom: s.paddingBottom !== undefined ? `${s.paddingBottom}px` : undefined,
    paddingLeft: s.paddingLeft !== undefined ? `${s.paddingLeft}px` : undefined,
    marginTop: s.marginTop !== undefined ? `${s.marginTop}px` : undefined,
    marginBottom: s.marginBottom !== undefined ? `${s.marginBottom}px` : undefined,
    borderWidth: s.borderWidth ? `${s.borderWidth}px` : undefined,
    borderStyle: s.borderWidth ? s.borderStyle || "solid" : undefined,
    borderColor: s.borderWidth ? s.borderColor || "#E5E7EB" : undefined,
    borderRadius: s.borderRadius !== undefined ? `${s.borderRadius}px` : undefined,
    boxShadow: getShadowCss(s.boxShadow),
    opacity: s.opacity !== undefined ? s.opacity / 100 : undefined,
    maxWidth: s.maxWidth || undefined,
    marginLeft: s.maxWidth && s.maxWidth !== "100%" ? "auto" : undefined,
    marginRight: s.maxWidth && s.maxWidth !== "100%" ? "auto" : undefined,
  };

  const hasBgOverlay =
    !!s.backgroundImage && (s.overlayOpacity ?? 0) > 0;

  const content = (
    <BlockContent
      block={block}
      pageSettings={pageSettings}
      mode={mode}
      editor={editor}
    />
  );

  return (
    <div
      id={s.anchorId || undefined}
      onClick={(e) => {
        if (!isEdit) return;
        e.stopPropagation();
        editor.onSelect(block.id);
      }}
      className={`relative group/block transition-shadow ${visibilityClasses} ${
        s.customClass || ""
      } ${
        isEdit
          ? isSelected
            ? "ring-2 ring-blue-600 ring-offset-0 z-20"
            : "hover:ring-1 hover:ring-blue-400/70 hover:ring-dashed"
          : ""
      }`}
      style={wrapperStyle}
    >
      {/* Background image overlay */}
      {hasBgOverlay && (
        <div
          className="absolute inset-0 pointer-events-none"
          style={{
            backgroundColor: s.overlayColor || "#0F172A",
            opacity: s.overlayOpacity ?? 0.45,
            borderRadius: s.borderRadius !== undefined ? `${s.borderRadius}px` : undefined,
          }}
        />
      )}

      {/* Editor Hover Label */}
      {isEdit && !isSelected && (
        <div className="pointer-events-none opacity-0 group-hover/block:opacity-100 transition-opacity absolute top-1 left-1 z-30 px-2 py-0.5 rounded bg-slate-900/85 text-white text-[10px] font-medium uppercase tracking-wider">
          {block.type}
        </div>
      )}

      {/* Floating WordPress-style Block Action Toolbar */}
      {isEdit && isSelected && (
        <div
          onClick={(e) => e.stopPropagation()}
          className="absolute -top-9 left-1 z-40 flex items-center gap-0.5 rounded-lg bg-slate-900 text-white px-1.5 py-1 shadow-xl border border-slate-700/80"
        >
          <div
            draggable
            onDragStart={(e) => {
              e.stopPropagation();
              editor.onStartDragBlock(block.id, e);
            }}
            title="Drag to reorder"
            className="flex items-center gap-1 px-1.5 py-0.5 rounded hover:bg-slate-800 cursor-grab active:cursor-grabbing text-[10px] font-semibold uppercase tracking-wider text-slate-200"
          >
            <GripVertical className="w-3.5 h-3.5 text-slate-400" />
            {block.type}
          </div>
          <div className="w-px h-3.5 bg-slate-700 mx-0.5" />
          <button
            type="button"
            title="Move Up"
            onClick={() => editor.onMove(block.id, "up")}
            className="p-1 rounded hover:bg-slate-800 text-slate-300 hover:text-white"
          >
            <ArrowUp className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Move Down"
            onClick={() => editor.onMove(block.id, "down")}
            className="p-1 rounded hover:bg-slate-800 text-slate-300 hover:text-white"
          >
            <ArrowDown className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Duplicate Block"
            onClick={() => editor.onDuplicate(block.id)}
            className="p-1 rounded hover:bg-slate-800 text-slate-300 hover:text-white"
          >
            <Copy className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Delete Block"
            onClick={() => editor.onDelete(block.id)}
            className="p-1 rounded hover:bg-red-600/80 text-slate-300 hover:text-white"
          >
            <Trash2 className="w-3.5 h-3.5" />
          </button>
        </div>
      )}

      <div className="relative z-10">{content}</div>
    </div>
  );
}

function BlockContent({
  block,
  pageSettings,
  mode,
  editor,
}: {
  block: PageBlock;
  pageSettings: PageSettings;
  mode: "edit" | "live";
  editor?: EditorCallbacks;
}) {
  const isEdit = mode === "edit" && !!editor;
  const p = block.props;
  const s = block.styles || {};
  const update = (patch: Record<string, unknown>) => {
    if (editor) editor.onUpdateProps(block.id, patch);
  };

  const accent = pageSettings.accentColor || "#2563EB";
  const headingFont = s.fontFamily || pageSettings.headingFontFamily;
  const isMobilePreview = isEdit && editor.viewport === "mobile";
  const isTabletPreview = isEdit && editor.viewport === "tablet";

  switch (block.type) {
    case "property-search":
    case "property-grid":
    case "featured-property":
    case "mortgage-calculator":
    case "agent-grid":
    case "neighborhood-guide":
    case "floorplan-specs":
    case "tour-booking":
      return (
        <RealEstateBlockRenderer
          block={block}
          pageSettings={pageSettings}
          isEdit={isEdit}
          isMobilePreview={isMobilePreview}
          isTabletPreview={isTabletPreview}
          headingFont={headingFont}
          accent={accent}
          update={update}
          onOpenMediaPicker={editor?.onOpenMediaPicker}
        />
      );

    case "navbar": {
      const links = (p.links as NavLinkItem[]) || [];
      return (
        <div
          className="mx-auto flex flex-wrap items-center justify-between gap-4"
          style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
        >
          <div className="flex items-center gap-2.5">
            <EditableText
              editable={isEdit}
              tag="span"
              value={String(p.brandName || "BRAND")}
              onChange={(v) => update({ brandName: v })}
              className="text-sm font-bold tracking-[0.14em] uppercase"
              style={{ fontFamily: headingFont }}
            />
            {Boolean(p.brandTag) && (
              <span className="text-[10px] px-2 py-0.5 rounded-full border border-current/20 opacity-65 font-mono">
                {String(p.brandTag)}
              </span>
            )}
          </div>
          <nav className={`flex flex-wrap items-center gap-6 text-sm ${isMobilePreview ? "w-full justify-between text-xs" : ""}`}>
            {links.map((lnk) => (
              <a
                key={lnk.id}
                href={isEdit ? undefined : lnk.url}
                onClick={(e) => isEdit && e.preventDefault()}
                className="opacity-80 hover:opacity-100 transition-opacity font-medium"
              >
                {lnk.label}
              </a>
            ))}
            {Boolean(p.showCta) && (
              <a
                href={isEdit ? undefined : String(p.ctaUrl || "#")}
                onClick={(e) => isEdit && e.preventDefault()}
                className="px-4 py-2 rounded-lg text-xs font-semibold text-white transition-transform hover:opacity-90"
                style={{ backgroundColor: accent }}
              >
                {String(p.ctaText || "Get Started")}
              </a>
            )}
          </nav>
        </div>
      );
    }

    case "hero": {
      const align = String(p.contentAlign || "left");
      const alignClass =
        align === "center"
          ? "items-center text-center mx-auto"
          : align === "right"
          ? "items-end text-right ml-auto"
          : "items-start text-left";
      return (
        <div
          className="mx-auto flex flex-col justify-center"
          style={{
            minHeight: `${Number(p.minHeight || 480)}px`,
            maxWidth: `${pageSettings.contentMaxWidth}px`,
          }}
        >
          <div className={`flex flex-col gap-5 max-w-3xl ${alignClass}`}>
            {Boolean(p.eyebrow) && (
              <EditableText
                editable={isEdit}
                tag="span"
                value={String(p.eyebrow || "")}
                onChange={(v) => update({ eyebrow: v })}
                className="inline-block text-xs font-semibold tracking-[0.2em] uppercase px-3 py-1 rounded-full bg-white/15 backdrop-blur-xs border border-white/25"
              />
            )}
            <EditableText
              editable={isEdit}
              tag="h1"
              value={String(p.headline || "Hero Headline")}
              onChange={(v) => update({ headline: v })}
              className={`${
                isMobilePreview ? "text-3xl" : "text-4xl md:text-6xl"
              } font-bold tracking-tight leading-[1.08]`}
              style={{ fontFamily: headingFont }}
            />
            <EditableText
              editable={isEdit}
              rich
              tag="div"
              value={String(p.subtitle || "")}
              onChange={(v) => update({ subtitle: v })}
              className="text-base md:text-lg opacity-90 leading-relaxed max-w-2xl"
            />
            <div className="flex flex-wrap items-center gap-3 pt-2">
              <a
                href={isEdit ? undefined : String(p.primaryButtonUrl || "#")}
                onClick={(e) => isEdit && e.preventDefault()}
                className="px-6 py-3 rounded-lg text-sm font-semibold text-white shadow-lg transition-all hover:opacity-95"
                style={{ backgroundColor: accent }}
              >
                <EditableText
                  editable={isEdit}
                  tag="span"
                  value={String(p.primaryButtonText || "Get Started")}
                  onChange={(v) => update({ primaryButtonText: v })}
                />
              </a>
              {Boolean(p.showSecondaryButton) && (
                <a
                  href={isEdit ? undefined : String(p.secondaryButtonUrl || "#")}
                  onClick={(e) => isEdit && e.preventDefault()}
                  className="px-6 py-3 rounded-lg text-sm font-semibold border border-white/40 bg-white/10 backdrop-blur-xs hover:bg-white/20 transition-all"
                >
                  <EditableText
                    editable={isEdit}
                    tag="span"
                    value={String(p.secondaryButtonText || "Learn More")}
                    onChange={(v) => update({ secondaryButtonText: v })}
                  />
                </a>
              )}
            </div>
          </div>
        </div>
      );
    }

    case "heading": {
      const level = (p.level as "h1" | "h2" | "h3" | "h4" | "h5" | "h6") || "h2";
      return (
        <div className="mx-auto" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          <EditableText
            editable={isEdit}
            tag={level}
            value={String(p.text || "Heading")}
            onChange={(v) => update({ text: v })}
            style={{
              fontFamily: headingFont,
              fontSize: s.fontSize ? `${s.fontSize}px` : undefined,
              fontWeight: s.fontWeight || "700",
              lineHeight: s.lineHeight || 1.2,
              letterSpacing: s.letterSpacing ? `${s.letterSpacing}px` : "-0.02em",
              textAlign: s.textAlign || "left",
            }}
          />
        </div>
      );
    }

    case "paragraph": {
      return (
        <div className="mx-auto" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          <EditableText
            editable={isEdit}
            rich
            tag="div"
            value={String(p.html || "")}
            onChange={(v) => update({ html: v })}
            style={{
              fontSize: s.fontSize ? `${s.fontSize}px` : "16px",
              fontWeight: s.fontWeight || "400",
              lineHeight: s.lineHeight || 1.7,
              textAlign: s.textAlign || "left",
            }}
          />
        </div>
      );
    }

    case "button": {
      const align = String(p.align || "left");
      const justifyClass =
        align === "center"
          ? "justify-center"
          : align === "right"
          ? "justify-end"
          : "justify-start";
      const sizeClasses =
        p.size === "sm"
          ? "px-4 py-2 text-xs"
          : p.size === "lg"
          ? "px-8 py-4 text-base"
          : "px-6 py-3 text-sm";
      const btnBg = String(p.buttonColor || accent);
      const btnText = String(p.buttonTextColor || "#FFFFFF");
      const radius = Number(p.buttonRadius ?? 8);
      const variant = String(p.variant || "solid");

      const primaryStyle: React.CSSProperties =
        variant === "outline"
          ? {
              border: `2px solid ${btnBg}`,
              color: btnBg,
              backgroundColor: "transparent",
              borderRadius: `${radius}px`,
            }
          : variant === "ghost"
          ? {
              color: btnBg,
              backgroundColor: "transparent",
              borderRadius: `${radius}px`,
            }
          : {
              backgroundColor: btnBg,
              color: btnText,
              borderRadius: `${radius}px`,
            };

      return (
        <div
          className={`mx-auto flex flex-wrap items-center gap-3 ${justifyClass}`}
          style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
        >
          <a
            href={isEdit ? undefined : String(p.url || "#")}
            onClick={(e) => isEdit && e.preventDefault()}
            className={`inline-flex items-center justify-center font-semibold transition-all hover:opacity-90 ${sizeClasses}`}
            style={primaryStyle}
          >
            <EditableText
              editable={isEdit}
              tag="span"
              value={String(p.text || "Click Here")}
              onChange={(v) => update({ text: v })}
            />
          </a>
          {Boolean(p.showSecondButton) && (
            <a
              href={isEdit ? undefined : String(p.secondUrl || "#")}
              onClick={(e) => isEdit && e.preventDefault()}
              className={`inline-flex items-center justify-center font-semibold border border-slate-300 text-slate-800 hover:bg-slate-50 transition-all ${sizeClasses}`}
              style={{ borderRadius: `${radius}px` }}
            >
              <EditableText
                editable={isEdit}
                tag="span"
                value={String(p.secondText || "Learn More")}
                onChange={(v) => update({ secondText: v })}
              />
            </a>
          )}
        </div>
      );
    }

    case "image": {
      const url = String(p.url || "");
      const widthPercent = Number(p.widthPercent ?? 100);
      const aspect = String(p.aspectRatio || "auto");
      const fit = (p.objectFit as "cover" | "contain") || "cover";
      return (
        <figure
          className="mx-auto"
          style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
        >
          <div
            className="mx-auto relative overflow-hidden group/img"
            style={{
              width: `${widthPercent}%`,
              borderRadius: s.borderRadius !== undefined ? `${s.borderRadius}px` : "10px",
              aspectRatio: aspect === "auto" ? undefined : aspect,
            }}
          >
            {url ? (
              <img
                src={url}
                alt={String(p.alt || "")}
                className="w-full h-full block"
                style={{ objectFit: fit }}
              />
            ) : (
              <div className="w-full h-56 bg-slate-100 border border-dashed border-slate-300 flex flex-col items-center justify-center text-slate-400 gap-2">
                <ImageIcon className="w-8 h-8" />
                <span className="text-xs">No image selected</span>
              </div>
            )}
            {isEdit && (
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  editor.onOpenMediaPicker((asset) => {
                    update({ url: asset.url, alt: asset.altText });
                  });
                }}
                className="opacity-0 group-hover/img:opacity-100 transition-opacity absolute bottom-3 right-3 px-3 py-1.5 rounded-lg bg-slate-900/90 text-white text-xs font-medium shadow-lg hover:bg-slate-900"
              >
                Replace Image
              </button>
            )}
          </div>
          {Boolean(p.showCaption) && (
            <figcaption className="mt-2.5 text-center text-xs text-slate-500">
              <EditableText
                editable={isEdit}
                tag="span"
                value={String(p.caption || "")}
                onChange={(v) => update({ caption: v })}
              />
            </figcaption>
          )}
        </figure>
      );
    }

    case "columns": {
      const cols = block.columns || [];
      const gap = Number(p.gap ?? 24);
      const ratio = String(p.ratio || "1:1");
      let gridTemplate = `repeat(${cols.length || 2}, minmax(0, 1fr))`;
      if (!isMobilePreview) {
        if (cols.length === 2 && ratio === "2:1") gridTemplate = "2fr 1fr";
        else if (cols.length === 2 && ratio === "1:2") gridTemplate = "1fr 2fr";
        else if (cols.length === 3 && ratio === "1:2:1") gridTemplate = "1fr 2fr 1fr";
      } else {
        gridTemplate = "1fr";
      }

      const alignItems =
        p.verticalAlign === "center"
          ? "center"
          : p.verticalAlign === "bottom"
          ? "end"
          : "start";

      return (
        <div
          data-cols-id={block.id}
          className={`mx-auto grid ${mode === "live" ? "grid-cols-1" : ""}`}
          style={{
            maxWidth: `${pageSettings.contentMaxWidth}px`,
            gap: `${gap}px`,
            gridTemplateColumns:
              mode === "live" ? undefined : gridTemplate,
            alignItems,
          }}
        >
          {/* In live mode, use responsive grid template via inline style on md+ via wrapper or direct style */}
          <div
            className="contents"
            style={{ display: "contents" }}
          >
            {cols.map((col, idx) => (
              <div
                key={col.id}
                className={`min-w-0 ${
                  isEdit
                    ? "rounded-lg border border-dashed border-slate-200/90 p-2 bg-white/40"
                    : ""
                }`}
              >
                {isEdit && (
                  <div className="text-[10px] font-mono uppercase tracking-wider text-slate-400 mb-1.5 px-1">
                    Column {idx + 1}
                  </div>
                )}
                <BlockList
                  blocks={col.blocks}
                  pageSettings={pageSettings}
                  mode={mode}
                  editor={editor}
                  containerTarget={{
                    kind: "column",
                    columnsBlockId: block.id,
                    columnId: col.id,
                  }}
                />
              </div>
            ))}
          </div>
          {mode === "live" && (
            <style>{`
              @media (min-width: 768px) {
                [data-cols-id="${block.id}"] { grid-template-columns: ${gridTemplate} !important; }
              }
            `}</style>
          )}
        </div>
      );
    }

    case "section": {
      const boxed = p.boxed !== false;
      const contentWidth = Number(p.contentWidth || pageSettings.contentMaxWidth);
      return (
        <div
          className="mx-auto"
          style={{ maxWidth: boxed ? `${contentWidth}px` : "100%" }}
        >
          <BlockList
            blocks={block.children || []}
            pageSettings={pageSettings}
            mode={mode}
            editor={editor}
            containerTarget={{ kind: "section", sectionId: block.id }}
          />
        </div>
      );
    }

    case "media-text": {
      const mediaRight = p.mediaPosition === "right";
      return (
        <div
          className={`mx-auto grid gap-10 items-center ${
            isMobilePreview ? "grid-cols-1" : "grid-cols-1 md:grid-cols-2"
          }`}
          style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
        >
          <div className={`${mediaRight && !isMobilePreview ? "md:order-2" : ""} relative group/mtimg`}>
            <div className="overflow-hidden rounded-2xl shadow-lg aspect-[4/3] bg-slate-100">
              <img
                src={String(p.imageUrl || "/media/gallery-modern.jpg")}
                alt={String(p.imageAlt || "")}
                className="w-full h-full object-cover"
              />
            </div>
            {isEdit && (
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  editor.onOpenMediaPicker((asset) => {
                    update({ imageUrl: asset.url, imageAlt: asset.altText });
                  });
                }}
                className="opacity-0 group-hover/mtimg:opacity-100 transition-opacity absolute bottom-3 right-3 px-3 py-1.5 rounded-lg bg-slate-900/90 text-white text-xs font-medium shadow"
              >
                Change Photo
              </button>
            )}
          </div>
          <div className="space-y-4">
            {Boolean(p.eyebrow) && (
              <EditableText
                editable={isEdit}
                tag="div"
                value={String(p.eyebrow || "")}
                onChange={(v) => update({ eyebrow: v })}
                className="text-xs font-semibold tracking-[0.18em] uppercase"
                style={{ color: accent }}
              />
            )}
            <EditableText
              editable={isEdit}
              tag="h2"
              value={String(p.heading || "")}
              onChange={(v) => update({ heading: v })}
              className="text-3xl md:text-4xl font-bold tracking-tight leading-tight"
              style={{ fontFamily: headingFont }}
            />
            <EditableText
              editable={isEdit}
              rich
              tag="div"
              value={String(p.body || "")}
              onChange={(v) => update({ body: v })}
              className="text-base opacity-80 leading-relaxed"
            />
            {Boolean(p.showButton) && (
              <div className="pt-2">
                <a
                  href={isEdit ? undefined : String(p.buttonUrl || "#")}
                  onClick={(e) => isEdit && e.preventDefault()}
                  className="inline-flex items-center px-5 py-2.5 rounded-lg text-sm font-semibold text-white hover:opacity-90 transition-opacity"
                  style={{ backgroundColor: accent }}
                >
                  <EditableText
                    editable={isEdit}
                    tag="span"
                    value={String(p.buttonText || "Explore")}
                    onChange={(v) => update({ buttonText: v })}
                  />
                </a>
              </div>
            )}
          </div>
        </div>
      );
    }

    case "feature-grid": {
      const items = (p.items as FeatureItem[]) || [];
      const colCount = Number(p.columns || 3);
      const gridColsClass = isMobilePreview
        ? "grid-cols-1"
        : isTabletPreview
        ? "grid-cols-2"
        : colCount === 4
        ? "grid-cols-1 sm:grid-cols-2 lg:grid-cols-4"
        : colCount === 2
        ? "grid-cols-1 md:grid-cols-2"
        : "grid-cols-1 md:grid-cols-3";
      const cardStyle = String(p.cardStyle || "bordered");

      return (
        <div className="mx-auto space-y-10" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          <div className="max-w-2xl space-y-2.5">
            {Boolean(p.eyebrow) && (
              <EditableText
                editable={isEdit}
                tag="div"
                value={String(p.eyebrow)}
                onChange={(v) => update({ eyebrow: v })}
                className="text-xs font-semibold tracking-[0.18em] uppercase"
                style={{ color: accent }}
              />
            )}
            <EditableText
              editable={isEdit}
              tag="h2"
              value={String(p.heading || "")}
              onChange={(v) => update({ heading: v })}
              className="text-3xl font-bold tracking-tight"
              style={{ fontFamily: headingFont }}
            />
            {Boolean(p.subheading) && (
              <EditableText
                editable={isEdit}
                tag="p"
                value={String(p.subheading)}
                onChange={(v) => update({ subheading: v })}
                className="text-base opacity-75"
              />
            )}
          </div>

          <div className={`grid gap-6 ${gridColsClass}`}>
            {items.map((item, idx) => {
              const IconComp = FEATURE_ICON_MAP[item.icon] || Layers;
              return (
                <div
                  key={item.id}
                  className={`p-6 rounded-2xl transition-all ${
                    cardStyle === "elevated"
                      ? "bg-white shadow-md border border-slate-100"
                      : cardStyle === "minimal"
                      ? "bg-transparent px-0"
                      : "bg-slate-50/70 border border-slate-200/80"
                  }`}
                >
                  <div
                    className="w-10 h-10 rounded-xl flex items-center justify-center mb-4 text-white"
                    style={{ backgroundColor: accent }}
                  >
                    <IconComp className="w-5 h-5" />
                  </div>
                  <EditableText
                    editable={isEdit}
                    tag="h3"
                    value={item.title}
                    onChange={(v) => {
                      const next = items.map((it, i) =>
                        i === idx ? { ...it, title: v } : it
                      );
                      update({ items: next });
                    }}
                    className="text-lg font-semibold mb-2"
                    style={{ fontFamily: headingFont }}
                  />
                  <EditableText
                    editable={isEdit}
                    tag="p"
                    value={item.description}
                    onChange={(v) => {
                      const next = items.map((it, i) =>
                        i === idx ? { ...it, description: v } : it
                      );
                      update({ items: next });
                    }}
                    className="text-sm opacity-75 leading-relaxed"
                  />
                </div>
              );
            })}
          </div>
        </div>
      );
    }

    case "gallery": {
      const images = (p.images as GalleryImage[]) || [];
      const colCount = Number(p.columns || 3);
      const gap = Number(p.gap ?? 16);
      const aspect = String(p.aspectRatio || "4/3");
      const gridClass = isMobilePreview
        ? "grid-cols-1"
        : isTabletPreview
        ? "grid-cols-2"
        : colCount === 4
        ? "grid-cols-2 md:grid-cols-4"
        : colCount === 2
        ? "grid-cols-1 md:grid-cols-2"
        : "grid-cols-1 sm:grid-cols-2 md:grid-cols-3";

      return (
        <div className="mx-auto space-y-6" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          {Boolean(p.showHeading) && (
            <EditableText
              editable={isEdit}
              tag="h2"
              value={String(p.heading || "Photo Gallery")}
              onChange={(v) => update({ heading: v })}
              className="text-2xl md:text-3xl font-bold tracking-tight"
              style={{ fontFamily: headingFont }}
            />
          )}
          <div className={`grid ${gridClass}`} style={{ gap: `${gap}px` }}>
            {images.map((img, idx) => (
              <figure key={img.id} className="group/gal overflow-hidden rounded-xl border border-slate-200/70 bg-white">
                <div
                  className="relative overflow-hidden bg-slate-100"
                  style={{ aspectRatio: aspect }}
                >
                  <img
                    src={img.url}
                    alt={img.alt}
                    className="w-full h-full object-cover group-hover/gal:scale-105 transition-transform duration-500"
                  />
                  {isEdit && (
                    <button
                      type="button"
                      onClick={(e) => {
                        e.stopPropagation();
                        editor.onOpenMediaPicker((asset) => {
                          const next = images.map((im, i) =>
                            i === idx ? { ...im, url: asset.url, alt: asset.altText } : im
                          );
                          update({ images: next });
                        });
                      }}
                      className="opacity-0 group-hover/gal:opacity-100 transition-opacity absolute bottom-2 right-2 px-2.5 py-1 rounded bg-slate-900/90 text-white text-[11px] font-medium"
                    >
                      Swap
                    </button>
                  )}
                </div>
                {img.caption && (
                  <figcaption className="px-3 py-2 text-xs text-slate-600">
                    {img.caption}
                  </figcaption>
                )}
              </figure>
            ))}
          </div>
        </div>
      );
    }

    case "testimonial": {
      const rating = Number(p.rating ?? 5);
      return (
        <div className="mx-auto max-w-3xl text-center space-y-6">
          <div className="flex items-center justify-center gap-1">
            {Array.from({ length: 5 }).map((_, i) => (
              <Star
                key={i}
                className={`w-4 h-4 ${
                  i < rating ? "fill-amber-400 text-amber-400" : "text-slate-300"
                }`}
              />
            ))}
          </div>
          <EditableText
            editable={isEdit}
            tag="div"
            value={String(p.quote || "")}
            onChange={(v) => update({ quote: v })}
            className="text-xl md:text-2xl font-medium leading-relaxed italic"
            style={{ fontFamily: "var(--font-playfair), Georgia, serif" }}
          />
          <div className="flex items-center justify-center gap-3 pt-2">
            {Boolean(p.avatarUrl) && (
              <img
                src={String(p.avatarUrl)}
                alt={String(p.authorName || "")}
                className="w-12 h-12 rounded-full object-cover border-2 border-white shadow"
              />
            )}
            <div className="text-left">
              <EditableText
                editable={isEdit}
                tag="div"
                value={String(p.authorName || "")}
                onChange={(v) => update({ authorName: v })}
                className="text-sm font-semibold"
              />
              <EditableText
                editable={isEdit}
                tag="div"
                value={String(p.authorRole || "")}
                onChange={(v) => update({ authorRole: v })}
                className="text-xs opacity-70"
              />
            </div>
          </div>
        </div>
      );
    }

    case "stats": {
      const items = (p.items as StatItem[]) || [];
      return (
        <div
          className={`mx-auto grid gap-8 ${
            isMobilePreview
              ? "grid-cols-2"
              : "grid-cols-2 md:grid-cols-4"
          }`}
          style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
        >
          {items.map((st, idx) => (
            <div key={st.id} className="space-y-1">
              <EditableText
                editable={isEdit}
                tag="div"
                value={st.value}
                onChange={(v) => {
                  const next = items.map((x, i) => (i === idx ? { ...x, value: v } : x));
                  update({ items: next });
                }}
                className="text-3xl md:text-4xl font-bold tracking-tight"
                style={{ fontFamily: headingFont }}
              />
              <EditableText
                editable={isEdit}
                tag="div"
                value={st.label}
                onChange={(v) => {
                  const next = items.map((x, i) => (i === idx ? { ...x, label: v } : x));
                  update({ items: next });
                }}
                className="text-sm font-medium opacity-90"
              />
              {st.sublabel && (
                <div className="text-xs opacity-60">{st.sublabel}</div>
              )}
            </div>
          ))}
        </div>
      );
    }

    case "pricing": {
      const tiers = (p.tiers as PricingTier[]) || [];
      return (
        <div className="mx-auto space-y-10" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          <div className="text-center max-w-2xl mx-auto space-y-2.5">
            {Boolean(p.eyebrow) && (
              <EditableText
                editable={isEdit}
                tag="div"
                value={String(p.eyebrow)}
                onChange={(v) => update({ eyebrow: v })}
                className="text-xs font-semibold tracking-[0.18em] uppercase"
                style={{ color: accent }}
              />
            )}
            <EditableText
              editable={isEdit}
              tag="h2"
              value={String(p.heading || "")}
              onChange={(v) => update({ heading: v })}
              className="text-3xl md:text-4xl font-bold tracking-tight"
              style={{ fontFamily: headingFont }}
            />
            {Boolean(p.subheading) && (
              <EditableText
                editable={isEdit}
                tag="p"
                value={String(p.subheading)}
                onChange={(v) => update({ subheading: v })}
                className="text-base opacity-75"
              />
            )}
          </div>

          <div
            className={`grid gap-6 ${
              isMobilePreview
                ? "grid-cols-1"
                : tiers.length === 2
                ? "grid-cols-1 md:grid-cols-2 max-w-4xl mx-auto"
                : "grid-cols-1 md:grid-cols-3"
            }`}
          >
            {tiers.map((tier) => (
              <div
                key={tier.id}
                className={`relative rounded-2xl p-7 flex flex-col justify-between transition-all ${
                  tier.highlighted
                    ? "bg-slate-900 text-white shadow-2xl ring-2 ring-blue-500"
                    : "bg-white border border-slate-200 text-slate-900"
                }`}
              >
                <div>
                  {tier.badge && (
                    <span
                      className="inline-block mb-3 px-2.5 py-0.5 rounded-full text-[11px] font-semibold text-white"
                      style={{ backgroundColor: accent }}
                    >
                      {tier.badge}
                    </span>
                  )}
                  <h3 className="text-lg font-bold" style={{ fontFamily: headingFont }}>
                    {tier.name}
                  </h3>
                  <p className={`text-xs mt-1 ${tier.highlighted ? "text-slate-300" : "text-slate-500"}`}>
                    {tier.description}
                  </p>
                  <div className="mt-5 flex items-baseline gap-1">
                    <span className="text-4xl font-bold tracking-tight">{tier.price}</span>
                    <span className={`text-xs ${tier.highlighted ? "text-slate-400" : "text-slate-500"}`}>
                      {tier.period}
                    </span>
                  </div>
                  <ul className="mt-6 space-y-2.5 text-sm">
                    {tier.features.map((feat, fi) => (
                      <li key={fi} className="flex items-start gap-2.5">
                        <Check
                          className="w-4 h-4 mt-0.5 shrink-0"
                          style={{ color: tier.highlighted ? "#60A5FA" : accent }}
                        />
                        <span className={tier.highlighted ? "text-slate-200" : "text-slate-700"}>
                          {feat}
                        </span>
                      </li>
                    ))}
                  </ul>
                </div>
                <a
                  href={isEdit ? undefined : tier.buttonUrl}
                  onClick={(e) => isEdit && e.preventDefault()}
                  className={`mt-8 block w-full py-2.5 px-4 rounded-lg text-center text-sm font-semibold transition-all ${
                    tier.highlighted
                      ? "text-white hover:opacity-90"
                      : "bg-slate-900 text-white hover:bg-slate-800"
                  }`}
                  style={tier.highlighted ? { backgroundColor: accent } : undefined}
                >
                  {tier.buttonText}
                </a>
              </div>
            ))}
          </div>
        </div>
      );
    }

    case "accordion": {
      return (
        <AccordionBlockView
          block={block}
          pageSettings={pageSettings}
          isEdit={isEdit}
          headingFont={headingFont}
          update={update}
        />
      );
    }

    case "callout": {
      const tone = String(p.tone || "info");
      const toneStyles: Record<
        string,
        { bg: string; border: string; iconColor: string; Icon: React.ComponentType<{ className?: string }> }
      > = {
        info: { bg: "bg-blue-50/80", border: "border-blue-200", iconColor: "text-blue-600", Icon: Info },
        tip: { bg: "bg-amber-50/80", border: "border-amber-200", iconColor: "text-amber-600", Icon: Lightbulb },
        success: { bg: "bg-emerald-50/80", border: "border-emerald-200", iconColor: "text-emerald-600", Icon: CheckCircle2 },
        warning: { bg: "bg-rose-50/80", border: "border-rose-200", iconColor: "text-rose-600", Icon: AlertTriangle },
      };
      const cfg = toneStyles[tone] || toneStyles.info;
      const Icon = cfg.Icon;
      return (
        <div className="mx-auto" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          <div className={`flex items-start gap-3.5 p-5 rounded-xl border ${cfg.bg} ${cfg.border}`}>
            <Icon className={`w-5 h-5 mt-0.5 shrink-0 ${cfg.iconColor}`} />
            <div className="space-y-1 flex-1">
              <EditableText
                editable={isEdit}
                tag="div"
                value={String(p.title || "Note")}
                onChange={(v) => update({ title: v })}
                className="text-sm font-semibold text-slate-900"
              />
              <EditableText
                editable={isEdit}
                rich
                tag="div"
                value={String(p.body || "")}
                onChange={(v) => update({ body: v })}
                className="text-sm text-slate-700 leading-relaxed"
              />
            </div>
          </div>
        </div>
      );
    }

    case "video": {
      const embedUrl = parseVideoEmbedUrl(String(p.url || ""));
      const aspect = String(p.aspectRatio || "16/9");
      return (
        <div className="mx-auto" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          <div
            className="w-full overflow-hidden rounded-2xl bg-slate-950 shadow-lg"
            style={{ aspectRatio: aspect }}
          >
            {embedUrl ? (
              <iframe
                src={embedUrl}
                title="Embedded video"
                className="w-full h-full border-0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowFullScreen
              />
            ) : (
              <div className="w-full h-full flex items-center justify-center text-slate-400 text-sm p-6 text-center">
                Paste a YouTube or Vimeo link in the right inspector to embed video.
              </div>
            )}
          </div>
          {Boolean(p.showCaption) && (
            <p className="mt-2.5 text-center text-xs text-slate-500">
              {String(p.caption || "")}
            </p>
          )}
        </div>
      );
    }

    case "form": {
      return (
        <ContactFormBlockView
          block={block}
          pageSettings={pageSettings}
          isEdit={isEdit}
          accent={accent}
          headingFont={headingFont}
          update={update}
        />
      );
    }

    case "divider": {
      return (
        <div className="mx-auto flex justify-center" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
          <hr
            style={{
              width: `${Number(p.widthPercent ?? 100)}%`,
              borderTopWidth: `${Number(p.thickness ?? 1)}px`,
              borderTopStyle: (p.style as "solid" | "dashed" | "dotted") || "solid",
              borderTopColor: String(p.color || "#E5E7EB"),
              borderBottom: 0,
            }}
          />
        </div>
      );
    }

    case "spacer": {
      const height = Number(p.height ?? 48);
      return (
        <div
          style={{ height: `${height}px` }}
          className={
            isEdit
              ? "flex items-center justify-center border border-dashed border-slate-200 rounded text-[10px] font-mono text-slate-400"
              : ""
          }
        >
          {isEdit ? `Spacer • ${height}px` : null}
        </div>
      );
    }

    case "html": {
      return (
        <div
          className="mx-auto"
          style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
          dangerouslySetInnerHTML={{ __html: String(p.code || "") }}
        />
      );
    }

    case "footer": {
      const links = (p.links as NavLinkItem[]) || [];
      return (
        <div
          className="mx-auto flex flex-col md:flex-row items-start md:items-center justify-between gap-6"
          style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
        >
          <div className="space-y-1.5">
            <EditableText
              editable={isEdit}
              tag="div"
              value={String(p.brandName || "STUDIO")}
              onChange={(v) => update({ brandName: v })}
              className="text-sm font-bold tracking-[0.14em] uppercase"
              style={{ fontFamily: headingFont }}
            />
            <EditableText
              editable={isEdit}
              tag="div"
              value={String(p.tagline || "")}
              onChange={(v) => update({ tagline: v })}
              className="text-xs opacity-70"
            />
          </div>
          <div className="flex flex-col md:items-end gap-2">
            <div className="flex flex-wrap items-center gap-5 text-xs">
              {links.map((lnk) => (
                <a
                  key={lnk.id}
                  href={isEdit ? undefined : lnk.url}
                  onClick={(e) => isEdit && e.preventDefault()}
                  className="opacity-75 hover:opacity-100"
                >
                  {lnk.label}
                </a>
              ))}
            </div>
            <EditableText
              editable={isEdit}
              tag="div"
              value={String(p.copyright || "")}
              onChange={(v) => update({ copyright: v })}
              className="text-[11px] opacity-55"
            />
          </div>
        </div>
      );
    }
  }
}

function AccordionBlockView({
  block,
  pageSettings,
  isEdit,
  headingFont,
  update,
}: {
  block: PageBlock;
  pageSettings: PageSettings;
  isEdit: boolean;
  headingFont: string;
  update: (patch: Record<string, unknown>) => void;
}) {
  const items = (block.props.items as AccordionItem[]) || [];
  const [openId, setOpenId] = useState<string | null>(items[0]?.id || null);

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <div className="text-center space-y-2">
        <EditableText
          editable={isEdit}
          tag="h2"
          value={String(block.props.heading || "FAQ")}
          onChange={(v) => update({ heading: v })}
          className="text-3xl font-bold tracking-tight"
          style={{ fontFamily: headingFont }}
        />
        {Boolean(block.props.subheading) && (
          <EditableText
            editable={isEdit}
            tag="p"
            value={String(block.props.subheading)}
            onChange={(v) => update({ subheading: v })}
            className="text-sm opacity-75"
          />
        )}
      </div>

      <div className="divide-y divide-slate-200 border-y border-slate-200">
        {items.map((item) => {
          const isOpen = openId === item.id;
          return (
            <div key={item.id} className="py-4">
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  setOpenId(isOpen ? null : item.id);
                }}
                className="w-full flex items-center justify-between gap-4 text-left"
              >
                <span className="text-base font-semibold">{item.question}</span>
                <ChevronDown
                  className={`w-4 h-4 shrink-0 transition-transform ${
                    isOpen ? "rotate-180" : ""
                  }`}
                />
              </button>
              {isOpen && (
                <p className="mt-2.5 text-sm opacity-75 leading-relaxed pr-8">
                  {item.answer}
                </p>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
}

function ContactFormBlockView({
  block,
  isEdit,
  accent,
  headingFont,
  update,
}: {
  block: PageBlock;
  pageSettings: PageSettings;
  isEdit: boolean;
  accent: string;
  headingFont: string;
  update: (patch: Record<string, unknown>) => void;
}) {
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [message, setMessage] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const p = block.props;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isEdit) return;
    setSubmitting(true);
    try {
      const res = await fetch("/api/inquiries", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          name: name || "Website Visitor",
          email,
          message,
          inquiryType: String(p.inquiryType || "Home Valuation"),
          pageSlug: typeof window !== "undefined" ? window.location.pathname : "",
        }),
      });
      if (res.ok) setSubmitted(true);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="mx-auto max-w-xl">
      <div className="text-center space-y-2 mb-7">
        {Boolean(p.eyebrow) && (
          <EditableText
            editable={isEdit}
            tag="div"
            value={String(p.eyebrow)}
            onChange={(v) => update({ eyebrow: v })}
            className="text-xs font-semibold tracking-[0.18em] uppercase"
            style={{ color: accent }}
          />
        )}
        <EditableText
          editable={isEdit}
          tag="h2"
          value={String(p.heading || "Contact Us")}
          onChange={(v) => update({ heading: v })}
          className="text-3xl font-bold tracking-tight"
          style={{ fontFamily: headingFont }}
        />
        {Boolean(p.subheading) && (
          <EditableText
            editable={isEdit}
            tag="p"
            value={String(p.subheading)}
            onChange={(v) => update({ subheading: v })}
            className="text-sm opacity-75"
          />
        )}
      </div>

      {submitted && !isEdit ? (
        <div className="p-6 rounded-xl bg-emerald-50 border border-emerald-200 text-center text-emerald-800 space-y-1">
          <CheckCircle2 className="w-7 h-7 mx-auto text-emerald-600 mb-2" />
          <p className="text-sm font-semibold">Inquiry Received</p>
          <p className="text-xs">{String(p.successMessage || "Thank you for reaching out!")}</p>
        </div>
      ) : (
        <form
          onSubmit={handleSubmit}
          className="space-y-4 bg-white p-6 rounded-2xl border border-slate-200/90 shadow-xs text-slate-900"
        >
          {Boolean(p.showNameField) && (
            <div>
              <label className="block text-xs font-medium text-slate-700 mb-1">Full Name</label>
              <input
                type="text"
                required={!isEdit}
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Jane Doe"
                className="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>
          )}
          <div>
            <label className="block text-xs font-medium text-slate-700 mb-1">Email Address</label>
            <input
              type="email"
              required={!isEdit}
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="jane@domain.com"
              className="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
            />
          </div>
          {Boolean(p.showMessageField) && (
            <div>
              <label className="block text-xs font-medium text-slate-700 mb-1">Property Address & Notes</label>
              <textarea
                rows={4}
                required={!isEdit}
                value={message}
                onChange={(e) => setMessage(e.target.value)}
                placeholder="Share property address, bedrooms, or inquiry details..."
                className="w-full px-3.5 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>
          )}
          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3 px-4 rounded-lg text-sm font-semibold text-white hover:opacity-95 transition-opacity disabled:opacity-50"
            style={{ backgroundColor: accent }}
          >
            {submitting ? "Sending..." : String(p.buttonText || "Send Inquiry")}
          </button>
        </form>
      )}
    </div>
  );
}
