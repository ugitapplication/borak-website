import { sql } from "drizzle-orm";
import {
  boolean,
  doublePrecision,
  integer,
  jsonb,
  pgTable,
  serial,
  text,
  timestamp,
} from "drizzle-orm/pg-core";
import type { BlockNode, FloorPlan, GalleryImage, PageSettings } from "@/lib/types";

export const pages = pgTable("pages", {
  id: serial("id").primaryKey(),
  title: text("title").notNull().default("Untitled page"),
  slug: text("slug").notNull().unique(),
  status: text("status").notNull().default("draft"),
  blocks: jsonb("blocks").$type<BlockNode[]>().notNull().default(sql`'[]'::jsonb`),
  settings: jsonb("settings")
    .$type<PageSettings>()
    .notNull()
    .default(sql`'{}'::jsonb`),
  createdAt: timestamp("created_at").notNull().defaultNow(),
  updatedAt: timestamp("updated_at").notNull().defaultNow(),
  publishedAt: timestamp("published_at"),
});

export const pageRevisions = pgTable("page_revisions", {
  id: serial("id").primaryKey(),
  pageId: integer("page_id")
    .notNull()
    .references(() => pages.id, { onDelete: "cascade" }),
  title: text("title").notNull(),
  status: text("status").notNull(),
  blocks: jsonb("blocks").$type<BlockNode[]>().notNull().default(sql`'[]'::jsonb`),
  settings: jsonb("settings")
    .$type<PageSettings>()
    .notNull()
    .default(sql`'{}'::jsonb`),
  createdAt: timestamp("created_at").notNull().defaultNow(),
});

export const mediaItems = pgTable("media_items", {
  id: serial("id").primaryKey(),
  url: text("url").notNull(),
  name: text("name").notNull(),
  mime: text("mime"),
  size: integer("size"),
  width: integer("width"),
  height: integer("height"),
  source: text("source").notNull().default("upload"),
  createdAt: timestamp("created_at").notNull().defaultNow(),
});

export const agents = pgTable("agents", {
  id: serial("id").primaryKey(),
  name: text("name").notNull(),
  slug: text("slug").notNull().unique(),
  role: text("role").notNull().default("Property Consultant"),
  photo: text("photo"),
  email: text("email"),
  phone: text("phone"),
  license: text("license"),
  bio: text("bio").notNull().default(""),
  specialties: jsonb("specialties").$type<string[]>().notNull().default(sql`'[]'::jsonb`),
  socials: jsonb("socials")
    .$type<Record<string, string>>()
    .notNull()
    .default(sql`'{}'::jsonb`),
  featured: boolean("featured").notNull().default(false),
  sortOrder: integer("sort_order").notNull().default(0),
  published: boolean("published").notNull().default(true),
  createdAt: timestamp("created_at").notNull().defaultNow(),
  updatedAt: timestamp("updated_at").notNull().defaultNow(),
});

export const properties = pgTable("properties", {
  id: serial("id").primaryKey(),
  title: text("title").notNull(),
  slug: text("slug").notNull().unique(),
  description: text("description").notNull().default(""),
  price: integer("price").notNull().default(0),
  currency: text("currency").notNull().default("USD"),
  priceOnRequest: boolean("price_on_request").notNull().default(false),
  listingType: text("listing_type").notNull().default("sale"),
  status: text("status").notNull().default("available"),
  propertyType: text("property_type").notNull().default("house"),
  bedrooms: integer("bedrooms").notNull().default(0),
  bathrooms: integer("bathrooms").notNull().default(0),
  area: integer("area").notNull().default(0),
  areaUnit: text("area_unit").notNull().default("sqft"),
  lotSize: integer("lot_size"),
  yearBuilt: integer("year_built"),
  garage: integer("garage").notNull().default(0),
  address: text("address"),
  city: text("city"),
  region: text("region"),
  postalCode: text("postal_code"),
  country: text("country").notNull().default("United States"),
  lat: doublePrecision("lat"),
  lng: doublePrecision("lng"),
  coverImage: text("cover_image"),
  images: jsonb("images").$type<GalleryImage[]>().notNull().default(sql`'[]'::jsonb`),
  amenities: jsonb("amenities").$type<string[]>().notNull().default(sql`'[]'::jsonb`),
  floorPlans: jsonb("floor_plans").$type<FloorPlan[]>().notNull().default(sql`'[]'::jsonb`),
  videoTour: text("video_tour"),
  agentId: integer("agent_id").references(() => agents.id, { onDelete: "set null" }),
  featured: boolean("featured").notNull().default(false),
  published: boolean("published").notNull().default(true),
  views: integer("views").notNull().default(0),
  seoTitle: text("seo_title"),
  seoDescription: text("seo_description"),
  createdAt: timestamp("created_at").notNull().defaultNow(),
  updatedAt: timestamp("updated_at").notNull().defaultNow(),
  publishedAt: timestamp("published_at"),
});

export const leads = pgTable("leads", {
  id: serial("id").primaryKey(),
  pageId: integer("page_id"),
  pageSlug: text("page_slug"),
  propertyId: integer("property_id"),
  propertyTitle: text("property_title"),
  enquiryType: text("enquiry_type"),
  formName: text("form_name"),
  name: text("name"),
  email: text("email"),
  phone: text("phone"),
  message: text("message"),
  status: text("status").notNull().default("new"),
  data: jsonb("data").$type<Record<string, string>>().notNull().default(sql`'{}'::jsonb`),
  createdAt: timestamp("created_at").notNull().defaultNow(),
});

export type PageRow = typeof pages.$inferSelect;
export type MediaRow = typeof mediaItems.$inferSelect;
export type LeadRow = typeof leads.$inferSelect;
export type PropertyRow = typeof properties.$inferSelect;
export type AgentRow = typeof agents.$inferSelect;
