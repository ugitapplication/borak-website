import { NextResponse } from "next/server";
import { mkdir, writeFile } from "fs/promises";
import path from "path";
import { db } from "@/db";
import { mediaAssets } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";

const ALLOWED_TYPES = new Set([
  "image/jpeg",
  "image/png",
  "image/webp",
  "image/gif",
  "image/svg+xml",
]);

const MAX_BYTES = 10 * 1024 * 1024; // 10MB

export async function POST(request: Request) {
  try {
    await ensureSeeded();
    const formData = await request.formData();
    const file = formData.get("file");
    const altText = String(formData.get("altText") || "").trim();

    if (!(file instanceof File)) {
      return NextResponse.json({ error: "No file uploaded" }, { status: 400 });
    }
    if (!ALLOWED_TYPES.has(file.type)) {
      return NextResponse.json(
        { error: "Unsupported file format. Please upload JPG, PNG, WebP, GIF, or SVG." },
        { status: 400 }
      );
    }
    if (file.size > MAX_BYTES) {
      return NextResponse.json(
        { error: "File exceeds 10MB limit." },
        { status: 400 }
      );
    }

    const safeBase = file.name
      .replace(/[^a-zA-Z0-9._-]/g, "-")
      .replace(/-+/g, "-")
      .toLowerCase();
    const uniqueFilename = `${Date.now()}-${safeBase}`;

    const uploadDir = path.join(process.cwd(), "public", "uploads");
    await mkdir(uploadDir, { recursive: true });

    const arrayBuffer = await file.arrayBuffer();
    const buffer = Buffer.from(arrayBuffer);
    await writeFile(path.join(uploadDir, uniqueFilename), buffer);

    const publicUrl = `/uploads/${uniqueFilename}`;
    const [asset] = await db
      .insert(mediaAssets)
      .values({
        filename: file.name,
        url: publicUrl,
        altText: altText || file.name.replace(/\.[^.]+$/, ""),
        mimeType: file.type,
        sizeBytes: file.size,
        width: 1400,
        height: 900,
      })
      .returning();

    return NextResponse.json({ asset }, { status: 201 });
  } catch (error) {
    console.error("POST /api/media/upload error:", error);
    return NextResponse.json({ error: "Failed to upload image" }, { status: 500 });
  }
}
