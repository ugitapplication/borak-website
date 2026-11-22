"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { ExternalLink, FileText, Home, ImageIcon, Inbox, LayoutDashboard, Users } from "lucide-react";

const NAV = [
  { href: "/admin", label: "Pages", icon: FileText },
  { href: "/admin/properties", label: "Listings", icon: Home },
  { href: "/admin/agents", label: "Agents", icon: Users },
  { href: "/admin/media", label: "Media", icon: ImageIcon },
  { href: "/admin/leads", label: "Enquiries", icon: Inbox },
];

export default function AdminShell({
  title,
  subtitle,
  actions,
  children,
}: {
  title: string;
  subtitle?: string;
  actions?: React.ReactNode;
  children: React.ReactNode;
}) {
  const pathname = usePathname();

  return (
    <div className="flex min-h-screen bg-ink">
      <aside className="sticky top-0 flex h-screen w-[220px] shrink-0 flex-col border-r border-line bg-panel">
        <div className="flex items-center gap-2.5 px-4 py-5">
          <span className="grid h-9 w-9 place-items-center rounded-xl bg-accent text-[16px] font-black text-[#17181c]">
            <LayoutDashboard size={17} />
          </span>
          <div>
            <div className="font-display text-[14px] leading-tight font-bold text-white">Atelier CMS</div>
            <div className="text-[10.5px] tracking-wide text-muted uppercase">Visual builder</div>
          </div>
        </div>

        <nav className="grid gap-1 px-2.5">
          {NAV.map((item) => {
            const Icon = item.icon;
            const active = pathname === item.href;
            return (
              <Link
                key={item.href}
                href={item.href}
                className={`flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-[13px] font-medium transition ${
                  active ? "bg-accent/15 text-accent" : "text-[#c3c9d2] hover:bg-panel2 hover:text-white"
                }`}
              >
                <Icon size={16} />
                {item.label}
                {active && <span className="ml-auto h-1.5 w-1.5 rounded-full bg-accent" />}
              </Link>
            );
          })}
        </nav>

        <div className="mt-auto grid gap-2 p-3">
          <Link
            href="/"
            className="flex items-center gap-2 rounded-xl border border-line bg-panel2 px-3 py-2.5 text-[12.5px] font-semibold text-[#dfe3e9] transition hover:border-accent/60 hover:text-white"
          >
            <ExternalLink size={14} /> View live site
          </Link>
          <p className="px-1 text-[10.5px] leading-relaxed text-muted">
            Pages render at <span className="font-mono text-[#9aa4b2]">/slug</span> once published.
          </p>
        </div>
      </aside>

      <main className="min-w-0 flex-1">
        <header className="sticky top-0 z-40 flex flex-wrap items-center gap-4 border-b border-line bg-ink/85 px-7 py-5 backdrop-blur">
          <div className="min-w-0">
            <h1 className="font-display truncate text-[22px] leading-tight font-bold tracking-[-0.02em] text-white">
              {title}
            </h1>
            {subtitle && <p className="mt-1 truncate text-[13px] text-muted">{subtitle}</p>}
          </div>
          <div className="ml-auto flex items-center gap-2">{actions}</div>
        </header>
        <div className="px-7 py-7">{children}</div>
      </main>
    </div>
  );
}
