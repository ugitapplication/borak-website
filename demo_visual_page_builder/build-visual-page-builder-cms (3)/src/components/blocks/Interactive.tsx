"use client";

import { useState, type CSSProperties, type ReactNode } from "react";
import { ArrowRight, Check, Globe, Menu, Minus, Plus, Send, Star, X } from "lucide-react";
import { usePageRuntime } from "@/components/page-context";

/* ------------------------------- accent utils ------------------------------ */

export function readableOn(color?: string) {
  if (!color) return "#ffffff";
  const hex = color.replace("#", "").trim();
  if (hex.length < 6) return "#ffffff";
  const r = parseInt(hex.slice(0, 2), 16);
  const g = parseInt(hex.slice(2, 4), 16);
  const b = parseInt(hex.slice(4, 6), 16);
  const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
  return lum > 0.62 ? "#14171c" : "#ffffff";
}

export function useAccent() {
  const { settings } = usePageRuntime();
  return settings.accentColor || "#FF6B3D";
}

/* --------------------------------- buttons -------------------------------- */

export function SiteButton({
  label,
  href,
  variant = "solid",
  size = "md",
  arrow,
  openInNewTab,
  accent,
  style,
  onClick,
}: {
  label?: string;
  href?: string;
  variant?: string;
  size?: string;
  arrow?: boolean;
  openInNewTab?: boolean;
  accent: string;
  style?: CSSProperties;
  onClick?: (e: React.MouseEvent) => void;
}) {
  const pad = size === "lg" ? "16px 30px" : size === "sm" ? "9px 16px" : "13px 24px";
  const fs = size === "lg" ? 17 : size === "sm" ? 13.5 : 15;
  const base: CSSProperties = {
    display: "inline-flex",
    alignItems: "center",
    gap: 10,
    padding: pad,
    fontSize: fs,
    fontWeight: 600,
    borderRadius: size === "lg" ? 14 : 11,
    textDecoration: "none",
    cursor: "pointer",
    border: "1.5px solid transparent",
    transition: "transform .15s ease, box-shadow .2s ease, background .2s ease, color .2s ease",
    lineHeight: 1.2,
    ...style,
  };
  if (variant === "solid") {
    base.background = accent;
    base.color = readableOn(accent);
    base.boxShadow = `0 10px 24px ${accent}44`;
  } else if (variant === "outline") {
    base.borderColor = "currentColor";
    base.color = "inherit";
    base.background = "transparent";
  } else if (variant === "soft") {
    base.background = `${accent}1f`;
    base.color = accent;
  } else {
    base.background = "transparent";
    base.color = "inherit";
    base.padding = "6px 2px";
    base.borderRadius = 6;
    base.textDecoration = "underline";
    base.textUnderlineOffset = "4px";
  }
  return (
    <a
      href={href || "#"}
      target={openInNewTab ? "_blank" : undefined}
      rel={openInNewTab ? "noreferrer" : undefined}
      style={base}
      onClick={onClick}
      className="cms-button"
    >
      {label}
      {arrow && variant !== "ghost" && <ArrowRight size={fs - 1} strokeWidth={2.4} />}
    </a>
  );
}

/* ------------------------------ social glyphs ----------------------------- */

const PATHS: Record<string, string> = {
  twitter:
    "M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z",
  linkedin:
    "M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z",
  github:
    "M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12",
  youtube:
    "M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z",
};

export function SocialGlyph({ platform, size = 20 }: { platform: string; size?: number }) {
  if (platform === "instagram") {
    return (
      <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
        <rect x="2.5" y="2.5" width="19" height="19" rx="5.5" />
        <circle cx="12" cy="12" r="4.2" />
        <circle cx="17.6" cy="6.4" r="1.1" fill="currentColor" stroke="none" />
      </svg>
    );
  }
  const d = PATHS[platform];
  if (!d) return <Globe size={size} />;
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="currentColor" aria-hidden>
      <path d={d} />
    </svg>
  );
}

/* ----------------------------------- FAQ ---------------------------------- */

export function FaqBlock({ items = [], firstOpen }: { items?: any[]; firstOpen?: boolean }) {
  const [open, setOpen] = useState<number | null>(firstOpen ? 0 : null);
  const accent = useAccent();
  return (
    <div className="divide-y divide-black/10 border-y border-black/10">
      {(items ?? []).map((item: any, i: number) => {
        const isOpen = open === i;
        return (
          <div key={i} className="py-1">
            <button
              type="button"
              onClick={() => setOpen(isOpen ? null : i)}
              className="flex w-full items-center justify-between gap-6 py-5 text-left"
            >
              <span className="text-[17px] font-semibold">{item?.question}</span>
              <span
                className="grid h-8 w-8 shrink-0 place-items-center rounded-full border transition"
                style={{ borderColor: isOpen ? accent : "rgba(0,0,0,0.18)", color: isOpen ? accent : "inherit" }}
              >
                {isOpen ? <Minus size={15} /> : <Plus size={15} />}
              </span>
            </button>
            <div
              className="grid transition-all duration-300"
              style={{ gridTemplateRows: isOpen ? "1fr" : "0fr", opacity: isOpen ? 1 : 0 }}
            >
              <div className="overflow-hidden">
                <p className="pb-6 pr-12 text-[15.5px] leading-[1.75] opacity-75">{item?.answer}</p>
              </div>
            </div>
          </div>
        );
      })}
    </div>
  );
}

/* ---------------------------------- Tabs ---------------------------------- */

export function TabsBlock({ items = [] }: { items?: any[] }) {
  const [active, setActive] = useState(0);
  const accent = useAccent();
  const list = items ?? [];
  const current = list[Math.min(active, list.length - 1)];
  return (
    <div>
      <div className="flex flex-wrap gap-2 border-b border-black/10 pb-3">
        {list.map((it: any, i: number) => (
          <button
            key={i}
            type="button"
            onClick={() => setActive(i)}
            className="rounded-lg px-4 py-2 text-sm font-semibold transition"
            style={
              i === active
                ? { background: accent, color: readableOn(accent) }
                : { background: "rgba(0,0,0,0.05)", opacity: 0.75 }
            }
          >
            {it?.label}
          </button>
        ))}
      </div>
      <div
        className="pt-5 text-[16px] leading-[1.75]"
        dangerouslySetInnerHTML={{ __html: current?.content ?? "" }}
      />
    </div>
  );
}

/* ---------------------------------- Form ---------------------------------- */

export function FormBlock({
  node,
  editable,
}: {
  node: any;
  editable?: boolean;
}) {
  const accent = useAccent();
  const { settings, slug, pageId } = usePageRuntime();
  const [sent, setSent] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const fields: any[] = node.props?.fields ?? [];

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (editable) return;
    setBusy(true);
    setError("");
    const form = e.currentTarget;
    const data = Object.fromEntries(new FormData(form).entries()) as Record<string, string>;
    try {
      const res = await fetch("/api/leads", {
        method: "POST",
        headers: { "content-type": "application/json" },
        body: JSON.stringify({
          pageId,
          pageSlug: slug,
          formName: node.props?.title || "Form",
          data,
          accent: settings.accentColor,
        }),
      });
      if (!res.ok) throw new Error("failed");
      setSent(true);
    } catch {
      setError("Something went wrong. Please try again.");
    } finally {
      setBusy(false);
    }
  }

  if (sent) {
    return (
      <div
        className="flex items-start gap-3 rounded-2xl border p-6"
        style={{ borderColor: `${accent}55`, background: `${accent}12` }}
      >
        <Check size={20} style={{ color: accent }} className="mt-0.5 shrink-0" />
        <div>
          <p className="font-semibold">{node.props?.successMessage || "Thanks!"}</p>
          <p className="mt-1 text-sm opacity-70">We saved your submission to the CMS inbox.</p>
        </div>
      </div>
    );
  }

  return (
    <form onSubmit={submit} className="cms-form">
      {node.props?.title && (
        <h3 className="text-[22px] font-bold tracking-[-0.01em]">{node.props.title}</h3>
      )}
      {node.props?.subtitle && (
        <p className="mt-2 text-[15px] leading-relaxed opacity-70">{node.props.subtitle}</p>
      )}
      <div className="mt-5 grid gap-4">
        {fields.map((f: any, i: number) => (
          <label key={i} className="block">
            <span className="mb-1.5 block text-[12.5px] font-semibold uppercase tracking-[0.08em] opacity-60">
              {f?.label || f?.name}
              {f?.required && <span style={{ color: accent }}> *</span>}
            </span>
            {f?.type === "textarea" ? (
              <textarea
                name={f?.name}
                required={!!f?.required}
                placeholder={f?.placeholder}
                rows={4}
                className="w-full rounded-xl border border-black/15 bg-white/70 px-4 py-3 text-[15px] outline-none transition focus:border-current"
                style={{ ["--tw-ring-color" as any]: accent }}
              />
            ) : (
              <input
                name={f?.name}
                type={f?.type === "email" ? "email" : "text"}
                required={!!f?.required}
                placeholder={f?.placeholder}
                className="w-full rounded-xl border border-black/15 bg-white/70 px-4 py-3 text-[15px] outline-none transition"
              />
            )}
          </label>
        ))}
      </div>
      {error && <p className="mt-3 text-sm text-red-600">{error}</p>}
      <button
        type="submit"
        disabled={busy}
        className="cms-button mt-5 inline-flex items-center gap-2 rounded-xl px-6 py-3.5 text-[15px] font-semibold transition disabled:opacity-60"
        style={{ background: accent, color: readableOn(accent), boxShadow: `0 10px 24px ${accent}44` }}
      >
        <Send size={16} />
        {busy ? "Sending…" : node.props?.submitLabel || "Send"}
      </button>
    </form>
  );
}

/* --------------------------------- Navbar --------------------------------- */

export function NavbarBlock({ node, editable }: { node: any; editable?: boolean }) {
  const accent = useAccent();
  const [open, setOpen] = useState(false);
  const p = node.props ?? {};
  const links: any[] = p.links ?? [];
  return (
    <div style={{ position: p.sticky && !editable ? "sticky" : "relative", top: 0, zIndex: 50 }}>
      <div className="mx-auto flex w-full max-w-[1200px] items-center justify-between gap-6">
        <a href="/" className="flex items-center gap-2.5 text-[19px] font-bold tracking-[-0.02em]">
          {p.logoImage ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={p.logoImage} alt={p.logoText} className="h-8 w-auto object-contain" />
          ) : (
            <span
              className="grid h-9 w-9 place-items-center rounded-xl text-[17px]"
              style={{ background: accent, color: readableOn(accent) }}
            >
              {p.logoMark || "◈"}
            </span>
          )}
          <span>{p.logoText}</span>
        </a>
        <nav className="hidden items-center gap-7 md:flex">
          {links.map((l: any, i: number) => (
            <a
              key={i}
              href={l?.href || "#"}
              className="text-[14.5px] font-medium opacity-75 transition hover:opacity-100"
            >
              {l?.label}
            </a>
          ))}
        </nav>
        <div className="flex items-center gap-3">
          {p.ctaLabel && (
            <span className="hidden sm:block">
              <SiteButton label={p.ctaLabel} href={p.ctaHref} accent={accent} size="sm" variant="solid" />
            </span>
          )}
          <button
            type="button"
            aria-label="Menu"
            className="grid h-10 w-10 place-items-center rounded-xl border border-black/15 md:hidden"
            onClick={() => setOpen((v) => !v)}
          >
            {open ? <X size={18} /> : <Menu size={18} />}
          </button>
        </div>
      </div>
      {open && (
        <div className="mt-4 grid gap-1 rounded-2xl border border-black/10 bg-white/95 p-3 md:hidden">
          {links.map((l: any, i: number) => (
            <a key={i} href={l?.href || "#"} className="rounded-lg px-3 py-2.5 text-[15px] font-medium">
              {l?.label}
            </a>
          ))}
          {p.ctaLabel && (
            <span className="mt-1">
              <SiteButton label={p.ctaLabel} href={p.ctaHref} accent={accent} size="md" variant="solid" />
            </span>
          )}
        </div>
      )}
    </div>
  );
}

/* --------------------------------- Stars ---------------------------------- */

export function Stars({ count, accent }: { count: number; accent: string }) {
  return (
    <span className="flex gap-0.5" style={{ color: accent }}>
      {Array.from({ length: 5 }).map((_, i) => (
        <Star key={i} size={15} fill={i < count ? accent : "none"} strokeWidth={1.6} />
      ))}
    </span>
  );
}

export function Wrap({ children, className, style }: { children: ReactNode; className?: string; style?: CSSProperties }) {
  return (
    <div className={className} style={style}>
      {children}
    </div>
  );
}
