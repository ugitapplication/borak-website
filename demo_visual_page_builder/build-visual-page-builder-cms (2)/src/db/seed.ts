import { count, eq } from "drizzle-orm";
import { db } from "./index";
import { agents, inquiries, mediaAssets, pages, pageRevisions, properties } from "./schema";
import { RE_PHOTOS, STARTER_PAGE_TEMPLATES } from "@/lib/blocks";

let seedPromise: Promise<void> | null = null;

export async function ensureSeeded(): Promise<void> {
  if (seedPromise) return seedPromise;
  seedPromise = runSeed().catch((err) => {
    seedPromise = null;
    throw err;
  });
  return seedPromise;
}

async function runSeed(): Promise<void> {
  // 1. Seed Real Estate Media Assets
  const existingVillaMedia = await db
    .select({ id: mediaAssets.id })
    .from(mediaAssets)
    .where(eq(mediaAssets.url, RE_PHOTOS.villa))
    .limit(1);

  if (existingVillaMedia.length === 0) {
    await db.insert(mediaAssets).values([
      {
        filename: "re-luxury-villa.jpg",
        url: RE_PHOTOS.villa,
        altText: "Modern luxury villa at twilight with infinity swimming pool",
        mimeType: "image/jpeg",
        sizeBytes: 384000,
        width: 1600,
        height: 1000,
      },
      {
        filename: "re-modern-pool-estate.jpg",
        url: RE_PHOTOS.modernPool,
        altText: "Contemporary luxury house exterior with pool and manicured lawn",
        mimeType: "image/jpeg",
        sizeBytes: 312000,
        width: 1200,
        height: 627,
      },
      {
        filename: "re-penthouse-skyline.jpg",
        url: RE_PHOTOS.penthouse,
        altText: "High-rise luxury penthouse living room overlooking city skyline",
        mimeType: "image/jpeg",
        sizeBytes: 295000,
        width: 1200,
        height: 627,
      },
      {
        filename: "re-coastal-glass-home.jpg",
        url: RE_PHOTOS.coastalGlass,
        altText: "Modern coastal residence with panoramic glass balconies",
        mimeType: "image/jpeg",
        sizeBytes: 280000,
        width: 1200,
        height: 627,
      },
      {
        filename: "re-marble-dining.png",
        url: RE_PHOTOS.diningMarble,
        altText: "Calacatta marble luxury dining room with designer lighting",
        mimeType: "image/png",
        sizeBytes: 340000,
        width: 1200,
        height: 627,
      },
      {
        filename: "re-sunset-stone-villa.jpg",
        url: RE_PHOTOS.sunsetVilla,
        altText: "Architectural stone villa with tropical garden and pool at sunset",
        mimeType: "image/jpeg",
        sizeBytes: 305000,
        width: 1200,
        height: 627,
      },
      {
        filename: "re-loft-fireplace.jpg",
        url: RE_PHOTOS.loftFireplace,
        altText: "Spacious architectural loft interior with skylight and fireplace",
        mimeType: "image/jpeg",
        sizeBytes: 290000,
        width: 1200,
        height: 627,
      },
      {
        filename: "re-advisor-marcus.jpg",
        url: RE_PHOTOS.agent2,
        altText: "Luxury real estate broker portrait",
        mimeType: "image/jpeg",
        sizeBytes: 185000,
        width: 940,
        height: 650,
      },
    ]);
  }

  // 2. Seed Real Estate Agents
  let seededAgents = await db.select().from(agents);
  if (seededAgents.length === 0) {
    seededAgents = await db
      .insert(agents)
      .values([
        {
          name: "Elena Vance",
          role: "Managing Partner & Luxury Estates Specialist",
          email: "elena@sovereignestates.com",
          phone: "(310) 555-0192",
          photoUrl: RE_PHOTOS.agent1,
          bio: "Over 15 years representing iconic architectural residences across Beverly Hills, Bel Air, and Trousdale Estates.",
          licenseNumber: "DRE #01984210",
          specialties: "Beverly Hills, Architectural Villas, Off-Market",
          salesVolume: "$480M+ Sold",
          activeListings: 8,
        },
        {
          name: "Marcus Sterling",
          role: "Director of Waterfront & Coastal Estates",
          email: "marcus@sovereignestates.com",
          phone: "(310) 555-0148",
          photoUrl: RE_PHOTOS.agent2,
          bio: "Specializing in Malibu blufftop compounds, private beach estates, and bespoke new coastal developments.",
          licenseNumber: "DRE #02041855",
          specialties: "Malibu, Waterfront Estates, New Construction",
          salesVolume: "$315M+ Sold",
          activeListings: 6,
        },
        {
          name: "Julian Mercer",
          role: "Senior Penthouse & Investment Advisor",
          email: "julian@sovereignestates.com",
          phone: "(212) 555-0174",
          photoUrl: RE_PHOTOS.agent3,
          bio: "Advising global buyers and family offices on trophy penthouses, cast-iron lofts, and trophy urban assets.",
          licenseNumber: "NY #10401329",
          specialties: "Manhattan Penthouses, Relocation, Portfolios",
          salesVolume: "$260M+ Sold",
          activeListings: 9,
        },
      ])
      .returning();
  }

  // 3. Seed Real Estate Properties
  const [{ value: propCount }] = await db.select({ value: count() }).from(properties);
  if (propCount === 0) {
    const elenaId = seededAgents[0]?.id ?? null;
    const marcusId = seededAgents[1]?.id ?? null;
    const julianId = seededAgents[2]?.id ?? null;

    await db.insert(properties).values([
      {
        title: "Villa Solis — Architectural Twilight Estate",
        slug: "villa-solis-beverly-hills",
        status: "For Sale",
        propertyType: "Villa",
        price: 6450000,
        priceLabel: "$6,450,000",
        bedrooms: 5,
        bathrooms: 6,
        sqft: 6200,
        lotSize: "0.68 Acres",
        yearBuilt: 2025,
        address: "1140 Loma Vista Drive",
        city: "Beverly Hills, CA",
        neighborhood: "Trousdale Estates",
        description:
          "Masterfully sited behind private gates, merging honed travertine, warm European oak, and walls of disappearing glass overlooking a 65-foot infinity pool.",
        featuredImage: RE_PHOTOS.villa,
        gallery: [RE_PHOTOS.villa, RE_PHOTOS.diningMarble, RE_PHOTOS.livingRoom],
        amenities: ["Infinity Pool", "Private Theater", "800-Bottle Wine Room", "Smart Home Automation", "Spa & Sauna"],
        agentId: elenaId,
        featured: true,
      },
      {
        title: "Skyline Crown Penthouse 42A",
        slug: "skyline-crown-penthouse-tribeca",
        status: "For Sale",
        propertyType: "Penthouse",
        price: 4890000,
        priceLabel: "$4,890,000",
        bedrooms: 3,
        bathrooms: 4,
        sqft: 3850,
        lotSize: "Private Terrace",
        yearBuilt: 2023,
        address: "88 Hudson Street, PH42A",
        city: "New York, NY",
        neighborhood: "Tribeca",
        description:
          "Full-floor sky residence featuring 360-degree skyline views, keyed elevator entry, honed marble chef's kitchen, and landscaped wrap terrace.",
        featuredImage: RE_PHOTOS.penthouse,
        gallery: [RE_PHOTOS.penthouse, RE_PHOTOS.loftFireplace, RE_PHOTOS.diningMarble],
        amenities: ["24/7 Concierge", "Keyed Elevator", "Private Terrace", "Valet Garage", "Fitness Club"],
        agentId: julianId,
        featured: true,
      },
      {
        title: "The Glass Pavilion Residence",
        slug: "glass-pavilion-point-dume",
        status: "For Rent",
        propertyType: "Single Family",
        price: 18500,
        priceLabel: "$18,500/mo",
        bedrooms: 4,
        bathrooms: 5,
        sqft: 4600,
        lotSize: "0.92 Acres",
        yearBuilt: 2024,
        address: "29100 Cliffside Drive",
        city: "Malibu, CA",
        neighborhood: "Point Dume",
        description:
          "Resort-caliber coastal compound offering sunlit indoor-outdoor living, saltwater lap pool, lush lawn, and deeded beach access.",
        featuredImage: RE_PHOTOS.modernPool,
        gallery: [RE_PHOTOS.modernPool, RE_PHOTOS.livingRoom, RE_PHOTOS.estateLawn],
        amenities: ["Deeded Beach Key", "Saltwater Pool", "Guest House", "Outdoor Kitchen", "EV Charging"],
        agentId: marcusId,
        featured: true,
      },
      {
        title: "Casa del Sol — Sunset Stone Villa",
        slug: "casa-del-sol-montecito",
        status: "For Sale",
        propertyType: "Estate",
        price: 8950000,
        priceLabel: "$8,950,000",
        bedrooms: 6,
        bathrooms: 7,
        sqft: 7400,
        lotSize: "1.45 Acres",
        yearBuilt: 2024,
        address: "745 San Ysidro Lane",
        city: "Montecito, CA",
        neighborhood: "Golden Quadrangle",
        description:
          "Warm limestone architecture framed by mature olive groves, resort pool house, tennis court, and sweeping mountain silhouettes.",
        featuredImage: RE_PHOTOS.sunsetVilla,
        gallery: [RE_PHOTOS.sunsetVilla, RE_PHOTOS.diningMarble, RE_PHOTOS.modernPool],
        amenities: ["Tennis Court", "Pool Pavilion", "Gated Drive", "Solar Microgrid", "Chef's Garden"],
        agentId: elenaId,
        featured: false,
      },
      {
        title: "Harbor View Modern Townhome",
        slug: "harbor-view-glass-residence",
        status: "Pending",
        propertyType: "Condo",
        price: 2350000,
        priceLabel: "$2,350,000",
        bedrooms: 3,
        bathrooms: 3,
        sqft: 2740,
        lotSize: "0.14 Acres",
        yearBuilt: 2022,
        address: "412 Ocean Avenue",
        city: "Santa Monica, CA",
        neighborhood: "North of Montana",
        description:
          "Crisp contemporary residence with cantilevered glass balconies, rooftop sunset deck, and walkable coastal lifestyle.",
        featuredImage: RE_PHOTOS.coastalGlass,
        gallery: [RE_PHOTOS.coastalGlass, RE_PHOTOS.livingRoom],
        amenities: ["Rooftop Deck", "Ocean Breezes", "2-Car Garage", "Radiant Floors"],
        agentId: marcusId,
        featured: false,
      },
      {
        title: "SoHo Skylight Architectural Loft",
        slug: "soho-skylight-architectural-loft",
        status: "Sold",
        propertyType: "Penthouse",
        price: 5200000,
        priceLabel: "$5,200,000",
        bedrooms: 3,
        bathrooms: 3,
        sqft: 3400,
        lotSize: "Co-Op Loft",
        yearBuilt: 1912,
        address: "118 Mercer Street, Loft 6",
        city: "New York, NY",
        neighborhood: "SoHo Cast-Iron",
        description:
          "Museum-quality renovated loft with dramatic architectural skylight, wood-burning hearth, and custom millwork throughout.",
        featuredImage: RE_PHOTOS.loftFireplace,
        gallery: [RE_PHOTOS.loftFireplace, RE_PHOTOS.penthouse],
        amenities: ["Architectural Skylight", "Wood Fireplace", "Private Storage", "Boutique Building"],
        agentId: julianId,
        featured: false,
      },
    ]);
  }

  // 4. Seed Sample Real Estate Inquiries / Tour Leads
  const [{ value: inqCount }] = await db.select({ value: count() }).from(inquiries);
  if (inqCount === 0) {
    await db.insert(inquiries).values([
      {
        name: "Sophia Lindqvist",
        email: "sophia.lindqvist@nordiccapital.com",
        phone: "(310) 555-0831",
        inquiryType: "Schedule Tour",
        tourMode: "In-Person",
        propertyTitle: "Villa Solis — Architectural Twilight Estate",
        preferredDate: "2026-06-14 • 2:00 PM",
        message: "Relocating from Zurich this summer and would love a private architectural walkthrough.",
        status: "new",
        pageSlug: "sovereign-estates",
      },
      {
        name: "Daniel Okafor",
        email: "daniel.okafor@meridianventures.io",
        phone: "(212) 555-0924",
        inquiryType: "Schedule Tour",
        tourMode: "Virtual Video",
        propertyTitle: "Skyline Crown Penthouse 42A",
        preferredDate: "2026-06-16 • 11:00 AM",
        message: "Interested in a live FaceTime walkthrough of the terrace and skyline views.",
        status: "scheduled",
        pageSlug: "villa-solis-showcase",
      },
      {
        name: "Margaret & Thomas Chen",
        email: "mchen@pacificlaw.com",
        phone: "(310) 555-0419",
        inquiryType: "Home Valuation",
        tourMode: "In-Person",
        propertyTitle: "922 Hillcrest Rd, Beverly Hills",
        preferredDate: "This Week",
        message: "Considering listing our 5-bed contemporary home in Q3. Looking for a confidential CMA.",
        status: "contacted",
        pageSlug: "neighborhoods-guide",
      },
    ]);
  }

  // 5. Seed Real Estate Website Pages
  const existingReHome = await db
    .select({ id: pages.id })
    .from(pages)
    .where(eq(pages.slug, "sovereign-estates"))
    .limit(1);

  if (existingReHome.length === 0) {
    const brokerageTpl = STARTER_PAGE_TEMPLATES.find((t) => t.id === "re-brokerage-home")!;
    const singlePropTpl = STARTER_PAGE_TEMPLATES.find((t) => t.id === "re-single-property")!;
    const guideTpl = STARTER_PAGE_TEMPLATES.find((t) => t.id === "re-neighborhood-guide")!;

    const inserted = await db
      .insert(pages)
      .values([
        {
          title: "Sovereign Estates — Luxury Real Estate Home",
          slug: "sovereign-estates",
          status: "published",
          excerpt:
            "Flagship real estate brokerage homepage with MLS search bar, live synced properties grid, spotlight villa, mortgage calculator, agents & tour booking.",
          seoTitle: "Sovereign Estates — Luxury Real Estate & Architectural Homes",
          seoDescription: "Browse exclusive estates, penthouses, and coastal homes represented by Sovereign Estates.",
          featuredImage: RE_PHOTOS.villa,
          blocks: brokerageTpl.buildBlocks(),
          pageSettings: brokerageTpl.settings,
          publishedAt: new Date(),
        },
        {
          title: "Villa Solis — Single Property Showcase",
          slug: "villa-solis-showcase",
          status: "published",
          excerpt:
            "Dedicated luxury listing microsite for 1140 Loma Vista Drive ($6.45M) with photo gallery, tabbed floor plan specs, mortgage calculator & tour booking.",
          seoTitle: "Villa Solis — 1140 Loma Vista Dr, Beverly Hills ($6,450,000)",
          seoDescription: "5 bed, 6 bath architectural twilight estate in Trousdale Estates.",
          featuredImage: RE_PHOTOS.modernPool,
          blocks: singlePropTpl.buildBlocks(),
          pageSettings: singlePropTpl.settings,
          publishedAt: new Date(),
        },
        {
          title: "Neighborhood Guides & Home Valuation",
          slug: "neighborhoods-guide",
          status: "draft",
          excerpt:
            "Explore Trousdale Estates, Point Dume & Tribeca market insights, seller packages, FAQs, and request a home valuation.",
          seoTitle: "Premier Neighborhood Guides — Sovereign Estates",
          seoDescription: "Compare average home prices, walk scores, and active luxury listings.",
          featuredImage: RE_PHOTOS.penthouse,
          blocks: guideTpl.buildBlocks(),
          pageSettings: guideTpl.settings,
          publishedAt: null,
        },
      ])
      .returning();

    for (const p of inserted) {
      await db.insert(pageRevisions).values({
        pageId: p.id,
        title: p.title,
        blocks: p.blocks,
        pageSettings: p.pageSettings,
        note: "Initial Real Estate template snapshot",
      });
    }
  }
}
