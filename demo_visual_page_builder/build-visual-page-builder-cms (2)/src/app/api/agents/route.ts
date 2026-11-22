import { NextResponse } from "next/server";
import { desc } from "drizzle-orm";
import { z } from "zod";
import { db } from "@/db";
import { agents } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";
import { RE_PHOTOS } from "@/lib/blocks";

const createAgentSchema = z.object({
  name: z.string().min(1).max(120),
  role: z.string().min(1).max(120).default("Senior Real Estate Advisor"),
  email: z.string().max(160).default(""),
  phone: z.string().max(60).default(""),
  photoUrl: z.string().max(1000).optional(),
  bio: z.string().max(1000).default(""),
  licenseNumber: z.string().max(80).default(""),
  specialties: z.string().max(240).default("Luxury Homes, Waterfront"),
  salesVolume: z.string().max(60).default("$120M+ Sold"),
  activeListings: z.coerce.number().int().min(0).default(4),
});

export async function GET() {
  try {
    await ensureSeeded();
    const list = await db.select().from(agents).orderBy(desc(agents.createdAt));
    return NextResponse.json({ agents: list });
  } catch (error) {
    console.error("GET /api/agents error:", error);
    return NextResponse.json({ error: "Failed to load agents" }, { status: 500 });
  }
}

export async function POST(request: Request) {
  try {
    await ensureSeeded();
    const body = await request.json();
    const parsed = createAgentSchema.safeParse(body);
    if (!parsed.success) {
      return NextResponse.json({ error: "Invalid agent data" }, { status: 400 });
    }
    const d = parsed.data;
    const [created] = await db
      .insert(agents)
      .values({
        name: d.name.trim(),
        role: d.role.trim(),
        email: d.email.trim(),
        phone: d.phone.trim(),
        photoUrl: d.photoUrl?.trim() || RE_PHOTOS.agent1,
        bio: d.bio.trim(),
        licenseNumber: d.licenseNumber.trim(),
        specialties: d.specialties.trim(),
        salesVolume: d.salesVolume.trim(),
        activeListings: d.activeListings,
      })
      .returning();

    return NextResponse.json({ agent: created }, { status: 201 });
  } catch (error) {
    console.error("POST /api/agents error:", error);
    return NextResponse.json({ error: "Failed to create agent" }, { status: 500 });
  }
}
