import { eq } from "drizzle-orm";
import { db } from "@/db";
import { pages } from "@/db/schema";
import { slugify } from "@/lib/blocks/tree";

export const RESERVED_SLUGS = new Set([
  "admin",
  "api",
  "preview",
  "properties",
  "agents",
  "uploads",
  "assets",
  "static",
  "login",
  "favicon.ico",
  "_next",
]);

export async function uniqueSlug(base: string, excludeId?: number) {
  const root = slugify(base) || "page";
  let candidate = RESERVED_SLUGS.has(root) ? `${root}-page` : root;
  let i = 2;
  for (;;) {
    const found = await db.select({ id: pages.id }).from(pages).where(eq(pages.slug, candidate)).limit(1);
    if (!found.length || (excludeId !== undefined && found[0].id === excludeId)) return candidate;
    candidate = `${root}-${i++}`;
  }
}
