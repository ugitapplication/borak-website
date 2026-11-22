import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { agents } from "@/db/schema";
import { getAgentBySlug, serializeAgent, uniqueAgentSlug } from "@/lib/realestate";

export const dynamic = "force-dynamic";

type Ctx = { params: Promise<{ id: string }> };

export async function GET(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  if (!/^\d+$/.test(id)) {
    const bySlug = await getAgentBySlug(id);
    if (!bySlug) return NextResponse.json({ error: "Agent not found" }, { status: 404 });
    return NextResponse.json({ agent: bySlug });
  }
  const rows = await db.select().from(agents).where(eq(agents.id, Number(id))).limit(1);
  if (!rows.length) return NextResponse.json({ error: "Agent not found" }, { status: 404 });
  return NextResponse.json({ agent: serializeAgent(rows[0]) });
}

export async function PATCH(req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  const agentId = Number(id);
  const body = await req.json().catch(() => ({}));
  const rows = await db.select().from(agents).where(eq(agents.id, agentId)).limit(1);
  if (!rows.length) return NextResponse.json({ error: "Agent not found" }, { status: 404 });

  const patch: Record<string, any> = { updatedAt: new Date() };
  if (typeof body.name === "string" && body.name.trim()) patch.name = body.name.slice(0, 120);
  if (typeof body.slug === "string" && body.slug.trim()) patch.slug = await uniqueAgentSlug(body.slug, agentId);
  ["role", "email", "phone", "license", "bio", "photo"].forEach((k) => {
    if (body[k] !== undefined) patch[k] = body[k] === "" ? null : String(body[k]);
  });
  if (Array.isArray(body.specialties)) patch.specialties = body.specialties;
  if (body.socials && typeof body.socials === "object") patch.socials = body.socials;
  if (body.featured !== undefined) patch.featured = !!body.featured;
  if (body.published !== undefined) patch.published = !!body.published;
  if (body.sortOrder !== undefined) patch.sortOrder = Number(body.sortOrder) || 0;

  const [updated] = await db.update(agents).set(patch).where(eq(agents.id, agentId)).returning();
  return NextResponse.json({ agent: serializeAgent(updated) });
}

export async function DELETE(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  await db.delete(agents).where(eq(agents.id, Number(id)));
  return NextResponse.json({ ok: true });
}
