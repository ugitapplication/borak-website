export type BlockType =
  // Real Estate Specialized Blocks
  | "property-search"
  | "property-grid"
  | "featured-property"
  | "mortgage-calculator"
  | "agent-grid"
  | "neighborhood-guide"
  | "floorplan-specs"
  | "tour-booking"
  // General CMS & WordPress Visual Blocks
  | "navbar"
  | "hero"
  | "heading"
  | "paragraph"
  | "button"
  | "image"
  | "columns"
  | "section"
  | "media-text"
  | "feature-grid"
  | "gallery"
  | "testimonial"
  | "pricing"
  | "stats"
  | "accordion"
  | "callout"
  | "video"
  | "form"
  | "divider"
  | "spacer"
  | "html"
  | "footer";

export interface BlockStyles {
  fontFamily?: string;
  fontSize?: number;
  fontWeight?: string;
  lineHeight?: number;
  letterSpacing?: number;
  textAlign?: "left" | "center" | "right" | "justify";
  textColor?: string;
  backgroundColor?: string;
  backgroundGradient?: string;
  backgroundImage?: string;
  overlayColor?: string;
  overlayOpacity?: number;
  paddingTop?: number;
  paddingRight?: number;
  paddingBottom?: number;
  paddingLeft?: number;
  marginTop?: number;
  marginBottom?: number;
  borderWidth?: number;
  borderStyle?: "solid" | "dashed" | "dotted" | "none";
  borderColor?: string;
  borderRadius?: number;
  boxShadow?: "none" | "sm" | "md" | "lg" | "xl";
  opacity?: number;
  maxWidth?: string;
  hideOnDesktop?: boolean;
  hideOnTablet?: boolean;
  hideOnMobile?: boolean;
  customClass?: string;
  anchorId?: string;
}

export interface ColumnSlot {
  id: string;
  blocks: PageBlock[];
}

export interface FeatureItem {
  id: string;
  icon: string;
  title: string;
  description: string;
  imageUrl?: string;
}

export interface GalleryImage {
  id: string;
  url: string;
  alt: string;
  caption?: string;
}

export interface PricingTier {
  id: string;
  name: string;
  price: string;
  period: string;
  description: string;
  badge?: string;
  highlighted?: boolean;
  features: string[];
  buttonText: string;
  buttonUrl: string;
}

export interface StatItem {
  id: string;
  value: string;
  label: string;
  sublabel?: string;
}

export interface AccordionItem {
  id: string;
  question: string;
  answer: string;
}

export interface NavLinkItem {
  id: string;
  label: string;
  url: string;
}

export interface PropertyCardItem {
  id: string;
  title: string;
  status: string;
  propertyType: string;
  priceLabel: string;
  bedrooms: number;
  bathrooms: number;
  sqft: number;
  city: string;
  neighborhood: string;
  featuredImage: string;
}

export interface AgentCardItem {
  id: string;
  name: string;
  role: string;
  phone: string;
  email: string;
  photoUrl: string;
  licenseNumber: string;
  salesVolume: string;
  specialties: string;
}

export interface NeighborhoodItem {
  id: string;
  name: string;
  city: string;
  avgPrice: string;
  walkScore: number;
  listingsCount: number;
  description: string;
  imageUrl: string;
}

export interface FloorPlanLevel {
  id: string;
  levelName: string;
  totalSqft: string;
  highlights: string;
  rooms: { name: string; dimensions: string }[];
}

export interface PageBlock {
  id: string;
  type: BlockType;
  props: Record<string, unknown>;
  styles: BlockStyles;
  children?: PageBlock[];
  columns?: ColumnSlot[];
}

export interface PageSettings {
  fontFamily: string;
  headingFontFamily: string;
  backgroundColor: string;
  textColor: string;
  accentColor: string;
  contentMaxWidth: number;
  customCss: string;
}

export const DEFAULT_PAGE_SETTINGS: PageSettings = {
  fontFamily: "Inter, system-ui, sans-serif",
  headingFontFamily: "Plus Jakarta Sans, Inter, system-ui, sans-serif",
  backgroundColor: "#FFFFFF",
  textColor: "#111827",
  accentColor: "#1D4ED8",
  contentMaxWidth: 1200,
  customCss: "",
};

export function generateBlockId(prefix = "blk"): string {
  return `${prefix}_${Math.random().toString(36).slice(2, 9)}${Date.now().toString(36).slice(-3)}`;
}

export function deepCloneBlock(block: PageBlock): PageBlock {
  const cloned: PageBlock = {
    ...block,
    id: generateBlockId(block.type.slice(0, 3)),
    props: JSON.parse(JSON.stringify(block.props)),
    styles: { ...block.styles },
  };
  if (block.children) {
    cloned.children = block.children.map(deepCloneBlock);
  }
  if (block.columns) {
    cloned.columns = block.columns.map((col) => ({
      id: generateBlockId("col"),
      blocks: col.blocks.map(deepCloneBlock),
    }));
  }
  return cloned;
}

export interface BlockCatalogItem {
  type: BlockType;
  label: string;
  description: string;
  category: "Real Estate" | "Basic" | "Layout" | "Editorial" | "Marketing" | "Interactive";
  icon: string;
}

export const BLOCK_CATALOG: BlockCatalogItem[] = [
  // Real Estate
  { type: "property-search", label: "Property Search", description: "MLS Buy/Rent/Sold filter search bar", category: "Real Estate", icon: "Search" },
  { type: "property-grid", label: "Property Listings", description: "Live CMS listings grid with filters", category: "Real Estate", icon: "Building2" },
  { type: "featured-property", label: "Property Spotlight", description: "Signature home gallery, specs & CTA", category: "Real Estate", icon: "Home" },
  { type: "mortgage-calculator", label: "Mortgage Calc", description: "Interactive monthly payment sliders", category: "Real Estate", icon: "Calculator" },
  { type: "agent-grid", label: "Agents & Brokers", description: "Advisor cards synced with CMS Agents", category: "Real Estate", icon: "Users" },
  { type: "neighborhood-guide", label: "Neighborhoods", description: "Area cards with avg price & scores", category: "Real Estate", icon: "MapPin" },
  { type: "floorplan-specs", label: "Floor Plan & Specs", description: "Tabbed floor levels & room dimensions", category: "Real Estate", icon: "Ruler" },
  { type: "tour-booking", label: "Schedule Tour", description: "In-person/virtual viewing booking form", category: "Real Estate", icon: "CalendarCheck" },
  // Basic
  { type: "heading", label: "Heading", description: "H1–H6 title with custom typography", category: "Basic", icon: "Type" },
  { type: "paragraph", label: "Rich Text", description: "Inline formatted editorial copy", category: "Basic", icon: "AlignLeft" },
  { type: "image", label: "Image", description: "Media library photo with caption", category: "Basic", icon: "Image" },
  { type: "button", label: "Button Group", description: "Single or dual CTA buttons", category: "Basic", icon: "MousePointerClick" },
  { type: "divider", label: "Divider", description: "Hairline or accent rule", category: "Basic", icon: "Minus" },
  { type: "spacer", label: "Spacer", description: "Adjustable vertical whitespace", category: "Basic", icon: "MoveVertical" },
  // Layout
  { type: "columns", label: "Columns Grid", description: "2, 3, or 4 nested drop columns", category: "Layout", icon: "Columns3" },
  { type: "section", label: "Section Box", description: "Container with background & padding", category: "Layout", icon: "Square" },
  { type: "navbar", label: "Header Nav", description: "Brokerage logo, links, and CTA", category: "Layout", icon: "PanelTop" },
  { type: "footer", label: "Footer", description: "Real estate brokerage footer", category: "Layout", icon: "PanelBottom" },
  // Editorial
  { type: "hero", label: "Hero Banner", description: "Full-bleed luxury property hero", category: "Editorial", icon: "Sparkles" },
  { type: "media-text", label: "Media & Text", description: "50/50 split image and story block", category: "Editorial", icon: "LayoutList" },
  { type: "gallery", label: "Photo Gallery", description: "Multi-column interior photo grid", category: "Editorial", icon: "LayoutGrid" },
  { type: "testimonial", label: "Client Review", description: "Buyer/seller review with star rating", category: "Editorial", icon: "Quote" },
  { type: "callout", label: "Market Alert", description: "Highlighted open house or rate note", category: "Editorial", icon: "Info" },
  // Marketing
  { type: "feature-grid", label: "Why Choose Us", description: "Brokerage service cards grid", category: "Marketing", icon: "Grid2x2" },
  { type: "stats", label: "Market Stats", description: "Sales volume & homes sold counters", category: "Marketing", icon: "BarChart3" },
  { type: "pricing", label: "Commission Plans", description: "Seller packages comparison table", category: "Marketing", icon: "CreditCard" },
  // Interactive
  { type: "accordion", label: "Buyer/Seller FAQ", description: "Expandable real estate FAQ list", category: "Interactive", icon: "ListCollapse" },
  { type: "form", label: "Lead Capture", description: "Home valuation or general contact form", category: "Interactive", icon: "Mail" },
  { type: "video", label: "Property Tour Video", description: "YouTube/Vimeo walkthrough embed", category: "Interactive", icon: "PlayCircle" },
  { type: "html", label: "Custom HTML / Map", description: "Embed IDX widget, map, or HTML", category: "Interactive", icon: "Code2" },
];

export const RE_PHOTOS = {
  villa: "/media/re-luxury-villa.jpg",
  modernPool: "https://images.pexels.com/photos/8134745/pexels-photo-8134745.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  sunsetVilla: "https://images.pexels.com/photos/28586227/pexels-photo-28586227.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  coastalGlass: "https://images.pexels.com/photos/323780/pexels-photo-323780.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  penthouse: "https://images.pexels.com/photos/32750273/pexels-photo-32750273.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  livingRoom: "https://images.pexels.com/photos/7031712/pexels-photo-7031712.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  loftFireplace: "https://images.pexels.com/photos/20111727/pexels-photo-20111727.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  diningMarble: "https://images.pexels.com/photos/27562206/pexels-photo-27562206.png?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  estateLawn: "https://images.pexels.com/photos/8134748/pexels-photo-8134748.jpeg?auto=compress&cs=tinysrgb&fit=crop&h=627&w=1200",
  agent1: "/media/portrait-founder.jpg",
  agent2: "https://images.pexels.com/photos/28442318/pexels-photo-28442318.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=650&w=940",
  agent3: "https://images.pexels.com/photos/26150470/pexels-photo-26150470.jpeg?auto=compress&cs=tinysrgb&dpr=2&h=650&w=940",
};

export function createBlock(type: BlockType): PageBlock {
  const id = generateBlockId(type.slice(0, 3));
  switch (type) {
    // ================= REAL ESTATE BLOCKS =================
    case "property-search":
      return {
        id,
        type,
        props: {
          heading: "Find Your Next Signature Residence",
          subheading: "Search curated architectural homes, waterfront estates, and private penthouses.",
          placeholder: "Enter city, neighborhood, ZIP, or address...",
          defaultTab: "For Sale",
          targetSectionId: "listings",
          ctaText: "Search Properties",
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 28,
          paddingBottom: 28,
          paddingLeft: 32,
          paddingRight: 32,
          borderRadius: 0,
        },
      };

    case "property-grid":
      return {
        id,
        type,
        props: {
          eyebrow: "EXCLUSIVE PORTFOLIO",
          heading: "Featured Properties",
          subheading: "Hand-selected architectural estates and residences currently represented by our brokerage.",
          syncWithCms: true,
          statusFilter: "All",
          featuredOnly: false,
          maxItems: 6,
          columns: 3,
          showFilterBar: true,
          customItems: [
            {
              id: generateBlockId("prp"),
              title: "Villa Solis — Modern Infinity Estate",
              status: "For Sale",
              propertyType: "Villa",
              priceLabel: "$6,450,000",
              bedrooms: 5,
              bathrooms: 6,
              sqft: 6200,
              city: "Beverly Hills, CA",
              neighborhood: "Trousdale Estates",
              featuredImage: RE_PHOTOS.villa,
            },
            {
              id: generateBlockId("prp"),
              title: "Skyline Crown Penthouse 42A",
              status: "For Sale",
              propertyType: "Penthouse",
              priceLabel: "$4,890,000",
              bedrooms: 3,
              bathrooms: 4,
              sqft: 3850,
              city: "Manhattan, NY",
              neighborhood: "Tribeca",
              featuredImage: RE_PHOTOS.penthouse,
            },
            {
              id: generateBlockId("prp"),
              title: "The Glass Pavilion Residence",
              status: "For Rent",
              propertyType: "Single Family",
              priceLabel: "$18,500/mo",
              bedrooms: 4,
              bathrooms: 5,
              sqft: 4600,
              city: "Malibu, CA",
              neighborhood: "Point Dume",
              featuredImage: RE_PHOTOS.modernPool,
            },
          ],
        },
        styles: {
          backgroundColor: "#F8FAFC",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 32,
          paddingRight: 32,
          anchorId: "listings",
        },
      };

    case "featured-property":
      return {
        id,
        type,
        props: {
          badge: "SIGNATURE LISTING",
          title: "Villa Solis — Architectural Twilight Estate",
          address: "1140 Loma Vista Drive, Beverly Hills, CA 90210",
          priceLabel: "$6,450,000",
          status: "For Sale",
          bedrooms: 5,
          bathrooms: 6,
          sqft: "6,200 sq ft",
          lotSize: "0.68 Acres",
          yearBuilt: "2025",
          garage: "4-Car Gallery",
          description:
            "Masterfully sited behind private gates in Trousdale Estates, Villa Solis seamlessly merges honed travertine, warm European oak, and walls of disappearing glass overlooking a 65-foot infinity pool and jetliner city views.",
          images: [
            RE_PHOTOS.villa,
            RE_PHOTOS.diningMarble,
            RE_PHOTOS.livingRoom,
            RE_PHOTOS.modernPool,
          ],
          amenities: [
            "65-ft Zero-Edge Infinity Pool",
            "Private Screening Theater",
            "Climate-Controlled 800-Bottle Wine Room",
            "Smart Home Lutron & Savant Automation",
            "Chef's Calacatta Marble Kitchen",
            "Wellness Spa, Sauna & Cold Plunge",
          ],
          primaryCtaText: "Schedule Private Tour",
          primaryCtaUrl: "#tour",
          secondaryCtaText: "Calculate Mortgage",
          secondaryCtaUrl: "#mortgage",
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 32,
          paddingRight: 32,
          anchorId: "spotlight",
        },
      };

    case "mortgage-calculator":
      return {
        id,
        type,
        props: {
          eyebrow: "FINANCIAL CLARITY",
          heading: "Interactive Mortgage Estimator",
          subheading: "Adjust purchase price, down payment, and interest rate to calculate your estimated monthly investment.",
          defaultHomePrice: 1850000,
          defaultDownPaymentPercent: 20,
          defaultInterestRate: 6.25,
          defaultLoanTerm: 30,
          annualTaxRate: 1.15,
          monthlyHoa: 450,
          ctaText: "Get Pre-Approved with Our Partner Lender",
          ctaUrl: "#tour",
        },
        styles: {
          backgroundColor: "#F8FAFC",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 32,
          paddingRight: 32,
          anchorId: "mortgage",
        },
      };

    case "agent-grid":
      return {
        id,
        type,
        props: {
          eyebrow: "PRIVATE CLIENT ADVISORS",
          heading: "Meet Our Luxury Real Estate Team",
          subheading: "Trusted market authorities representing discerning buyers, sellers, and architectural developers.",
          syncWithCms: true,
          columns: 3,
          agents: [
            {
              id: generateBlockId("agt"),
              name: "Elena Vance",
              role: "Managing Partner & Luxury Specialist",
              phone: "(310) 555-0192",
              email: "elena@sovereignestates.com",
              photoUrl: RE_PHOTOS.agent1,
              licenseNumber: "DRE #01984210",
              salesVolume: "$480M+ Sold",
              specialties: "Beverly Hills, Architectural Estates",
            },
            {
              id: generateBlockId("agt"),
              name: "Marcus Sterling",
              role: "Director of Waterfront & Estates",
              phone: "(310) 555-0148",
              email: "marcus@sovereignestates.com",
              photoUrl: RE_PHOTOS.agent2,
              licenseNumber: "DRE #02041855",
              salesVolume: "$315M+ Sold",
              specialties: "Malibu, Coastal & New Developments",
            },
            {
              id: generateBlockId("agt"),
              name: "Julian Mercer",
              role: "Senior Penthouse Advisor",
              phone: "(212) 555-0174",
              email: "julian@sovereignestates.com",
              photoUrl: RE_PHOTOS.agent3,
              licenseNumber: "NY #10401329",
              salesVolume: "$260M+ Sold",
              specialties: "Penthouses, Relocation & Investment",
            },
          ],
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 32,
          paddingRight: 32,
          anchorId: "agents",
        },
      };

    case "neighborhood-guide":
      return {
        id,
        type,
        props: {
          eyebrow: "LOCAL EXPERTISE",
          heading: "Explore Premier Neighborhoods",
          subheading: "Discover lifestyle nuances, architectural heritage, and market pricing across our core enclaves.",
          columns: 3,
          items: [
            {
              id: generateBlockId("nbh"),
              name: "Trousdale Estates",
              city: "Beverly Hills",
              avgPrice: "$7.2M Avg",
              walkScore: 74,
              listingsCount: 14,
              description: "Iconic mid-century modern estates with unobstructed panoramic views from downtown to the Pacific.",
              imageUrl: RE_PHOTOS.villa,
            },
            {
              id: generateBlockId("nbh"),
              name: "Point Dume",
              city: "Malibu Coast",
              avgPrice: "$8.9M Avg",
              walkScore: 68,
              listingsCount: 9,
              description: "Private blufftop compounds with gated beach keys, ocean breezes, and serene coastal trails.",
              imageUrl: RE_PHOTOS.coastalGlass,
            },
            {
              id: generateBlockId("nbh"),
              name: "Tribeca Historic",
              city: "New York",
              avgPrice: "$4.6M Avg",
              walkScore: 98,
              listingsCount: 21,
              description: "Cast-iron loft residences, Michelin dining, and full-service modern sky penthouses.",
              imageUrl: RE_PHOTOS.penthouse,
            },
          ],
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 32,
          paddingRight: 32,
          anchorId: "neighborhoods",
        },
      };

    case "floorplan-specs":
      return {
        id,
        type,
        props: {
          eyebrow: "ARCHITECTURAL LAYOUT",
          heading: "Floor Plans & Room Dimensions",
          subheading: "Inspect spatial flow, ceiling heights, and exact measurements across every level.",
          levels: [
            {
              id: generateBlockId("flr"),
              levelName: "Main Level",
              totalSqft: "3,450 sq ft",
              highlights: "14-foot ceilings, seamless indoor-outdoor pocket doors, chef's kitchen, and formal dining gallery.",
              rooms: [
                { name: "Great Room & Fireplace Lounge", dimensions: "34' x 22'" },
                { name: "Calacatta Chef's Kitchen", dimensions: "24' x 18'" },
                { name: "Formal Dining Pavilion", dimensions: "20' x 16'" },
                { name: "Executive Study / Library", dimensions: "16' x 14'" },
                { name: "Guest Suite #1 (En-Suite)", dimensions: "18' x 15'" },
              ],
            },
            {
              id: generateBlockId("flr"),
              levelName: "Upper Level",
              totalSqft: "2,750 sq ft",
              highlights: "Dedicated primary wing with private wrap-around terrace, dual marble baths, and showroom closets.",
              rooms: [
                { name: "Primary Bedroom Suite", dimensions: "28' x 20'" },
                { name: "Primary Dual Dressing Rooms", dimensions: "18' x 14'" },
                { name: "Bedroom Suite #2", dimensions: "17' x 15'" },
                { name: "Bedroom Suite #3", dimensions: "16' x 14'" },
                { name: "Upper Gallery & Morning Bar", dimensions: "22' x 10'" },
              ],
            },
            {
              id: generateBlockId("flr"),
              levelName: "Outdoor & Grounds",
              totalSqft: "0.68 Acres",
              highlights: "Architectural olive grove, heated infinity pool, sunken fire lounge, and full outdoor kitchen.",
              rooms: [
                { name: "Zero-Edge Infinity Pool & Spa", dimensions: "65' x 16'" },
                { name: "Covered Al-Fresco Loggia", dimensions: "38' x 16'" },
                { name: "Detached Wellness Cabana", dimensions: "20' x 14'" },
                { name: "Motor Court & 4-Car Gallery", dimensions: "48' x 30'" },
              ],
            },
          ],
          ctaText: "Request Full Architectural PDF Packet",
          ctaUrl: "#tour",
        },
        styles: {
          backgroundColor: "#F8FAFC",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 32,
          paddingRight: 32,
          anchorId: "floorplans",
        },
      };

    case "tour-booking":
      return {
        id,
        type,
        props: {
          eyebrow: "PRIVATE SHOWING",
          heading: "Schedule a Private Viewing",
          subheading: "Book an in-person walkthrough or live FaceTime / Zoom architectural tour with our senior advisor.",
          defaultPropertyTitle: "Villa Solis — Modern Infinity Estate",
          inquiryType: "Schedule Tour",
          agentName: "Elena Vance",
          agentRole: "Managing Partner • DRE #01984210",
          agentPhone: "(310) 555-0192",
          agentPhotoUrl: RE_PHOTOS.agent1,
          buttonText: "Confirm Tour Request",
          successMessage: "Your private tour request has been sent! An advisor will confirm your time slot shortly.",
        },
        styles: {
          backgroundColor: "#0F172A",
          textColor: "#FFFFFF",
          paddingTop: 72,
          paddingBottom: 72,
          paddingLeft: 32,
          paddingRight: 32,
          anchorId: "tour",
        },
      };

    // ================= GENERAL CMS BLOCKS =================
    case "navbar":
      return {
        id,
        type,
        props: {
          brandName: "SOVEREIGN ESTATES",
          brandTag: "REALTY",
          links: [
            { id: generateBlockId("lnk"), label: "Listings", url: "#listings" },
            { id: generateBlockId("lnk"), label: "Neighborhoods", url: "#neighborhoods" },
            { id: generateBlockId("lnk"), label: "Mortgage Calc", url: "#mortgage" },
            { id: generateBlockId("lnk"), label: "Agents", url: "#agents" },
          ],
          ctaText: "Schedule Viewing",
          ctaUrl: "#tour",
          showCta: true,
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 18,
          paddingBottom: 18,
          paddingLeft: 32,
          paddingRight: 32,
          borderWidth: 1,
          borderStyle: "solid",
          borderColor: "#E5E7EB",
        },
      };

    case "hero":
      return {
        id,
        type,
        props: {
          eyebrow: "PRIVATE LUXURY BROKERAGE • BEVERLY HILLS • MALIBU • NEW YORK",
          headline: "Architectural homes curated for extraordinary living.",
          subtitle:
            "Explore exclusive off-market estates, modern coastal villas, and skyline penthouses represented by Sovereign Estates.",
          primaryButtonText: "Browse Listings",
          primaryButtonUrl: "#listings",
          secondaryButtonText: "Schedule Private Tour",
          secondaryButtonUrl: "#tour",
          showSecondaryButton: true,
          minHeight: 560,
          contentAlign: "left",
        },
        styles: {
          backgroundImage: RE_PHOTOS.villa,
          overlayColor: "#0B1120",
          overlayOpacity: 0.48,
          textColor: "#FFFFFF",
          paddingTop: 96,
          paddingBottom: 96,
          paddingLeft: 48,
          paddingRight: 48,
          borderRadius: 0,
        },
      };

    case "heading":
      return {
        id,
        type,
        props: {
          text: "Curated Architectural Real Estate",
          level: "h2",
        },
        styles: {
          fontSize: 36,
          fontWeight: "700",
          lineHeight: 1.2,
          textAlign: "left",
          textColor: "#0F172A",
          paddingTop: 12,
          paddingBottom: 12,
          paddingLeft: 24,
          paddingRight: 24,
        },
      };

    case "paragraph":
      return {
        id,
        type,
        props: {
          html: "Click directly on this copy to craft neighborhood stories, architectural narratives, or market reports. Highlight text for <strong>bold</strong>, <em>italic</em>, or <a href='#listings' style='color:#1D4ED8;text-decoration:underline'>listing links</a>.",
        },
        styles: {
          fontSize: 17,
          fontWeight: "400",
          lineHeight: 1.7,
          textAlign: "left",
          textColor: "#374151",
          paddingTop: 8,
          paddingBottom: 16,
          paddingLeft: 24,
          paddingRight: 24,
        },
      };

    case "button":
      return {
        id,
        type,
        props: {
          text: "Request Private Showing",
          url: "#tour",
          variant: "solid",
          size: "md",
          buttonColor: "#0F172A",
          buttonTextColor: "#FFFFFF",
          buttonRadius: 8,
          showSecondButton: false,
          secondText: "View All Homes",
          secondUrl: "#listings",
          align: "left",
        },
        styles: {
          paddingTop: 12,
          paddingBottom: 12,
          paddingLeft: 24,
          paddingRight: 24,
        },
      };

    case "image":
      return {
        id,
        type,
        props: {
          url: RE_PHOTOS.diningMarble,
          alt: "Luxury modern residential interior",
          caption: "Honed Calacatta marble dining pavilion with custom architectural lighting.",
          showCaption: true,
          aspectRatio: "16/9",
          objectFit: "cover",
          widthPercent: 100,
          linkUrl: "",
        },
        styles: {
          paddingTop: 16,
          paddingBottom: 16,
          paddingLeft: 24,
          paddingRight: 24,
          borderRadius: 12,
          boxShadow: "md",
        },
      };

    case "columns":
      return {
        id,
        type,
        props: {
          columnCount: 2,
          ratio: "1:1",
          gap: 24,
          verticalAlign: "top",
        },
        styles: {
          paddingTop: 28,
          paddingBottom: 28,
          paddingLeft: 24,
          paddingRight: 24,
          backgroundColor: "transparent",
        },
        columns: [
          {
            id: generateBlockId("col"),
            blocks: [
              {
                id: generateBlockId("hdg"),
                type: "heading",
                props: { text: "Bespoke Seller Representation", level: "h3" },
                styles: { fontSize: 22, fontWeight: "700", textColor: "#0F172A", paddingTop: 4, paddingBottom: 8, paddingLeft: 4, paddingRight: 4 },
              },
              {
                id: generateBlockId("par"),
                type: "paragraph",
                props: {
                  html: "From architectural staging and twilight film production to private global buyer syndication, our team positions every residence for record-setting results.",
                },
                styles: { fontSize: 15, lineHeight: 1.65, textColor: "#4B5563", paddingTop: 4, paddingBottom: 8, paddingLeft: 4, paddingRight: 4 },
              },
            ],
          },
          {
            id: generateBlockId("col"),
            blocks: [
              {
                id: generateBlockId("img"),
                type: "image",
                props: {
                  url: RE_PHOTOS.livingRoom,
                  alt: "Modern living room",
                  caption: "",
                  showCaption: false,
                  aspectRatio: "4/3",
                  objectFit: "cover",
                  widthPercent: 100,
                },
                styles: { paddingTop: 0, paddingBottom: 0, paddingLeft: 0, paddingRight: 0, borderRadius: 10, boxShadow: "sm" },
              },
            ],
          },
        ],
      };

    case "section":
      return {
        id,
        type,
        props: { boxed: true, contentWidth: 1120 },
        styles: {
          backgroundColor: "#F8FAFC",
          paddingTop: 56,
          paddingBottom: 56,
          paddingLeft: 32,
          paddingRight: 32,
          borderRadius: 0,
        },
        children: [
          {
            id: generateBlockId("hdg"),
            type: "heading",
            props: { text: "Contained Real Estate Section", level: "h2" },
            styles: { fontSize: 30, fontWeight: "700", textAlign: "center", textColor: "#0F172A", paddingTop: 4, paddingBottom: 8, paddingLeft: 16, paddingRight: 16 },
          },
          {
            id: generateBlockId("par"),
            type: "paragraph",
            props: {
              html: "Drag property search bars, listings, calculators, or media blocks inside this section container.",
            },
            styles: { fontSize: 16, textAlign: "center", textColor: "#4B5563", paddingTop: 4, paddingBottom: 12, paddingLeft: 16, paddingRight: 16 },
          },
        ],
      };

    case "media-text":
      return {
        id,
        type,
        props: {
          eyebrow: "PRIVATE SELLER CONCIERGE",
          heading: "Elevate your home's value before it hits the market.",
          body: "Our white-glove pre-listing advisory covers architectural photography, editorial video tours, targeted international buyer outreach, and private broker previews to maximize your sale price.",
          imageUrl: RE_PHOTOS.loftFireplace,
          imageAlt: "Luxury modern loft living space",
          mediaPosition: "left",
          buttonText: "Request Free Home Valuation",
          buttonUrl: "#tour",
          showButton: true,
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 36,
          paddingRight: 36,
          borderRadius: 0,
        },
      };

    case "feature-grid":
      return {
        id,
        type,
        props: {
          eyebrow: "THE SOVEREIGN ADVANTAGE",
          heading: "Modern representation built for today's real estate market",
          subheading: "Data-driven valuation paired with museum-grade architectural marketing.",
          columns: 3,
          cardStyle: "bordered",
          items: [
            {
              id: generateBlockId("ftr"),
              icon: "Globe",
              title: "Global Buyer Network",
              description: "Direct syndication to private family offices and international luxury portals in 40+ markets.",
            },
            {
              id: generateBlockId("ftr"),
              icon: "Sparkles",
              title: "Editorial Staging & Film",
              description: "In-house architectural photographers, drone filmmakers, and luxury interior stylists.",
            },
            {
              id: generateBlockId("ftr"),
              icon: "Shield",
              title: "Off-Market Discretion",
              description: "Access quiet pocket listings and pocket-to-pocket transactions with complete privacy.",
            },
          ],
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 36,
          paddingRight: 36,
        },
      };

    case "gallery":
      return {
        id,
        type,
        props: {
          heading: "Interior & Architectural Gallery",
          showHeading: true,
          columns: 3,
          gap: 16,
          aspectRatio: "4/3",
          images: [
            { id: generateBlockId("gal"), url: RE_PHOTOS.villa, alt: "Twilight Villa Pool", caption: "Infinity Pool Terrace at Dusk" },
            { id: generateBlockId("gal"), url: RE_PHOTOS.diningMarble, alt: "Marble Dining Room", caption: "Calacatta Dining Pavilion" },
            { id: generateBlockId("gal"), url: RE_PHOTOS.penthouse, alt: "Skyline Living Room", caption: "Panoramic Skyline Living" },
            { id: generateBlockId("gal"), url: RE_PHOTOS.livingRoom, alt: "Warm Timber Lounge", caption: "Bespoke Oak Family Lounge" },
            { id: generateBlockId("gal"), url: RE_PHOTOS.loftFireplace, alt: "Architectural Loft", caption: "Double-Height Fireplace Room" },
            { id: generateBlockId("gal"), url: RE_PHOTOS.modernPool, alt: "Garden Poolside", caption: "Resort-Style Grounds" },
          ],
        },
        styles: {
          backgroundColor: "#FFFFFF",
          paddingTop: 56,
          paddingBottom: 56,
          paddingLeft: 32,
          paddingRight: 32,
          borderRadius: 10,
        },
      };

    case "testimonial":
      return {
        id,
        type,
        props: {
          quote:
            "Sovereign Estates positioned our Trousdale home like a work of art. We received three above-asking offers within nine days of launch—seamless from staging to closing.",
          authorName: "David & Claire Hawthorne",
          authorRole: "Sellers • 1140 Loma Vista, Beverly Hills ($6.45M)",
          avatarUrl: RE_PHOTOS.agent1,
          rating: 5,
          variant: "editorial",
        },
        styles: {
          backgroundColor: "#F8F7F4",
          textColor: "#0F172A",
          paddingTop: 56,
          paddingBottom: 56,
          paddingLeft: 40,
          paddingRight: 40,
          borderRadius: 16,
          marginTop: 16,
          marginBottom: 16,
        },
      };

    case "pricing":
      return {
        id,
        type,
        props: {
          eyebrow: "SELLER MARKETING TIERS",
          heading: "Transparent Representation Packages",
          subheading: "Every listing receives tailored editorial presentation and global digital exposure.",
          tiers: [
            {
              id: generateBlockId("prc"),
              name: "Signature Listing",
              price: "2.5%",
              period: "listing fee",
              description: "Comprehensive brokerage marketing for modern residences.",
              highlighted: false,
              features: ["Architectural photography & 3D tour", "MLS + luxury portal syndication", "Dedicated property microsite", "Weekly market analytics"],
              buttonText: "List With Us",
              buttonUrl: "#tour",
            },
            {
              id: generateBlockId("prc"),
              name: "Private Estate Concierge",
              price: "3.0%",
              period: "all-inclusive",
              description: "Full cinematic production and white-glove staging advisory.",
              badge: "Most Popular",
              highlighted: true,
              features: ["Everything in Signature", "Twilight film & aerial drone shoot", "Curated interior staging budget", "Private broker champagne preview", "International press & print placement"],
              buttonText: "Book Listing Consultation",
              buttonUrl: "#tour",
            },
            {
              id: generateBlockId("prc"),
              name: "Off-Market Private",
              price: "Custom",
              period: "discreet mandate",
              description: "Confidential pocket representation for high-profile estates.",
              highlighted: false,
              features: ["Vetted cash-buyer roster only", "NDA-protected property dossier", "Direct family-office outreach", "Private chauffeured showings"],
              buttonText: "Inquire Privately",
              buttonUrl: "#tour",
            },
          ],
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 64,
          paddingBottom: 64,
          paddingLeft: 32,
          paddingRight: 32,
        },
      };

    case "stats":
      return {
        id,
        type,
        props: {
          items: [
            { id: generateBlockId("st"), value: "$2.8B+", label: "Closed Sales Volume", sublabel: "Across California & NY" },
            { id: generateBlockId("st"), value: "18 Days", label: "Average Days on Market", sublabel: "2.4x faster than area avg" },
            { id: generateBlockId("st"), value: "102.4%", label: "List-to-Sale Ratio", sublabel: "Proven pricing precision" },
            { id: generateBlockId("st"), value: "420+", label: "Estates Represented", sublabel: "Since founding" },
          ],
        },
        styles: {
          backgroundColor: "#0F172A",
          textColor: "#FFFFFF",
          paddingTop: 48,
          paddingBottom: 48,
          paddingLeft: 32,
          paddingRight: 32,
        },
      };

    case "accordion":
      return {
        id,
        type,
        props: {
          heading: "Buying & Selling — Frequently Asked Questions",
          subheading: "Clear guidance on private showings, valuations, financing, and closing timelines.",
          items: [
            {
              id: generateBlockId("faq"),
              question: "How do I schedule a private in-person or virtual tour?",
              answer: "Use the Schedule a Private Viewing form on any property page to pick your preferred date and choose between an in-person walkthrough or live high-definition virtual tour.",
            },
            {
              id: generateBlockId("faq"),
              question: "Do you represent off-market pocket listings?",
              answer: "Yes. Approximately 30% of our luxury transactions occur off-market through our vetted private client network. Contact an advisor to share your acquisition criteria.",
            },
            {
              id: generateBlockId("faq"),
              question: "How accurate is the interactive mortgage calculator?",
              answer: "Our mortgage calculator estimates principal, interest, local property taxes, and monthly HOA fees in real time. Speak with our partner lenders for tailored jumbo rate quotes.",
            },
          ],
        },
        styles: {
          backgroundColor: "#FFFFFF",
          textColor: "#0F172A",
          paddingTop: 56,
          paddingBottom: 56,
          paddingLeft: 32,
          paddingRight: 32,
        },
      };

    case "callout":
      return {
        id,
        type,
        props: {
          tone: "tip",
          title: "Open House This Sunday • 1:00 PM – 4:00 PM",
          body: "Join us at 1140 Loma Vista Drive for an architectural open house featuring sunset refreshments and private floor-plan briefings.",
        },
        styles: {
          paddingTop: 16,
          paddingBottom: 16,
          paddingLeft: 24,
          paddingRight: 24,
          borderRadius: 12,
        },
      };

    case "video":
      return {
        id,
        type,
        props: {
          url: "https://www.youtube.com/watch?v=LXb3EKWsInQ",
          caption: "4K Cinematic Architectural Walkthrough Film",
          showCaption: true,
          aspectRatio: "16/9",
        },
        styles: {
          paddingTop: 24,
          paddingBottom: 24,
          paddingLeft: 24,
          paddingRight: 24,
          borderRadius: 14,
        },
      };

    case "form":
      return {
        id,
        type,
        props: {
          eyebrow: "HOME VALUATION & INQUIRIES",
          heading: "Request a Complimentary Property Valuation",
          subheading: "Share your property address and goals—receive a data-backed comparative market analysis within 24 hours.",
          inquiryType: "Home Valuation",
          showNameField: true,
          showMessageField: true,
          buttonText: "Request Valuation Report",
          successMessage: "Thank you! Our advisory desk has received your inquiry and will follow up promptly.",
        },
        styles: {
          backgroundColor: "#F8FAFC",
          textColor: "#0F172A",
          paddingTop: 56,
          paddingBottom: 56,
          paddingLeft: 36,
          paddingRight: 36,
          borderRadius: 16,
          marginTop: 16,
          marginBottom: 16,
        },
      };

    case "divider":
      return {
        id,
        type,
        props: { style: "solid", thickness: 1, widthPercent: 100, color: "#E5E7EB" },
        styles: { paddingTop: 20, paddingBottom: 20, paddingLeft: 24, paddingRight: 24 },
      };

    case "spacer":
      return { id, type, props: { height: 48 }, styles: {} };

    case "html":
      return {
        id,
        type,
        props: {
          code: `<div style="padding:28px;border-radius:14px;background:linear-gradient(135deg,#0f172a,#1e3a8a);color:#fff;text-align:center;">\n  <p style="font-size:11px;letter-spacing:0.18em;text-transform:uppercase;color:#93c5fd;margin-bottom:6px;">IDX / Map Embed Zone</p>\n  <h3 style="font-size:20px;font-weight:700;margin:0;">Paste Google Maps iframe, Matterport 3D Tour, or IDX widget code here.</h3>\n</div>`,
        },
        styles: { paddingTop: 16, paddingBottom: 16, paddingLeft: 24, paddingRight: 24 },
      };

    case "footer":
      return {
        id,
        type,
        props: {
          brandName: "SOVEREIGN ESTATES",
          tagline: "Luxury Real Estate Brokerage • Equal Housing Opportunity • DRE #01984210",
          copyright: "© 2026 Sovereign Estates Realty. Built with EstateCraft Visual CMS.",
          links: [
            { id: generateBlockId("fl"), label: "Listings", url: "#listings" },
            { id: generateBlockId("fl"), label: "Neighborhoods", url: "#neighborhoods" },
            { id: generateBlockId("fl"), label: "Agents", url: "#agents" },
            { id: generateBlockId("fl"), label: "Fair Housing", url: "#fair-housing" },
          ],
        },
        styles: {
          backgroundColor: "#0B1120",
          textColor: "#F9FAFB",
          paddingTop: 48,
          paddingBottom: 48,
          paddingLeft: 36,
          paddingRight: 36,
        },
      };
  }
}

export interface PatternTemplate {
  id: string;
  name: string;
  category: string;
  description: string;
  build: () => PageBlock[];
}

export const SECTION_PATTERNS: PatternTemplate[] = [
  {
    id: "pat-re-hero-search",
    name: "Luxury Hero + MLS Search Bar",
    category: "Real Estate",
    description: "Twilight architectural villa hero paired with an interactive Buy/Rent/Sold search bar.",
    build: () => [createBlock("hero"), createBlock("property-search")],
  },
  {
    id: "pat-re-listings-stats",
    name: "Market Stats + Live Property Grid",
    category: "Real Estate",
    description: "Dark brokerage KPI metrics bar followed by a live-synced CMS property listings grid.",
    build: () => [createBlock("stats"), createBlock("property-grid")],
  },
  {
    id: "pat-re-neighborhood-calc",
    name: "Neighborhoods + Mortgage Calculator",
    category: "Real Estate",
    description: "Premier neighborhood cards paired with an interactive monthly mortgage slider calculator.",
    build: () => [createBlock("neighborhood-guide"), createBlock("mortgage-calculator")],
  },
  {
    id: "pat-re-agents-tour",
    name: "Agents Team + Schedule Tour Form",
    category: "Real Estate",
    description: "Brokerage advisors grid followed by a live private tour booking form.",
    build: () => [createBlock("agent-grid"), createBlock("tour-booking")],
  },
];

export interface StarterPageTemplate {
  id: string;
  name: string;
  description: string;
  thumbnail: string;
  category: string;
  buildBlocks: () => PageBlock[];
  settings: PageSettings;
}

export const STARTER_PAGE_TEMPLATES: StarterPageTemplate[] = [
  {
    id: "re-brokerage-home",
    name: "Luxury Brokerage Homepage",
    description: "Complete real estate agency homepage with Villa Hero, MLS Search Bar, Market Stats, Live Listings Grid, Spotlight Home, Neighborhoods, Mortgage Calculator, Agents & Tour Form.",
    thumbnail: RE_PHOTOS.villa,
    category: "Real Estate Home",
    settings: { ...DEFAULT_PAGE_SETTINGS },
    buildBlocks: () => [
      createBlock("navbar"),
      createBlock("hero"),
      createBlock("property-search"),
      createBlock("stats"),
      createBlock("property-grid"),
      createBlock("featured-property"),
      createBlock("neighborhood-guide"),
      createBlock("mortgage-calculator"),
      createBlock("agent-grid"),
      createBlock("testimonial"),
      createBlock("tour-booking"),
      createBlock("footer"),
    ],
  },
  {
    id: "re-single-property",
    name: "Single Property Listing Showcase",
    description: "Dedicated high-converting microsite for a signature home: Hero, Open House Alert, Property Spotlight, Photo Gallery, Floor Plan Dimensions, Mortgage Calc & Private Tour Booking.",
    thumbnail: RE_PHOTOS.modernPool,
    category: "Property Microsite",
    settings: {
      ...DEFAULT_PAGE_SETTINGS,
      headingFontFamily: "var(--font-playfair), Georgia, serif",
      accentColor: "#0F172A",
    },
    buildBlocks: () => {
      const hero = createBlock("hero");
      hero.props = {
        ...hero.props,
        eyebrow: "EXCLUSIVE OFFERING • $6,450,000 • BEVERLY HILLS",
        headline: "Villa Solis — 1140 Loma Vista Drive",
        subtitle: "5 Beds  •  6 Baths  •  6,200 Sq Ft  •  0.68 Acre Promontory Lot with Panoramic Views",
        primaryButtonText: "Book Private Viewing",
        primaryButtonUrl: "#tour",
        secondaryButtonText: "View Floor Plans",
        secondaryButtonUrl: "#floorplans",
        minHeight: 520,
        contentAlign: "center",
      };
      return [
        createBlock("navbar"),
        hero,
        createBlock("callout"),
        createBlock("featured-property"),
        createBlock("gallery"),
        createBlock("floorplan-specs"),
        createBlock("mortgage-calculator"),
        createBlock("tour-booking"),
        createBlock("footer"),
      ];
    },
  },
  {
    id: "re-neighborhood-guide",
    name: "Neighborhood & Seller Valuation",
    description: "Area market guide with local neighborhoods, live listings, seller commission tiers, buyer/seller FAQ, and home valuation form.",
    thumbnail: RE_PHOTOS.penthouse,
    category: "Area & Sellers",
    settings: { ...DEFAULT_PAGE_SETTINGS, accentColor: "#0F766E" },
    buildBlocks: () => {
      const hero = createBlock("hero");
      hero.props = {
        ...hero.props,
        eyebrow: "NEIGHBORHOOD MARKET INTELLIGENCE",
        headline: "Discover Where Architecture Meets Lifestyle.",
        subtitle: "Compare average sale prices, walk scores, and active listings across our premier enclaves.",
        primaryButtonText: "Explore Areas",
        primaryButtonUrl: "#neighborhoods",
        secondaryButtonText: "Value My Home",
        secondaryButtonUrl: "#valuation",
        minHeight: 460,
        contentAlign: "left",
      };
      hero.styles.backgroundImage = RE_PHOTOS.penthouse;
      return [
        createBlock("navbar"),
        hero,
        createBlock("neighborhood-guide"),
        createBlock("property-grid"),
        createBlock("media-text"),
        createBlock("pricing"),
        createBlock("accordion"),
        createBlock("form"),
        createBlock("footer"),
      ];
    },
  },
  {
    id: "blank",
    name: "Blank Real Estate Canvas",
    description: "Start fresh with an open visual canvas and drag any Real Estate or WordPress block.",
    thumbnail: "",
    category: "Starter",
    settings: { ...DEFAULT_PAGE_SETTINGS },
    buildBlocks: () => [createBlock("navbar"), createBlock("heading"), createBlock("paragraph")],
  },
];

// Tree helper functions for nested blocks
export function findBlockById(blocks: PageBlock[], id: string): PageBlock | null {
  for (const b of blocks) {
    if (b.id === id) return b;
    if (b.children) {
      const found = findBlockById(b.children, id);
      if (found) return found;
    }
    if (b.columns) {
      for (const col of b.columns) {
        const found = findBlockById(col.blocks, id);
        if (found) return found;
      }
    }
  }
  return null;
}

export function updateBlockById(
  blocks: PageBlock[],
  id: string,
  updater: (block: PageBlock) => PageBlock
): PageBlock[] {
  return blocks.map((b) => {
    if (b.id === id) return updater(b);
    let next = b;
    if (b.children) {
      const nextChildren = updateBlockById(b.children, id, updater);
      if (nextChildren !== b.children) next = { ...next, children: nextChildren };
    }
    if (b.columns) {
      let changed = false;
      const nextCols = b.columns.map((col) => {
        const nextColBlocks = updateBlockById(col.blocks, id, updater);
        if (nextColBlocks !== col.blocks) {
          changed = true;
          return { ...col, blocks: nextColBlocks };
        }
        return col;
      });
      if (changed) next = { ...next, columns: nextCols };
    }
    return next;
  });
}

export function removeBlockById(blocks: PageBlock[], id: string): { blocks: PageBlock[]; removed: PageBlock | null } {
  let removed: PageBlock | null = null;
  const result: PageBlock[] = [];
  for (const b of blocks) {
    if (b.id === id) {
      removed = b;
      continue;
    }
    let next = b;
    if (b.children) {
      const sub = removeBlockById(b.children, id);
      if (sub.removed) {
        removed = sub.removed;
        next = { ...next, children: sub.blocks };
      }
    }
    if (b.columns) {
      let colChanged = false;
      const nextCols = b.columns.map((col) => {
        const sub = removeBlockById(col.blocks, id);
        if (sub.removed) {
          removed = sub.removed;
          colChanged = true;
          return { ...col, blocks: sub.blocks };
        }
        return col;
      });
      if (colChanged) next = { ...next, columns: nextCols };
    }
    result.push(next);
  }
  return { blocks: result, removed };
}

export function duplicateBlockById(blocks: PageBlock[], id: string): { blocks: PageBlock[]; newId: string | null } {
  let newId: string | null = null;
  const result: PageBlock[] = [];
  for (const b of blocks) {
    if (b.id === id) {
      const cloned = deepCloneBlock(b);
      newId = cloned.id;
      result.push(b, cloned);
      continue;
    }
    let next = b;
    if (b.children) {
      const sub = duplicateBlockById(b.children, id);
      if (sub.newId) {
        newId = sub.newId;
        next = { ...next, children: sub.blocks };
      }
    }
    if (b.columns) {
      let colChanged = false;
      const nextCols = b.columns.map((col) => {
        const sub = duplicateBlockById(col.blocks, id);
        if (sub.newId) {
          newId = sub.newId;
          colChanged = true;
          return { ...col, blocks: sub.blocks };
        }
        return col;
      });
      if (colChanged) next = { ...next, columns: nextCols };
    }
    result.push(next);
  }
  return { blocks: result, newId };
}

export function moveBlockRelative(
  blocks: PageBlock[],
  id: string,
  direction: "up" | "down"
): PageBlock[] {
  const idx = blocks.findIndex((b) => b.id === id);
  if (idx !== -1) {
    const targetIdx = direction === "up" ? idx - 1 : idx + 1;
    if (targetIdx < 0 || targetIdx >= blocks.length) return blocks;
    const copy = [...blocks];
    const [item] = copy.splice(idx, 1);
    copy.splice(targetIdx, 0, item);
    return copy;
  }
  return blocks.map((b) => {
    let next = b;
    if (b.children) {
      const updated = moveBlockRelative(b.children, id, direction);
      if (updated !== b.children) next = { ...next, children: updated };
    }
    if (b.columns) {
      let changed = false;
      const nextCols = b.columns.map((col) => {
        const updated = moveBlockRelative(col.blocks, id, direction);
        if (updated !== col.blocks) {
          changed = true;
          return { ...col, blocks: updated };
        }
        return col;
      });
      if (changed) next = { ...next, columns: nextCols };
    }
    return next;
  });
}

export type DropTarget =
  | { kind: "root"; index: number }
  | { kind: "section"; sectionId: string; index: number }
  | { kind: "column"; columnsBlockId: string; columnId: string; index: number };

export function insertBlocksAtTarget(
  blocks: PageBlock[],
  toInsert: PageBlock[],
  target: DropTarget
): PageBlock[] {
  if (target.kind === "root") {
    const copy = [...blocks];
    const idx = Math.max(0, Math.min(target.index, copy.length));
    copy.splice(idx, 0, ...toInsert);
    return copy;
  }
  if (target.kind === "section") {
    return updateBlockById(blocks, target.sectionId, (sec) => {
      const existing = sec.children ? [...sec.children] : [];
      const idx = Math.max(0, Math.min(target.index, existing.length));
      existing.splice(idx, 0, ...toInsert);
      return { ...sec, children: existing };
    });
  }
  return updateBlockById(blocks, target.columnsBlockId, (colBlock) => {
    const cols = (colBlock.columns ?? []).map((col) => {
      if (col.id !== target.columnId) return col;
      const existing = [...col.blocks];
      const idx = Math.max(0, Math.min(target.index, existing.length));
      existing.splice(idx, 0, ...toInsert);
      return { ...col, blocks: existing };
    });
    return { ...colBlock, columns: cols };
  });
}

export function isDescendant(blocks: PageBlock[], ancestorId: string, candidateId: string): boolean {
  const ancestor = findBlockById(blocks, ancestorId);
  if (!ancestor) return false;
  if (ancestor.id === candidateId) return true;
  if (ancestor.children && findBlockById(ancestor.children, candidateId)) return true;
  if (ancestor.columns) {
    for (const col of ancestor.columns) {
      if (findBlockById(col.blocks, candidateId)) return true;
    }
  }
  return false;
}

export function getShadowCss(shadow?: BlockStyles["boxShadow"]): string | undefined {
  switch (shadow) {
    case "sm":
      return "0 1px 3px rgba(15, 23, 42, 0.08), 0 1px 2px rgba(15, 23, 42, 0.04)";
    case "md":
      return "0 8px 24px -4px rgba(15, 23, 42, 0.08), 0 2px 6px -1px rgba(15, 23, 42, 0.04)";
    case "lg":
      return "0 18px 40px -10px rgba(15, 23, 42, 0.14), 0 4px 12px -2px rgba(15, 23, 42, 0.06)";
    case "xl":
      return "0 28px 60px -14px rgba(15, 23, 42, 0.22), 0 8px 20px -4px rgba(15, 23, 42, 0.08)";
    default:
      return undefined;
  }
}

export function parseVideoEmbedUrl(url: string): string | null {
  if (!url) return null;
  const ytMatch = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
  if (ytMatch) return `https://www.youtube.com/embed/${ytMatch[1]}`;
  const vimeoMatch = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
  if (vimeoMatch) return `https://player.vimeo.com/video/${vimeoMatch[1]}`;
  return null;
}
