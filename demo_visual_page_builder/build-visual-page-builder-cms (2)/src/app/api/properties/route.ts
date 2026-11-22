import { NextResponse } from "next/server";
import { desc, eq } from "drizzle-orm";
import { z } from "zod";
import { db } from "@/db";
import { properties } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";
import { RE_PHOTOS } from "@/lib/blocks";

function slugify(s: string): string {
  return (
    s
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9\s-]/g, "")
      .replace(/\s+/g, "-")
      .replace(/-+/g, "-")
      .replace(/^-|-$/g, "") || `property-${Date.now().toString(36)}`
  );
}

function formatPriceLabel(price: number, status: string): string {
  const formatted = new Intl.NumberFormat("en-US", {
    style: "currency",
    currency: "USD",
    maximumFractionDigits: 0,
  }).format(price);
  return status === "For Rent" ? `${formatted}/mo` : formatted;
}

const createPropertySchema = z.object({
  title: z.string().min(1).max(180),
  status: z.enum(["For Sale", "For Rent", "Pending", "Sold"]).default("For Sale"),
  propertyType: z.string().min(1).max(60).default("Villa"),
  price: z.coerce.number().int().min(0),
  priceLabel: z.string().max(60).optional(),
  bedrooms: z.coerce.number().int().min(0).max(40).default(4),
  bathrooms: z.coerce.number().int().min(0).max(40).default(4),
  sqft: z.coerce.number().int().min(100).max(200000).default(3500),
  lotSize: z.string().max(80).default("0.40 Acres"),
  yearBuilt: z.coerce.number().int().min(1800).max(2035).default(2024),
  address: z.string().max(200).default(""),
  city: z.string().max(120).default("Beverly Hills, CA"),
  neighborhood: z.string().max(120).default("Trousdale Estates"),
  description: z.string().max(3000).default(""),
  featuredImage: z.string().max(1000).optional(),
  amenities: z.array(z.string()).optional(),
  featured: z.boolean().optional(),
  agentId: z.number().int().nullable().optional(),
});

export async function GET(request: Request) {
  try {
    await ensureSeeded();
    const { searchParams } = new URL(request.url);
    const status = searchParams.get("status");
    const featured = searchParams.get("featured");
    const q = (searchParams.get("q") || "").trim().toLowerCase();

    let rows = await db.select().from(properties).orderBy(desc(properties.featured), desc(properties.createdAt));

    if (status && status !== "All") {
      rows = rows.filter((r) => r.status.toLowerCase() === status.toLowerCase());
    }
    if (featured === "true") {
      rows = rows.filter((r) => r.featured);
    }
    if (q) {
      rows = rows.filter(
        (r) =>
          r.title.toLowerCase().includes(q) ||
          r.city.toLowerCase().includes(q) ||
          r.neighborhood.toLowerCase().includes(q) ||
          r.address.toLowerCase().includes(q) ||
          r.propertyType.toLowerCase().includes(q)
      );
    }
    return NextResponse.json({ properties: rows });
  } catch (error) {
    console.error("GET /api/properties error:", error);
    return NextResponse.json({ error: "Failed to load properties" }, { status: 500 });
  }
}

export async function POST(request: Request) {
  try {
    await ensureSeeded();
    const body = await request.json();
    const parsed = createPropertySchema.safeParse(body);
    if (!parsed.success) {
      return NextResponse.json(
        { error: "Invalid property details", details: parsed.error.flatten() },
        { status: 400 }
      );
    }
    const d = parsed.data;
    let baseSlug = slugify(d.title);
    let slug = baseSlug;
    let i = 1;
    while (true) {
      const exists = await db
        .select({ id: properties.id })
        .from(properties)
        .where(eq(properties.slug, slug))
        .limit(1);
      if (exists.length === 0) break;
      slug = `${baseSlug}-${i++}`;
    }

    const featuredImage = d.featuredImage?.trim() || RE_PHOTOS.villa;
    const priceLabel = d.priceLabel?.trim() || formatPriceLabel(d.price, d.status);

    const [created] = await db
      .insert(properties)
      .values({
        title: d.title.trim(),
        slug,
        status: d.status,
        propertyType: d.propertyType,
        price: d.price,
        priceLabel,
        bedrooms: d.bedrooms,
        bathrooms: d.bathrooms,
        sqft: d.sqft,
        lotSize: d.lotSize,
        yearBuilt: d.yearBuilt,
        address: d.address,
        city: d.city,
        neighborhood: d.neighborhood,
        description: d.description,
        featuredImage,
        gallery: [featuredImage],
        amenities: d.amenities || ["Smart Home", "Gourmet Kitchen", "Private Outdoor Space"],
        featured: Boolean(d.featured),
        agentId: d.agentId ?? null,
      })
      .returning();

    return NextResponse.json({ property: created }, { status: 201 });
  } catch (error) {
    console.error("POST /api/properties error:", error);
    return NextResponse.json({ error: "Failed to create property" }, { status: 500 });
  }
}
