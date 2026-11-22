import Link from "next/link";
import { notFound } from "next/navigation";
import type { Metadata } from "next";
import { ArrowLeft } from "lucide-react";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { properties } from "@/db/schema";
import AdminShell from "@/components/admin/AdminShell";
import PropertyForm from "@/components/admin/PropertyForm";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

export const metadata: Metadata = { title: "Listing editor" };

type Props = { params: Promise<{ id: string }> };

export default async function PropertyEditorPage({ params }: Props) {
  await ensureSeed();
  const { id } = await params;
  const isNew = id === "new";
  let existing: { title: string; slug: string } | null = null;

  if (!isNew) {
    if (!/^\d+$/.test(id)) notFound();
    const rows = await db
      .select({ title: properties.title, slug: properties.slug })
      .from(properties)
      .where(eq(properties.id, Number(id)))
      .limit(1);
    if (!rows.length) notFound();
    existing = rows[0];
  }

  return (
    <AdminShell
      title={isNew ? "New listing" : existing?.title ?? "Edit listing"}
      subtitle={isNew ? "Add a property to your site — everything here renders instantly." : `/properties/${existing?.slug ?? ""}`}
      actions={
        <Link
          href="/admin/properties"
          className="flex items-center gap-2 rounded-xl border border-line bg-panel px-4 py-2.5 text-[12.5px] font-semibold text-[#dfe3e9] transition hover:border-accent/60"
        >
          <ArrowLeft size={14} /> All listings
        </Link>
      }
    >
      <PropertyForm propertyId={isNew ? null : Number(id)} />
    </AdminShell>
  );
}
