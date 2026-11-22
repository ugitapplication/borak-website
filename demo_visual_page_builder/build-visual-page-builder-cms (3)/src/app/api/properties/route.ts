import { NextResponse } from "next/server";
import { db } from "@/db";
import { properties } from "@/db/schema";
import {
  countProperties,
  formatPrice,
  getCities,
  queryProperties,
  uniquePropertySlug,
  type PropertyFilters,
} from "@/lib/realestate";

export const dynamic = "force-dynamic";

const num = (v: string | null) => (v !== null && v !== "" && !Number.isNaN(Number(v)) ? Number(v) : undefined);

export async function GET(req: Request) {
  const sp = new URL(req.url).searchParams;
  const admin = sp.get("admin") === "1";

  const filters: PropertyFilters = {
    q: sp.get("q") ?? undefined,
    city: sp.get("city") ?? undefined,
    listingType: sp.get("listingType") ?? undefined,
    propertyType: sp.get("propertyType") ?? undefined,
    status: sp.get("status") ?? undefined,
    beds: num(sp.get("beds")),
    baths: num(sp.get("baths")),
    minPrice: num(sp.get("minPrice")),
    maxPrice: num(sp.get("maxPrice")),
    featured: sp.get("featured") === "1",
    agentId: num(sp.get("agentId")),
    ids: sp.get("ids") ? sp.get("ids")!.split(",").map((x) => Number(x)).filter(Boolean) : undefined,
    limit: num(sp.get("limit")) ?? 24,
    offset: num(sp.get("offset")) ?? 0,
    sort: (sp.get("sort") as PropertyFilters["sort"]) ?? "newest",
    publishedOnly: !admin,
  };

  const list = await queryProperties(filters);
  const total = await countProperties(filters);
  const cities = await getCities();

  return NextResponse.json({
    properties: list.map((p) => ({ ...p, priceLabel: formatPrice(p) })),
    total,
    count: total,
    cities,
    facets: { cities },
  });
}

export async function POST(req: Request) {
  const body = await req.json().catch(() => ({}));
  const title = String(body.title ?? "Untitled listing").slice(0, 160) || "Untitled listing";
  const slug = await uniquePropertySlug(body.slug ? String(body.slug) : title);

  const [row] = await db
    .insert(properties)
    .values({
      title,
      slug,
      description: String(body.description ?? ""),
      price: Number(body.price ?? 0),
      currency: String(body.currency ?? "USD"),
      priceOnRequest: !!body.priceOnRequest,
      listingType: body.listingType === "rent" ? "rent" : "sale",
      status: String(body.status ?? "available"),
      propertyType: String(body.propertyType ?? "house"),
      bedrooms: Number(body.bedrooms ?? 0),
      bathrooms: Number(body.bathrooms ?? 0),
      area: Number(body.area ?? 0),
      areaUnit: String(body.areaUnit ?? "sqft"),
      lotSize: body.lotSize ? Number(body.lotSize) : null,
      yearBuilt: body.yearBuilt ? Number(body.yearBuilt) : null,
      garage: Number(body.garage ?? 0),
      address: body.address ? String(body.address) : null,
      city: body.city ? String(body.city) : null,
      region: body.region ? String(body.region) : null,
      postalCode: body.postalCode ? String(body.postalCode) : null,
      country: String(body.country ?? "United States"),
      lat: body.lat ? Number(body.lat) : null,
      lng: body.lng ? Number(body.lng) : null,
      coverImage: body.coverImage ? String(body.coverImage) : null,
      images: Array.isArray(body.images) ? body.images : [],
      amenities: Array.isArray(body.amenities) ? body.amenities : [],
      floorPlans: Array.isArray(body.floorPlans) ? body.floorPlans : [],
      videoTour: body.videoTour ? String(body.videoTour) : null,
      agentId: body.agentId ? Number(body.agentId) : null,
      featured: !!body.featured,
      published: body.published !== false,
      seoTitle: body.seoTitle ? String(body.seoTitle) : null,
      seoDescription: body.seoDescription ? String(body.seoDescription) : null,
      publishedAt: new Date(),
    })
    .returning();

  return NextResponse.json({ property: row }, { status: 201 });
}
