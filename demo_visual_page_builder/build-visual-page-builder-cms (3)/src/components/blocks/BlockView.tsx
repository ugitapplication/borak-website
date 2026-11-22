"use client";

import type { CSSProperties, ReactNode } from "react";
import type { BlockNode } from "@/lib/types";
import Editable from "./Editable";
import { FaqBlock, FormBlock, NavbarBlock, SiteButton, SocialGlyph, Stars, TabsBlock, readableOn, useAccent } from "./Interactive";
import {
  AgentCardBlock,
  AgentList,
  AmenitiesBlock,
  AreaGuide,
  EnquiryForm,
  FactsBlock,
  FloorPlansBlock,
  GalleryBlock,
  LiveCount,
  ListingGrid,
  MortgageCalc,
  PropertyCardBlock,
  PropertyHero,
  SearchBar,
} from "@/components/realestate/client";

type Props = {
  node: BlockNode;
  editable?: boolean;
  onChange?: (patch: Record<string, any>) => void;
  renderChildren?: (children: BlockNode[]) => ReactNode;
};

export default function BlockView({ node, editable, onChange, renderChildren }: Props) {
  const p = node.props ?? {};
  const s = node.styles ?? {};
  const accent = useAccent();
  const set = (key: string) => (v: any) => onChange?.({ [key]: v });

  const tx = (
    key: string,
    opts: { as?: any; className?: string; style?: CSSProperties; plain?: boolean; placeholder?: string } = {},
  ) => (
    <Editable
      value={String(p[key] ?? "")}
      onChange={set(key)}
      editable={editable}
      as={opts.as}
      className={opts.className}
      style={opts.style}
      plain={opts.plain}
      toolbar={!opts.plain}
      placeholder={opts.placeholder ?? `Write ${key}…`}
    />
  );

  const kids = node.children ?? [];
  const childrenOut = renderChildren ? renderChildren(kids) : null;

  switch (node.type) {
    case "heading": {
      const Tag = (p.level || "h2") as any;
      return (
        <Tag className="cms-heading">
          {editable ? tx("text", { as: Tag, plain: true }) : <span>{p.text}</span>}
        </Tag>
      );
    }

    case "text":
      return <div className="cms-content">{tx("html", { placeholder: "Write something…" })}</div>;

    case "button":
      return (
        <div>
          <SiteButton
            label={p.label}
            href={editable ? undefined : p.href}
            variant={p.variant}
            size={p.size}
            arrow={p.arrow}
            openInNewTab={p.openInNewTab}
            accent={accent}
            onClick={editable ? (e) => e.preventDefault() : undefined}
          />
        </div>
      );

    case "buttonGroup":
      return (
        <div className="flex flex-wrap items-center" style={{ gap: p.gap ?? 12 }}>
          {(p.buttons ?? []).map((b: any, i: number) => (
            <SiteButton
              key={i}
              label={b?.label}
              href={editable ? undefined : b?.href}
              variant={b?.variant}
              size={p.size ?? "md"}
              accent={accent}
              onClick={editable ? (e) => e.preventDefault() : undefined}
            />
          ))}
        </div>
      );

    case "list": {
      const items: any[] = p.items ?? [];
      const marker = p.marker ?? "check";
      const Mark = marker === "check" ? <span style={{ color: accent }}>✓</span> : marker === "arrow" ? <span style={{ color: accent }}>→</span> : marker === "dash" ? <span style={{ color: accent }}>—</span> : marker === "disc" ? <span>•</span> : null;
      return p.ordered ? (
        <ol className="cms-list grid" style={{ gap: p.gap ?? 10, listStyle: "decimal", paddingLeft: "1.3em" }}>
          {items.map((it: any, i: number) => (
            <li key={i}>
              {editable ? (
                <Editable value={String(it?.text ?? "")} onChange={(v) => patchItem(onChange, p, "items", i, "text", v)} editable plain as="span" placeholder="List item" />
              ) : (
                it?.text
              )}
            </li>
          ))}
        </ol>
      ) : (
        <ul className="cms-list grid" style={{ gap: p.gap ?? 10, listStyle: "none" }}>
          {items.map((it: any, i: number) => (
            <li key={i} className="flex items-start gap-3">
              {Mark && (
                <span className="mt-[0.15em] shrink-0 text-[15px] leading-none font-bold">{Mark}</span>
              )}
              <span className="flex-1">
                {editable ? (
                  <Editable value={String(it?.text ?? "")} onChange={(v) => patchItem(onChange, p, "items", i, "text", v)} editable plain as="span" placeholder="List item" />
                ) : (
                  it?.text
                )}
              </span>
            </li>
          ))}
        </ul>
      );
    }

    case "quote":
      return (
        <blockquote className="relative">
          <span className="mb-3 block text-[52px] leading-none font-black opacity-15" style={{ color: accent }}>
            &ldquo;
          </span>
          <div className="cms-content -mt-4">{tx("text", { className: "text-[22px] leading-[1.5] font-medium" })}</div>
          {(p.author || editable) && (
            <div className="mt-5 flex items-center gap-3">
              {p.avatar && (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={p.avatar} alt={p.author} className="h-11 w-11 rounded-full object-cover" />
              )}
              <div>
                <div className="text-[15px] font-semibold">{tx("author", { plain: true, as: "span" })}</div>
                <div className="text-[13px] opacity-60">{tx("role", { plain: true, as: "span" })}</div>
              </div>
            </div>
          )}
        </blockquote>
      );

    case "divider":
      return (
        <div className="flex justify-center">
          <div
            style={{
              height: p.thickness ?? 1,
              width: `${p.widthPct ?? 100}%`,
              background:
                p.variant === "gradient"
                  ? `linear-gradient(90deg, transparent, ${p.color ?? accent}, transparent)`
                  : undefined,
              borderTop:
                p.variant === "gradient"
                  ? undefined
                  : `${p.thickness ?? 1}px ${p.variant === "dotted" ? "dotted" : p.variant === "dashed" ? "dashed" : "solid"} ${p.color ?? "rgba(15,20,30,0.14)"}`,
            }}
          />
        </div>
      );

    case "spacer":
      return <div style={{ height: p.height ?? 48 }} className={editable ? "cms-spacer" : ""} />;

    case "icon":
      return (
        <div style={{ fontSize: p.size ?? 40, lineHeight: 1 }} aria-label={p.label} role="img">
          {editable ? (
            <Editable value={String(p.emoji ?? "")} onChange={set("emoji")} editable plain as="span" toolbar={false} placeholder="✦" />
          ) : (
            p.emoji
          )}
        </div>
      );

    case "image":
      return (
        <figure className="cms-figure">
          <div
            className="overflow-hidden"
            style={{
              borderRadius: s.radius ?? 0,
              height: p.height ? p.height : undefined,
              background: "#eef0f3",
            }}
          >
            {p.src ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img
                src={p.src}
                alt={p.alt ?? ""}
                loading="lazy"
                style={{
                  width: "100%",
                  height: p.height ? p.height : "auto",
                  objectFit: p.objectFit ?? "cover",
                  display: "block",
                }}
              />
            ) : (
              <div className="grid h-40 place-items-center text-sm opacity-50">No image selected</div>
            )}
          </div>
          {(p.caption || editable) && (
            <figcaption className="mt-3 text-[13px] opacity-60">
              {tx("caption", { plain: true, as: "span", placeholder: "Add a caption" })}
            </figcaption>
          )}
        </figure>
      );

    case "gallery": {
      const imgs: any[] = p.images ?? [];
      return (
        <div
          className="grid"
          style={{ gridTemplateColumns: `repeat(${p.columns ?? 3}, minmax(0,1fr))`, gap: p.gap ?? 16 }}
        >
          {imgs.map((im: any, i: number) => (
            <div
              key={i}
              className="overflow-hidden bg-black/5"
              style={{ borderRadius: s.radius ?? 12, aspectRatio: p.ratio || undefined }}
            >
              {im?.src ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={im.src}
                  alt={im?.alt ?? ""}
                  loading="lazy"
                  className="h-full w-full object-cover transition duration-500 hover:scale-[1.04]"
                />
              ) : (
                <div className="grid h-full min-h-24 place-items-center text-xs opacity-50">Empty</div>
              )}
            </div>
          ))}
        </div>
      );
    }

    case "video": {
      const embed = videoEmbed(p.url);
      return (
        <div className="overflow-hidden bg-black" style={{ borderRadius: s.radius ?? 16 }}>
          <div style={{ aspectRatio: p.ratio || "16 / 9", position: "relative" }}>
            {embed.kind === "file" ? (
              <video src={embed.src} controls poster={p.poster || undefined} className="h-full w-full object-cover" />
            ) : embed.src ? (
              <iframe
                src={embed.src}
                title="Video"
                className="absolute inset-0 h-full w-full"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowFullScreen
              />
            ) : (
              <div className="grid h-full place-items-center text-sm text-white/60">Add a video URL</div>
            )}
          </div>
        </div>
      );
    }

    case "map":
      return (
        <div className="overflow-hidden border border-black/10" style={{ borderRadius: s.radius ?? 16, height: p.height ?? 360 }}>
          <iframe
            title={`Map of ${p.address ?? ""}`}
            src={`https://www.google.com/maps?q=${encodeURIComponent(p.address ?? "")}&z=${p.zoom ?? 12}&output=embed`}
            className="h-full w-full"
            loading="lazy"
            style={{ border: 0, filter: "grayscale(0.15)" }}
          />
        </div>
      );

    case "logoCloud":
      return (
        <div>
          {p.title && <p className="mb-6 text-center text-[12px] font-semibold tracking-[0.18em] uppercase opacity-50">{tx("title", { plain: true, as: "span" })}</p>}
          <div
            className="grid items-center justify-items-center gap-6"
            style={{ gridTemplateColumns: `repeat(${p.columns ?? 5}, minmax(0,1fr))` }}
          >
            {(p.logos ?? []).map((l: any, i: number) => (
              <div
                key={i}
                className="flex items-center gap-2 text-[17px] font-bold tracking-[-0.01em]"
                style={{ opacity: p.grayscale ? 0.55 : 1, filter: p.grayscale ? "grayscale(1)" : undefined }}
              >
                {l?.src ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={l.src} alt={l?.name} className="h-7 w-auto object-contain" />
                ) : (
                  <span style={{ color: accent }}>{l?.emoji}</span>
                )}
                <span>{l?.name}</span>
              </div>
            ))}
          </div>
        </div>
      );

    case "section":
      return (
        <div className="cms-container relative" style={{ maxWidth: s.maxWidth ?? 1200, marginInline: "auto", width: "100%" }}>
          {childrenOut}
        </div>
      );

    case "columns": {
      const align = p.verticalAlign ?? "top";
      return (
        <div
          className={`flex w-full flex-col ${p.stackMobile === false ? "" : "md:flex-row"}`}
          style={{ gap: p.gap ?? 24, alignItems: align, ...(p.stackMobile === false ? { flexDirection: "row" as const, flexWrap: "wrap" as const } : {}) }}
        >
          {childrenOut}
        </div>
      );
    }

    case "column":
      return (
        <div
          className="cms-column flex w-full flex-col md:w-auto"
          style={{ flexBasis: `${p.width ?? 50}%`, flexGrow: 1, maxWidth: "100%" }}
        >
          {childrenOut}
        </div>
      );

    case "group":
      return <div className="cms-group relative">{childrenOut}</div>;

    case "iconBox":
      return (
        <div className="cms-iconbox">
          <div
            className="mb-4 grid h-12 w-12 place-items-center rounded-2xl text-[22px]"
            style={{ background: `${accent}1a`, color: accent }}
          >
            {editable ? (
              <Editable value={String(p.emoji ?? "")} onChange={set("emoji")} editable plain as="span" toolbar={false} placeholder="✦" />
            ) : (
              p.emoji
            )}
          </div>
          <h3 className="text-[18px] font-bold tracking-[-0.01em]">{tx("title", { plain: true, as: "span" })}</h3>
          <p className="mt-2 text-[14.5px] leading-[1.7] opacity-70">{tx("text", { placeholder: "Describe the feature…" })}</p>
          {p.href && !editable && (
            <a href={p.href} className="mt-3 inline-flex items-center gap-1 text-[13.5px] font-semibold" style={{ color: accent }}>
              Learn more →
            </a>
          )}
        </div>
      );

    case "stats":
      return (
        <div className="grid gap-6" style={{ gridTemplateColumns: `repeat(${p.columns ?? 4}, minmax(0,1fr))` }}>
          {(p.items ?? []).map((it: any, i: number) => (
            <div key={i}>
              <div className="text-[40px] leading-none font-black tracking-[-0.03em]" style={{ color: accent }}>
                {it?.value}
              </div>
              <div className="mt-2 text-[13.5px] font-medium opacity-65">{it?.label}</div>
            </div>
          ))}
        </div>
      );

    case "testimonial":
      return (
        <div className="cms-testimonial">
          <Stars count={p.rating ?? 5} accent={accent} />
          <p className="mt-4 text-[16.5px] leading-[1.65] font-medium">{tx("quote")}</p>
          <div className="mt-5 flex items-center gap-3">
            {p.avatar && (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={p.avatar} alt={p.name} className="h-11 w-11 rounded-full object-cover" />
            )}
            <div>
              <div className="text-[14.5px] font-bold">{tx("name", { plain: true, as: "span" })}</div>
              <div className="text-[13px] opacity-60">{tx("role", { plain: true, as: "span" })}</div>
            </div>
          </div>
        </div>
      );

    case "pricing":
      return (
        <div className="cms-pricing relative flex h-full flex-col">
          {p.badge && (
            <span
              className="absolute -top-3 left-6 rounded-full px-3 py-1 text-[11px] font-bold tracking-[0.08em] uppercase"
              style={{ background: accent, color: readableOn(accent) }}
            >
              {p.badge}
            </span>
          )}
          <div className="text-[13px] font-bold tracking-[0.12em] uppercase opacity-60">{tx("name", { plain: true, as: "span" })}</div>
          <div className="mt-3 flex items-end gap-1">
            <span className="text-[46px] leading-none font-black tracking-[-0.03em]">{tx("price", { plain: true, as: "span" })}</span>
            <span className="pb-1 text-[15px] opacity-60">{tx("period", { plain: true, as: "span" })}</span>
          </div>
          <p className="mt-3 text-[14.5px] leading-relaxed opacity-70">{tx("description")}</p>
          <ul className="mt-5 grid flex-1 gap-2.5">
            {(p.features ?? []).map((f: any, i: number) => (
              <li key={i} className="flex items-start gap-2.5 text-[14.5px]" style={{ opacity: f?.included === false ? 0.4 : 1 }}>
                <span className="mt-[2px]" style={{ color: f?.included === false ? "currentColor" : accent }}>
                  {f?.included === false ? "✕" : "✓"}
                </span>
                <span className="flex-1" style={{ textDecoration: f?.included === false ? "line-through" : undefined }}>
                  {f?.text}
                </span>
              </li>
            ))}
          </ul>
          <div className="mt-6">
            <SiteButton
              label={p.ctaLabel}
              href={editable ? undefined : p.ctaHref}
              variant={p.featured ? "solid" : "outline"}
              accent={accent}
              onClick={editable ? (e) => e.preventDefault() : undefined}
            />
          </div>
        </div>
      );

    case "faq":
      return <FaqBlock items={p.items} firstOpen={p.firstOpen} />;

    case "cta":
      return (
        <div className="cms-cta relative overflow-hidden">
          <div className="relative">
            {p.eyebrow && (
              <p className="text-[12px] font-bold tracking-[0.18em] uppercase" style={{ color: accent }}>
                {tx("eyebrow", { plain: true, as: "span" })}
              </p>
            )}
            <h2 className="mt-3 text-[clamp(28px,4vw,44px)] leading-[1.08] font-black tracking-[-0.03em]">
              {tx("heading", { plain: true, as: "span" })}
            </h2>
            <p className="mx-auto mt-4 max-w-xl text-[16.5px] leading-relaxed opacity-75">{tx("text")}</p>
            <div className="mt-7 flex flex-wrap items-center justify-center gap-3" style={{ justifyContent: s.textAlign === "left" ? "flex-start" : "center" }}>
              <SiteButton label={p.primaryLabel} href={editable ? undefined : p.primaryHref} variant="solid" size="lg" accent={accent} onClick={editable ? (e) => e.preventDefault() : undefined} />
              {p.secondaryLabel && (
                <SiteButton label={p.secondaryLabel} href={editable ? undefined : p.secondaryHref} variant="outline" size="lg" accent={accent} onClick={editable ? (e) => e.preventDefault() : undefined} />
              )}
            </div>
          </div>
        </div>
      );

    case "form":
      return <FormBlock node={node} editable={editable} />;

    case "navbar":
      return <NavbarBlock node={node} editable={editable} />;

    case "footer": {
      const col1 = String(p.col1Links ?? "").split("\n").filter(Boolean);
      const col2 = String(p.col2Links ?? "").split("\n").filter(Boolean);
      return (
        <div className="cms-footer" style={{ maxWidth: s.maxWidth ?? 1200, marginInline: "auto", width: "100%" }}>
          <div className="grid gap-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
              <div className="flex items-center gap-2.5 text-[19px] font-bold">
                <span className="grid h-9 w-9 place-items-center rounded-xl" style={{ background: accent, color: readableOn(accent) }}>
                  ◈
                </span>
                {tx("logoText", { plain: true, as: "span" })}
              </div>
              <p className="mt-4 max-w-xs text-[14.5px] leading-relaxed opacity-65">{tx("blurb")}</p>
              <div className="mt-5 flex gap-2">
                {(p.socials ?? []).map((so: any, i: number) => (
                  <a
                    key={i}
                    href={editable ? undefined : so?.url || "#"}
                    onClick={editable ? (e) => e.preventDefault() : undefined}
                    className="grid h-9 w-9 place-items-center rounded-full border border-white/15 transition hover:border-white/40"
                  >
                    <SocialGlyph platform={so?.platform} size={15} />
                  </a>
                ))}
              </div>
            </div>
            <FooterCol title={p.col1Title} links={col1} editable={editable} />
            <FooterCol title={p.col2Title} links={col2} editable={editable} />
            <div>
              <div className="text-[13px] font-bold tracking-[0.1em] uppercase opacity-55">Newsletter</div>
              <p className="mt-3 text-[14px] opacity-65">Monthly notes on design and craft. No spam.</p>
              <div className="mt-4 flex gap-2">
                <input
                  placeholder="you@studio.com"
                  className="w-full rounded-lg border border-white/15 bg-white/5 px-3 py-2 text-[13.5px] outline-none placeholder:opacity-40"
                  disabled={editable}
                />
                <span
                  className="grid h-9 w-9 shrink-0 place-items-center rounded-lg"
                  style={{ background: accent, color: readableOn(accent) }}
                >
                  →
                </span>
              </div>
            </div>
          </div>
          <div className="mt-12 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-[13px] opacity-55 md:flex-row">
            <div>{tx("copyright", { plain: true, as: "span" })}</div>
            <div className="flex gap-5">
              <span>Privacy</span>
              <span>Terms</span>
              <span>Cookies</span>
            </div>
          </div>
        </div>
      );
    }

    case "tabs":
      return <TabsBlock items={p.items} />;

    case "socialIcons":
      return (
        <div className="flex flex-wrap gap-2.5">
          {(p.items ?? []).map((so: any, i: number) => (
            <a
              key={i}
              href={editable ? undefined : so?.url || "#"}
              onClick={editable ? (e) => e.preventDefault() : undefined}
              className="grid place-items-center rounded-full border transition hover:opacity-70"
              style={{ width: p.size ?? 40, height: p.size ?? 40, borderColor: "rgba(120,130,145,0.3)" }}
            >
              <SocialGlyph platform={so?.platform} size={Math.round((p.size ?? 40) * 0.42)} />
            </a>
          ))}
        </div>
      );

    case "html":
      return <div className="cms-html" dangerouslySetInnerHTML={{ __html: p.code ?? "" }} />;

    case "codeBlock":
      return (
        <div className="overflow-hidden bg-[#101317] text-[#E7E9EC]" style={{ borderRadius: s.radius ?? 14 }}>
          <div className="flex items-center gap-2 border-b border-white/10 px-4 py-2.5">
            <span className="h-2.5 w-2.5 rounded-full bg-[#FF6B3D]" />
            <span className="h-2.5 w-2.5 rounded-full bg-[#FFB03A]" />
            <span className="h-2.5 w-2.5 rounded-full bg-[#A3E635]" />
            <span className="ml-2 font-mono text-[11.5px] opacity-50">{p.language || "code"}</span>
          </div>
          <pre className="overflow-x-auto p-5 font-mono text-[13.5px] leading-[1.7]">
            <code>{p.code}</code>
          </pre>
        </div>
      );

    case "embed":
      return (
        <div className="overflow-hidden border border-black/10 bg-black/5" style={{ borderRadius: s.radius ?? 14, height: p.height ?? 360 }}>
          <iframe src={p.url} title="Embed" className="h-full w-full" style={{ border: 0 }} loading="lazy" />
        </div>
      );

    /* ---------------------------- real estate blocks --------------------------- */

    case "propertySearch":
      return <SearchBar node={node} accent={accent} editable={editable} />;

    case "propertyGrid":
      return <ListingGrid node={node} accent={accent} editable={editable} />;

    case "propertyCard":
      return <PropertyCardBlock node={node} accent={accent} editable={editable} />;

    case "propertyHero":
      return <PropertyHero node={node} accent={accent} editable={editable} />;

    case "propertyGallery":
      return <GalleryBlock node={node} accent={accent} />;

    case "propertyFacts":
      return <FactsBlock node={node} accent={accent} />;

    case "amenities":
      return <AmenitiesBlock node={node} accent={accent} />;

    case "floorPlans":
      return <FloorPlansBlock node={node} accent={accent} />;

    case "areaGuide":
      return <AreaGuide node={node} accent={accent} editable={editable} />;

    case "mortgageCalculator":
      return <MortgageCalc node={node} accent={accent} />;

    case "agentCard":
      return <AgentCardBlock node={node} accent={accent} editable={editable} />;

    case "agentGrid":
      return <AgentList node={node} accent={accent} editable={editable} />;

    case "contactAgent":
      return (
        <div id={p.id || undefined}>
          <EnquiryForm node={node} accent={accent} editable={editable} />
        </div>
      );

    case "propertyStats": {
      const items: any[] = p.items ?? [];
      return (
        <div>
          {p.title && <h3 className="mb-6 text-[22px] font-bold tracking-[-0.02em]">{tx("title", { plain: true, as: "span" })}</h3>}
          <div className="grid gap-7" style={{ gridTemplateColumns: `repeat(${p.columns ?? 4}, minmax(0,1fr))` }}>
            {items.map((it, i) => (
              <div key={i}>
                <div className="text-[38px] leading-none font-black tracking-[-0.03em]" style={{ color: accent }}>
                  {i === 0 && p.live ? <LiveCount accent={accent} fallback={String(it?.value ?? "")} /> : it?.value}
                </div>
                <div className="mt-2.5 text-[13px] font-medium opacity-65">{it?.label}</div>
              </div>
            ))}
          </div>
        </div>
      );
    }

    default:
      return (
        <div className="rounded-lg border border-dashed border-black/20 p-4 text-sm opacity-60">
          Unknown block: {node.type}
        </div>
      );
  }
}

function FooterCol({ title, links, editable }: { title?: string; links: string[]; editable?: boolean }) {
  return (
    <div>
      <div className="text-[13px] font-bold tracking-[0.1em] uppercase opacity-55">{title}</div>
      <ul className="mt-4 grid gap-2.5">
        {links.map((l, i) => (
          <li key={i}>
            <a href={editable ? undefined : "#"} onClick={editable ? (e) => e.preventDefault() : undefined} className="text-[14.5px] opacity-75 transition hover:opacity-100">
              {l}
            </a>
          </li>
        ))}
      </ul>
    </div>
  );
}

export function videoEmbed(url?: string): { src: string; kind: "iframe" | "file" } {
  if (!url) return { src: "", kind: "iframe" };
  const yt = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{6,})/);
  if (yt) return { src: `https://www.youtube.com/embed/${yt[1]}`, kind: "iframe" };
  const vim = url.match(/vimeo\.com\/(\d+)/);
  if (vim) return { src: `https://player.vimeo.com/video/${vim[1]}`, kind: "iframe" };
  if (/\.(mp4|webm|ogg|mov)(\?|$)/i.test(url)) return { src: url, kind: "file" };
  return { src: url, kind: "iframe" };
}

function patchItem(
  onChange: Props["onChange"],
  props: Record<string, any>,
  key: string,
  index: number,
  field: string,
  value: any,
) {
  if (!onChange) return;
  const arr = [...((props[key] ?? []) as any[])];
  arr[index] = { ...(arr[index] ?? {}), [field]: value };
  onChange({ [key]: arr });
}


