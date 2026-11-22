/**
 * Pure, isomorphic helpers and option lists for the real-estate features.
 * Nothing in this file may import the database — it is bundled into client components.
 */

export const LISTING_TYPES = [
  { value: "sale", label: "For sale" },
  { value: "rent", label: "For rent" },
];

export const PROPERTY_TYPES = [
  { value: "house", label: "House" },
  { value: "apartment", label: "Apartment" },
  { value: "villa", label: "Villa" },
  { value: "townhouse", label: "Townhouse" },
  { value: "condo", label: "Condo" },
  { value: "penthouse", label: "Penthouse" },
  { value: "land", label: "Land" },
  { value: "commercial", label: "Commercial" },
];

export const PROPERTY_STATUSES = [
  { value: "available", label: "Available" },
  { value: "under-offer", label: "Under offer" },
  { value: "sold", label: "Sold" },
  { value: "rented", label: "Rented" },
  { value: "draft", label: "Draft" },
];

export const CURRENCIES: Record<string, string> = {
  USD: "$",
  EUR: "€",
  GBP: "£",
  AED: "AED ",
  CAD: "C$",
  AUD: "A$",
};

export const AMENITIES = [
  "Swimming pool",
  "Private garden",
  "Garage",
  "Air conditioning",
  "Heating",
  "Fireplace",
  "Balcony",
  "Terrace",
  "Gym",
  "Concierge",
  "24/7 security",
  "Smart home",
  "Solar panels",
  "EV charger",
  "Elevator",
  "Storage",
  "Laundry room",
  "Home office",
  "Wine cellar",
  "Sauna",
  "Roof deck",
  "Pet friendly",
  "Furnished",
  "Sea view",
  "City view",
  "Mountain view",
  "Beachfront",
  "Gated community",
  "Near schools",
  "Near transit",
];

export const AMENITY_ICONS: Record<string, string> = {
  "Swimming pool": "🏊",
  "Private garden": "🌳",
  Garage: "🚗",
  "Air conditioning": "❄️",
  Heating: "🔥",
  Fireplace: "🪵",
  Balcony: "🌇",
  Terrace: "🍽",
  Gym: "🏋",
  Concierge: "🛎",
  "24/7 security": "🛡",
  "Smart home": "📱",
  "Solar panels": "☀️",
  "EV charger": "🔌",
  Elevator: "🛗",
  Storage: "📦",
  "Laundry room": "🧺",
  "Home office": "💻",
  "Wine cellar": "🍷",
  Sauna: "🧖",
  "Roof deck": "🌆",
  "Pet friendly": "🐾",
  Furnished: "🛋",
  "Sea view": "🌊",
  "City view": "🏙",
  "Mountain view": "⛰",
  Beachfront: "🏖",
  "Gated community": "🚧",
  "Near schools": "🎓",
  "Near transit": "🚆",
};

export const ENQUIRY_TYPES = [
  { value: "viewing", label: "Book a viewing" },
  { value: "info", label: "Request info" },
  { value: "offer", label: "Make an offer" },
  { value: "valuation", label: "Free valuation" },
  { value: "rent", label: "Rental enquiry" },
];

export const label = (list: { value: string; label: string }[], value?: string | null) =>
  list.find((l) => l.value === value)?.label ?? value ?? "";

export function formatPrice(p: {
  price: number;
  currency: string;
  listingType: string;
  priceOnRequest?: boolean;
}) {
  if (p.priceOnRequest) return "Price on request";
  const symbol = CURRENCIES[p.currency] ?? "$";
  const n = new Intl.NumberFormat("en-US", { maximumFractionDigits: 0 }).format(p.price || 0);
  return `${symbol}${n}${p.listingType === "rent" ? "/mo" : ""}`;
}

export function formatArea(p: { area: number; areaUnit: string }) {
  if (!p.area) return "—";
  return `${new Intl.NumberFormat("en-US").format(p.area)} ${p.areaUnit || "sqft"}`;
}

export function shortAddress(p: { address?: string | null; city?: string | null; region?: string | null }) {
  return [p.address, p.city, p.region].filter(Boolean).join(", ");
}

export function px(id: number, w = 1200, h = 800) {
  return `https://images.pexels.com/photos/${id}/pexels-photo-${id}.jpeg?auto=compress&cs=tinysrgb&fit=crop&w=${w}&h=${h}`;
}
