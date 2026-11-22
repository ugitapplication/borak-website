import { NextResponse } from "next/server";
import { desc, eq } from "drizzle-orm";
import { z } from "zod";
import { db } from "@/db";
import { pages, pageRevisions } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";
import { DEFAULT_PAGE_SETTINGS, STARTER_PAGE_TEMPLATES } from "@/lib/blocks";

function slugify(input: string): string {
  return (
    input
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9\s-]/g, "")
      .replace(/\s+/g, "-")
      .replace(/-+/g, "-")
      .replace(/^-|-$/g, "") || `page-${Date.now().toString(36)}`
  );
}

const createPageSchema = z.object({
  title: z.string().min(1).max(160),
  slug: z.string().max(160).optional(),
  templateId: z.string().optional(),
  excerpt: z.string().max(500).optional(),
});

export async function GET(request: Request) {
  try {
    await ensureSeeded();
    const { searchParams } = new URL(request.url);
    const status = searchParams.get("status");
    const q = (searchParams.get("q") || "").trim().toLowerCase();

    let rows = await db.select().from(pages).orderBy(desc(pages.updatedAt));
    if (status && (status === "draft" || status === "published")) {
      rows = rows.filter((r) => r.status === status);
    }
    if (q) {
      rows = rows.filter(
        (r) =>
          r.title.toLowerCase().includes(q) ||
          r.slug.toLowerCase().includes(q) ||
          r.excerpt.toLowerCase().includes(q)
      );
    }
    return NextResponse.json({ pages: rows });
  } catch (error) {
    console.error("GET /api/pages error:", error);
    return NextResponse.json({ error: "Failed to load pages" }, { status: 500 });
  }
}

export async function POST(request: Request) {
  try {
    await ensureSeeded();
    const body = await request.json();
    const parsed = createPageSchema.safeParse(body);
    if (!parsed.success) {
      return NextResponse.json(
        { error: "Invalid page input", details: parsed.error.flatten() },
        { status: 400 }
      );
    }

    const { title, slug: rawSlug, templateId, excerpt } = parsed.data;
    let baseSlug = slugify(rawSlug || title);
    let candidateSlug = baseSlug;
    let suffix = 1;
    while (true) {
      const existing = await db
        .select({ id: pages.id })
        .from(pages)
        .where(eq(pages.slug, candidateSlug))
        .limit(1);
      if (existing.length === 0) break;
      candidateSlug = `${baseSlug}-${suffix++}`;
    }

    const tpl =
      STARTER_PAGE_TEMPLATES.find((t) => t.id === templateId) ||
      STARTER_PAGE_TEMPLATES[0];

    const blocks = tpl.buildBlocks();
    const pageSettings = tpl.settings ?? DEFAULT_PAGE_SETTINGS;

    const [created] = await db
      .insert(pages)
      .values({
        title: title.trim(),
        slug: candidateSlug,
        status: "draft",
        excerpt: excerpt?.trim() || tpl.description,
        seoTitle: title.trim(),
        seoDescription: excerpt?.trim() || tpl.description,
        featuredImage: tpl.thumbnail || "",
        blocks,
        pageSettings,
      })
      .returning();

    await db.insert(pageRevisions).values({
      pageId: created.id,
      title: created.title,
      blocks: created.blocks,
      pageSettings: created.pageSettings,
      note: `Created from ${tpl.name}`,
    });

    return NextResponse.json({ page: created }, { status: 201 });
  } catch (error) {
    console.error("POST /api/pages error:", error);
    return NextResponse.json({ error: "Failed to create page" }, { status: 500 });
  }
}
