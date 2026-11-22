import {
  pgTable,
  serial,
  text,
  integer,
  boolean,
  timestamp,
  jsonb,
} from "drizzle-orm/pg-core";
import type { PageBlock, PageSettings } from "@/lib/blocks";
import { DEFAULT_PAGE_SETTINGS } from "@/lib/blocks";

export const pages = pgTable("pages", {
  id: serial("id").primaryKey(),
  title: text("title").notNull(),
  slug: text("slug").notNull().unique(),
  status: text("status").notNull().default("draft"), // 'draft' | 'published'
  excerpt: text("excerpt").notNull().default(""),
  seoTitle: text("seo_title").notNull().default(""),
  seoDescription: text("seo_description").notNull().default(""),
  featuredImage: text("featured_image").notNull().default(""),
  blocks: jsonb("blocks").$type<PageBlock[]>().notNull().default([]),
  pageSettings: jsonb("page_settings")
    .$type<PageSettings>()
    .notNull()
    .default(DEFAULT_PAGE_SETTINGS),
  publishedAt: timestamp("published_at"),
  createdAt: timestamp("created_at").defaultNow().notNull(),
  updatedAt: timestamp("updated_at").defaultNow().notNull(),
});

export const mediaAssets = pgTable("media_assets", {
  id: serial("id").primaryKey(),
  filename: text("filename").notNull(),
  url: text("url").notNull(),
  altText: text("alt_text").notNull().default(""),
  mimeType: text("mime_type").notNull().default("image/jpeg"),
  sizeBytes: integer("size_bytes").notNull().default(0),
  width: integer("width").notNull().default(1200),
  height: integer("height").notNull().default(800),
  createdAt: timestamp("created_at").defaultNow().notNull(),
});

export const pageRevisions = pgTable("page_revisions", {
  id: serial("id").primaryKey(),
  pageId: integer("page_id")
    .notNull()
    .references(() => pages.id, { onDelete: "cascade" }),
  title: text("title").notNull(),
  blocks: jsonb("blocks").$type<PageBlock[]>().notNull().default([]),
  pageSettings: jsonb("page_settings")
    .$type<PageSettings>()
    .notNull()
    .default(DEFAULT_PAGE_SETTINGS),
  note: text("note").notNull().default("Saved snapshot"),
  createdAt: timestamp("created_at").defaultNow().notNull(),
});

export const agents = pgTable("agents", {
  id: serial("id").primaryKey(),
  name: text("name").notNull(),
  role: text("role").notNull().default("Senior Real Estate Advisor"),
  email: text("email").notNull().default(""),
  phone: text("phone").notNull().default(""),
  photoUrl: text("photo_url").notNull().default(""),
  bio: text("bio").notNull().default(""),
  licenseNumber: text("license_number").notNull().default(""),
  specialties: text("specialties").notNull().default("Luxury Homes, Waterfront"),
  salesVolume: text("sales_volume").notNull().default("$120M+"),
  activeListings: integer("active_listings").notNull().default(6),
  createdAt: timestamp("created_at").defaultNow().notNull(),
});

export const properties = pgTable("properties", {
  id: serial("id").primaryKey(),
  title: text("title").notNull(),
  slug: text("slug").notNull().unique(),
  status: text("status").notNull().default("For Sale"), // 'For Sale' | 'For Rent' | 'Pending' | 'Sold'
  propertyType: text("property_type").notNull().default("Villa"), // 'Villa' | 'Penthouse' | 'Single Family' | 'Condo' | 'Estate' | 'Commercial'
  price: integer("price").notNull().default(1250000),
  priceLabel: text("price_label").notNull().default("$1,250,000"),
  bedrooms: integer("bedrooms").notNull().default(4),
  bathrooms: integer("bathrooms").notNull().default(4),
  sqft: integer("sqft").notNull().default(3800),
  lotSize: text("lot_size").notNull().default("0.45 Acres"),
  yearBuilt: integer("year_built").notNull().default(2024),
  address: text("address").notNull().default(""),
  city: text("city").notNull().default("Beverly Hills, CA"),
  neighborhood: text("neighborhood").notNull().default("Trousdale Estates"),
  description: text("description").notNull().default(""),
  featuredImage: text("featured_image").notNull().default("/media/re-luxury-villa.jpg"),
  gallery: jsonb("gallery").$type<string[]>().notNull().default([]),
  amenities: jsonb("amenities").$type<string[]>().notNull().default([]),
  agentId: integer("agent_id").references(() => agents.id, { onDelete: "set null" }),
  featured: boolean("featured").notNull().default(false),
  createdAt: timestamp("created_at").defaultNow().notNull(),
  updatedAt: timestamp("updated_at").defaultNow().notNull(),
});

export const inquiries = pgTable("inquiries", {
  id: serial("id").primaryKey(),
  name: text("name").notNull(),
  email: text("email").notNull(),
  phone: text("phone").notNull().default(""),
  inquiryType: text("inquiry_type").notNull().default("Schedule Tour"), // 'Schedule Tour' | 'Property Inquiry' | 'Home Valuation' | 'General Contact'
  tourMode: text("tour_mode").notNull().default("In-Person"), // 'In-Person' | 'Virtual Video'
  propertyTitle: text("property_title").notNull().default(""),
  preferredDate: text("preferred_date").notNull().default(""),
  message: text("message").notNull().default(""),
  status: text("status").notNull().default("new"), // 'new' | 'contacted' | 'scheduled' | 'closed'
  pageSlug: text("page_slug").notNull().default(""),
  createdAt: timestamp("created_at").defaultNow().notNull(),
});

export type PageRow = typeof pages.$inferSelect;
export type MediaAssetRow = typeof mediaAssets.$inferSelect;
export type PageRevisionRow = typeof pageRevisions.$inferSelect;
export type AgentRow = typeof agents.$inferSelect;
export type PropertyRow = typeof properties.$inferSelect;
export type InquiryRow = typeof inquiries.$inferSelect;
