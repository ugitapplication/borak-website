import { desc } from "drizzle-orm";
import type { Metadata } from "next";
import { Inbox, Mail, User } from "lucide-react";
import { db } from "@/db";
import { leads } from "@/db/schema";
import AdminShell from "@/components/admin/AdminShell";

export const dynamic = "force-dynamic";

export const metadata: Metadata = { title: "Leads" };

export default async function LeadsPage() {
  const rows = await db.select().from(leads).orderBy(desc(leads.id)).limit(200);

  return (
    <AdminShell
      title="Form leads"
      subtitle={rows.length ? `${rows.length} submissions captured from your published pages` : "Submissions from forms on your pages land here"}
    >
      {!rows.length ? (
        <div className="rounded-2xl border border-dashed border-line p-20 text-center">
          <Inbox size={30} className="mx-auto mb-4 text-muted" />
          <p className="text-[14px] font-semibold text-white">No leads yet</p>
          <p className="mx-auto mt-2 max-w-sm text-[13px] text-muted">
            Add a <span className="text-accent">Form</span> block to a page, publish it, and submissions will appear here instantly.
          </p>
        </div>
      ) : (
        <div className="grid gap-3">
          {rows.map((lead) => (
            <article key={lead.id} className="rounded-2xl border border-line bg-panel p-5">
              <div className="flex flex-wrap items-center gap-3">
                <span className="grid h-10 w-10 place-items-center rounded-xl bg-accent/15 text-accent">
                  <User size={17} />
                </span>
                <div className="min-w-0 flex-1">
                  <div className="truncate text-[14.5px] font-bold text-white">{lead.name || "Anonymous"}</div>
                  <div className="mt-0.5 flex flex-wrap items-center gap-2 text-[11.5px] text-muted">
                    {lead.email && (
                      <a href={`mailto:${lead.email}`} className="flex items-center gap-1 hover:text-accent">
                        <Mail size={11} /> {lead.email}
                      </a>
                    )}
                    {lead.phone && <span className="flex items-center gap-1">{lead.phone}</span>}
                    {lead.enquiryType && (
                      <span className="rounded-full bg-accent/15 px-2 py-0.5 text-[10px] font-bold tracking-wide text-accent uppercase">
                        {lead.enquiryType}
                      </span>
                    )}
                    <span className="h-1 w-1 rounded-full bg-line" />
                    <span>{lead.formName}</span>
                    {lead.propertyTitle && (
                      <>
                        <span className="h-1 w-1 rounded-full bg-line" />
                        <span className="text-[#cfd4dc]">{lead.propertyTitle}</span>
                      </>
                    )}
                    {lead.pageSlug && (
                      <>
                        <span className="h-1 w-1 rounded-full bg-line" />
                        <span className="font-mono">/{lead.pageSlug}</span>
                      </>
                    )}
                  </div>
                </div>
                <time className="text-[11.5px] text-muted">
                  {new Date(lead.createdAt).toLocaleString([], { dateStyle: "medium", timeStyle: "short" })}
                </time>
              </div>

              {lead.message && (
                <p className="mt-4 rounded-xl border border-line bg-[#0e1116] p-4 text-[13.5px] leading-relaxed text-[#dfe3e9]">
                  {lead.message}
                </p>
              )}

              <details className="mt-3">
                <summary className="cursor-pointer text-[11.5px] font-semibold tracking-wide text-muted uppercase hover:text-white">
                  All fields ({Object.keys(lead.data ?? {}).length})
                </summary>
                <pre className="mt-2 overflow-auto rounded-xl border border-line bg-[#0b0e12] p-3 font-mono text-[11.5px] text-[#9aa4b2]">
                  {JSON.stringify(lead.data ?? {}, null, 2)}
                </pre>
              </details>
            </article>
          ))}
        </div>
      )}
    </AdminShell>
  );
}
