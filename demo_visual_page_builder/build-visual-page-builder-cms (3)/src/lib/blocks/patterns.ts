import type { BlockNode, PatternDefinition, StyleProps } from "@/lib/types";
import { createBlock } from "./registry";

type Overrides = { props?: Record<string, any>; styles?: StyleProps };

function b(type: string, o: Overrides = {}, children?: BlockNode[]): BlockNode {
  const node = createBlock(type, o.props);
  if (o.styles) node.styles = { ...(node.styles ?? {}), ...o.styles };
  if (children) node.children = children;
  return node;
}

function section(children: BlockNode[], styles: StyleProps = {}, props?: Record<string, any>): BlockNode {
  return b("section", { styles, props }, children);
}

const HERO_IMG =
  "https://images.pexels.com/photos/1170412/pexels-photo-1170412.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=1000&w=1400";
const TEAM_IMG =
  "https://images.pexels.com/photos/39190479/pexels-photo-39190479.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1200";
const DESK_IMG =
  "https://images.pexels.com/photos/31949770/pexels-photo-31949770.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1200";
const WORK_IMG =
  "https://images.pexels.com/photos/6224/hands-people-woman-working.jpg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1200";
const MONITOR_IMG =
  "https://images.pexels.com/photos/6476580/pexels-photo-6476580.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1200";
const EDIT_IMG =
  "https://images.pexels.com/photos/30229850/pexels-photo-30229850.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=900&w=1200";

export const PATTERNS: PatternDefinition[] = [
  /* ----------------------------- real estate ----------------------------- */
  {
    id: "re-listings-hero",
    label: "Listings hero + search",
    icon: "map-pin-house",
    category: "Real estate",
    description: "Headline, search bar and a hero photo",
    build: () =>
      section(
        [
          b(
            "columns",
            { props: { gap: 48, verticalAlign: "center" } },
            [
              b("column", { props: { width: 54 } }, [
                b("text", { props: { html: "Austin · Denver · Miami · Seattle" }, styles: { fontSize: 12, fontWeight: 700, letterSpacing: 0.18, textTransform: "uppercase", textColor: "#FF6B3D", marginBottom: 16 } }),
                b("heading", { props: { text: "Find a home worth coming back to.", level: "h1" }, styles: { fontSize: 56, lineHeight: 1.04, letterSpacing: -0.035, fontWeight: 800 } }),
                b("text", { props: { html: "Verified listings, local agents and a valuation you can actually trust." }, styles: { fontSize: 18, lineHeight: 1.7, textColor: "#4A5568", marginTop: 18, maxWidth: 520 } }),
                b("propertySearch", { props: { title: "", subtitle: "", submitLabel: "Search homes", action: "/properties" }, styles: { marginTop: 28, radius: 20, shadow: "0 18px 44px rgba(15,20,30,0.12)" } }),
              ]),
              b("column", { props: { width: 46 } }, [
                b("image", { props: { src: "https://images.pexels.com/photos/8134821/pexels-photo-8134821.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=1200&h=900", alt: "Modern villa" }, styles: { radius: 26, shadow: "0 28px 60px rgba(15,20,30,0.22)" } }),
              ]),
            ],
          ),
        ],
        { paddingTop: 80, paddingBottom: 88, background: "linear-gradient(180deg,#FFFDF8 0%,#F5F1E8 100%)" },
      ),
  },
  {
    id: "re-featured-listings",
    label: "Featured listings",
    icon: "grid-3x3",
    category: "Real estate",
    build: () =>
      section([
        b("propertyGrid", {
          props: { heading: "Featured properties", subheading: "Homes our agents would buy themselves.", source: "featured", limit: 6, columns: 3, cardStyle: "modern", showViewAll: true, viewAllLabel: "See all listings", viewAllHref: "/properties" },
        }),
      ], { paddingTop: 80, paddingBottom: 80 }),
  },
  {
    id: "re-rentals",
    label: "Rentals row",
    icon: "home",
    category: "Real estate",
    build: () =>
      section([
        b("propertyGrid", {
          props: { heading: "Available to rent now", subheading: "Furnished and unfurnished homes, let by our own team.", source: "all", listingType: "rent", limit: 3, columns: 3, sort: "newest", showViewAll: true, viewAllLabel: "All rentals", viewAllHref: "/properties?listingType=rent" },
        }),
      ], { paddingTop: 80, paddingBottom: 80, background: "#F7F5F1" }),
  },
  {
    id: "re-areas",
    label: "Neighbourhood cards",
    icon: "map",
    category: "Real estate",
    build: () =>
      section([
        b("areaGuide", {
          props: {
            title: "Where would you like to live?",
            subtitle: "Browse by city — each one has its own pace and price point.",
            columns: 4,
            areas: [
              { name: "Austin", blurb: "Hill country villas and downtown lofts.", image: "https://images.pexels.com/photos/8148350/pexels-photo-8148350.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=900&h=1100", count: "", href: "/properties?city=Austin" },
              { name: "Denver", blurb: "Mountain views, ten minutes from town.", image: "https://images.pexels.com/photos/7519353/pexels-photo-7519353.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=900&h=1100", count: "", href: "/properties?city=Denver" },
              { name: "Miami", blurb: "Waterfront, penthouses, warm winters.", image: "https://images.pexels.com/photos/17554870/pexels-photo-17554870.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=900&h=1100", count: "", href: "/properties?city=Miami" },
              { name: "Seattle", blurb: "Family streets and greenbelt gardens.", image: "https://images.pexels.com/photos/29926504/pexels-photo-29926504.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=900&h=1100", count: "", href: "/properties?city=Seattle" },
            ],
          },
        }),
      ], { paddingTop: 80, paddingBottom: 88 }),
  },
  {
    id: "re-agents",
    label: "Meet the agents",
    icon: "users",
    category: "Real estate",
    build: () =>
      section([b("agentGrid", { props: { heading: "Meet the team", subheading: "Local specialists — no call centres, no hand-offs.", source: "all", limit: 4, columns: 4 } })], { paddingTop: 80, paddingBottom: 80 }),
  },
  {
    id: "re-valuation",
    label: "Valuation form section",
    icon: "calculator",
    category: "Real estate",
    build: () =>
      section(
        [
          b("columns", { props: { gap: 44, verticalAlign: "center" } }, [
            b("column", { props: { width: 48 } }, [
              b("text", { props: { html: "Sell with us" }, styles: { fontSize: 12, letterSpacing: 0.18, textTransform: "uppercase", fontWeight: 700, textColor: "#FF6B3D" } }),
              b("heading", { props: { text: "A free valuation, with the numbers to back it up.", level: "h2" }, styles: { fontSize: 42, lineHeight: 1.08, letterSpacing: -0.03, marginTop: 12 } }),
              b("text", { props: { html: "We'll visit, measure and come back within 24 hours with a written price, a marketing plan and a clear fee." }, styles: { fontSize: 17, lineHeight: 1.7, textColor: "#4A5568", marginTop: 16 } }),
              b("list", { props: { marker: "check", gap: 12, items: [{ text: "No obligation, no pressure" }, { text: "Comparable sales from the last 90 days" }, { text: "Fixed fee agreed up front" }] }, styles: { marginTop: 22 } }),
            ]),
            b("column", { props: { width: 52 } }, [
              b("group", { styles: { radius: 24, shadow: "0 24px 60px rgba(15,20,30,0.16)" } }, [
                b("contactAgent", { props: { title: "Request your valuation", subtitle: "Tell us about the property and we'll be in touch today.", enquiryTypes: true, phone: true, submitLabel: "Request valuation", id: "enquiry" }, styles: { background: "transparent", shadow: "", paddingTop: 0, paddingBottom: 0, paddingLeft: 0, paddingRight: 0 } }),
              ]),
            ]),
          ]),
        ],
        { paddingTop: 84, paddingBottom: 84, background: "#F5F1E8" },
      ),
  },
  {
    id: "re-listing-showcase",
    label: "Listing showcase",
    icon: "images",
    category: "Real estate",
    build: () =>
      section([
        b("columns", { props: { gap: 28, verticalAlign: "top" } }, [
          b("column", { props: { width: 62 } }, [b("propertyGallery", { props: { layout: "hero", columns: 4, gap: 10 }, styles: { radius: 22 } })]),
          b("column", { props: { width: 38 } }, [
            b("propertyHero", { props: { showActions: true, viewingLabel: "Book a viewing", viewingHref: "#enquiry" } }),
            b("contactAgent", { props: { title: "Arrange a viewing", enquiryTypes: true, phone: true, id: "enquiry" }, styles: { marginTop: 20, radius: 20 } }),
          ]),
        ]),
      ], { paddingTop: 64, paddingBottom: 64 }),
  },
  {
    id: "re-mortgage",
    label: "Mortgage calculator",
    icon: "calculator",
    category: "Real estate",
    build: () =>
      section(
        [
          b("columns", { props: { gap: 40, verticalAlign: "center" } }, [
            b("column", { props: { width: 44 } }, [
              b("heading", { props: { text: "What will it cost each month?", level: "h2" }, styles: { fontSize: 34, letterSpacing: -0.02 } }),
              b("text", { props: { html: "Move the sliders to see how deposit, rate and term change the payment. We can introduce you to a whole-of-market broker." }, styles: { fontSize: 16, lineHeight: 1.75, textColor: "#4A5568", marginTop: 14 } }),
            ]),
            b("column", { props: { width: 56 } }, [b("mortgageCalculator", { props: { price: 850000, downPayment: 20, rate: 5.4, years: "30" } })]),
          ]),
        ],
        { paddingTop: 80, paddingBottom: 80 },
      ),
  },
  {
    id: "re-market-stats",
    label: "Market stats band",
    icon: "trending-up",
    category: "Real estate",
    build: () =>
      section([
        b("propertyStats", { props: { live: true, title: "", columns: 4, items: [
          { value: "240", label: "Active listings" },
          { value: "18", label: "Avg. days on market" },
          { value: "$612k", label: "Median sale price" },
          { value: "98%", label: "List-to-sale ratio" },
        ] }, styles: { textColor: "#FFFFFF" } }),
      ], { paddingTop: 56, paddingBottom: 56, maxWidth: 1160, background: "linear-gradient(135deg,#101317 0%,#2A3340 100%)" }),
  },
  {
    id: "re-process",
    label: "Selling process",
    icon: "align-center",
    category: "Real estate",
    build: () =>
      section([
        b("heading", { props: { text: "What happens next", level: "h2" }, styles: { fontSize: 36, letterSpacing: -0.02, textAlign: "center" } }),
        b("columns", { props: { gap: 24 }, styles: { marginTop: 40 } }, [
          b("column", { props: { width: 33.33 } }, [b("group", {}, [b("icon", { props: { emoji: "01", size: 30 }, styles: { textColor: "#FF6B3D", marginBottom: 10 } }), b("heading", { props: { text: "We visit", level: "h3" }, styles: { fontSize: 19 } }), b("text", { props: { html: "Forty-five minutes to measure, photograph and ask the awkward questions." }, styles: { fontSize: 14.5, textColor: "#5d6673", marginTop: 8 } })])]),
          b("column", { props: { width: 33.33 } }, [b("group", {}, [b("icon", { props: { emoji: "02", size: 30 }, styles: { textColor: "#FF6B3D", marginBottom: 10 } }), b("heading", { props: { text: "You get the plan", level: "h3" }, styles: { fontSize: 19 } }), b("text", { props: { html: "A written price range, the marketing schedule and exactly what we charge." }, styles: { fontSize: 14.5, textColor: "#5d6673", marginTop: 8 } })])]),
          b("column", { props: { width: 33.33 } }, [b("group", {}, [b("icon", { props: { emoji: "03", size: 30 }, styles: { textColor: "#FF6B3D", marginBottom: 10 } }), b("heading", { props: { text: "We go live", level: "h3" }, styles: { fontSize: 19 } }), b("text", { props: { html: "Photography, floor plans and listing pages published within five working days." }, styles: { fontSize: 14.5, textColor: "#5d6673", marginTop: 8 } })])]),
        ]),
      ], { paddingTop: 80, paddingBottom: 80 }),
  },
  {
    id: "re-site-header",
    label: "Agency header",
    icon: "menu",
    category: "Real estate",
    build: () =>
      b("navbar", {
        props: {
          logoText: "Meridian Estates",
          logoMark: "◈",
          links: [
            { label: "Buy", href: "/properties?listingType=sale" },
            { label: "Rent", href: "/properties?listingType=rent" },
            { label: "Agents", href: "/agents" },
            { label: "Sell", href: "/sell" },
          ],
          ctaLabel: "Book a valuation",
          ctaHref: "/sell#enquiry",
        },
      }),
  },
  /* -------------------------------- generic ------------------------------- */
  {
    id: "hero-split",
    label: "Hero — split",
    icon: "layout-panel-left",
    category: "Heroes",
    build: () =>
      section(
        [
          b(
            "columns",
            { props: { gap: 48, verticalAlign: "center" } },
            [
              b("column", { props: { width: 54 } }, [
                b("text", {
                  props: { html: "<span>Atlas Studio — Lisbon</span>" },
                  styles: { fontSize: 12, fontWeight: 600, letterSpacing: 0.16, textTransform: "uppercase", textColor: "#FF6B3D", marginBottom: 18 },
                }),
                b("heading", {
                  props: { text: "We design digital products people keep coming back to.", level: "h1" },
                  styles: { fontSize: 58, fontWeight: 700, lineHeight: 1.03, letterSpacing: -0.03 },
                }),
                b("text", {
                  props: { html: "A ten-person studio for brand systems, product design and the front-end that makes them feel alive." },
                  styles: { fontSize: 18, lineHeight: 1.7, textColor: "#4A5568", marginTop: 20, maxWidth: 520 },
                }),
                b("buttonGroup", { props: { gap: 14, buttons: [
                  { label: "Start a project", href: "#contact", variant: "solid" },
                  { label: "See our work", href: "#work", variant: "outline" },
                ] }, styles: { marginTop: 30 } }),
                b("stats", { props: { columns: 3, items: [
                  { value: "140+", label: "Projects shipped" },
                  { value: "12", label: "Design awards" },
                  { value: "9 yrs", label: "In practice" },
                ] }, styles: { marginTop: 44 } }),
              ]),
              b("column", { props: { width: 46 } }, [
                b("image", { props: { src: HERO_IMG, alt: "Studio workspace" }, styles: { radius: 24, shadow: "0 28px 60px rgba(15,20,30,0.18)" } }),
              ]),
            ],
          ),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200 },
      ),
  },
  {
    id: "hero-center",
    label: "Hero — centered",
    icon: "align-center",
    category: "Heroes",
    build: () =>
      section(
        [
          b("text", { props: { html: "New — Atlas Design System 3.0" }, styles: { textAlign: "center", fontSize: 12, letterSpacing: 0.18, textTransform: "uppercase", fontWeight: 600, textColor: "#FF6B3D" } }),
          b("heading", { props: { text: "The page builder your whole team can drive", level: "h1" }, styles: { textAlign: "center", fontSize: 62, lineHeight: 1.02, letterSpacing: -0.035, maxWidth: 860, marginTop: 18 } }),
          b("text", { props: { html: "Drag blocks, restyle everything, publish in seconds. No developer required for the 90% of work that is actually just content." }, styles: { textAlign: "center", fontSize: 19, lineHeight: 1.7, textColor: "#4A5568", maxWidth: 640, marginTop: 22 } }),
          b("buttonGroup", { props: { buttons: [
            { label: "Start free trial", href: "#", variant: "solid" },
            { label: "Book a walkthrough", href: "#", variant: "outline" },
          ] }, styles: { align: "center", marginTop: 32 } }),
          b("image", { props: { src: MONITOR_IMG, alt: "Product preview" }, styles: { marginTop: 56, radius: 20, shadow: "0 28px 60px rgba(15,20,30,0.20)", maxWidth: 1000 } }),
        ],
        { paddingTop: 96, paddingBottom: 96, maxWidth: 1200, background: "linear-gradient(180deg,#FFFDF8 0%,#F5F1E8 100%)" },
      ),
  },
  {
    id: "feature-grid",
    label: "Feature grid",
    icon: "grid-3x3",
    category: "Features",
    build: () =>
      section(
        [
          b("heading", { props: { text: "Everything a modern site needs", level: "h2" }, styles: { fontSize: 38, letterSpacing: -0.02, textAlign: "center" } }),
          b("text", { props: { html: "Six things teams ask for on day one — already built into the editor." }, styles: { textAlign: "center", textColor: "#6B7686", marginTop: 12, marginBottom: 44 } }),
          b("columns", { props: { gap: 22 } }, [
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("iconBox", { props: { emoji: "⚡", title: "Instant publish", text: "Server-rendered pages go live the moment you hit publish." } })]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("iconBox", { props: { emoji: "🎛", title: "Real design controls", text: "Spacing, type, color, radius and shadow on every single block." } })]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("iconBox", { props: { emoji: "🧩", title: "40+ patterns", text: "Heroes, pricing, FAQs and footers drop in with one click." } })]),
            ]),
          ]),
          b("columns", { props: { gap: 22 }, styles: { marginTop: 22 } }, [
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("iconBox", { props: { emoji: "📬", title: "Lead capture", text: "Forms post straight into the CMS inbox — no third party." } })]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("iconBox", { props: { emoji: "🕘", title: "Revisions", text: "Every save is versioned. Roll back whenever you need." } })]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("iconBox", { props: { emoji: "📱", title: "Responsive preview", text: "Check desktop, tablet and phone without leaving the canvas." } })]),
            ]),
          ]),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200 },
      ),
  },
  {
    id: "media-feature",
    label: "Image + text",
    icon: "square-split-horizontal",
    category: "Features",
    build: () =>
      section(
        [
          b("columns", { props: { gap: 56, verticalAlign: "center" } }, [
            b("column", { props: { width: 50 } }, [
              b("image", { props: { src: WORK_IMG, alt: "Team working" }, styles: { radius: 22 } }),
            ]),
            b("column", { props: { width: 50 } }, [
              b("text", { props: { html: "How we work" }, styles: { fontSize: 12, letterSpacing: 0.16, textTransform: "uppercase", textColor: "#FF6B3D", fontWeight: 600 } }),
              b("heading", { props: { text: "Small team, short loops, real progress", level: "h2" }, styles: { fontSize: 38, letterSpacing: -0.02, marginTop: 12 } }),
              b("text", { props: { html: "You work with the people doing the work. Weekly demos, shared files, and a roadmap you can actually read." }, styles: { textColor: "#4A5568", marginTop: 16, lineHeight: 1.7 } }),
              b("list", { props: { marker: "check", gap: 12, items: [
                { text: "Discovery sprint in week one" },
                { text: "Design system handed over in Figma and code" },
                { text: "Two rounds of refinement on every surface" },
              ] }, styles: { marginTop: 22 } }),
              b("button", { props: { label: "Read the process", href: "#", variant: "outline" }, styles: { marginTop: 26 } }),
            ]),
          ]),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200 },
      ),
  },
  {
    id: "stats-band",
    label: "Stats band",
    icon: "bar-chart-3",
    category: "Marketing",
    build: () =>
      section(
        [
          b("stats", { props: { columns: 4, items: [
            { value: "140+", label: "Projects delivered" },
            { value: "38", label: "Team members" },
            { value: "12", label: "Countries" },
            { value: "99.9%", label: "Uptime" },
          ] }, styles: { textColor: "#FFFFFF" } }),
        ],
        { paddingTop: 56, paddingBottom: 56, maxWidth: 1100, background: "linear-gradient(135deg,#101317 0%,#2A3340 100%)" },
      ),
  },
  {
    id: "testimonials",
    label: "Testimonial trio",
    icon: "message-square-quote",
    category: "Marketing",
    build: () =>
      section(
        [
          b("heading", { props: { text: "Loved by the people who ship", level: "h2" }, styles: { fontSize: 36, textAlign: "center", letterSpacing: -0.02 } }),
          b("columns", { props: { gap: 22 }, styles: { marginTop: 40 } }, [
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("testimonial", { props: { quote: "Our marketing site used to take six weeks. Now it takes an afternoon.", name: "Amara Osei", role: "Head of Brand, Lumen", rating: 5 } })]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("testimonial", { props: { quote: "The style controls are deep enough that I never once needed a developer.", name: "Diego Marín", role: "Founder, Kite", rating: 5 } })]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("testimonial", { props: { quote: "Revisions saved us during a launch. Rolled back in ten seconds.", name: "Priya Raman", role: "CMO, Orbit", rating: 5 } })]),
            ]),
          ]),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200, background: "#F5F1E8" },
      ),
  },
  {
    id: "pricing",
    label: "Pricing table",
    icon: "credit-card",
    category: "Marketing",
    build: () =>
      section(
        [
          b("heading", { props: { text: "Simple pricing", level: "h2" }, styles: { fontSize: 38, textAlign: "center", letterSpacing: -0.02 } }),
          b("text", { props: { html: "Start free. Upgrade when your team grows." }, styles: { textAlign: "center", textColor: "#6B7686", marginTop: 10, marginBottom: 44 } }),
          b("columns", { props: { gap: 22, verticalAlign: "stretch" } }, [
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("pricing", { props: { name: "Starter", price: "0", period: "/forever", description: "One site, one editor.", ctaLabel: "Create free account", features: [
                { text: "3 pages", included: true },
                { text: "All basic blocks", included: true },
                { text: "Custom domain", included: false },
                { text: "Form leads", included: false },
              ] } })]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", { styles: { background: "#101317", shadow: "0 28px 60px rgba(15,20,30,0.30)", borderWidth: 0 } }, [
                b("pricing", { props: { name: "Studio", price: "29", period: "/month", description: "For teams shipping every week.", badge: "Most popular", featured: true, ctaLabel: "Start 14-day trial", features: [
                  { text: "Unlimited pages", included: true },
                  { text: "Every block & pattern", included: true },
                  { text: "Custom domain", included: true },
                  { text: "Form leads inbox", included: true },
                ] }, styles: { textColor: "#FFFFFF" } }),
              ]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", {}, [b("pricing", { props: { name: "Scale", price: "99", period: "/month", description: "Multi-site, multi-team.", ctaLabel: "Talk to sales", features: [
                { text: "Everything in Studio", included: true },
                { text: "10 team seats", included: true },
                { text: "Revision history", included: true },
                { text: "Priority support", included: true },
              ] } })]),
            ]),
          ]),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200 },
      ),
  },
  {
    id: "cta-band",
    label: "CTA band",
    icon: "megaphone",
    category: "Marketing",
    build: () =>
      section(
        [b("cta")],
        { paddingTop: 64, paddingBottom: 64, maxWidth: 1200 },
      ),
  },
  {
    id: "faq",
    label: "FAQ section",
    icon: "chevrons-up-down",
    category: "Marketing",
    build: () =>
      section(
        [
          b("columns", { props: { gap: 48 } }, [
            b("column", { props: { width: 34 } }, [
              b("heading", { props: { text: "Questions, answered", level: "h2" }, styles: { fontSize: 34, letterSpacing: -0.02 } }),
              b("text", { props: { html: "Can't find it? Write to us and a human will answer." }, styles: { textColor: "#6B7686", marginTop: 12 } }),
            ]),
            b("column", { props: { width: 66 } }, [b("faq", {})]),
          ]),
        ],
        { paddingTop: 80, paddingBottom: 80, maxWidth: 1200 },
      ),
  },
  {
    id: "gallery",
    label: "Gallery grid",
    icon: "images",
    category: "Media",
    build: () =>
      section(
        [
          b("heading", { props: { text: "Selected work", level: "h2" }, styles: { fontSize: 38, letterSpacing: -0.02 } }),
          b("gallery", { props: { columns: 3, gap: 18, ratio: "4 / 3", images: [
            { src: HERO_IMG, alt: "Studio" },
            { src: DESK_IMG, alt: "Desk" },
            { src: TEAM_IMG, alt: "Team" },
            { src: WORK_IMG, alt: "Workshop" },
            { src: EDIT_IMG, alt: "Edit suite" },
            { src: MONITOR_IMG, alt: "Review" },
          ] }, styles: { marginTop: 36 } }),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200 },
      ),
  },
  {
    id: "team",
    label: "Team grid",
    icon: "users",
    category: "Media",
    build: () =>
      section(
        [
          b("heading", { props: { text: "The people behind the pixels", level: "h2" }, styles: { fontSize: 36, textAlign: "center", letterSpacing: -0.02 } }),
          b("columns", { props: { gap: 24 }, styles: { marginTop: 40 } }, [
            b("column", { props: { width: 33.33 } }, [
              b("group", { styles: { textAlign: "center" } }, [
                b("image", { props: { src: TEAM_IMG, alt: "Portrait" }, styles: { radius: 999, width: 132, maxWidth: 132 } }),
                b("heading", { props: { text: "Amara Osei", level: "h4" }, styles: { fontSize: 20, marginTop: 16, textAlign: "center" } }),
                b("text", { props: { html: "Creative Director" }, styles: { textAlign: "center", textColor: "#FF6B3D", fontSize: 13, letterSpacing: 0.08, textTransform: "uppercase" } }),
              ]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", { styles: { textAlign: "center" } }, [
                b("image", { props: { src: WORK_IMG, alt: "Portrait" }, styles: { radius: 999, width: 132, maxWidth: 132 } }),
                b("heading", { props: { text: "Diego Marín", level: "h4" }, styles: { fontSize: 20, marginTop: 16, textAlign: "center" } }),
                b("text", { props: { html: "Lead Engineer" }, styles: { textAlign: "center", textColor: "#FF6B3D", fontSize: 13, letterSpacing: 0.08, textTransform: "uppercase" } }),
              ]),
            ]),
            b("column", { props: { width: 33.33 } }, [
              b("group", { styles: { textAlign: "center" } }, [
                b("image", { props: { src: DESK_IMG, alt: "Portrait" }, styles: { radius: 999, width: 132, maxWidth: 132 } }),
                b("heading", { props: { text: "Priya Raman", level: "h4" }, styles: { fontSize: 20, marginTop: 16, textAlign: "center" } }),
                b("text", { props: { html: "Strategy Partner" }, styles: { textAlign: "center", textColor: "#FF6B3D", fontSize: 13, letterSpacing: 0.08, textTransform: "uppercase" } }),
              ]),
            ]),
          ]),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200 },
      ),
  },
  {
    id: "contact",
    label: "Contact section",
    icon: "mail",
    category: "Marketing",
    build: () =>
      section(
        [
          b("columns", { props: { gap: 40, verticalAlign: "center" } }, [
            b("column", { props: { width: 44 } }, [
              b("heading", { props: { text: "Let's build something", level: "h2" }, styles: { fontSize: 38, letterSpacing: -0.02 } }),
              b("text", { props: { html: "Rue da Prata 80, Lisbon<br/>hello@atlas.studio<br/>+351 21 000 0000" }, styles: { textColor: "#6B7686", marginTop: 16, lineHeight: 1.9 } }),
              b("socialIcons", { props: { size: 40 }, styles: { marginTop: 24 } }),
            ]),
            b("column", { props: { width: 56 } }, [
              b("group", {}, [b("form", {})]),
            ]),
          ]),
        ],
        { paddingTop: 88, paddingBottom: 88, maxWidth: 1200, background: "#F5F1E8", anchorId: "contact" },
      ),
  },
  {
    id: "header",
    label: "Site header",
    icon: "menu",
    category: "Chrome",
    build: () => b("navbar", {}, []),
  },
  {
    id: "footer",
    label: "Site footer",
    icon: "align-end-horizontal",
    category: "Chrome",
    build: () => b("footer", {}, []),
  },
];

export const PATTERN_MAP: Record<string, PatternDefinition> = Object.fromEntries(
  PATTERNS.map((p) => [p.id, p]),
);
