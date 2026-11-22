import type { Metadata } from "next";
import AdminShell from "@/components/admin/AdminShell";
import AgentsManager from "@/components/admin/AgentsManager";
import { queryAgents, queryProperties } from "@/lib/realestate";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

export const metadata: Metadata = { title: "Agents" };

export default async function AdminAgentsPage() {
  await ensureSeed();
  const [list, listings] = await Promise.all([
    queryAgents({ publishedOnly: false, limit: 200 }),
    queryProperties({ publishedOnly: false, limit: 500 }),
  ]);

  const counts: Record<string, number> = {};
  listings.forEach((p) => {
    if (p.agentId) counts[String(p.agentId)] = (counts[String(p.agentId)] ?? 0) + 1;
  });

  return (
    <AdminShell title="Agents" subtitle={`${list.length} team members · ${list.filter((a) => a.featured).length} featured`}>
      <AgentsManager agents={list} counts={counts} />
    </AdminShell>
  );
}
