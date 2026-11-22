import type { BlockDefinition, BlockNode, FieldDef } from "@/lib/types";
import { RE_BLOCKS } from "./realestate";

const linkFields: FieldDef[] = [
  { name: "href", label: "Link URL", type: "url", placeholder: "https://…" },
  { name: "openInNewTab", label: "Open in new tab", type: "toggle" },
];

const BASE_BLOCKS: BlockDefinition[] = [
  /* ---------------------------------- basic --------------------------------- */
  {
    type: "heading",
    label: "Heading",
    icon: "heading",
    category: "basic",
    description: "A title with semantic level",
    textBlock: true,
    defaultProps: () => ({ text: "Build pages the way you think", level: "h2" }),
    defaultStyles: () => ({ fontSize: 40, fontWeight: 700, lineHeight: 1.1, letterSpacing: -0.02 }),
    fields: [
      { name: "text", label: "Text", type: "text" },
      {
        name: "level",
        label: "HTML tag",
        type: "select",
        options: ["h1", "h2", "h3", "h4", "h5", "h6"].map((v) => ({ label: v.toUpperCase(), value: v })),
      },
    ],
  },
  {
    type: "text",
    label: "Text",
    icon: "type",
    category: "basic",
    description: "Rich paragraph with formatting",
    textBlock: true,
    defaultProps: () => ({
      html: "Write anything. Select text to bold it, link it, or make it sing. This block supports full inline formatting.",
    }),
    defaultStyles: () => ({ fontSize: 17, lineHeight: 1.65 }),
    fields: [{ name: "html", label: "Content", type: "richtext" }],
  },
  {
    type: "button",
    label: "Button",
    icon: "square-mouse-pointer",
    category: "basic",
    defaultProps: () => ({ label: "Get started", variant: "solid", size: "md", arrow: true }),
    fields: [
      { name: "label", label: "Label", type: "text" },
      ...linkFields,
      {
        name: "variant",
        label: "Variant",
        type: "select",
        options: [
          { label: "Solid", value: "solid" },
          { label: "Outline", value: "outline" },
          { label: "Soft", value: "soft" },
          { label: "Ghost", value: "ghost" },
        ],
      },
      {
        name: "size",
        label: "Size",
        type: "select",
        options: [
          { label: "Small", value: "sm" },
          { label: "Medium", value: "md" },
          { label: "Large", value: "lg" },
        ],
      },
      { name: "arrow", label: "Show arrow", type: "toggle" },
    ],
  },
  {
    type: "buttonGroup",
    label: "Button group",
    icon: "layout-grid",
    category: "basic",
    defaultProps: () => ({
      gap: 12,
      buttons: [
        { label: "Start free", href: "#", variant: "solid" },
        { label: "Watch demo", href: "#", variant: "outline" },
      ],
    }),
    defaultStyles: () => ({ align: "left" }),
    fields: [
      {
        name: "buttons",
        label: "Buttons",
        type: "repeater",
        itemLabel: "Button",
        itemFields: [
          { name: "label", label: "Label", type: "text" },
          { name: "href", label: "URL", type: "url" },
          {
            name: "variant",
            label: "Variant",
            type: "select",
            options: [
              { label: "Solid", value: "solid" },
              { label: "Outline", value: "outline" },
              { label: "Soft", value: "soft" },
              { label: "Ghost", value: "ghost" },
            ],
          },
        ],
      },
      { name: "gap", label: "Gap (px)", type: "range", min: 0, max: 48 },
    ],
  },
  {
    type: "list",
    label: "List",
    icon: "list",
    category: "basic",
    defaultProps: () => ({
      ordered: false,
      marker: "check",
      gap: 10,
      items: [{ text: "Drag and drop anything" }, { text: "Style every pixel" }, { text: "Publish in one click" }],
    }),
    fields: [
      {
        name: "items",
        label: "Items",
        type: "repeater",
        itemLabel: "Item",
        itemFields: [{ name: "text", label: "Text", type: "text" }],
      },
      { name: "ordered", label: "Numbered", type: "toggle" },
      {
        name: "marker",
        label: "Marker",
        type: "select",
        options: [
          { label: "Check", value: "check" },
          { label: "Dot", value: "disc" },
          { label: "Dash", value: "dash" },
          { label: "Arrow", value: "arrow" },
          { label: "None", value: "none" },
        ],
      },
      { name: "gap", label: "Gap (px)", type: "range", min: 0, max: 40 },
    ],
  },
  {
    type: "quote",
    label: "Quote",
    icon: "quote",
    category: "basic",
    defaultProps: () => ({
      text: "The details are not the details. They make the design.",
      author: "Charles Eames",
      role: "Designer",
    }),
    defaultStyles: () => ({ fontSize: 24, lineHeight: 1.45 }),
    fields: [
      { name: "text", label: "Quote", type: "textarea" },
      { name: "author", label: "Author", type: "text" },
      { name: "role", label: "Role", type: "text" },
      { name: "avatar", label: "Avatar", type: "image" },
    ],
  },
  {
    type: "divider",
    label: "Divider",
    icon: "minus",
    category: "basic",
    defaultProps: () => ({ variant: "solid", thickness: 1, widthPct: 100, color: "rgba(15,20,30,0.12)" }),
    defaultStyles: () => ({ marginTop: 24, marginBottom: 24 }),
    fields: [
      {
        name: "variant",
        label: "Style",
        type: "select",
        options: [
          { label: "Solid", value: "solid" },
          { label: "Dashed", value: "dashed" },
          { label: "Dotted", value: "dotted" },
          { label: "Gradient", value: "gradient" },
        ],
      },
      { name: "thickness", label: "Thickness", type: "range", min: 1, max: 12 },
      { name: "widthPct", label: "Width %", type: "range", min: 5, max: 100 },
      { name: "color", label: "Color", type: "color" },
    ],
  },
  {
    type: "spacer",
    label: "Spacer",
    icon: "move-vertical",
    category: "basic",
    defaultProps: () => ({ height: 64 }),
    fields: [{ name: "height", label: "Height (px)", type: "range", min: 8, max: 400 }],
  },
  {
    type: "icon",
    label: "Icon / Emoji",
    icon: "star",
    category: "basic",
    defaultProps: () => ({ emoji: "✦", size: 44, label: "" }),
    defaultStyles: () => ({ align: "left" }),
    fields: [
      { name: "emoji", label: "Icon", type: "icon" },
      { name: "size", label: "Size", type: "range", min: 12, max: 160 },
      { name: "label", label: "Accessible label", type: "text" },
    ],
  },

  /* ---------------------------------- media --------------------------------- */
  {
    type: "image",
    label: "Image",
    icon: "image",
    category: "media",
    defaultProps: () => ({
      src: "https://images.pexels.com/photos/1170412/pexels-photo-1170412.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1400",
      alt: "Studio workspace",
      caption: "",
      objectFit: "cover",
    }),
    defaultStyles: () => ({ radius: 16 }),
    fields: [
      { name: "src", label: "Image", type: "image" },
      { name: "alt", label: "Alt text", type: "text" },
      { name: "caption", label: "Caption", type: "text" },
      ...linkFields,
      {
        name: "objectFit",
        label: "Fit",
        type: "select",
        options: [
          { label: "Cover", value: "cover" },
          { label: "Contain", value: "contain" },
        ],
      },
      { name: "height", label: "Fixed height (px, 0 = auto)", type: "number", min: 0, max: 1200 },
    ],
  },
  {
    type: "gallery",
    label: "Gallery",
    icon: "images",
    category: "media",
    defaultProps: () => ({
      columns: 3,
      gap: 16,
      images: [
        { src: "https://images.pexels.com/photos/39190479/pexels-photo-39190479.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=600&w=800", alt: "Team" },
        { src: "https://images.pexels.com/photos/6224/hands-people-woman-working.jpg?auto=compress&cs=tinysrgb&fit=crop&h=600&w=800", alt: "Workshop" },
        { src: "https://images.pexels.com/photos/31949770/pexels-photo-31949770.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=600&w=800", alt: "Desk" },
      ],
    }),
    defaultStyles: () => ({ radius: 14 }),
    fields: [
      {
        name: "images",
        label: "Images",
        type: "repeater",
        itemLabel: "Image",
        itemFields: [
          { name: "src", label: "Image", type: "image" },
          { name: "alt", label: "Alt", type: "text" },
        ],
      },
      { name: "columns", label: "Columns", type: "range", min: 1, max: 6 },
      { name: "gap", label: "Gap (px)", type: "range", min: 0, max: 48 },
      { name: "ratio", label: "Aspect ratio", type: "select", options: [
        { label: "Square", value: "1 / 1" },
        { label: "Landscape", value: "4 / 3" },
        { label: "Wide", value: "16 / 9" },
        { label: "Portrait", value: "3 / 4" },
        { label: "Auto", value: "" },
      ] },
    ],
  },
  {
    type: "video",
    label: "Video",
    icon: "play-square",
    category: "media",
    defaultProps: () => ({
      url: "https://www.youtube.com/watch?v=dQw4w9WgXcQ",
      ratio: "16 / 9",
      poster: "",
    }),
    defaultStyles: () => ({ radius: 16 }),
    fields: [
      { name: "url", label: "Video URL (YouTube / Vimeo / mp4)", type: "url" },
      { name: "poster", label: "Poster image", type: "image" },
      { name: "ratio", label: "Aspect", type: "select", options: [
        { label: "16:9", value: "16 / 9" },
        { label: "4:3", value: "4 / 3" },
        { label: "1:1", value: "1 / 1" },
        { label: "9:16", value: "9 / 16" },
      ] },
    ],
  },
  {
    type: "map",
    label: "Map",
    icon: "map-pin",
    category: "media",
    defaultProps: () => ({ address: "Lisbon, Portugal", height: 380, zoom: 13 }),
    defaultStyles: () => ({ radius: 16 }),
    fields: [
      { name: "address", label: "Address", type: "text" },
      { name: "height", label: "Height (px)", type: "range", min: 160, max: 800 },
      { name: "zoom", label: "Zoom", type: "range", min: 3, max: 20 },
    ],
  },
  {
    type: "logoCloud",
    label: "Logo cloud",
    icon: "grid-2x2",
    category: "media",
    defaultProps: () => ({
      title: "Trusted by teams at",
      columns: 5,
      grayscale: true,
      logos: [
        { name: "Northwind", emoji: "◆" },
        { name: "Acme Co", emoji: "●" },
        { name: "Lumen", emoji: "▲" },
        { name: "Kite", emoji: "✦" },
        { name: "Orbit", emoji: "◐" },
      ],
    }),
    fields: [
      { name: "title", label: "Title", type: "text" },
      {
        name: "logos",
        label: "Logos",
        type: "repeater",
        itemLabel: "Logo",
        itemFields: [
          { name: "name", label: "Name", type: "text" },
          { name: "src", label: "Image (optional)", type: "image" },
          { name: "emoji", label: "Mark", type: "icon" },
        ],
      },
      { name: "columns", label: "Columns", type: "range", min: 2, max: 8 },
      { name: "grayscale", label: "Muted color", type: "toggle" },
    ],
  },

  /* --------------------------------- layout --------------------------------- */
  {
    type: "section",
    label: "Section",
    icon: "square",
    category: "layout",
    container: true,
    description: "Full-width band with an inner container",
    defaultProps: () => ({}),
    defaultStyles: () => ({ paddingTop: 72, paddingBottom: 72, paddingLeft: 24, paddingRight: 24, maxWidth: 1200 }),
    fields: [],
  },
  {
    type: "columns",
    label: "Columns",
    icon: "columns",
    category: "layout",
    container: true,
    accepts: ["column"],
    defaultProps: () => ({ gap: 24, verticalAlign: "top", stackMobile: true }),
    fields: [
      { name: "gap", label: "Gap (px)", type: "range", min: 0, max: 80 },
      { name: "verticalAlign", label: "Vertical align", type: "select", options: [
        { label: "Top", value: "top" },
        { label: "Middle", value: "center" },
        { label: "Bottom", value: "flex-end" },
      ] },
      { name: "stackMobile", label: "Stack on mobile", type: "toggle" },
    ],
  },
  {
    type: "column",
    label: "Column",
    icon: "panel-left",
    category: "layout",
    container: true,
    defaultProps: () => ({ width: 50 }),
    defaultStyles: () => ({}),
    fields: [{ name: "width", label: "Width %", type: "range", min: 10, max: 100 }],
  },
  {
    type: "group",
    label: "Card / Group",
    icon: "box",
    category: "layout",
    container: true,
    description: "A styled box that holds other blocks",
    defaultProps: () => ({}),
    defaultStyles: () => ({
      paddingTop: 28,
      paddingBottom: 28,
      paddingLeft: 28,
      paddingRight: 28,
      radius: 18,
      background: "#FFFFFF",
      shadow: "0 12px 30px rgba(15,20,30,0.10)",
    }),
    fields: [],
  },

  /* ------------------------------- marketing -------------------------------- */
  {
    type: "iconBox",
    label: "Icon box",
    icon: "sparkles",
    category: "marketing",
    defaultProps: () => ({
      emoji: "⚡",
      title: "Fast by default",
      text: "Everything is server-rendered and cached, so pages feel instant on any device.",
      href: "",
    }),
    fields: [
      { name: "emoji", label: "Icon", type: "icon" },
      { name: "title", label: "Title", type: "text" },
      { name: "text", label: "Text", type: "textarea" },
      ...linkFields,
    ],
  },
  {
    type: "stats",
    label: "Stats",
    icon: "bar-chart-3",
    category: "marketing",
    defaultProps: () => ({
      columns: 4,
      items: [
        { value: "12k", label: "Pages built" },
        { value: "98%", label: "Satisfaction" },
        { value: "42", label: "Blocks" },
        { value: "24/7", label: "Support" },
      ],
    }),
    fields: [
      { name: "items", label: "Stats", type: "repeater", itemLabel: "Stat", itemFields: [
        { name: "value", label: "Value", type: "text" },
        { name: "label", label: "Label", type: "text" },
      ] },
      { name: "columns", label: "Columns", type: "range", min: 1, max: 6 },
    ],
  },
  {
    type: "testimonial",
    label: "Testimonial",
    icon: "message-square-quote",
    category: "marketing",
    defaultProps: () => ({
      quote: "We shipped our whole marketing site in an afternoon. No tickets, no waiting on dev.",
      name: "Amara Osei",
      role: "Head of Brand, Lumen",
      avatar: "https://images.pexels.com/photos/39190479/pexels-photo-39190479.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=200&w=200",
      rating: 5,
    }),
    fields: [
      { name: "quote", label: "Quote", type: "textarea" },
      { name: "name", label: "Name", type: "text" },
      { name: "role", label: "Role", type: "text" },
      { name: "avatar", label: "Avatar", type: "image" },
      { name: "rating", label: "Stars", type: "range", min: 0, max: 5 },
    ],
  },
  {
    type: "pricing",
    label: "Pricing card",
    icon: "credit-card",
    category: "marketing",
    defaultProps: () => ({
      name: "Studio",
      price: "29",
      period: "/month",
      description: "For small teams shipping their first site.",
      features: [
        { text: "Unlimited pages", included: true },
        { text: "All 40+ blocks", included: true },
        { text: "Custom domain", included: true },
        { text: "Team seats", included: false },
      ],
      ctaLabel: "Choose Studio",
      ctaHref: "#",
      badge: "",
      featured: false,
    }),
    fields: [
      { name: "name", label: "Plan", type: "text" },
      { name: "price", label: "Price", type: "text" },
      { name: "period", label: "Period", type: "text" },
      { name: "description", label: "Description", type: "textarea" },
      { name: "features", label: "Features", type: "repeater", itemLabel: "Feature", itemFields: [
        { name: "text", label: "Text", type: "text" },
        { name: "included", label: "Included", type: "toggle" },
      ] },
      { name: "ctaLabel", label: "Button label", type: "text" },
      { name: "ctaHref", label: "Button URL", type: "url" },
      { name: "badge", label: "Badge", type: "text" },
      { name: "featured", label: "Highlight", type: "toggle" },
    ],
  },
  {
    type: "faq",
    label: "FAQ accordion",
    icon: "chevrons-up-down",
    category: "marketing",
    defaultProps: () => ({
      items: [
        { question: "Do I need to know code?", answer: "No. Every block is edited visually — click any text to rewrite it, drag to reorder, and use the inspector for styling." },
        { question: "Can I publish immediately?", answer: "Yes. Hit Publish and the page is live at its slug, server-rendered for speed and SEO." },
        { question: "Is my work saved?", answer: "The editor autosaves and keeps a revision history you can roll back to at any time." },
      ],
      firstOpen: true,
    }),
    fields: [
      { name: "items", label: "Questions", type: "repeater", itemLabel: "Item", itemFields: [
        { name: "question", label: "Question", type: "text" },
        { name: "answer", label: "Answer", type: "textarea" },
      ] },
      { name: "firstOpen", label: "Open first item", type: "toggle" },
    ],
  },
  {
    type: "cta",
    label: "Call to action",
    icon: "megaphone",
    category: "marketing",
    defaultProps: () => ({
      eyebrow: "Ready when you are",
      heading: "Launch your page today",
      text: "Drag in a pattern, tweak the copy, and publish. It really is that short.",
      primaryLabel: "Start building",
      primaryHref: "#",
      secondaryLabel: "Talk to us",
      secondaryHref: "#",
    }),
    defaultStyles: () => ({
      background: "linear-gradient(135deg,#101317 0%,#2A3340 100%)",
      textColor: "#FFFFFF",
      radius: 24,
      paddingTop: 56,
      paddingBottom: 56,
      paddingLeft: 32,
      paddingRight: 32,
      textAlign: "center",
    }),
    fields: [
      { name: "eyebrow", label: "Eyebrow", type: "text" },
      { name: "heading", label: "Heading", type: "text" },
      { name: "text", label: "Text", type: "textarea" },
      { name: "primaryLabel", label: "Primary label", type: "text" },
      { name: "primaryHref", label: "Primary URL", type: "url" },
      { name: "secondaryLabel", label: "Secondary label", type: "text" },
      { name: "secondaryHref", label: "Secondary URL", type: "url" },
    ],
  },
  {
    type: "form",
    label: "Form",
    icon: "mail",
    category: "marketing",
    defaultProps: () => ({
      title: "Get in touch",
      subtitle: "Tell us about your project and we'll reply within a day.",
      submitLabel: "Send message",
      successMessage: "Thanks! Your message is on its way.",
      fields: [
        { name: "name", label: "Name", type: "text", required: true, placeholder: "Ada Lovelace" },
        { name: "email", label: "Email", type: "email", required: true, placeholder: "you@studio.com" },
        { name: "message", label: "Message", type: "textarea", required: false, placeholder: "I need a landing page…" },
      ],
    }),
    fields: [
      { name: "title", label: "Title", type: "text" },
      { name: "subtitle", label: "Subtitle", type: "textarea" },
      { name: "fields", label: "Fields", type: "repeater", itemLabel: "Field", itemFields: [
        { name: "name", label: "Field name", type: "text" },
        { name: "label", label: "Label", type: "text" },
        { name: "type", label: "Type", type: "select", options: [
          { label: "Text", value: "text" },
          { label: "Email", value: "email" },
          { label: "Textarea", value: "textarea" },
          { label: "Select", value: "select" },
        ] },
        { name: "placeholder", label: "Placeholder", type: "text" },
        { name: "required", label: "Required", type: "toggle" },
      ] },
      { name: "submitLabel", label: "Submit label", type: "text" },
      { name: "successMessage", label: "Success message", type: "text" },
    ],
  },
  {
    type: "navbar",
    label: "Header / Navbar",
    icon: "menu",
    category: "marketing",
    defaultProps: () => ({
      logoText: "Atlas Studio",
      logoMark: "◈",
      links: [
        { label: "Work", href: "#work" },
        { label: "Services", href: "#services" },
        { label: "About", href: "#about" },
        { label: "Contact", href: "#contact" },
      ],
      ctaLabel: "Start a project",
      ctaHref: "#contact",
      sticky: false,
    }),
    defaultStyles: () => ({ paddingTop: 18, paddingBottom: 18, paddingLeft: 24, paddingRight: 24, background: "#FFFFFF" }),
    fields: [
      { name: "logoText", label: "Logo text", type: "text" },
      { name: "logoMark", label: "Logo mark", type: "icon" },
      { name: "logoImage", label: "Logo image", type: "image" },
      { name: "links", label: "Links", type: "repeater", itemLabel: "Link", itemFields: [
        { name: "label", label: "Label", type: "text" },
        { name: "href", label: "URL", type: "url" },
      ] },
      { name: "ctaLabel", label: "CTA label", type: "text" },
      { name: "ctaHref", label: "CTA URL", type: "url" },
      { name: "sticky", label: "Sticky on scroll", type: "toggle" },
    ],
  },
  {
    type: "footer",
    label: "Footer",
    icon: "align-end-horizontal",
    category: "marketing",
    defaultProps: () => ({
      logoText: "Atlas Studio",
      blurb: "A design-led studio building brands and product for companies that care about craft.",
      col1Title: "Product",
      col1Links: "Overview\nPricing\nChangelog\nDocs",
      col2Title: "Company",
      col2Links: "About\nCareers\nJournal\nContact",
      socials: [
        { platform: "twitter", url: "#" },
        { platform: "instagram", url: "#" },
        { platform: "linkedin", url: "#" },
      ],
      copyright: "© 2026 Atlas Studio. All rights reserved.",
    }),
    defaultStyles: () => ({
      background: "#101317",
      textColor: "#E7E9EC",
      paddingTop: 64,
      paddingBottom: 32,
      paddingLeft: 24,
      paddingRight: 24,
    }),
    fields: [
      { name: "logoText", label: "Logo text", type: "text" },
      { name: "blurb", label: "Blurb", type: "textarea" },
      { name: "col1Title", label: "Column 1 title", type: "text" },
      { name: "col1Links", label: "Column 1 links (one per line)", type: "textarea" },
      { name: "col2Title", label: "Column 2 title", type: "text" },
      { name: "col2Links", label: "Column 2 links (one per line)", type: "textarea" },
      { name: "socials", label: "Socials", type: "repeater", itemLabel: "Social", itemFields: [
        { name: "platform", label: "Platform", type: "select", options: [
          { label: "Twitter / X", value: "twitter" },
          { label: "Instagram", value: "instagram" },
          { label: "LinkedIn", value: "linkedin" },
          { label: "GitHub", value: "github" },
          { label: "YouTube", value: "youtube" },
          { label: "Dribbble", value: "dribbble" },
        ] },
        { name: "url", label: "URL", type: "url" },
      ] },
      { name: "copyright", label: "Copyright", type: "text" },
    ],
  },
  {
    type: "tabs",
    label: "Tabs",
    icon: "folder-open",
    category: "marketing",
    defaultProps: () => ({
      items: [
        { label: "Design", content: "Start from a pattern or a blank canvas. Every element inherits your page typography and accent color." },
        { label: "Build", content: "Drag blocks into sections, nest columns, and adjust spacing with pixel control." },
        { label: "Ship", content: "Publish to a slug, capture form leads, and roll back with revisions." },
      ],
    }),
    fields: [
      { name: "items", label: "Tabs", type: "repeater", itemLabel: "Tab", itemFields: [
        { name: "label", label: "Label", type: "text" },
        { name: "content", label: "Content", type: "richtext" },
      ] },
    ],
  },
  {
    type: "socialIcons",
    label: "Social icons",
    icon: "share-2",
    category: "marketing",
    defaultProps: () => ({
      items: [
        { platform: "twitter", url: "#" },
        { platform: "instagram", url: "#" },
        { platform: "github", url: "#" },
      ],
      size: 40,
    }),
    fields: [
      { name: "items", label: "Socials", type: "repeater", itemLabel: "Social", itemFields: [
        { name: "platform", label: "Platform", type: "select", options: [
          { label: "Twitter / X", value: "twitter" },
          { label: "Instagram", value: "instagram" },
          { label: "LinkedIn", value: "linkedin" },
          { label: "GitHub", value: "github" },
          { label: "YouTube", value: "youtube" },
          { label: "Dribbble", value: "dribbble" },
        ] },
        { name: "url", label: "URL", type: "url" },
      ] },
      { name: "size", label: "Size", type: "range", min: 24, max: 72 },
    ],
  },

  /* -------------------------------- advanced -------------------------------- */
  {
    type: "html",
    label: "Custom HTML",
    icon: "code-2",
    category: "advanced",
    defaultProps: () => ({ code: "<div style=\"padding:16px;border:1px dashed #ccc\">Your custom HTML</div>" }),
    fields: [{ name: "code", label: "HTML", type: "code" }],
  },
  {
    type: "codeBlock",
    label: "Code",
    icon: "terminal",
    category: "advanced",
    defaultProps: () => ({
      language: "ts",
      code: "const page = await cms.publish('home');\nconsole.log(page.url);",
    }),
    defaultStyles: () => ({ radius: 14 }),
    fields: [
      { name: "language", label: "Language", type: "text" },
      { name: "code", label: "Code", type: "code" },
    ],
  },
  {
    type: "embed",
    label: "Embed / iframe",
    icon: "app-window",
    category: "advanced",
    defaultProps: () => ({ url: "https://open.spotify.com/embed/playlist/37i9dQZEVXcJZyENOWUFo7", height: 380 }),
    defaultStyles: () => ({ radius: 14 }),
    fields: [
      { name: "url", label: "Embed URL", type: "url" },
      { name: "height", label: "Height (px)", type: "range", min: 120, max: 900 },
    ],
  },
];

export const BLOCKS: BlockDefinition[] = [...BASE_BLOCKS, ...RE_BLOCKS];

export const BLOCK_MAP: Record<string, BlockDefinition> = Object.fromEntries(
  BLOCKS.map((b) => [b.type, b]),
);

/** Blocks that paint a full-bleed band and constrain their own inner container. */
export const BAND_BLOCKS = new Set(["section", "navbar", "footer"]);
export const isBand = (type: string) => BAND_BLOCKS.has(type);

export const CATEGORIES: { id: BlockDefinition["category"]; label: string }[] = [
  { id: "property", label: "Real estate" },
  { id: "agents", label: "Agents & tools" },
  { id: "basic", label: "Basic" },
  { id: "media", label: "Media" },
  { id: "layout", label: "Layout" },
  { id: "marketing", label: "Sections" },
  { id: "advanced", label: "Advanced" },
];

export function createBlock(type: string, overrides?: Record<string, any>): BlockNode {
  const def = BLOCK_MAP[type];
  return {
    id: `b_${Math.random().toString(36).slice(2, 9)}${Date.now().toString(36).slice(-3)}`,
    type,
    props: { ...(def?.defaultProps() ?? {}), ...(overrides ?? {}) },
    styles: def?.defaultStyles?.() ?? {},
    children: def?.container ? defaultChildren(type) : undefined,
  };
}

function defaultChildren(type: string): BlockNode[] {
  if (type === "columns") {
    return [
      { ...createBlock("column", { width: 50 }), children: [] },
      { ...createBlock("column", { width: 50 }), children: [] },
    ];
  }
  return [];
}
