import { NextResponse } from "next/server";
import { desc, eq } from "drizzle-orm";
import { db } from "@/db";
import { pageRevisions, pages } from "@/db/schema";
import { uniqueSlug } from "@/lib/pages";
import type { BlockNode, PageSettings } from "@/lib/types";

export const dynamic = "force-dynamic";

type Ctx = { params: Promise<{ id: string }> };

export async function GET(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  const rows = await db.select().from(pages).where(eq(pages.id, Number(id))).limit(1);
  if (!rows.length) return NextResponse.json({ error: "Page not found" }, { status: 404 });
  return NextResponse.json({ page: rows[0] });
}

export async function PATCH(req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  const pageId = Number(id);
  const body = await req.json().catch(() => ({}));
  const rows = await db.select().from(pages).where(eq(pages.id, pageId)).limit(1);
  if (!rows.length) return NextResponse.json({ error: "Page not found" }, { status: 404 });
  const current = rows[0];

  const patch: Record<string, any> = { updatedAt: new Date() };
  if (typeof body.title === "string" && body.title.trim()) patch.title = body.title.slice(0, 140);
  if (typeof body.slug === "string" && body.slug.trim()) {
    patch.slug = await uniqueSlug(body.slug, pageId);
  }
  if (Array.isArray(body.blocks)) patch.blocks = body.blocks as BlockNode[];
  if (body.settings && typeof body.settings === "object") {
    patch.settings = { ...(current.settings ?? {}), ...(body.settings as PageSettings) };
  }
  if (body.status === "published" || body.status === "draft") {
    patch.status = body.status;
    if (body.status === "published" && !current.publishedAt) patch.publishedAt = new Date();
  }

  // snapshot the previous state when an explicit save/publish happens
  if (body.snapshot) {
    await db.insert(pageRevisions).values({
      pageId,
      title: current.title,
      status: current.status,
      blocks: current.blocks ?? [],
      settings: current.settings ?? {},
    });
    const old = await db
      .select({ id: pageRevisions.id })
      .from(pageRevisions)
      .where(eq(pageRevisions.pageId, pageId))
      .orderBy(desc(pageRevisions.id));
    const excess = old.slice(25);
    for (const r of excess) {
      await db.delete(pageRevisions).where(eq(pageRevisions.id, r.id));
    }
  }

  const [updated] = await db.update(pages).set(patch).where(eq(pages.id, pageId)).returning();
  return NextResponse.json({ page: updated, slug: updated.slug, status: updated.status });
}

export async function DELETE(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  const pageId = Number(id);
  const rows = await db.select().from(pages).where(eq(pages.id, pageId)).limit(1);
  if (!rows.length) return NextResponse.json({ error: "Page not found" }, { status: 404 });
  await db.delete(pages).where(eq(pages.id, pageId));
  return NextResponse.json({ ok: true });
}
