import { NextResponse } from "next/server";
import { db } from "@/db";
import { agents } from "@/db/schema";
import { queryAgents, serializeAgent, uniqueAgentSlug } from "@/lib/realestate";

export const dynamic = "force-dynamic";

export async function GET(req: Request) {
  const sp = new URL(req.url).searchParams;
  const admin = sp.get("admin") === "1";
  const list = await queryAgents({
    featured: sp.get("featured") === "1",
    publishedOnly: !admin,
    limit: Number(sp.get("limit") ?? 50),
  });
  return NextResponse.json({ agents: list });
}

export async function POST(req: Request) {
  const body = await req.json().catch(() => ({}));
  const name = String(body.name ?? "New agent").slice(0, 120) || "New agent";
  const slug = await uniqueAgentSlug(body.slug ? String(body.slug) : name);
  const [row] = await db
    .insert(agents)
    .values({
      name,
      slug,
      role: String(body.role ?? "Property Consultant"),
      photo: body.photo ? String(body.photo) : null,
      email: body.email ? String(body.email) : null,
      phone: body.phone ? String(body.phone) : null,
      license: body.license ? String(body.license) : null,
      bio: String(body.bio ?? ""),
      specialties: Array.isArray(body.specialties) ? body.specialties : [],
      socials: body.socials && typeof body.socials === "object" ? body.socials : {},
      featured: !!body.featured,
      published: body.published !== false,
      sortOrder: Number(body.sortOrder ?? 0),
    })
    .returning();
  return NextResponse.json({ agent: serializeAgent(row) }, { status: 201 });
}
