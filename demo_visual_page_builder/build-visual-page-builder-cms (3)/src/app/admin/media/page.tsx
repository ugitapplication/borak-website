import { desc } from "drizzle-orm";
import type { Metadata } from "next";
import { db } from "@/db";
import { mediaItems } from "@/db/schema";
import AdminShell from "@/components/admin/AdminShell";
import MediaManager from "@/components/admin/MediaManager";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

export const metadata: Metadata = { title: "Media library" };

export default async function MediaPage() {
  await ensureSeed();
  const items = await db.select().from(mediaItems).orderBy(desc(mediaItems.id)).limit(300);

  return (
    <AdminShell title="Media library" subtitle={`${items.length} assets available to every page`}>
      <MediaManager
        items={items.map((m) => ({
          id: m.id,
          url: m.url,
          name: m.name,
          mime: m.mime,
          size: m.size,
          width: m.width,
          height: m.height,
          source: m.source,
        }))}
      />
    </AdminShell>
  );
}
