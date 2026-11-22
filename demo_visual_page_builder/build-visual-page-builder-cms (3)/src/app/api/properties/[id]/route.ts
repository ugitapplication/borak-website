import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { properties } from "@/db/schema";
import { getPropertyBySlug, serializeProperty, serializeAgent, uniquePropertySlug } from "@/lib/realestate";
import { agents } from "@/db/schema";

export const dynamic = "force-dynamic";

type Ctx = { params: Promise<{ id: string }> };

export async function GET(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  if (!/^\d+$/.test(id)) {
    const bySlug = await getPropertyBySlug(id);
    if (!bySlug) return NextResponse.json({ error: "Listing not found" }, { status: 404 });
    return NextResponse.json({ property: bySlug });
  }
  const rows = await db
    .select({ property: properties, agent: agents })
    .from(properties)
    .leftJoin(agents, eq(properties.agentId, agents.id))
    .where(eq(properties.id, Number(id)))
    .limit(1);
  if (!rows.length) return NextResponse.json({ error: "Listing not found" }, { status: 404 });
  return NextResponse.json({
    property: serializeProperty(rows[0].property, rows[0].agent ? serializeAgent(rows[0].agent) : null),
  });
}

export async function PATCH(req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  const propertyId = Number(id);
  const body = await req.json().catch(() => ({}));
  const rows = await db.select().from(properties).where(eq(properties.id, propertyId)).limit(1);
  if (!rows.length) return NextResponse.json({ error: "Listing not found" }, { status: 404 });

  const patch: Record<string, any> = { updatedAt: new Date() };
  const str = (k: string) => (typeof body[k] === "string" ? body[k] : undefined);
  const int = (k: string) => (body[k] === null || body[k] === "" || body[k] === undefined ? null : Number(body[k]));

  if (str("title")) patch.title = str("title");
  if (str("slug")) patch.slug = await uniquePropertySlug(str("slug")!, propertyId);
  if (str("description") !== undefined) patch.description = str("description");
  if (body.price !== undefined) patch.price = Number(body.price) || 0;
  if (str("currency")) patch.currency = str("currency");
  if (body.priceOnRequest !== undefined) patch.priceOnRequest = !!body.priceOnRequest;
  if (str("listingType")) patch.listingType = str("listingType");
  if (str("status")) patch.status = str("status");
  if (str("propertyType")) patch.propertyType = str("propertyType");
  ["bedrooms", "bathrooms", "area", "garage"].forEach((k) => {
    if (body[k] !== undefined) patch[k] = Number(body[k]) || 0;
  });
  if (str("areaUnit")) patch.areaUnit = str("areaUnit");
  ["lotSize", "yearBuilt"].forEach((k) => {
    if (body[k] !== undefined) patch[k] = int(k);
  });
  ["address", "city", "region", "postalCode", "country", "coverImage", "videoTour", "seoTitle", "seoDescription"].forEach((k) => {
    if (body[k] !== undefined) patch[k] = body[k] === "" ? null : String(body[k]);
  });
  ["lat", "lng"].forEach((k) => {
    if (body[k] !== undefined) patch[k] = body[k] === "" || body[k] === null ? null : Number(body[k]);
  });
  if (Array.isArray(body.images)) patch.images = body.images;
  if (Array.isArray(body.amenities)) patch.amenities = body.amenities;
  if (Array.isArray(body.floorPlans)) patch.floorPlans = body.floorPlans;
  if (body.agentId !== undefined) patch.agentId = body.agentId ? Number(body.agentId) : null;
  if (body.featured !== undefined) patch.featured = !!body.featured;
  if (body.published !== undefined) {
    patch.published = !!body.published;
    if (body.published && !rows[0].publishedAt) patch.publishedAt = new Date();
  }

  const [updated] = await db.update(properties).set(patch).where(eq(properties.id, propertyId)).returning();
  return NextResponse.json({ property: updated });
}

export async function DELETE(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  await db.delete(properties).where(eq(properties.id, Number(id)));
  return NextResponse.json({ ok: true });
}
