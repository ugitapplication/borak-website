import { NextResponse } from "next/server";
import { desc } from "drizzle-orm";
import { mkdir, writeFile } from "fs/promises";
import path from "path";
import { db } from "@/db";
import { mediaItems } from "@/db/schema";

export const dynamic = "force-dynamic";

const UPLOAD_DIR = path.join(process.cwd(), "public", "uploads");

export async function GET() {
  const items = await db.select().from(mediaItems).orderBy(desc(mediaItems.id)).limit(200);
  return NextResponse.json({ items });
}

export async function POST(req: Request) {
  const contentType = req.headers.get("content-type") ?? "";

  if (contentType.includes("application/json")) {
    const body = await req.json().catch(() => ({}));
    const url = String(body.url ?? "").trim();
    if (!/^https?:\/\//i.test(url)) {
      return NextResponse.json({ error: "Provide a valid http(s) image URL" }, { status: 400 });
    }
    const [item] = await db
      .insert(mediaItems)
      .values({ url, name: String(body.name ?? url.split("/").pop() ?? "image").slice(0, 120), source: "url" })
      .returning();
    return NextResponse.json({ item }, { status: 201 });
  }

  const form = await req.formData().catch(() => null);
  const file = form?.get("file");
  if (!file || !(file instanceof File)) {
    return NextResponse.json({ error: "No file provided" }, { status: 400 });
  }
  if (!file.type.startsWith("image/")) {
    return NextResponse.json({ error: "Only images can be uploaded" }, { status: 415 });
  }
  if (file.size > 8 * 1024 * 1024) {
    return NextResponse.json({ error: "Images must be smaller than 8MB" }, { status: 413 });
  }

  const ext = (file.name.split(".").pop() ?? "png").toLowerCase().replace(/[^a-z0-9]/g, "").slice(0, 5) || "png";
  const safe = file.name
    .replace(/\.[^.]+$/, "")
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-|-$/g, "")
    .slice(0, 40) || "image";
  const filename = `${Date.now().toString(36)}-${safe}.${ext}`;

  await mkdir(UPLOAD_DIR, { recursive: true });
  const bytes = Buffer.from(await file.arrayBuffer());
  await writeFile(path.join(UPLOAD_DIR, filename), bytes);

  const [item] = await db
    .insert(mediaItems)
    .values({
      url: `/uploads/${filename}`,
      name: file.name.slice(0, 120),
      mime: file.type,
      size: file.size,
      source: "upload",
    })
    .returning();

  return NextResponse.json({ item }, { status: 201 });
}
