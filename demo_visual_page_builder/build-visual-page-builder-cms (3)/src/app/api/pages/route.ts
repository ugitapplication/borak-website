import { NextResponse } from "next/server";
import { desc, eq } from "drizzle-orm";
import { db } from "@/db";
import { pages } from "@/db/schema";
import { STARTERS, ensureSeed } from "@/lib/seed";
import { uniqueSlug } from "@/lib/pages";
import type { BlockNode, PageSettings } from "@/lib/types";

export const dynamic = "force-dynamic";

export async function GET() {
  await ensureSeed();
  const all = await db.select().from(pages).orderBy(desc(pages.updatedAt));
  return NextResponse.json({
    pages: all.map((p) => ({
      id: p.id,
      title: p.title,
      slug: p.slug,
      status: p.status,
      updatedAt: p.updatedAt,
      publishedAt: p.publishedAt,
      blocks: p.blocks as BlockNode[],
      settings: p.settings as PageSettings,
    })),
    starters: STARTERS.map((s) => ({ id: s.id, label: s.label })),
  });
}

export async function POST(request: Request) {
  await ensureSeed();
  const body = await request.json().catch(() => ({}));
  const starter = STARTERS.find((s) => s.id === body.starter) ?? STARTERS[0];
  const title = String(body.title ?? "Untitled page").slice(0, 120) || "Untitled page";

  if (body.duplicateOf) {
    const source = await db.select().from(pages).where(eq(pages.id, Number(body.duplicateOf))).limit(1);
    if (source.length) {
      const src = source[0];
      const slug = await uniqueSlug(`${src.slug}-copy`);
      const [created] = await db
        .insert(pages)
        .values({
          title: `${src.title} (copy)`,
          slug,
          status: "draft",
          blocks: JSON.parse(JSON.stringify(src.blocks ?? [])),
          settings: src.settings ?? {},
        })
        .returning();
      return NextResponse.json({ page: created }, { status: 201 });
    }
  }

  const slug = await uniqueSlug(body.slug ? String(body.slug) : title);
  const [created] = await db
    .insert(pages)
    .values({
      title,
      slug,
      status: body.status === "published" ? "published" : "draft",
      blocks: starter.build(),
      settings: {
        accentColor: "#FF6B3D",
        bodyBackground: "#FFFFFF",
        contentWidth: 1200,
        fontFamily: "'Inter', system-ui, sans-serif",
        seoTitle: title,
      } satisfies PageSettings,
      publishedAt: body.status === "published" ? new Date() : null,
    })
    .returning();

  return NextResponse.json({ page: created, starters: STARTERS.map((s) => ({ id: s.id, label: s.label })) }, { status: 201 });
}


