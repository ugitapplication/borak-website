import type { CSSProperties } from "react";
import type { StyleProps } from "@/lib/types";

export const FONTS = [
  { label: "Sora", value: "'Sora', system-ui, sans-serif" },
  { label: "Inter", value: "'Inter', system-ui, sans-serif" },
  { label: "Space Grotesk", value: "'Space Grotesk', system-ui, sans-serif" },
  { label: "Playfair Display", value: "'Playfair Display', Georgia, serif" },
  { label: "Merriweather", value: "'Merriweather', Georgia, serif" },
  { label: "JetBrains Mono", value: "'JetBrains Mono', monospace" },
  { label: "System", value: "system-ui, -apple-system, sans-serif" },
];

export const SHADOWS: { label: string; value: string }[] = [
  { label: "None", value: "" },
  { label: "Soft", value: "0 2px 8px rgba(15,20,30,0.08)" },
  { label: "Medium", value: "0 12px 30px rgba(15,20,30,0.12)" },
  { label: "Lifted", value: "0 28px 60px rgba(15,20,30,0.18)" },
  { label: "Crisp", value: "6px 6px 0 rgba(15,20,30,0.9)" },
  { label: "Glow", value: "0 0 40px rgba(255,107,61,0.45)" },
];

export const GRADIENTS: { label: string; value: string }[] = [
  { label: "None", value: "" },
  { label: "Ember", value: "linear-gradient(135deg,#FF6B3D 0%,#FFB03A 100%)" },
  { label: "Ink", value: "linear-gradient(135deg,#101317 0%,#2A3340 100%)" },
  { label: "Sea", value: "linear-gradient(135deg,#0E7490 0%,#22D3EE 100%)" },
  { label: "Meadow", value: "linear-gradient(135deg,#166534 0%,#A3E635 100%)" },
  { label: "Dusk", value: "linear-gradient(135deg,#4C1D95 0%,#EC4899 100%)" },
  { label: "Paper", value: "linear-gradient(180deg,#FFFDF8 0%,#F2EDE4 100%)" },
];

export const SWATCHES = [
  "#0B0D10",
  "#101317",
  "#1B2027",
  "#2A3340",
  "#6B7686",
  "#98A2B3",
  "#E7E9EC",
  "#FFFFFF",
  "#FF6B3D",
  "#FFB03A",
  "#E23E57",
  "#7C3AED",
  "#2563EB",
  "#0EA5E9",
  "#10B981",
  "#A3E635",
  "#F5F1E8",
  "#EFE9DE",
];

const isGradient = (v?: string) => !!v && /gradient|url\(/i.test(v);

export function styleToCss(s: StyleProps = {}): CSSProperties {
  const css: CSSProperties = {};
  if (s.paddingTop !== undefined) css.paddingTop = px(s.paddingTop);
  if (s.paddingRight !== undefined) css.paddingRight = px(s.paddingRight);
  if (s.paddingBottom !== undefined) css.paddingBottom = px(s.paddingBottom);
  if (s.paddingLeft !== undefined) css.paddingLeft = px(s.paddingLeft);
  if (s.marginTop !== undefined) css.marginTop = px(s.marginTop);
  if (s.marginBottom !== undefined) css.marginBottom = px(s.marginBottom);
  if (s.background) {
    if (isGradient(s.background)) css.background = s.background;
    else css.backgroundColor = s.background;
  }
  if (s.textColor) css.color = s.textColor;
  if (s.fontSize) css.fontSize = px(s.fontSize);
  if (s.fontWeight) css.fontWeight = s.fontWeight as any;
  if (s.lineHeight) css.lineHeight = s.lineHeight;
  if (s.letterSpacing !== undefined) css.letterSpacing = `${s.letterSpacing}em`;
  if (s.textAlign) css.textAlign = s.textAlign;
  if (s.fontFamily) css.fontFamily = s.fontFamily;
  if (s.textTransform) css.textTransform = s.textTransform as any;
  if (s.radius !== undefined) css.borderRadius = px(s.radius);
  if (s.borderWidth) {
    css.borderWidth = px(s.borderWidth);
    css.borderStyle = (s.borderStyle as any) ?? "solid";
    css.borderColor = s.borderColor ?? "rgba(0,0,0,0.12)";
  }
  if (s.shadow) css.boxShadow = s.shadow;
  if (s.width) css.width = typeof s.width === "number" ? px(s.width) : s.width;
  if (s.height) css.height = px(s.height);
  if (s.opacity !== undefined && s.opacity !== 1) css.opacity = s.opacity;
  return css;
}

function px(v: number | string | undefined) {
  return typeof v === "number" ? `${v}px` : v;
}

/** Wrapper styles: max width, alignment, spacing, responsive hiding */
export function wrapperCss(s: StyleProps = {}): CSSProperties {
  const css: CSSProperties = {};
  const inner = styleToCss(s);
  Object.assign(css, inner);
  if (s.maxWidth) {
    css.maxWidth = typeof s.maxWidth === "number" ? px(s.maxWidth) : s.maxWidth;
    css.marginLeft = "auto";
    css.marginRight = "auto";
  }
  if (s.align && s.align !== "stretch") {
    css.marginLeft = s.align === "center" ? "auto" : s.align === "right" ? "auto" : undefined;
    css.marginRight = s.align === "center" ? "auto" : s.align === "left" ? "auto" : undefined;
  }
  return css;
}

export function hideClasses(s: StyleProps = {}) {
  const out: string[] = [];
  if (s.hideMobile) out.push("max-md:hidden");
  if (s.hideDesktop) out.push("md:hidden");
  return out.join(" ");
}

export function backgroundLayerStyle(s: StyleProps = {}): CSSProperties {
  if (!s.backgroundImage) return {};
  return {
    backgroundImage: `url(${s.backgroundImage})`,
    backgroundSize: s.backgroundSize ?? "cover",
    backgroundPosition: s.backgroundPosition ?? "center",
    backgroundRepeat: "no-repeat",
  };
}

export function overlayColor(s: StyleProps = {}) {
  const o = s.overlay ?? 0;
  return o > 0 ? `rgba(8,10,14,${o})` : undefined;
}
