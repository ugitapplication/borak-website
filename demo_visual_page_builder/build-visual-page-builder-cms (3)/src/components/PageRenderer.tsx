"use client";

import type { CSSProperties } from "react";
import type { BlockNode } from "@/lib/types";
import { backgroundLayerStyle, hideClasses, overlayColor, styleToCss, wrapperCss } from "@/lib/style";
import { isBand } from "@/lib/blocks/registry";
import { PageContext } from "@/components/page-context";
import BlockView from "@/components/blocks/BlockView";
import type { PageSettings } from "@/lib/types";

export function RenderBlock({ node }: { node: BlockNode }) {
  const s = node.styles ?? {};
  const band = isBand(node.type);
  const bg = backgroundLayerStyle(s);
  const overlay = overlayColor(s);
  const style: CSSProperties = {
    ...(band ? { ...styleToCss(s), width: "100%" } : wrapperCss(s)),
    ...bg,
    ...(Object.keys(bg).length || overlay ? { position: "relative" } : {}),
  };
  const cls = [hideClasses(s), s.customClass ?? "", band ? "w-full" : ""].filter(Boolean).join(" ");
  return (
    <div id={s.anchorId || undefined} className={cls} style={style}>
      {overlay && <span aria-hidden className="pointer-events-none absolute inset-0" style={{ background: overlay }} />}
      <BlockView node={node} renderChildren={(kids) => kids.map((k) => <RenderBlock key={k.id} node={k} />)} />
    </div>
  );
}

export default function PageRenderer({
  blocks,
  settings,
  slug,
  pageId,
  title,
}: {
  blocks: BlockNode[];
  settings: PageSettings;
  slug?: string;
  pageId?: number;
  title?: string;
}) {
  return (
    <PageContext.Provider value={{ settings, slug, pageId, title }}>
      <div
        className="cms-root"
        style={{
          background: settings.bodyBackground || "#ffffff",
          fontFamily: settings.fontFamily || "'Inter', system-ui, sans-serif",
        }}
      >
        <div style={{ fontFamily: settings.fontFamily || undefined }}>
          {(blocks ?? []).map((n) => (
            <RenderBlock key={n.id} node={n} />
          ))}
        </div>
        {settings.customCss ? <style dangerouslySetInnerHTML={{ __html: settings.customCss }} /> : null}
      </div>
    </PageContext.Provider>
  );
}
