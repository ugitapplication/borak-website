import { NextResponse } from "next/server";
import { desc } from "drizzle-orm";
import { z } from "zod";
import { db } from "@/db";
import { mediaAssets } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";

const createUrlMediaSchema = z.object({
  url: z.string().min(1).max(2048),
  filename: z.string().min(1).max(240).optional(),
  altText: z.string().max(400).optional(),
});

export async function GET(request: Request) {
  try {
    await ensureSeeded();
    const { searchParams } = new URL(request.url);
    const q = (searchParams.get("q") || "").trim().toLowerCase();
    let assets = await db.select().from(mediaAssets).orderBy(desc(mediaAssets.createdAt));
    if (q) {
      assets = assets.filter(
        (a) =>
          a.filename.toLowerCase().includes(q) ||
          a.altText.toLowerCase().includes(q) ||
          a.url.toLowerCase().includes(q)
      );
    }
    return NextResponse.json({ assets });
  } catch (error) {
    console.error("GET /api/media error:", error);
    return NextResponse.json({ error: "Failed to fetch media assets" }, { status: 500 });
  }
}

export async function POST(request: Request) {
  try {
    await ensureSeeded();
    const body = await request.json();
    const parsed = createUrlMediaSchema.safeParse(body);
    if (!parsed.success) {
      return NextResponse.json({ error: "Invalid media payload" }, { status: 400 });
    }
    const rawUrl = parsed.data.url.trim();
    if (!rawUrl.startsWith("http://") && !rawUrl.startsWith("https://") && !rawUrl.startsWith("/")) {
      return NextResponse.json({ error: "URL must start with https://, http://, or /" }, { status: 400 });
    }

    const derivedName =
      parsed.data.filename?.trim() ||
      rawUrl.split("/").pop()?.split("?")[0] ||
      `media-${Date.now()}.jpg`;

    const [created] = await db
      .insert(mediaAssets)
      .values({
        filename: derivedName,
        url: rawUrl,
        altText: parsed.data.altText?.trim() || derivedName,
        mimeType: "image/jpeg",
        sizeBytes: 0,
        width: 1400,
        height: 900,
      })
      .returning();

    return NextResponse.json({ asset: created }, { status: 201 });
  } catch (error) {
    console.error("POST /api/media error:", error);
    return NextResponse.json({ error: "Failed to add media asset" }, { status: 500 });
  }
}
