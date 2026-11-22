import Link from "next/link";
import type { Metadata } from "next";
import { Plus } from "lucide-react";
import { db } from "@/db";
import { agents } from "@/db/schema";
import AdminShell from "@/components/admin/AdminShell";
import PropertiesManager from "@/components/admin/PropertiesManager";
import { getCities, queryProperties } from "@/lib/realestate";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

export const metadata: Metadata = { title: "Listings" };

export default async function AdminPropertiesPage() {
  await ensureSeed();
  const [list, cities, agentRows] = await Promise.all([
    queryProperties({ publishedOnly: false, limit: 500, sort: "newest" }),
    getCities(),
    db.select().from(agents),
  ]);

  return (
    <AdminShell
      title="Listings"
      subtitle={`${list.length} properties · ${list.filter((p) => p.featured).length} featured · ${cities.length} areas`}
      actions={
        <Link
          href="/admin/properties/new"
          className="flex items-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-[12.5px] font-bold text-[#17181c] transition hover:brightness-110"
        >
          <Plus size={15} /> New listing
        </Link>
      }
    >
      <PropertiesManager
        properties={list}
        cities={cities}
        agents={agentRows.map((a) => ({ id: a.id, name: a.name }))}
      />
    </AdminShell>
  );
}
