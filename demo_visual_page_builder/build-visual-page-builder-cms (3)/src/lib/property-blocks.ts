import { createBlock } from "@/lib/blocks/registry";
import type { BlockNode, Property, StyleProps } from "@/lib/types";
import { formatPrice, shortAddress } from "@/lib/realestate-shared";

function b(type: string, props: Record<string, any> = {}, styles: StyleProps = {}, children?: BlockNode[]): BlockNode {
  const node = createBlock(type, props);
  node.styles = { ...(node.styles ?? {}), ...styles };
  if (children) node.children = children;
  return node;
}

const section = (children: BlockNode[], styles: StyleProps = {}, props: Record<string, any> = {}): BlockNode =>
  b("section", props, { maxWidth: 1280, ...styles }, children);

const col = (width: number, children: BlockNode[]): BlockNode => b("column", { width }, {}, children);

export function paragraphs(text: string): BlockNode[] {
  return String(text ?? "")
    .split(/\n{2,}|\r\n\r\n/)
    .map((t) => t.trim())
    .filter(Boolean)
    .map((t) =>
      b("text", { html: `<p>${t.replace(/\n/g, "<br/>")}</p>` }, { fontSize: 16, lineHeight: 1.8, textColor: "#414A57", marginBottom: 14 }),
    );
}

export function propertyDetailBlocks(property: Property, similar: Property[]): BlockNode[] {
  const blocks: BlockNode[] = [];
  const embedded = { propertyId: property.id, property };

  blocks.push(
    section(
      [
        b("text", { html: `<a href="/properties">← Back to all listings</a>` }, { fontSize: 13, fontWeight: 600, marginBottom: 16, textColor: "#6B7686" }),
        b("propertyHero", { ...embedded, showActions: true, viewingLabel: "Book a viewing", viewingHref: "#enquiry", tourLabel: property.videoTour ? "Video tour" : "" }, {}),
      ],
      { paddingTop: 28, paddingBottom: 8 },
    ),
  );

  blocks.push(
    section(
      [
        b("columns", { gap: 28, verticalAlign: "top", stackMobile: true }, {}, [
          col(62, [b("propertyGallery", { ...embedded, layout: "hero", columns: 4, gap: 10 }, { radius: 22 })]),
          col(38, [
            b("group", { }, { radius: 22, paddingTop: 24, paddingBottom: 24, paddingLeft: 24, paddingRight: 24, shadow: "0 18px 44px rgba(15,20,30,0.12)" }, [
              b("contactAgent", {
                ...embedded,
                agentId: property.agentId ?? null,
                agent: property.agent ?? null,
                title: "Arrange a viewing",
                subtitle: `${property.title} · ${formatPrice(property)}`,
                enquiryTypes: true,
                phone: true,
                submitLabel: "Send enquiry",
                id: "enquiry",
              }, { background: "transparent", shadow: "", paddingTop: 0, paddingBottom: 0, paddingLeft: 0, paddingRight: 0, radius: 0 }),
            ]),
          ]),
        ]),
      ],
      { paddingTop: 20, paddingBottom: 20 },
    ),
  );

  const left: BlockNode[] = [
    b("heading", { text: "About this home", level: "h2" }, { fontSize: 28, letterSpacing: -0.02, marginBottom: 14 }),
    ...paragraphs(property.description || "No description added yet."),
    b("propertyFacts", { ...embedded, columns: 4 }, { marginTop: 22 }),
  ];
  if (property.amenities?.length) {
    left.push(b("amenities", { ...embedded, title: "Features & amenities", columns: 3, style: "grid" }, { marginTop: 30 }));
  }
  if (property.floorPlans?.length) {
    left.push(b("floorPlans", { ...embedded, title: "Floor plans" }, { marginTop: 30 }));
  }

  const right: BlockNode[] = [];
  if (property.agent) {
    right.push(
      b("group", {}, { radius: 22, paddingTop: 0, paddingBottom: 0, paddingLeft: 0, paddingRight: 0, shadow: "0 12px 30px rgba(15,20,30,0.10)", background: "transparent" }, [
        b("agentCard", { agentId: property.agent.id, href: `/agents/${property.agent.slug}` }),
      ]),
    );
  }
  right.push(
    b("mortgageCalculator", {
      ...embedded,
      title: "Estimate your payment",
      price: property.price || 850000,
      downPayment: 20,
      rate: 5.4,
      years: "30",
      currency: property.currency || "USD",
    }, { marginTop: property.agent ? 20 : 0 }),
  );
  right.push(
    b("group", {}, { radius: 22, marginTop: 20, background: "#F5F1E8", shadow: "", paddingTop: 22, paddingBottom: 22, paddingLeft: 22, paddingRight: 22 }, [
      b("heading", { text: "Location", level: "h3" }, { fontSize: 18, marginBottom: 8 }),
      b("text", { html: shortAddress(property) || "Address on request" }, { fontSize: 14, textColor: "#4A5568", marginBottom: 14 }),
      b("map", { address: [property.address, property.city, property.region].filter(Boolean).join(", ") || property.city || "", height: 260, zoom: 14 }, { radius: 16 }),
    ]),
  );

  blocks.push(
    section([b("columns", { gap: 32, verticalAlign: "top" }, {}, [col(62, left), col(38, right)])], { paddingTop: 36, paddingBottom: 36 }),
  );

  if (property.videoTour) {
    blocks.push(
      section(
        [
          b("heading", { text: "Video tour", level: "h2" }, { fontSize: 26, letterSpacing: -0.02, marginBottom: 16 }),
          b("video", { url: property.videoTour, ratio: "16 / 9" }, { radius: 20 }),
        ],
        { paddingTop: 24, paddingBottom: 24 },
      ),
    );
  }

  if (similar.length) {
    blocks.push(
      section(
        [
          b("propertyGrid", {
            heading: "Similar homes nearby",
            subheading: `More ${property.propertyType} listings in ${property.city ?? "the area"}.`,
            properties: similar,
            columns: 3,
            cardStyle: "modern",
            showViewAll: true,
            viewAllLabel: "See all listings",
            viewAllHref: `/properties?city=${encodeURIComponent(property.city ?? "")}`,
          }),
        ],
        { paddingTop: 56, paddingBottom: 72, background: "#F7F5F1" },
      ),
    );
  }

  return blocks;
}

export function searchResultsBlocks(opts: {
  results: Property[];
  total: number;
  cities: string[];
  query: Record<string, string>;
  page: number;
  perPage: number;
}): BlockNode[] {
  const { results, total, cities, query, page, perPage } = opts;
  const totalPages = Math.max(1, Math.ceil(total / perPage));
  const heading = query.q
    ? `Results for “${query.q}”`
    : query.city
      ? `Homes in ${query.city}`
      : query.listingType === "rent"
        ? "Homes for rent"
        : "Homes for sale";

  const blocks: BlockNode[] = [
    section(
      [
        b("propertySearch", {
          title: "",
          subtitle: "",
          keyword: true,
          listingType: true,
          propertyType: true,
          city: true,
          beds: true,
          maxPrice: true,
          submitLabel: "Update search",
          action: "/properties",
          cities,
          initial: query,
        }, { radius: 20, shadow: "0 18px 44px rgba(15,20,30,0.10)" }),
      ],
      { paddingTop: 36, paddingBottom: 8, maxWidth: 1280, background: "#F7F5F1" },
    ),
    section(
      [
        b("heading", { text: heading, level: "h1" }, { fontSize: 34, letterSpacing: -0.025 }),
        b("text", { html: `${total} listing${total === 1 ? "" : "s"} match your search · page ${page} of ${totalPages}` }, { fontSize: 14, textColor: "#6B7686", marginTop: 8, marginBottom: 28 }),
        results.length
          ? b("propertyGrid", { properties: results, columns: 3, cardStyle: "modern", heading: "", subheading: "" })
          : b("text", {
              html: "<p>No listings match those filters yet. Try widening the price range or clearing the area.</p>",
            }, { fontSize: 15, textColor: "#6B7686" }),
      ],
      { paddingTop: 28, paddingBottom: 40, maxWidth: 1280 },
    ),
  ];

  if (totalPages > 1) {
    const qs = (p: number) => `/properties?${new URLSearchParams({ ...query, page: String(p) }).toString()}`;
    const links = Array.from({ length: totalPages }, (_, i) => i + 1)
      .map((p) => `<a href="${qs(p)}" style="display:inline-block;padding:8px 14px;border-radius:10px;margin-right:6px;font-weight:600;${p === page ? "background:#FF6B3D;color:#fff" : "border:1px solid rgba(0,0,0,.14)"}">${p}</a>`)
      .join("");
    blocks.push(
      section([b("html", { code: `<div style="text-align:center">${links}</div>` })], { paddingTop: 0, paddingBottom: 56, maxWidth: 1280 }),
    );
  }

  return blocks;
}
