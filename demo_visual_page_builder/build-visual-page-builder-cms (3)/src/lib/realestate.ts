/**
 * Server-only data access for listings and agents.
 * Pure helpers live in ./realestate-shared so client components never pull in `pg`.
 */
import { and, asc, desc, eq, gte, ilike, inArray, lte, or, sql } from "drizzle-orm";
import { db } from "@/db";
import { agents, pages, properties } from "@/db/schema";
import { slugify } from "@/lib/blocks/tree";
import type { Agent, BlockNode, PageSettings, Property } from "@/lib/types";

export * from "./realestate-shared";

export type PropertyFilters = {
  q?: string;
  city?: string;
  listingType?: string;
  propertyType?: string;
  status?: string;
  beds?: number;
  baths?: number;
  minPrice?: number;
  maxPrice?: number;
  featured?: boolean;
  agentId?: number;
  ids?: number[];
  limit?: number;
  offset?: number;
  sort?: "newest" | "price-asc" | "price-desc" | "featured" | "area-desc";
  publishedOnly?: boolean;
};

export function serializeAgent(row: typeof agents.$inferSelect): Agent {
  return {
    id: row.id,
    name: row.name,
    slug: row.slug,
    role: row.role,
    photo: row.photo,
    email: row.email,
    phone: row.phone,
    license: row.license,
    bio: row.bio ?? "",
    specialties: (row.specialties ?? []) as string[],
    socials: (row.socials ?? {}) as Record<string, string>,
    featured: row.featured,
    published: row.published,
  };
}

export function serializeProperty(
  row: typeof properties.$inferSelect,
  agent: Agent | null = null,
): Property {
  const { updatedAt, ...rest } = row as any;
  return {
    ...rest,
    images: (row.images ?? []) as any[],
    amenities: (row.amenities ?? []) as string[],
    floorPlans: (row.floorPlans ?? []) as any[],
    updatedAt: updatedAt ? new Date(updatedAt).toISOString() : undefined,
    agent,
  } as Property;
}

export async function queryProperties(f: PropertyFilters = {}): Promise<Property[]> {
  const where: any[] = [];
  if (f.publishedOnly !== false) where.push(eq(properties.published, true));
  if (f.city) where.push(eq(properties.city, f.city));
  if (f.listingType) where.push(eq(properties.listingType, f.listingType));
  if (f.propertyType) where.push(eq(properties.propertyType, f.propertyType));
  if (f.status) where.push(eq(properties.status, f.status));
  if (f.featured) where.push(eq(properties.featured, true));
  if (f.agentId) where.push(eq(properties.agentId, f.agentId));
  if (f.beds) where.push(gte(properties.bedrooms, f.beds));
  if (f.baths) where.push(gte(properties.bathrooms, f.baths));
  if (f.minPrice) where.push(gte(properties.price, f.minPrice));
  if (f.maxPrice) where.push(lte(properties.price, f.maxPrice));
  if (f.ids?.length) where.push(inArray(properties.id, f.ids));
  if (f.q) {
    const term = `%${f.q}%`;
    where.push(
      or(
        ilike(properties.title, term),
        ilike(properties.city, term),
        ilike(properties.address, term),
        ilike(properties.region, term),
        ilike(properties.description, term),
      ),
    );
  }

  const orderBy =
    f.sort === "price-asc"
      ? asc(properties.price)
      : f.sort === "price-desc"
        ? desc(properties.price)
        : f.sort === "area-desc"
          ? desc(properties.area)
          : f.sort === "featured"
            ? sql`${properties.featured} desc, ${properties.updatedAt} desc`
            : desc(properties.updatedAt);

  const rows = await db
    .select({ property: properties, agent: agents })
    .from(properties)
    .leftJoin(agents, eq(properties.agentId, agents.id))
    .where(where.length ? and(...where) : sql`true`)
    .orderBy(orderBy as any)
    .limit(f.limit ?? 24)
    .offset(f.offset ?? 0);

  return rows.map((r) => serializeProperty(r.property, r.agent ? serializeAgent(r.agent) : null));
}

export async function countProperties(f: PropertyFilters = {}) {
  const where: any[] = [];
  if (f.publishedOnly !== false) where.push(eq(properties.published, true));
  if (f.city) where.push(eq(properties.city, f.city));
  if (f.listingType) where.push(eq(properties.listingType, f.listingType));
  if (f.propertyType) where.push(eq(properties.propertyType, f.propertyType));
  if (f.status) where.push(eq(properties.status, f.status));
  if (f.featured) where.push(eq(properties.featured, true));
  if (f.agentId) where.push(eq(properties.agentId, f.agentId));
  if (f.beds) where.push(gte(properties.bedrooms, f.beds));
  if (f.baths) where.push(gte(properties.bathrooms, f.baths));
  if (f.minPrice) where.push(gte(properties.price, f.minPrice));
  if (f.maxPrice) where.push(lte(properties.price, f.maxPrice));
  if (f.q) {
    const term = `%${f.q}%`;
    where.push(or(ilike(properties.title, term), ilike(properties.city, term), ilike(properties.address, term)));
  }
  const rows = await db
    .select({ count: sql<number>`count(*)::int` })
    .from(properties)
    .where(where.length ? and(...where) : sql`true`);
  return Number(rows[0]?.count ?? 0);
}

export async function getCities() {
  const rows = await db.selectDistinct({ city: properties.city }).from(properties).where(eq(properties.published, true));
  return rows.map((r) => r.city).filter(Boolean) as string[];
}

export async function getPropertyBySlug(slug: string) {
  const rows = await db
    .select({ property: properties, agent: agents })
    .from(properties)
    .leftJoin(agents, eq(properties.agentId, agents.id))
    .where(eq(properties.slug, slug))
    .limit(1);
  if (!rows.length) return null;
  return serializeProperty(rows[0].property, rows[0].agent ? serializeAgent(rows[0].agent) : null);
}

export async function queryAgents(opts: { featured?: boolean; publishedOnly?: boolean; limit?: number } = {}) {
  const where: any[] = [];
  if (opts.publishedOnly !== false) where.push(eq(agents.published, true));
  if (opts.featured) where.push(eq(agents.featured, true));
  const rows = await db
    .select()
    .from(agents)
    .where(where.length ? and(...where) : sql`true`)
    .orderBy(asc(agents.sortOrder), desc(agents.featured))
    .limit(opts.limit ?? 50);
  return rows.map((r) => serializeAgent(r));
}

export async function getAgentBySlug(slug: string) {
  const rows = await db.select().from(agents).where(eq(agents.slug, slug)).limit(1);
  return rows.length ? serializeAgent(rows[0]) : null;
}

export async function uniquePropertySlug(base: string, excludeId?: number) {
  const root = slugify(base) || "property";
  let candidate = root;
  let i = 2;
  for (;;) {
    const found = await db.select({ id: properties.id }).from(properties).where(eq(properties.slug, candidate)).limit(1);
    if (!found.length || (excludeId !== undefined && found[0].id === excludeId)) return candidate;
    candidate = `${root}-${i++}`;
  }
}

export async function uniqueAgentSlug(base: string, excludeId?: number) {
  const root = slugify(base) || "agent";
  let candidate = root;
  let i = 2;
  for (;;) {
    const found = await db.select({ id: agents.id }).from(agents).where(eq(agents.slug, candidate)).limit(1);
    if (!found.length || (excludeId !== undefined && found[0].id === excludeId)) return candidate;
    candidate = `${root}-${i++}`;
  }
}

export async function getSiteChrome(): Promise<{ header: BlockNode | null; footer: BlockNode | null; settings: PageSettings }> {
  const rows = await db.select().from(pages).orderBy(desc(pages.updatedAt)).limit(30);
  const home = rows.find((r) => r.slug === "home") ?? rows[0];
  const blocks = (home?.blocks ?? []) as BlockNode[];
  const header = blocks.find((b) => b.type === "navbar") ?? null;
  const footer = [...blocks].reverse().find((b) => b.type === "footer") ?? null;
  return { header, footer, settings: (home?.settings ?? {}) as PageSettings };
}

export async function incrementViews(id: number) {
  try {
    await db.update(properties).set({ views: sql`${properties.views} + 1` }).where(eq(properties.id, id));
  } catch {
    /* non-critical */
  }
}
