import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { pages } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";
import { DEFAULT_PAGE_SETTINGS } from "@/lib/blocks";
import { VisualPageEditor } from "@/components/editor/VisualPageEditor";

export const dynamic = "force-dynamic";

export default async function EditorPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  await ensureSeeded();
  const { id } = await params;
  const numericId = Number(id);
  if (!Number.isInteger(numericId) || numericId <= 0) {
    notFound();
  }

  const [page] = await db
    .select()
    .from(pages)
    .where(eq(pages.id, numericId))
    .limit(1);

  if (!page) {
    notFound();
  }

  return (
    <VisualPageEditor
      initialPage={{
        id: page.id,
        title: page.title,
        slug: page.slug,
        status: page.status === "published" ? "published" : "draft",
        excerpt: page.excerpt || "",
        seoTitle: page.seoTitle || "",
        seoDescription: page.seoDescription || "",
        featuredImage: page.featuredImage || "",
        blocks: Array.isArray(page.blocks) ? page.blocks : [],
        pageSettings: {
          ...DEFAULT_PAGE_SETTINGS,
          ...(page.pageSettings || {}),
        },
      }}
    />
  );
}
