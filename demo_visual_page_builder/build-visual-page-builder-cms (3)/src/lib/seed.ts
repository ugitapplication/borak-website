import { db } from "@/db";
import { agents, mediaItems, pages, properties } from "@/db/schema";
import { sql } from "drizzle-orm";
import type { BlockNode, GalleryImage, PageSettings } from "@/lib/types";
import { PATTERN_MAP } from "@/lib/blocks/patterns";
import { createBlock } from "@/lib/blocks/registry";
import { withNewIds } from "@/lib/blocks/tree";

const pattern = (id: string): BlockNode => withNewIds(PATTERN_MAP[id].build());

const px = (id: number, w = 1400, h = 900) =>
  `https://images.pexels.com/photos/${id}/pexels-photo-${id}.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=${w}&h=${h}`;

const gallery = (ids: number[]): GalleryImage[] => ids.map((id) => ({ url: px(id, 1400, 900) }));

function mk(type: string, props: Record<string, any> = {}, styles: Record<string, any> = {}, children?: BlockNode[]): BlockNode {
  const n = createBlock(type, props);
  n.styles = { ...(n.styles ?? {}), ...styles };
  if (children) n.children = children;
  return n;
}

const section = (children: BlockNode[], styles: Record<string, any> = {}): BlockNode =>
  mk("section", {}, { paddingTop: 80, paddingBottom: 80, maxWidth: 1240, ...styles }, children);

const cols = (gap: number, children: BlockNode[], styles: Record<string, any> = {}): BlockNode =>
  mk("columns", { gap, verticalAlign: "top", stackMobile: true }, styles, children);

const col = (width: number, children: BlockNode[]): BlockNode => mk("column", { width }, {}, children);

const baseSettings = (over: Partial<PageSettings> = {}): PageSettings => ({
  accentColor: "#FF6B3D",
  bodyBackground: "#FFFFFF",
  contentWidth: 1240,
  fontFamily: "'Inter', system-ui, sans-serif",
  ...over,
});

/* --------------------------------- agents --------------------------------- */

const AGENTS = [
  {
    name: "Sofia Marchetti",
    slug: "sofia-marchetti",
    role: "Head of Sales",
    photo: px(30781748, 800, 1000),
    email: "sofia@meridianestates.com",
    phone: "+1 (512) 555-0142",
    license: "RE-4482910",
    bio: "Fifteen years selling family homes across Austin and Denver. Sofia leads our sales team and handles every valuation over $2M personally.",
    specialties: ["Luxury homes", "First-time buyers", "Relocation"],
    featured: true,
    sortOrder: 1,
  },
  {
    name: "Daniel Okafor",
    slug: "daniel-okafor",
    role: "Senior Property Agent",
    photo: px(7937216, 800, 1000),
    email: "daniel@meridianestates.com",
    phone: "+1 (512) 555-0177",
    license: "RE-3391047",
    bio: "Daniel knows every street in the hill country. He has closed 180+ transactions and still answers his own phone on Sundays.",
    specialties: ["Investment", "Land", "New developments"],
    featured: true,
    sortOrder: 2,
  },
  {
    name: "Amara Whitfield",
    slug: "amara-whitfield",
    role: "Lettings Director",
    photo: px(7414901, 800, 1000),
    email: "amara@meridianestates.com",
    phone: "+1 (305) 555-0119",
    license: "RE-7720183",
    bio: "Runs our rental book of 240 homes. Amara is the person to call if you want a tenant in place within three weeks.",
    specialties: ["Rentals", "Property management", "Waterfront"],
    featured: false,
    sortOrder: 3,
  },
  {
    name: "Lucas Ferreira",
    slug: "lucas-ferreira",
    role: "New Homes Specialist",
    photo: px(7578850, 800, 1000),
    email: "lucas@meridianestates.com",
    phone: "+1 (206) 555-0165",
    license: "RE-5518820",
    bio: "Former site manager turned agent. Lucas sells off-plan developments and can read a floor plan faster than anyone we know.",
    specialties: ["New developments", "Commercial", "Investment"],
    featured: false,
    sortOrder: 4,
  },
];

/* ------------------------------- properties -------------------------------- */

type SeedProperty = {
  title: string;
  slug: string;
  description: string;
  price: number;
  listingType: "sale" | "rent";
  status: string;
  propertyType: string;
  bedrooms: number;
  bathrooms: number;
  area: number;
  lotSize?: number;
  yearBuilt?: number;
  garage: number;
  address: string;
  city: string;
  region: string;
  postalCode: string;
  lat: number;
  lng: number;
  cover: number;
  images: number[];
  amenities: string[];
  agent: number;
  featured?: boolean;
  floorPlans?: { name: string; url: string; area: number; beds: number; baths: number }[];
};

const PROPS: SeedProperty[] = [
  {
    title: "Hillcrest Modern Villa",
    slug: "hillcrest-modern-villa",
    description:
      "A five-bedroom villa cut into the hillside, with floor-to-ceiling glass on every living space and a 15-metre lap pool that catches the sunset.\n\nThe ground floor is one continuous room — kitchen, dining and lounge opening onto the terrace. Upstairs, the principal suite has a private balcony, a walk-in dressing room and a bathroom in honed limestone.\n\nBuilt in 2021 to a passive-house standard, with solar, battery storage and a three-car garage.",
    price: 2450000,
    listingType: "sale",
    status: "available",
    propertyType: "villa",
    bedrooms: 5,
    bathrooms: 5,
    area: 4820,
    lotSize: 11200,
    yearBuilt: 2021,
    garage: 3,
    address: "412 Hillcrest Ridge",
    city: "Austin",
    region: "TX",
    postalCode: "78746",
    lat: 30.2672,
    lng: -97.7431,
    cover: 8134821,
    images: [8089172, 8082197, 6636314, 7587311],
    amenities: ["Swimming pool", "Smart home", "Solar panels", "EV charger", "Home office", "Wine cellar", "City view", "Air conditioning", "Private garden"],
    agent: 1,
    featured: true,
    floorPlans: [
      { name: "Ground floor", url: px(8089172, 1200, 900), area: 2600, beds: 1, baths: 2 },
      { name: "First floor", url: px(7587311, 1200, 900), area: 2220, beds: 4, baths: 3 },
    ],
  },
  {
    title: "Glass House in the Pines",
    slug: "glass-house-in-the-pines",
    description:
      "Set back from the road behind a screen of pine trees, this four-bedroom house is all timber, glass and quiet detail.\n\nA double-height living space anchors the plan, with a suspended steel fireplace and sliding doors that open the whole façade to the deck.",
    price: 1875000,
    listingType: "sale",
    status: "available",
    propertyType: "house",
    bedrooms: 4,
    bathrooms: 3,
    area: 3600,
    lotSize: 18400,
    yearBuilt: 2018,
    garage: 2,
    address: "88 Pine Hollow Road",
    city: "Denver",
    region: "CO",
    postalCode: "80206",
    lat: 39.7392,
    lng: -104.9903,
    cover: 7598375,
    images: [7046002, 7533848, 6480206],
    amenities: ["Fireplace", "Private garden", "Heating", "Home office", "Mountain view", "Garage", "Storage"],
    agent: 2,
    featured: true,
  },
  {
    title: "Riverside Loft Apartment",
    slug: "riverside-loft-apartment",
    description:
      "A two-bedroom loft in a converted warehouse, five minutes from the water. Original brick, steel windows and a mezzanine study.\n\nFurnished to a high standard and available for a twelve-month let from the first of next month.",
    price: 3400,
    listingType: "rent",
    status: "available",
    propertyType: "apartment",
    bedrooms: 2,
    bathrooms: 2,
    area: 1180,
    yearBuilt: 1998,
    garage: 1,
    address: "Unit 7, 220 Riverside Walk",
    city: "Miami",
    region: "FL",
    postalCode: "33130",
    lat: 25.7617,
    lng: -80.1918,
    cover: 7214456,
    images: [7173666, 7587743],
    amenities: ["Furnished", "Elevator", "Gym", "Concierge", "Air conditioning", "City view", "Near transit"],
    agent: 3,
  },
  {
    title: "Courtyard House with Pool",
    slug: "courtyard-house-with-pool",
    description:
      "Built around a planted courtyard, every room in this house looks onto greenery. Four bedrooms, a separate guest wing and a shaded outdoor kitchen.",
    price: 1295000,
    listingType: "sale",
    status: "available",
    propertyType: "house",
    bedrooms: 4,
    bathrooms: 3,
    area: 2940,
    lotSize: 8600,
    yearBuilt: 2016,
    garage: 2,
    address: "17 Courtyard Lane",
    city: "Austin",
    region: "TX",
    postalCode: "78704",
    lat: 30.25,
    lng: -97.76,
    cover: 7031604,
    images: [7587311, 6480206],
    amenities: ["Swimming pool", "Private garden", "Air conditioning", "Laundry room", "Pet friendly", "Near schools"],
    agent: 1,
  },
  {
    title: "Winter Lodge Retreat",
    slug: "winter-lodge-retreat",
    description:
      "A three-bedroom lodge with a stone chimney, heated floors and a mudroom built for skis. Twenty minutes from the lifts, ten from town.",
    price: 985000,
    listingType: "sale",
    status: "available",
    propertyType: "house",
    bedrooms: 3,
    bathrooms: 2,
    area: 2210,
    lotSize: 22000,
    yearBuilt: 2012,
    garage: 2,
    address: "5 Larch Lane",
    city: "Denver",
    region: "CO",
    postalCode: "80401",
    lat: 39.75,
    lng: -105.22,
    cover: 7031411,
    images: [7173666],
    amenities: ["Fireplace", "Heating", "Mountain view", "Garage", "Storage", "Pet friendly"],
    agent: 2,
  },
  {
    title: "Skyline Penthouse",
    slug: "skyline-penthouse",
    description:
      "Top-floor penthouse with a 900 sqft terrace, private elevator lobby and views across the bay. Sold with two parking spaces and a storage room.\n\nThe building has a 25-metre pool, a gym and 24-hour concierge.",
    price: 3200000,
    listingType: "sale",
    status: "available",
    propertyType: "penthouse",
    bedrooms: 3,
    bathrooms: 4,
    area: 2650,
    yearBuilt: 2022,
    garage: 2,
    address: "PH1, 900 Biscayne Boulevard",
    city: "Miami",
    region: "FL",
    postalCode: "33132",
    lat: 25.7836,
    lng: -80.1867,
    cover: 31737859,
    images: [8082197, 6636314, 7587743],
    amenities: ["Roof deck", "Swimming pool", "Gym", "Concierge", "24/7 security", "Elevator", "Sea view", "City view", "Smart home", "Air conditioning"],
    agent: 4,
    featured: true,
  },
  {
    title: "Maple Grove Family Home",
    slug: "maple-grove-family-home",
    description:
      "A four-bedroom family home on a quiet cul-de-sac, with a big kitchen, a playroom and a flat garden backing onto greenbelt.",
    price: 749000,
    listingType: "sale",
    status: "available",
    propertyType: "house",
    bedrooms: 4,
    bathrooms: 3,
    area: 2480,
    lotSize: 7400,
    yearBuilt: 2008,
    garage: 2,
    address: "18 Maple Grove",
    city: "Seattle",
    region: "WA",
    postalCode: "98115",
    lat: 47.6815,
    lng: -122.2906,
    cover: 8082328,
    images: [7533848, 7046002],
    amenities: ["Private garden", "Heating", "Laundry room", "Near schools", "Garage", "Pet friendly"],
    agent: 3,
  },
  {
    title: "Garden Studio Apartment",
    slug: "garden-studio-apartment",
    description:
      "A bright one-bedroom with its own patio and shared garden, two blocks from the light rail. Rent includes water and building wifi.",
    price: 1950,
    listingType: "rent",
    status: "available",
    propertyType: "apartment",
    bedrooms: 1,
    bathrooms: 1,
    area: 640,
    yearBuilt: 2015,
    garage: 0,
    address: "3B, 44 Fern Street",
    city: "Seattle",
    region: "WA",
    postalCode: "98122",
    lat: 47.6205,
    lng: -122.31,
    cover: 7587743,
    images: [6480206],
    amenities: ["Furnished", "Private garden", "Pet friendly", "Near transit", "Laundry room"],
    agent: 4,
  },
  {
    title: "Modern Suburban Mansion",
    slug: "modern-suburban mansion",
    description:
      "Five bedrooms, a home cinema, a gym and a heated driveway. Offered for the first time since it was built.",
    price: 2150000,
    listingType: "sale",
    status: "under-offer",
    propertyType: "villa",
    bedrooms: 5,
    bathrooms: 4,
    area: 4120,
    lotSize: 13500,
    yearBuilt: 2019,
    garage: 3,
    address: "2 Stonefield Terrace",
    city: "Austin",
    region: "TX",
    postalCode: "78750",
    lat: 30.42,
    lng: -97.82,
    cover: 7031412,
    images: [8089172, 7173666],
    amenities: ["Swimming pool", "Smart home", "Gym", "Home office", "Garage", "EV charger", "Sauna", "Gated community"],
    agent: 1,
  },
  {
    title: "Stone & Timber Cottage",
    slug: "stone-and-timber-cottage",
    description:
      "A three-bedroom cottage with exposed stone walls, a new kitchen and a south-facing garden. Recently sold — kept here as a record.",
    price: 615000,
    listingType: "sale",
    status: "sold",
    propertyType: "house",
    bedrooms: 3,
    bathrooms: 2,
    area: 1760,
    lotSize: 6200,
    yearBuilt: 1994,
    garage: 1,
    address: "9 Quarry Lane",
    city: "Denver",
    region: "CO",
    postalCode: "80211",
    lat: 39.762,
    lng: -105.01,
    cover: 7031405,
    images: [7587311],
    amenities: ["Fireplace", "Private garden", "Heating", "Garage"],
    agent: 2,
  },
  {
    title: "Lakeside Estate with Guest House",
    slug: "lakeside-estate",
    description:
      "Six acres of lakeshore with a main house, a guest cabin and a private dock. The water frontage alone is 180 feet.",
    price: 2890000,
    listingType: "sale",
    status: "available",
    propertyType: "villa",
    bedrooms: 6,
    bathrooms: 5,
    area: 5240,
    lotSize: 261360,
    yearBuilt: 2014,
    garage: 4,
    address: "1 Lakeshore Drive",
    city: "Miami",
    region: "FL",
    postalCode: "33167",
    lat: 25.87,
    lng: -80.22,
    cover: 7031407,
    images: [6636314, 8082197, 7533848],
    amenities: ["Beachfront", "Swimming pool", "Private garden", "Sauna", "Wine cellar", "Garage", "Gated community", "Sea view"],
    agent: 1,
    featured: true,
  },
  {
    title: "Forest Cabin Hideaway",
    slug: "forest-cabin-hideaway",
    description:
      "A two-bedroom cabin on three wooded acres, rented fully furnished. Minimum six-month term.",
    price: 2600,
    listingType: "rent",
    status: "rented",
    propertyType: "house",
    bedrooms: 2,
    bathrooms: 1,
    area: 1120,
    lotSize: 130680,
    yearBuilt: 2005,
    garage: 0,
    address: "Cabin 4, Elk Creek Road",
    city: "Seattle",
    region: "WA",
    postalCode: "98022",
    lat: 47.31,
    lng: -122.02,
    cover: 7031408,
    images: [7173666],
    amenities: ["Furnished", "Fireplace", "Mountain view", "Pet friendly", "Private garden"],
    agent: 3,
  },
];

/* ---------------------------------- pages ---------------------------------- */

const NAVBAR = () =>
  mk(
    "navbar",
    {
      logoText: "Meridian Estates",
      logoMark: "◈",
      links: [
        { label: "Buy", href: "/properties?listingType=sale" },
        { label: "Rent", href: "/properties?listingType=rent" },
        { label: "Neighbourhoods", href: "/neighborhoods" },
        { label: "Agents", href: "/agents" },
        { label: "Sell with us", href: "/sell" },
      ],
      ctaLabel: "Book a valuation",
      ctaHref: "/sell#enquiry",
      sticky: false,
    },
    { background: "#FFFFFF", paddingTop: 16, paddingBottom: 16 },
  );

const FOOTER = () =>
  mk("footer", {
    logoText: "Meridian Estates",
    blurb: "An independent estate agency covering Austin, Denver, Miami and Seattle. Sales, lettings and new homes since 2009.",
    col1Title: "Buy & rent",
    col1Links: "All listings\nFor sale\nFor rent\nNew developments\nSold archive",
    col2Title: "Agency",
    col2Links: "About us\nOur agents\nSell with us\nNeighbourhoods\nContact",
    socials: [
      { platform: "instagram", url: "#" },
      { platform: "linkedin", url: "#" },
      { platform: "twitter", url: "#" },
    ],
    copyright: "© 2026 Meridian Estates. Licensed real estate brokers.",
  });

function homePage(): BlockNode[] {
  return [
    NAVBAR(),
    section(
      [
        cols(48, [
          col(52, [
            mk("text", { html: "Austin · Denver · Miami · Seattle" }, { fontSize: 12, fontWeight: 700, letterSpacing: 0.18, textTransform: "uppercase", textColor: "#FF6B3D", marginBottom: 18 }),
            mk("heading", { text: "Find a home worth coming back to.", level: "h1" }, { fontSize: 58, lineHeight: 1.03, letterSpacing: -0.035, fontWeight: 800 }),
            mk("text", { html: "Twelve verified listings this week, four cities, and agents who actually live on the streets they sell." }, { fontSize: 18, lineHeight: 1.7, textColor: "#4A5568", marginTop: 20, maxWidth: 520 }),
            mk("propertySearch", {
              title: "",
              subtitle: "",
              keyword: true,
              listingType: true,
              propertyType: true,
              city: true,
              beds: true,
              maxPrice: true,
              submitLabel: "Search homes",
              action: "/properties",
            }, { marginTop: 30, radius: 20, shadow: "0 18px 44px rgba(15,20,30,0.12)" }),
            mk("propertyStats", { live: true, title: "", columns: 4, items: [
              { value: "240", label: "Active listings" },
              { value: "18", label: "Avg. days on market" },
              { value: "$612k", label: "Median sale price" },
              { value: "98%", label: "List-to-sale ratio" },
            ] }, { marginTop: 40 }),
          ]),
          col(48, [
            mk("image", { src: px(8134821), alt: "Modern villa at dusk" }, { radius: 26, shadow: "0 28px 60px rgba(15,20,30,0.22)" }),
            mk("group", {}, { marginTop: -46, marginLeft: 28, marginRight: 28, radius: 20, background: "#FFFFFF", shadow: "0 18px 44px rgba(15,20,30,0.16)", paddingTop: 20, paddingBottom: 20, paddingLeft: 22, paddingRight: 22 }, [
              mk("text", { html: "<strong>New this week</strong>" }, { fontSize: 12, letterSpacing: 0.12, textTransform: "uppercase", textColor: "#FF6B3D" }),
              mk("heading", { text: "Hillcrest Modern Villa", level: "h3" }, { fontSize: 20, marginTop: 6 }),
              mk("text", { html: "5 bed · 5 bath · 4,820 sqft — $2,450,000" }, { fontSize: 14, textColor: "#5d6673", marginTop: 4 }),
            ]),
          ]),
        ]),
      ],
      { paddingTop: 72, paddingBottom: 88, background: "linear-gradient(180deg,#FFFDF8 0%,#F5F1E8 100%)" },
    ),
    section([
      mk("propertyGrid", {
        heading: "Featured properties",
        subheading: "Homes our agents would buy themselves — updated the moment something changes.",
        source: "featured",
        limit: 6,
        columns: 3,
        cardStyle: "modern",
        sort: "featured",
        showViewAll: true,
        viewAllLabel: "See all listings",
        viewAllHref: "/properties",
      }),
    ], { paddingTop: 80, paddingBottom: 80 }),
    section([
      mk("areaGuide", {
        title: "Where would you like to live?",
        subtitle: "Browse by city — each one has its own pace, price point and school run.",
        columns: 4,
        areas: [
          { name: "Austin", blurb: "Hill country villas and downtown lofts.", image: px(8148350), count: "4 listings", href: "/properties?city=Austin" },
          { name: "Denver", blurb: "Mountain views, ten minutes from town.", image: px(7519353), count: "3 listings", href: "/properties?city=Denver" },
          { name: "Miami", blurb: "Waterfront, penthouses and warm winters.", image: px(17554870), count: "3 listings", href: "/properties?city=Miami" },
          { name: "Seattle", blurb: "Family streets and greenbelt gardens.", image: px(29926504), count: "3 listings", href: "/properties?city=Seattle" },
        ],
      }),
    ], { paddingTop: 24, paddingBottom: 88 }),
    section(
      [
        mk("heading", { text: "Why sell with Meridian", level: "h2" }, { fontSize: 38, letterSpacing: -0.025, textAlign: "center" }),
        mk("text", { html: "Four things vendors tell us made the difference." }, { textAlign: "center", textColor: "#6B7686", marginTop: 10, marginBottom: 44 }),
        cols(22, [
          col(25, [mk("group", {}, {}, [mk("iconBox", { emoji: "📸", title: "Photography included", text: "Every listing is shot professionally, with drone coverage on homes over $1M." })])]),
          col(25, [mk("group", {}, {}, [mk("iconBox", { emoji: "📊", title: "Priced from data", text: "We value against live comparables, not gut feel — and show you the numbers." })])]),
          col(25, [mk("group", {}, {}, [mk("iconBox", { emoji: "🗓", title: "Viewings that fit you", text: "Booked, accompanied and reported back the same evening." })])]),
          col(25, [mk("group", {}, {}, [mk("iconBox", { emoji: "⚖️", title: "Through to closing", text: "Our conveyancing desk chases the paperwork so nothing stalls." })])]),
        ]),
      ],
      { paddingTop: 88, paddingBottom: 88, background: "#F7F5F1" },
    ),
    section([
      mk("agentGrid", { heading: "Meet the team", subheading: "Local specialists — no call centres, no hand-offs.", source: "all", limit: 4, columns: 4, agents: undefined }),
    ], { paddingTop: 80, paddingBottom: 80 }),
    section(
      [
        mk("heading", { text: "What our clients say", level: "h2" }, { fontSize: 36, textAlign: "center", letterSpacing: -0.02 }),
        cols(22, [
          col(33.33, [mk("group", {}, {}, [mk("testimonial", { quote: "They sold our house in nine days, above asking, and handled every phone call themselves.", name: "Rachel & Tom Boyd", role: "Sold in Austin", rating: 5 })])]),
          col(33.33, [mk("group", {}, {}, [mk("testimonial", { quote: "As a first-time buyer I had a hundred questions. Nobody ever made me feel like a nuisance.", name: "Priya Raman", role: "Bought in Seattle", rating: 5 })])]),
          col(33.33, [mk("group", {}, {}, [mk("testimonial", { quote: "Our lettings portfolio has doubled with them. Empty periods went from six weeks to ten days.", name: "Marcus Feld", role: "Landlord, Miami", rating: 5 })])]),
        ], { marginTop: 40 }),
      ],
      { paddingTop: 88, paddingBottom: 88, background: "#FFFFFF" },
    ),
    section([
      mk("cta", {
        eyebrow: "Thinking of selling?",
        heading: "Get a free valuation in 24 hours",
        text: "Tell us about your home and one of our local agents will come back with a realistic price, a marketing plan and what it would cost.",
        primaryLabel: "Book a valuation",
        primaryHref: "/sell#enquiry",
        secondaryLabel: "Browse listings",
        secondaryHref: "/properties",
      }),
    ], { paddingTop: 72, paddingBottom: 72 }),
    section(
      [
        cols(40, [
          col(44, [
            mk("heading", { text: "Visit the office", level: "h2" }, { fontSize: 36, letterSpacing: -0.02 }),
            mk("text", { html: "214 Congress Avenue, Suite 600<br/>Austin, TX 78701<br/>hello@meridianestates.com<br/>+1 (512) 555-0100" }, { textColor: "#6B7686", marginTop: 16, lineHeight: 1.9 }),
            mk("text", { html: "Monday–Friday 9am–6:30pm<br/>Saturday 10am–4pm" }, { textColor: "#6B7686", marginTop: 14, fontSize: 14 }),
            mk("socialIcons", { size: 40, items: [
              { platform: "instagram", url: "#" },
              { platform: "linkedin", url: "#" },
              { platform: "twitter", url: "#" },
            ] }, { marginTop: 24 }),
          ]),
          col(56, [mk("group", {}, {}, [mk("contactAgent", { title: "Talk to an agent", subtitle: "Buying, selling or renting — tell us where you are and we'll take it from there.", enquiryTypes: true, phone: true, submitLabel: "Send message", id: "contact" })])]),
        ]),
      ],
      { paddingTop: 88, paddingBottom: 88, background: "#F5F1E8" },
    ),
    FOOTER(),
  ];
}

function aboutPage(): BlockNode[] {
  return [
    NAVBAR(),
    section([
      mk("text", { html: "Independent since 2009" }, { textAlign: "center", fontSize: 12, letterSpacing: 0.18, textTransform: "uppercase", fontWeight: 700, textColor: "#FF6B3D" }),
      mk("heading", { text: "An estate agency run like a design studio", level: "h1" }, { textAlign: "center", fontSize: 56, lineHeight: 1.04, letterSpacing: -0.035, maxWidth: 900, marginTop: 16 }),
      mk("text", { html: "Small teams, senior people, and a marketing standard most agencies only promise. We sell fewer homes than the big franchises — deliberately." }, { textAlign: "center", fontSize: 19, lineHeight: 1.7, textColor: "#4A5568", maxWidth: 680, marginTop: 22 }),
      mk("image", { src: px(8148350), alt: "Neighbourhood from above" }, { marginTop: 52, radius: 24, shadow: "0 28px 60px rgba(15,20,30,0.2)", maxWidth: 1040 }),
    ], { paddingTop: 92, paddingBottom: 88, background: "linear-gradient(180deg,#FFFDF8 0%,#F5F1E8 100%)" }),
    section([
      cols(48, [
        col(50, [
          mk("heading", { text: "How we work", level: "h2" }, { fontSize: 36, letterSpacing: -0.02 }),
          mk("text", { html: "One agent from valuation to keys. You will never be passed to a junior, and you will always know what is happening." }, { textColor: "#4A5568", marginTop: 14, lineHeight: 1.75 }),
          mk("list", { marker: "check", gap: 12, items: [
            { text: "Valuation with live comparables, in writing" },
            { text: "Professional photography, floor plans and drone footage" },
            { text: "Weekly feedback reports after every viewing" },
            { text: "Conveyancing desk that chases the chain" },
          ] }, { marginTop: 22 }),
        ]),
        col(50, [mk("image", { src: px(6224), alt: "Team at work" }, { radius: 24 })]),
      ]),
    ], { paddingTop: 88, paddingBottom: 88 }),
    section([
      mk("propertyStats", { live: false, title: "", columns: 4, items: [
        { value: "1,240", label: "Homes sold" },
        { value: "17 yrs", label: "Trading" },
        { value: "4", label: "Cities" },
        { value: "98%", label: "Would recommend" },
      ] }),
    ], { paddingTop: 56, paddingBottom: 56, maxWidth: 1160, background: "linear-gradient(135deg,#101317 0%,#2A3340 100%)", textColor: "#FFFFFF" }),
    section([mk("agentGrid", { heading: "The team", subheading: "Nine agents across four cities.", source: "all", limit: 8, columns: 4 })], { paddingTop: 88, paddingBottom: 88 }),
    section([mk("cta", { eyebrow: "Come and meet us", heading: "Book a coffee at the office", text: "Bring your questions and your floor plan. We'll bring the honest answer.", primaryLabel: "Contact the team", primaryHref: "/#contact", secondaryLabel: "See our listings", secondaryHref: "/properties" })], { paddingTop: 72, paddingBottom: 72 }),
    FOOTER(),
  ];
}

function sellPage(): BlockNode[] {
  return [
    NAVBAR(),
    section([
      cols(48, [
        col(52, [
          mk("text", { html: "Sell with us" }, { fontSize: 12, letterSpacing: 0.18, textTransform: "uppercase", fontWeight: 700, textColor: "#FF6B3D" }),
          mk("heading", { text: "A free valuation, with the numbers to back it up.", level: "h1" }, { fontSize: 52, lineHeight: 1.05, letterSpacing: -0.03, marginTop: 14 }),
          mk("text", { html: "We'll visit, measure, photograph a sample and come back within 24 hours with a written price, a marketing plan and a clear fee." }, { fontSize: 18, lineHeight: 1.7, textColor: "#4A5568", marginTop: 18 }),
          mk("list", { marker: "check", gap: 12, items: [
            { text: "No obligation, no pressure" },
            { text: "Comparable sales from the last 90 days" },
            { text: "Fixed fee agreed up front — 1.5% typical" },
          ] }, { marginTop: 24 }),
        ]),
        col(48, [
          mk("group", { }, { radius: 24, shadow: "0 24px 60px rgba(15,20,30,0.16)" }, [
            mk("contactAgent", { title: "Request your valuation", subtitle: "Tell us a little about the property and we'll be in touch today.", enquiryTypes: true, phone: true, submitLabel: "Request valuation", id: "enquiry" }, { background: "transparent", shadow: "", paddingTop: 0, paddingBottom: 0, paddingLeft: 0, paddingRight: 0 }),
          ]),
        ]),
      ]),
    ], { paddingTop: 84, paddingBottom: 84, background: "linear-gradient(180deg,#FFFDF8 0%,#F5F1E8 100%)" }),
    section([
      mk("heading", { text: "What happens next", level: "h2" }, { fontSize: 36, letterSpacing: -0.02, textAlign: "center" }),
      cols(24, [
        col(33.33, [mk("group", {}, {}, [mk("icon", { emoji: "01", size: 30 }, { textColor: "#FF6B3D", marginBottom: 10 }), mk("heading", { text: "We visit", level: "h3" }, { fontSize: 19 }), mk("text", { html: "Forty-five minutes to measure, photograph and ask the awkward questions about the boiler." }, { fontSize: 14.5, textColor: "#5d6673", marginTop: 8 })])]),
        col(33.33, [mk("group", {}, {}, [mk("icon", { emoji: "02", size: 30 }, { textColor: "#FF6B3D", marginBottom: 10 }), mk("heading", { text: "You get the plan", level: "h3" }, { fontSize: 19 }), mk("text", { html: "A written price range, the marketing schedule, and exactly what we charge." }, { fontSize: 14.5, textColor: "#5d6673", marginTop: 8 })])]),
        col(33.33, [mk("group", {}, {}, [mk("icon", { emoji: "03", size: 30 }, { textColor: "#FF6B3D", marginBottom: 10 }), mk("heading", { text: "We go live", level: "h3" }, { fontSize: 19 }), mk("text", { html: "Photography, floor plans and listing pages published within five working days." }, { fontSize: 14.5, textColor: "#5d6673", marginTop: 8 })])]),
      ], { marginTop: 40 }),
    ], { paddingTop: 80, paddingBottom: 80 }),
    section([
      mk("propertyGrid", { heading: "Recently sold by us", subheading: "A sample of what has gone through the books lately.", source: "all", limit: 3, columns: 3, cardStyle: "modern", sort: "newest", showViewAll: false }),
    ], { paddingTop: 24, paddingBottom: 80 }),
    section([
      mk("mortgageCalculator", { title: "Buying as well as selling?", price: 850000, downPayment: 20, rate: 5.4, years: "30", currency: "USD", note: "Indicative only — we can introduce you to a whole-of-market broker." }),
    ], { paddingTop: 24, paddingBottom: 80, maxWidth: 720 }),
    FOOTER(),
  ];
}

function neighborhoodsPage(): BlockNode[] {
  return [
    NAVBAR(),
    section([
      mk("heading", { text: "Neighbourhood guides", level: "h1" }, { fontSize: 52, letterSpacing: -0.03, textAlign: "center" }),
      mk("text", { html: "What the streets are actually like — schools, commute, coffee and the price you'll pay." }, { textAlign: "center", fontSize: 18, textColor: "#4A5568", marginTop: 16, maxWidth: 620 }),
      mk("areaGuide", {
        title: "",
        subtitle: "",
        columns: 4,
        areas: [
          { name: "Austin", blurb: "Hill country villas, downtown lofts and the best breakfast tacos in the country.", image: px(8148350), count: "4 listings", href: "/properties?city=Austin" },
          { name: "Denver", blurb: "High altitude, higher ceilings. Lodges, cottages and modern family homes.", image: px(7519353), count: "3 listings", href: "/properties?city=Denver" },
          { name: "Miami", blurb: "Waterfront penthouses, warm winters and a lettings market that never sleeps.", image: px(17554870), count: "3 listings", href: "/properties?city=Miami" },
          { name: "Seattle", blurb: "Greenbelt gardens, tech money and rain you stop noticing after a month.", image: px(29926504), count: "3 listings", href: "/properties?city=Seattle" },
        ],
      }, { marginTop: 48 }),
    ], { paddingTop: 88, paddingBottom: 40 }),
    section([mk("propertyGrid", { heading: "All listings", subheading: "Everything currently on the books.", source: "all", limit: 12, columns: 3, sort: "newest", showViewAll: true, viewAllLabel: "Refine your search", viewAllHref: "/properties" })], { paddingTop: 40, paddingBottom: 88 }),
    FOOTER(),
  ];
}

function contactPage(): BlockNode[] {
  return [
    NAVBAR(),
    section([
      cols(40, [
        col(44, [
          mk("heading", { text: "Talk to Meridian", level: "h1" }, { fontSize: 48, letterSpacing: -0.03 }),
          mk("text", { html: "214 Congress Avenue, Suite 600<br/>Austin, TX 78701" }, { textColor: "#4A5568", marginTop: 18, lineHeight: 1.9, fontSize: 16 }),
          mk("text", { html: "hello@meridianestates.com<br/>+1 (512) 555-0100" }, { textColor: "#4A5568", marginTop: 8, lineHeight: 1.9, fontSize: 16 }),
          mk("map", { address: "214 Congress Avenue, Austin, TX", height: 300, zoom: 15 }, { marginTop: 24, radius: 20 }),
        ]),
        col(56, [mk("group", {}, { radius: 24, shadow: "0 20px 50px rgba(15,20,30,0.12)" }, [mk("contactAgent", { title: "Send us a message", subtitle: "We reply to everything within one working day.", enquiryTypes: true, phone: true, submitLabel: "Send message", id: "enquiry" }, { background: "transparent", shadow: "", paddingTop: 0, paddingBottom: 0, paddingLeft: 0, paddingRight: 0 })])]),
      ]),
    ], { paddingTop: 88, paddingBottom: 88 }),
    FOOTER(),
  ];
}

export const SEED_MEDIA = [
  { url: px(8134821), name: "villa-exterior.jpg", source: "stock" },
  { url: px(7598375), name: "glass-house-pines.jpg", source: "stock" },
  { url: px(7031604), name: "courtyard-house.jpg", source: "stock" },
  { url: px(8082328), name: "family-home-lawn.jpg", source: "stock" },
  { url: px(7031411), name: "winter-lodge.jpg", source: "stock" },
  { url: px(31737859), name: "penthouse-night.jpg", source: "stock" },
  { url: px(8089172), name: "living-room-interior.jpg", source: "stock" },
  { url: px(8082197), name: "kitchen-interior.jpg", source: "stock" },
  { url: px(6636314), name: "apartment-lounge.jpg", source: "stock" },
  { url: px(7214456), name: "loft-interior.jpg", source: "stock" },
  { url: px(7414901), name: "agent-amara.jpg", source: "stock" },
  { url: px(7937216), name: "agent-daniel.jpg", source: "stock" },
];

export async function ensureSeed() {
  const existing = await db.execute(sql`select count(*)::int as count from pages`);
  const rows: any = (existing as any).rows ?? existing;
  const count = Array.isArray(rows) ? Number(rows[0]?.count ?? 0) : 0;
  if (count > 0) return false;

  const now = new Date();

  const agentRows = await db.insert(agents).values(AGENTS.map((a) => ({ ...a, published: true }))).returning();
  const agentId = (slug: string) => agentRows.find((a) => a.slug === slug)?.id ?? null;
  const agentSlugByIndex = [
    "sofia-marchetti",
    "daniel-okafor",
    "amara-whitfield",
    "lucas-ferreira",
  ];

  await db.insert(properties).values(
    PROPS.map((p) => ({
      title: p.title,
      slug: p.slug,
      description: p.description,
      price: p.price,
      currency: "USD",
      priceOnRequest: false,
      listingType: p.listingType,
      status: p.status,
      propertyType: p.propertyType,
      bedrooms: p.bedrooms,
      bathrooms: p.bathrooms,
      area: p.area,
      areaUnit: "sqft",
      lotSize: p.lotSize ?? null,
      yearBuilt: p.yearBuilt ?? null,
      garage: p.garage,
      address: p.address,
      city: p.city,
      region: p.region,
      postalCode: p.postalCode,
      country: "United States",
      lat: p.lat,
      lng: p.lng,
      coverImage: px(p.cover),
      images: gallery(p.images),
      amenities: p.amenities,
      floorPlans: p.floorPlans ?? [],
      videoTour: null,
      agentId: agentId(agentSlugByIndex[(p.agent ?? 1) - 1]),
      featured: !!p.featured,
      published: true,
      views: Math.floor(Math.random() * 240) + 20,
      seoTitle: `${p.title} — ${p.city} | Meridian Estates`,
      seoDescription: p.description.split("\n")[0].slice(0, 155),
      publishedAt: now,
    })),
  );

  await db.insert(pages).values([
    {
      title: "Home",
      slug: "home",
      status: "published",
      blocks: homePage(),
      settings: baseSettings({
        seoTitle: "Meridian Estates — homes for sale and rent in Austin, Denver, Miami & Seattle",
        seoDescription: "An independent estate agency. Browse verified listings, meet the agents and book a free valuation.",
        ogImage: px(8134821),
      }),
      publishedAt: now,
    },
    {
      title: "About",
      slug: "about",
      status: "published",
      blocks: aboutPage(),
      settings: baseSettings({ seoTitle: "About Meridian Estates", seoDescription: "Independent since 2009. Small teams, senior people." }),
      publishedAt: now,
    },
    {
      title: "Sell with us",
      slug: "sell",
      status: "published",
      blocks: sellPage(),
      settings: baseSettings({ seoTitle: "Sell your home — free valuation | Meridian Estates", seoDescription: "A written valuation with live comparables within 24 hours." }),
      publishedAt: now,
    },
    {
      title: "Neighbourhoods",
      slug: "neighborhoods",
      status: "published",
      blocks: neighborhoodsPage(),
      settings: baseSettings({ seoTitle: "Neighbourhood guides | Meridian Estates" }),
      publishedAt: now,
    },
    {
      title: "Contact",
      slug: "contact",
      status: "published",
      blocks: contactPage(),
      settings: baseSettings({ seoTitle: "Contact Meridian Estates" }),
      publishedAt: now,
    },
  ]);

  await db.insert(mediaItems).values(SEED_MEDIA.map((m) => ({ url: m.url, name: m.name, source: m.source, mime: "image/jpeg" })));

  return true;
}

export const STARTERS: { id: string; label: string; build: () => BlockNode[] }[] = [
  { id: "blank", label: "Blank page", build: () => [] },
  {
    id: "agency-home",
    label: "Agency home page",
    build: () => [NAVBAR(), pattern("hero-split"), pattern("feature-grid"), pattern("cta-band"), FOOTER()],
  },
  { id: "home", label: "Full listings home", build: homePage },
  {
    id: "listings",
    label: "Listings showcase",
    build: () => [
      NAVBAR(),
      section([mk("propertySearch", { title: "Find your next home", subtitle: "Search every listing we represent.", keyword: true, listingType: true, propertyType: true, city: true, beds: true, maxPrice: true, submitLabel: "Search homes", action: "/properties" }, { radius: 22 })], { paddingTop: 72, paddingBottom: 32 }),
      section([mk("propertyGrid", { heading: "Latest listings", subheading: "New on the market this week.", source: "latest", limit: 9, columns: 3, sort: "newest", showViewAll: true, viewAllLabel: "See everything", viewAllHref: "/properties" })], { paddingTop: 32, paddingBottom: 80 }),
      section([mk("areaGuide", { title: "Browse by city", subtitle: "", columns: 4, areas: [
        { name: "Austin", blurb: "Hill country and downtown.", image: px(8148350), count: "", href: "/properties?city=Austin" },
        { name: "Denver", blurb: "Mountain views.", image: px(7519353), count: "", href: "/properties?city=Denver" },
        { name: "Miami", blurb: "Waterfront living.", image: px(17554870), count: "", href: "/properties?city=Miami" },
        { name: "Seattle", blurb: "Family streets.", image: px(29926504), count: "", href: "/properties?city=Seattle" },
      ] })], { paddingTop: 24, paddingBottom: 80 }),
      FOOTER(),
    ],
  },
  { id: "sell", label: "Sell / valuation page", build: sellPage },
  { id: "about", label: "About the agency", build: aboutPage },
  { id: "neighborhoods", label: "Neighbourhood guide", build: neighborhoodsPage },
  { id: "contact", label: "Contact page", build: contactPage },
];
