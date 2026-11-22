import Link from "next/link";
import { desc, sql } from "drizzle-orm";
import type { Metadata } from "next";
import { ArrowRight, CalendarCheck, Home, Inbox, Star, Users } from "lucide-react";
import { db } from "@/db";
import { agents, leads, pages, properties } from "@/db/schema";
import AdminShell from "@/components/admin/AdminShell";
import PagesManager, { type PageSummary } from "@/components/admin/PagesManager";
import { StatusBadge } from "@/components/realestate/views";
import { formatPrice, shortAddress } from "@/lib/realestate";
import { STARTERS, ensureSeed } from "@/lib/seed";
import type { BlockNode } from "@/lib/types";

export const dynamic = "force-dynamic";

export const metadata: Metadata = { title: "Dashboard" };

export default async function AdminPage() {
  await ensureSeed();
  const [allPages, leadRows, listingRows, liveCount, featuredCount, agentCount, recentLeads] = await Promise.all([
    db.select().from(pages).orderBy(desc(pages.updatedAt)),
    db.select({ count: sql<number>`count(*)::int` }).from(leads),
    db.select().from(properties).orderBy(desc(properties.updatedAt)).limit(5),
    db.select({ count: sql<number>`count(*)::int` }).from(properties).where(sql`${properties.published} = true`),
    db.select({ count: sql<number>`count(*)::int` }).from(properties).where(sql`${properties.featured} = true`),
    db.select({ count: sql<number>`count(*)::int` }).from(agents),
    db.select().from(leads).orderBy(desc(leads.id)).limit(4),
  ]);

  const summaries: PageSummary[] = allPages.map((p) => ({
    id: p.id,
    title: p.title,
    slug: p.slug,
    status: p.status,
    updatedAt: p.updatedAt.toISOString(),
    publishedAt: p.publishedAt ? p.publishedAt.toISOString() : null,
    blocks: (p.blocks ?? []) as BlockNode[],
  }));

  return (
    <AdminShell
      title="Dashboard"
      subtitle="Listings, pages, agents and enquiries — one place."
      actions={
        <>
          <Link
            href="/properties"
            target="_blank"
            className="rounded-xl border border-line bg-panel px-4 py-2.5 text-[12.5px] font-semibold text-[#dfe3e9] transition hover:border-accent/60 hover:text-white"
          >
            View site ↗
          </Link>
          <Link
            href="/admin/properties/new"
            className="flex items-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-[12.5px] font-bold text-[#17181c] transition hover:brightness-110"
          >
            <Home size={15} /> New listing
          </Link>
        </>
      }
    >
      <div className="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <Link href="/admin/properties" className="group rounded-2xl border border-line bg-panel p-5 transition hover:border-accent/60">
          <div className="flex items-center justify-between">
            <span className="grid h-9 w-9 place-items-center rounded-xl bg-accent/15 text-accent">
              <Home size={16} />
            </span>
            <ArrowRight size={15} className="text-muted transition group-hover:translate-x-0.5 group-hover:text-accent" />
          </div>
          <div className="font-display mt-4 text-[30px] leading-none font-bold text-white">{liveCount[0]?.count ?? 0}</div>
          <div className="mt-2 text-[11.5px] tracking-[0.08em] text-muted uppercase">Live listings</div>
          <div className="mt-1 text-[11.5px] text-accent">{featuredCount[0]?.count ?? 0} featured</div>
        </Link>

        <Link href="/admin/leads" className="group rounded-2xl border border-line bg-panel p-5 transition hover:border-accent/60">
          <div className="flex items-center justify-between">
            <span className="grid h-9 w-9 place-items-center rounded-xl bg-accent/15 text-accent">
              <Inbox size={16} />
            </span>
            <ArrowRight size={15} className="text-muted transition group-hover:translate-x-0.5 group-hover:text-accent" />
          </div>
          <div className="font-display mt-4 text-[30px] leading-none font-bold text-white">{leadRows[0]?.count ?? 0}</div>
          <div className="mt-2 text-[11.5px] tracking-[0.08em] text-muted uppercase">Enquiries</div>
          <div className="mt-1 text-[11.5px] text-emerald-400">{recentLeads.filter((l) => l.status === "new").length} new</div>
        </Link>

        <Link href="/admin/agents" className="group rounded-2xl border border-line bg-panel p-5 transition hover:border-accent/60">
          <div className="flex items-center justify-between">
            <span className="grid h-9 w-9 place-items-center rounded-xl bg-accent/15 text-accent">
              <Users size={16} />
            </span>
            <ArrowRight size={15} className="text-muted transition group-hover:translate-x-0.5 group-hover:text-accent" />
          </div>
          <div className="font-display mt-4 text-[30px] leading-none font-bold text-white">{agentCount[0]?.count ?? 0}</div>
          <div className="mt-2 text-[11.5px] tracking-[0.08em] text-muted uppercase">Agents</div>
          <div className="mt-1 text-[11.5px] text-muted">on the team</div>
        </Link>

        <div className="rounded-2xl border border-line bg-panel p-5">
          <span className="grid h-9 w-9 place-items-center rounded-xl bg-accent/15 text-accent">
            <Star size={16} />
          </span>
          <div className="font-display mt-4 text-[30px] leading-none font-bold text-white">{summaries.length}</div>
          <div className="mt-2 text-[11.5px] tracking-[0.08em] text-muted uppercase">Pages</div>
          <div className="mt-1 text-[11.5px] text-muted">{summaries.filter((s) => s.status === "published").length} published</div>
        </div>
      </div>

      <div className="mb-8 grid gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
        <section className="overflow-hidden rounded-2xl border border-line bg-panel">
          <header className="flex items-center gap-2 border-b border-line px-5 py-4">
            <h2 className="font-display flex-1 text-[14px] font-bold text-white">Recently updated listings</h2>
            <Link href="/admin/properties" className="text-[12px] font-semibold text-accent hover:underline">
              Manage all
            </Link>
          </header>
          <div className="divide-y divide-line/70">
            {listingRows.map((p) => (
              <Link key={p.id} href={`/admin/properties/${p.id}`} className="flex items-center gap-3 px-5 py-3 transition hover:bg-panel2">
                <div className="h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-[#0e1116]">
                  {(p.coverImage || (p.images as any[])?.[0]?.url) && (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={p.coverImage || (p.images as any[])[0].url} alt="" className="h-full w-full object-cover" />
                  )}
                </div>
                <div className="min-w-0 flex-1">
                  <div className="truncate text-[13px] font-semibold text-white">{p.title}</div>
                  <div className="truncate text-[11.5px] text-muted">{shortAddress({ address: p.address, city: p.city, region: p.region }) || "No address"}</div>
                </div>
                <div className="text-right">
                  <div className="text-[13px] font-bold text-white">
                    {formatPrice({ price: p.price, currency: p.currency, listingType: p.listingType, priceOnRequest: p.priceOnRequest })}
                  </div>
                  <div className="mt-1">
                    <StatusBadge status={p.status} small />
                  </div>
                </div>
              </Link>
            ))}
            {!listingRows.length && <p className="px-5 py-10 text-center text-[13px] text-muted">No listings yet.</p>}
          </div>
        </section>

        <section className="overflow-hidden rounded-2xl border border-line bg-panel">
          <header className="flex items-center gap-2 border-b border-line px-5 py-4">
            <h2 className="font-display flex-1 text-[14px] font-bold text-white">Latest enquiries</h2>
            <Link href="/admin/leads" className="text-[12px] font-semibold text-accent hover:underline">
              Inbox
            </Link>
          </header>
          <div className="divide-y divide-line/70">
            {recentLeads.map((l) => (
              <div key={l.id} className="px-5 py-3">
                <div className="flex items-center gap-2">
                  <span className="truncate text-[13px] font-semibold text-white">{l.name || "Anonymous"}</span>
                  {l.enquiryType && (
                    <span className="rounded-full bg-accent/15 px-2 py-0.5 text-[10px] font-bold tracking-wide text-accent uppercase">{l.enquiryType}</span>
                  )}
                  <span className="ml-auto flex items-center gap-1 text-[11px] text-muted">
                    <CalendarCheck size={11} />
                    {new Date(l.createdAt).toLocaleDateString()}
                  </span>
                </div>
                <div className="mt-1 truncate text-[11.5px] text-muted">
                  {l.propertyTitle ? `${l.propertyTitle} · ` : ""}
                  {l.email || l.phone || "no contact details"}
                </div>
              </div>
            ))}
            {!recentLeads.length && <p className="px-5 py-10 text-center text-[13px] text-muted">No enquiries yet.</p>}
          </div>
        </section>
      </div>

      <PagesManager
        pages={summaries}
        starters={STARTERS.map((s) => ({ id: s.id, label: s.label }))}
        leadCount={Number(leadRows[0]?.count ?? 0)}
      />
    </AdminShell>
  );
}
