"use client";

import React, { useState, useRef } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  FileText,
  Image as ImageIcon,
  LayoutTemplate,
  Plus,
  Search,
  Pencil,
  ExternalLink,
  Copy,
  Trash2,
  Globe,
  Clock,
  Sparkles,
  Upload,
  Check,
  X,
  Loader2,
  LayoutGrid,
  List,
  Link2,
  Building2,
  Users,
  Inbox,
  BedDouble,
  Bath,
  Maximize2,
  MapPin,
  Star,
  Phone,
  Mail,
  Award,
  Calendar,
} from "lucide-react";
import { RE_PHOTOS, STARTER_PAGE_TEMPLATES } from "@/lib/blocks";
import { MediaLibraryModal } from "@/components/editor/MediaLibraryModal";

export interface DashboardPageItem {
  id: number;
  title: string;
  slug: string;
  status: string;
  excerpt: string;
  featuredImage: string;
  blockCount: number;
  updatedAt: string;
  publishedAt: string | null;
}

export interface DashboardMediaItem {
  id: number;
  filename: string;
  url: string;
  altText: string;
  mimeType: string;
  sizeBytes: number;
  createdAt: string;
}

export interface DashboardPropertyItem {
  id: number;
  title: string;
  slug: string;
  status: string;
  propertyType: string;
  price: number;
  priceLabel: string;
  bedrooms: number;
  bathrooms: number;
  sqft: number;
  lotSize: string;
  yearBuilt: number;
  address: string;
  city: string;
  neighborhood: string;
  featuredImage: string;
  featured: boolean;
}

export interface DashboardAgentItem {
  id: number;
  name: string;
  role: string;
  email: string;
  phone: string;
  photoUrl: string;
  licenseNumber: string;
  specialties: string;
  salesVolume: string;
  activeListings: number;
}

export interface DashboardInquiryItem {
  id: number;
  name: string;
  email: string;
  phone: string;
  inquiryType: string;
  tourMode: string;
  propertyTitle: string;
  preferredDate: string;
  message: string;
  status: string;
  createdAt: string;
}

interface CmsDashboardProps {
  initialPages: DashboardPageItem[];
  initialMedia: DashboardMediaItem[];
  initialProperties: DashboardPropertyItem[];
  initialAgents: DashboardAgentItem[];
  initialInquiries: DashboardInquiryItem[];
}

type NavSection = "pages" | "properties" | "agents" | "inquiries" | "templates" | "media";

export function CmsDashboard({
  initialPages,
  initialMedia,
  initialProperties,
  initialAgents,
  initialInquiries,
}: CmsDashboardProps) {
  const router = useRouter();
  const [section, setSection] = useState<NavSection>("pages");
  const [pagesList, setPagesList] = useState<DashboardPageItem[]>(initialPages);
  const [mediaList, setMediaList] = useState<DashboardMediaItem[]>(initialMedia);
  const [propertiesList, setPropertiesList] = useState<DashboardPropertyItem[]>(initialProperties);
  const [agentsList, setAgentsList] = useState<DashboardAgentItem[]>(initialAgents);
  const [inquiriesList, setInquiriesList] = useState<DashboardInquiryItem[]>(initialInquiries);

  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState<"all" | "published" | "draft">("all");
  const [propStatusFilter, setPropStatusFilter] = useState<string>("All");
  const [viewMode, setViewMode] = useState<"grid" | "table">("grid");

  // Create Page modal
  const [createOpen, setCreateOpen] = useState(false);
  const [newTitle, setNewTitle] = useState("");
  const [newSlug, setNewSlug] = useState("");
  const [selectedTemplateId, setSelectedTemplateId] = useState("re-brokerage-home");
  const [creating, setCreating] = useState(false);

  // Add Property modal
  const [propModalOpen, setPropModalOpen] = useState(false);
  const [propForm, setPropForm] = useState({
    title: "",
    status: "For Sale",
    propertyType: "Villa",
    price: "2850000",
    bedrooms: "4",
    bathrooms: "4",
    sqft: "4200",
    lotSize: "0.45 Acres",
    yearBuilt: "2025",
    address: "",
    city: "Beverly Hills, CA",
    neighborhood: "Trousdale Estates",
    featuredImage: RE_PHOTOS.villa,
    featured: true,
    description: "",
  });
  const [savingProp, setSavingProp] = useState(false);

  // Add Agent modal
  const [agentModalOpen, setAgentModalOpen] = useState(false);
  const [agentForm, setAgentForm] = useState({
    name: "",
    role: "Luxury Property Advisor",
    email: "",
    phone: "",
    licenseNumber: "DRE #02145900",
    specialties: "Architectural Homes, Relocation",
    salesVolume: "$140M+ Sold",
    photoUrl: RE_PHOTOS.agent2,
  });
  const [savingAgent, setSavingAgent] = useState(false);

  // Shared media picker for Property/Agent modals
  const [mediaPickerTarget, setMediaPickerTarget] = useState<"property" | "agent" | null>(null);

  // Media upload state
  const [uploadingMedia, setUploadingMedia] = useState(false);
  const [mediaUrlInput, setMediaUrlInput] = useState("");
  const [copiedId, setCopiedId] = useState<number | null>(null);
  const fileRef = useRef<HTMLInputElement>(null);

  const [toast, setToast] = useState<string | null>(null);
  const showToast = (msg: string) => {
    setToast(msg);
    setTimeout(() => setToast((c) => (c === msg ? null : c)), 2800);
  };

  const filteredPages = pagesList.filter((p) => {
    if (statusFilter !== "all" && p.status !== statusFilter) return false;
    if (
      search &&
      !p.title.toLowerCase().includes(search.toLowerCase()) &&
      !p.slug.toLowerCase().includes(search.toLowerCase())
    ) {
      return false;
    }
    return true;
  });

  const filteredProperties = propertiesList.filter((pr) => {
    if (propStatusFilter !== "All" && pr.status !== propStatusFilter) return false;
    return true;
  });

  const newLeadsCount = inquiriesList.filter((i) => i.status === "new").length;
  const activeForSaleCount = propertiesList.filter((p) => p.status === "For Sale").length;

  const handleCreatePage = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newTitle.trim()) return;
    setCreating(true);
    try {
      const res = await fetch("/api/pages", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          title: newTitle.trim(),
          slug: newSlug.trim() || undefined,
          templateId: selectedTemplateId,
        }),
      });
      const data = await res.json();
      if (res.ok && data.page) {
        router.push(`/editor/${data.page.id}`);
      } else {
        showToast(data.error || "Could not create page");
      }
    } finally {
      setCreating(false);
    }
  };

  const handleDuplicate = async (id: number) => {
    const res = await fetch(`/api/pages/${id}/duplicate`, { method: "POST" });
    const data = await res.json();
    if (res.ok && data.page) {
      const created: DashboardPageItem = {
        id: data.page.id,
        title: data.page.title,
        slug: data.page.slug,
        status: data.page.status,
        excerpt: data.page.excerpt || "",
        featuredImage: data.page.featuredImage || "",
        blockCount: Array.isArray(data.page.blocks) ? data.page.blocks.length : 0,
        updatedAt: data.page.updatedAt,
        publishedAt: data.page.publishedAt,
      };
      setPagesList((prev) => [created, ...prev]);
      showToast(`Duplicated "${data.page.title}"`);
    }
  };

  const handleToggleStatus = async (page: DashboardPageItem) => {
    const nextStatus = page.status === "published" ? "draft" : "published";
    const res = await fetch(`/api/pages/${page.id}`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ status: nextStatus }),
    });
    if (res.ok) {
      setPagesList((prev) =>
        prev.map((p) => (p.id === page.id ? { ...p, status: nextStatus } : p))
      );
      showToast(
        nextStatus === "published"
          ? `"${page.title}" published live`
          : `"${page.title}" moved to drafts`
      );
    }
  };

  const handleDeletePage = async (page: DashboardPageItem) => {
    if (!window.confirm(`Delete "${page.title}" permanently?`)) return;
    const res = await fetch(`/api/pages/${page.id}`, { method: "DELETE" });
    if (res.ok) {
      setPagesList((prev) => prev.filter((p) => p.id !== page.id));
      showToast(`Deleted "${page.title}"`);
    }
  };

  // Property CRUD
  const handleCreateProperty = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!propForm.title.trim()) return;
    setSavingProp(true);
    try {
      const res = await fetch("/api/properties", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          ...propForm,
          price: Number(propForm.price) || 0,
          bedrooms: Number(propForm.bedrooms) || 0,
          bathrooms: Number(propForm.bathrooms) || 0,
          sqft: Number(propForm.sqft) || 1000,
          yearBuilt: Number(propForm.yearBuilt) || 2024,
        }),
      });
      const data = await res.json();
      if (res.ok && data.property) {
        setPropertiesList((prev) => [data.property, ...prev]);
        setPropModalOpen(false);
        setPropForm((f) => ({ ...f, title: "", address: "", description: "" }));
        showToast(`Listed "${data.property.title}" — synced to live Property Grids`);
      } else {
        showToast(data.error || "Could not create property");
      }
    } finally {
      setSavingProp(false);
    }
  };

  const handleUpdatePropertyStatus = async (prop: DashboardPropertyItem, status: string) => {
    const res = await fetch(`/api/properties/${prop.id}`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ status }),
    });
    if (res.ok) {
      setPropertiesList((prev) =>
        prev.map((p) => (p.id === prop.id ? { ...p, status } : p))
      );
      showToast(`Updated "${prop.title}" to ${status}`);
    }
  };

  const handleTogglePropertyFeatured = async (prop: DashboardPropertyItem) => {
    const res = await fetch(`/api/properties/${prop.id}`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ featured: !prop.featured }),
    });
    if (res.ok) {
      setPropertiesList((prev) =>
        prev.map((p) => (p.id === prop.id ? { ...p, featured: !p.featured } : p))
      );
    }
  };

  const handleDeleteProperty = async (prop: DashboardPropertyItem) => {
    if (!window.confirm(`Remove listing "${prop.title}"?`)) return;
    const res = await fetch(`/api/properties/${prop.id}`, { method: "DELETE" });
    if (res.ok) {
      setPropertiesList((prev) => prev.filter((p) => p.id !== prop.id));
      showToast(`Removed "${prop.title}"`);
    }
  };

  // Agent CRUD
  const handleCreateAgent = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!agentForm.name.trim()) return;
    setSavingAgent(true);
    try {
      const res = await fetch("/api/agents", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(agentForm),
      });
      const data = await res.json();
      if (res.ok && data.agent) {
        setAgentsList((prev) => [data.agent, ...prev]);
        setAgentModalOpen(false);
        setAgentForm((f) => ({ ...f, name: "", email: "", phone: "" }));
        showToast(`Added advisor ${data.agent.name}`);
      }
    } finally {
      setSavingAgent(false);
    }
  };

  const handleDeleteAgent = async (agent: DashboardAgentItem) => {
    if (!window.confirm(`Remove advisor "${agent.name}"?`)) return;
    const res = await fetch(`/api/agents/${agent.id}`, { method: "DELETE" });
    if (res.ok) {
      setAgentsList((prev) => prev.filter((a) => a.id !== agent.id));
      showToast(`Removed ${agent.name}`);
    }
  };

  // Inquiries CRUD
  const handleUpdateInquiryStatus = async (inq: DashboardInquiryItem, status: string) => {
    const res = await fetch(`/api/inquiries/${inq.id}`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ status }),
    });
    if (res.ok) {
      setInquiriesList((prev) =>
        prev.map((x) => (x.id === inq.id ? { ...x, status } : x))
      );
      showToast(`Lead marked as ${status}`);
    }
  };

  const handleDeleteInquiry = async (inq: DashboardInquiryItem) => {
    const res = await fetch(`/api/inquiries/${inq.id}`, { method: "DELETE" });
    if (res.ok) {
      setInquiriesList((prev) => prev.filter((x) => x.id !== inq.id));
      showToast("Lead removed");
    }
  };

  // Media CRUD
  const handleUploadMedia = async (file: File) => {
    setUploadingMedia(true);
    try {
      const fd = new FormData();
      fd.append("file", file);
      const res = await fetch("/api/media/upload", { method: "POST", body: fd });
      const data = await res.json();
      if (res.ok && data.asset) {
        setMediaList((prev) => [data.asset, ...prev]);
        showToast(`Uploaded ${data.asset.filename}`);
      } else {
        showToast(data.error || "Upload failed");
      }
    } finally {
      setUploadingMedia(false);
    }
  };

  const handleAddMediaUrl = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!mediaUrlInput.trim()) return;
    setUploadingMedia(true);
    try {
      const res = await fetch("/api/media", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ url: mediaUrlInput.trim() }),
      });
      const data = await res.json();
      if (res.ok && data.asset) {
        setMediaList((prev) => [data.asset, ...prev]);
        setMediaUrlInput("");
        showToast("Added image URL to Media Library");
      } else {
        showToast(data.error || "Could not add URL");
      }
    } finally {
      setUploadingMedia(false);
    }
  };

  const handleDeleteMedia = async (asset: DashboardMediaItem) => {
    const res = await fetch(`/api/media/${asset.id}`, { method: "DELETE" });
    if (res.ok) {
      setMediaList((prev) => prev.filter((a) => a.id !== asset.id));
      showToast(`Removed ${asset.filename}`);
    }
  };

  return (
    <div className="min-h-screen flex bg-[#F4F4F2] text-slate-900">
      {/* LEFT REAL ESTATE CMS ADMIN RAIL */}
      <aside className="w-64 shrink-0 bg-slate-950 text-slate-200 flex flex-col justify-between border-r border-slate-800">
        <div>
          <div className="px-5 py-5 border-b border-slate-800/80 flex items-center gap-3">
            <div className="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-lg shadow-blue-600/30">
              <Building2 className="w-4 h-4" />
            </div>
            <div>
              <div className="text-sm font-bold tracking-tight text-white">EstateCraft CMS</div>
              <div className="text-[10px] font-mono uppercase tracking-wider text-blue-300">
                Real Estate Visual Suite
              </div>
            </div>
          </div>

          <div className="p-4 space-y-2">
            <button
              type="button"
              onClick={() => {
                setNewTitle("");
                setNewSlug("");
                setSelectedTemplateId("re-brokerage-home");
                setCreateOpen(true);
              }}
              className="w-full py-2.5 px-3 rounded-xl text-xs font-semibold bg-blue-600 hover:bg-blue-500 text-white flex items-center justify-center gap-2 shadow-lg shadow-blue-600/20 transition-all"
            >
              <Plus className="w-4 h-4" /> New Visual Page
            </button>
            <button
              type="button"
              onClick={() => {
                setSection("properties");
                setPropModalOpen(true);
              }}
              className="w-full py-2 px-3 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/15 text-white flex items-center justify-center gap-2 transition-all"
            >
              <Building2 className="w-3.5 h-3.5 text-emerald-400" /> Add Property Listing
            </button>
          </div>

          <nav className="px-3 space-y-1">
            <div className="px-3 pt-2 pb-1 text-[10px] font-mono uppercase tracking-wider text-slate-500">
              Website Builder
            </div>
            {(
              [
                { id: "pages", label: "Visual Pages", Icon: FileText, badge: pagesList.length },
                { id: "templates", label: "Real Estate Templates", Icon: LayoutTemplate, badge: STARTER_PAGE_TEMPLATES.length },
                { id: "media", label: "Media Library", Icon: ImageIcon, badge: mediaList.length },
              ] as const
            ).map((item) => {
              const active = section === item.id;
              return (
                <button
                  key={item.id}
                  type="button"
                  onClick={() => setSection(item.id)}
                  className={`w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-xs font-medium transition-colors ${
                    active ? "bg-white/12 text-white" : "text-slate-400 hover:text-white hover:bg-white/5"
                  }`}
                >
                  <span className="flex items-center gap-2.5">
                    <item.Icon className="w-4 h-4" />
                    {item.label}
                  </span>
                  <span className="text-[10px] font-mono px-1.5 py-0.5 rounded bg-white/10 text-slate-300">
                    {item.badge}
                  </span>
                </button>
              );
            })}

            <div className="px-3 pt-4 pb-1 text-[10px] font-mono uppercase tracking-wider text-slate-500">
              Real Estate Inventory
            </div>
            {(
              [
                { id: "properties", label: "Properties", Icon: Building2, badge: propertiesList.length, highlight: false },
                { id: "agents", label: "Agents & Brokers", Icon: Users, badge: agentsList.length, highlight: false },
                { id: "inquiries", label: "Leads & Tours", Icon: Inbox, badge: inquiriesList.length, highlight: newLeadsCount > 0 },
              ] as const
            ).map((item) => {
              const active = section === item.id;
              return (
                <button
                  key={item.id}
                  type="button"
                  onClick={() => setSection(item.id)}
                  className={`w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-xs font-medium transition-colors ${
                    active ? "bg-white/12 text-white" : "text-slate-400 hover:text-white hover:bg-white/5"
                  }`}
                >
                  <span className="flex items-center gap-2.5">
                    <item.Icon className="w-4 h-4" />
                    {item.label}
                  </span>
                  <span
                    className={`text-[10px] font-mono px-1.5 py-0.5 rounded ${
                      item.highlight
                        ? "bg-emerald-500 text-slate-950 font-bold"
                        : "bg-white/10 text-slate-300"
                    }`}
                  >
                    {item.badge}
                  </span>
                </button>
              );
            })}
          </nav>
        </div>

        <div className="p-4 border-t border-slate-800/80">
          <div className="rounded-xl bg-slate-900 border border-slate-800 p-3 space-y-1.5">
            <div className="flex items-center gap-1.5 text-[11px] font-semibold text-white">
              <Sparkles className="w-3.5 h-3.5 text-blue-400" />
              30 Visual & Real Estate Blocks
            </div>
            <p className="text-[11px] text-slate-400 leading-relaxed">
              Properties & Agents managed here auto-sync into your visual pages in real time.
            </p>
          </div>
        </div>
      </aside>

      {/* MAIN WORKSPACE */}
      <main className="flex-1 overflow-y-auto">
        <div className="max-w-7xl mx-auto px-6 lg:px-10 py-8 space-y-7">
          {/* ================= PAGES SECTION ================= */}
          {section === "pages" && (
            <>
              <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                  <p className="text-xs font-mono uppercase tracking-widest text-slate-400">
                    Real Estate Website Manager
                  </p>
                  <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-950 mt-0.5">
                    Visual Pages & Property Microsites
                  </h1>
                </div>
                <button
                  type="button"
                  onClick={() => {
                    setNewTitle("");
                    setNewSlug("");
                    setCreateOpen(true);
                  }}
                  className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 shadow-sm transition-colors self-start sm:self-auto"
                >
                  <Plus className="w-4 h-4" /> Create Visual Page
                </button>
              </div>

              <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <StatCard label="Website Pages" value={pagesList.length} sub="Editable visual layouts" />
                <StatCard label="Active For Sale" value={activeForSaleCount} sub={`${propertiesList.length} total listings`} accent="emerald" />
                <StatCard label="New Tour Leads" value={newLeadsCount} sub={`${inquiriesList.length} total inquiries`} accent="amber" />
                <StatCard label="Brokerage Agents" value={agentsList.length} sub="Synced to Agent blocks" accent="blue" />
              </div>

              <div className="flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-xl border border-slate-200/90 shadow-2xs">
                <div className="flex items-center gap-2 flex-1 min-w-[220px]">
                  <div className="relative flex-1 max-w-sm">
                    <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-2.5" />
                    <input
                      type="text"
                      value={search}
                      onChange={(e) => setSearch(e.target.value)}
                      placeholder="Search pages by title or slug..."
                      className="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:bg-white focus:border-blue-500"
                    />
                  </div>
                  <div className="flex items-center bg-slate-100 p-0.5 rounded-lg">
                    {(["all", "published", "draft"] as const).map((st) => (
                      <button
                        key={st}
                        type="button"
                        onClick={() => setStatusFilter(st)}
                        className={`px-2.5 py-1 rounded-md text-xs font-medium capitalize transition-colors ${
                          statusFilter === st ? "bg-white text-slate-900 shadow-2xs" : "text-slate-500 hover:text-slate-800"
                        }`}
                      >
                        {st}
                      </button>
                    ))}
                  </div>
                </div>

                <div className="flex items-center bg-slate-100 p-0.5 rounded-lg">
                  <button
                    type="button"
                    onClick={() => setViewMode("grid")}
                    className={`p-1.5 rounded-md ${viewMode === "grid" ? "bg-white text-slate-900 shadow-2xs" : "text-slate-500"}`}
                  >
                    <LayoutGrid className="w-3.5 h-3.5" />
                  </button>
                  <button
                    type="button"
                    onClick={() => setViewMode("table")}
                    className={`p-1.5 rounded-md ${viewMode === "table" ? "bg-white text-slate-900 shadow-2xs" : "text-slate-500"}`}
                  >
                    <List className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              {viewMode === "grid" ? (
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                  {filteredPages.map((page) => (
                    <article
                      key={page.id}
                      className="group bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-2xs hover:shadow-lg hover:border-slate-300 transition-all flex flex-col justify-between"
                    >
                      <div>
                        <div className="relative h-44 bg-slate-100 overflow-hidden border-b border-slate-100">
                          {page.featuredImage ? (
                            <img
                              src={page.featuredImage}
                              alt={page.title}
                              className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                            />
                          ) : (
                            <div className="w-full h-full flex items-center justify-center bg-slate-100 text-slate-400">
                              <LayoutTemplate className="w-10 h-10 opacity-40" />
                            </div>
                          )}
                          <div className="absolute top-3 left-3 flex items-center gap-1.5">
                            <span
                              className={`px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider backdrop-blur-md ${
                                page.status === "published"
                                  ? "bg-emerald-500/90 text-white"
                                  : "bg-amber-400/95 text-slate-950"
                              }`}
                            >
                              {page.status}
                            </span>
                            <span className="px-2 py-0.5 rounded-full text-[10px] font-mono bg-slate-900/75 text-white backdrop-blur-md">
                              {page.blockCount} blocks
                            </span>
                          </div>
                        </div>

                        <div className="p-5 space-y-2">
                          <h2 className="text-base font-bold text-slate-950 leading-snug line-clamp-1">
                            {page.title}
                          </h2>
                          <p className="text-xs font-mono text-blue-600 truncate">/p/{page.slug}</p>
                          <p className="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                            {page.excerpt || "Real estate page built visually with EstateCraft CMS."}
                          </p>
                        </div>
                      </div>

                      <div className="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-2">
                        <Link
                          href={`/editor/${page.id}`}
                          className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600 transition-colors"
                        >
                          <Pencil className="w-3.5 h-3.5" /> Edit Visually
                        </Link>
                        <div className="flex items-center gap-1">
                          <Link
                            href={`/p/${page.slug}`}
                            target="_blank"
                            title="View Live Page"
                            className="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-white border border-transparent hover:border-slate-200"
                          >
                            <ExternalLink className="w-3.5 h-3.5" />
                          </Link>
                          <button
                            type="button"
                            onClick={() => handleToggleStatus(page)}
                            title={page.status === "published" ? "Unpublish" : "Publish"}
                            className="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-white border border-transparent hover:border-slate-200"
                          >
                            <Globe className="w-3.5 h-3.5" />
                          </button>
                          <button
                            type="button"
                            onClick={() => handleDuplicate(page.id)}
                            title="Duplicate"
                            className="p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-white border border-transparent hover:border-slate-200"
                          >
                            <Copy className="w-3.5 h-3.5" />
                          </button>
                          <button
                            type="button"
                            onClick={() => handleDeletePage(page)}
                            title="Delete"
                            className="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-white border border-transparent hover:border-slate-200"
                          >
                            <Trash2 className="w-3.5 h-3.5" />
                          </button>
                        </div>
                      </div>
                    </article>
                  ))}
                </div>
              ) : (
                <div className="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                  <table className="w-full text-left border-collapse">
                    <thead>
                      <tr className="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th className="py-3 px-4">Page</th>
                        <th className="py-3 px-4">Status</th>
                        <th className="py-3 px-4">Blocks</th>
                        <th className="py-3 px-4">Updated</th>
                        <th className="py-3 px-4 text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 text-xs">
                      {filteredPages.map((page) => (
                        <tr key={page.id} className="hover:bg-slate-50/70">
                          <td className="py-3 px-4">
                            <div className="font-semibold text-slate-900">{page.title}</div>
                            <div className="font-mono text-[11px] text-slate-400">/p/{page.slug}</div>
                          </td>
                          <td className="py-3 px-4">
                            <span
                              className={`inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase ${
                                page.status === "published"
                                  ? "bg-emerald-50 text-emerald-700 border border-emerald-200"
                                  : "bg-amber-50 text-amber-800 border border-amber-200"
                              }`}
                            >
                              {page.status}
                            </span>
                          </td>
                          <td className="py-3 px-4 font-mono text-slate-600">{page.blockCount}</td>
                          <td className="py-3 px-4 text-slate-500">
                            <span className="inline-flex items-center gap-1">
                              <Clock className="w-3 h-3" />
                              {new Date(page.updatedAt).toLocaleDateString()}
                            </span>
                          </td>
                          <td className="py-3 px-4 text-right">
                            <div className="inline-flex items-center gap-1.5">
                              <Link
                                href={`/editor/${page.id}`}
                                className="px-2.5 py-1 rounded-md bg-slate-900 text-white font-semibold hover:bg-blue-600"
                              >
                                Edit
                              </Link>
                              <Link
                                href={`/p/${page.slug}`}
                                target="_blank"
                                className="px-2 py-1 rounded-md border border-slate-200 text-slate-600 hover:text-blue-600"
                              >
                                View
                              </Link>
                              <button
                                type="button"
                                onClick={() => handleDeletePage(page)}
                                className="p-1.5 text-slate-400 hover:text-red-600"
                              >
                                <Trash2 className="w-3.5 h-3.5" />
                              </button>
                            </div>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              )}
            </>
          )}

          {/* ================= PROPERTIES INVENTORY SECTION ================= */}
          {section === "properties" && (
            <div className="space-y-6">
              <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                  <p className="text-xs font-mono uppercase tracking-widest text-slate-400">
                    MLS & Portfolio Inventory
                  </p>
                  <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-950 mt-0.5">
                    Property Listings ({propertiesList.length})
                  </h1>
                  <p className="text-xs text-slate-500 mt-1">
                    Every property added or updated here automatically syncs to live Property Grid blocks across your website.
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => setPropModalOpen(true)}
                  className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 shadow-sm"
                >
                  <Plus className="w-4 h-4" /> Add New Listing
                </button>
              </div>

              <div className="flex flex-wrap gap-1.5">
                {["All", "For Sale", "For Rent", "Pending", "Sold"].map((st) => (
                  <button
                    key={st}
                    type="button"
                    onClick={() => setPropStatusFilter(st)}
                    className={`px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors ${
                      propStatusFilter === st
                        ? "bg-slate-900 text-white border-slate-900"
                        : "bg-white text-slate-600 border-slate-200 hover:border-slate-400"
                    }`}
                  >
                    {st}
                  </button>
                ))}
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                {filteredProperties.map((prop) => (
                  <div
                    key={prop.id}
                    className="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs flex flex-col justify-between"
                  >
                    <div>
                      <div className="relative h-44 bg-slate-100">
                        <img
                          src={prop.featuredImage}
                          alt={prop.title}
                          className="w-full h-full object-cover"
                        />
                        <div className="absolute top-3 left-3 flex items-center gap-1.5">
                          <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-950/85 text-white">
                            {prop.status}
                          </span>
                          <span className="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white/90 text-slate-900">
                            {prop.propertyType}
                          </span>
                        </div>
                        <button
                          type="button"
                          onClick={() => handleTogglePropertyFeatured(prop)}
                          title="Toggle Featured"
                          className={`absolute top-3 right-3 p-1.5 rounded-full backdrop-blur-xs ${
                            prop.featured
                              ? "bg-amber-400 text-slate-950"
                              : "bg-slate-900/50 text-white hover:bg-slate-900"
                          }`}
                        >
                          <Star className={`w-3.5 h-3.5 ${prop.featured ? "fill-slate-950" : ""}`} />
                        </button>
                        <div className="absolute bottom-3 left-3 px-2.5 py-1 rounded-lg bg-slate-950/85 text-white text-sm font-bold">
                          {prop.priceLabel}
                        </div>
                      </div>
                      <div className="p-4 space-y-2">
                        <div className="flex items-center gap-1 text-[11px] text-slate-500">
                          <MapPin className="w-3 h-3 text-blue-600" />
                          {prop.neighborhood}, {prop.city}
                        </div>
                        <h3 className="text-sm font-bold text-slate-950 line-clamp-1">{prop.title}</h3>
                        <div className="flex items-center gap-3 text-[11px] text-slate-600 pt-1">
                          <span className="inline-flex items-center gap-1">
                            <BedDouble className="w-3.5 h-3.5 text-slate-400" /> {prop.bedrooms} bd
                          </span>
                          <span className="inline-flex items-center gap-1">
                            <Bath className="w-3.5 h-3.5 text-slate-400" /> {prop.bathrooms} ba
                          </span>
                          <span className="inline-flex items-center gap-1">
                            <Maximize2 className="w-3 h-3 text-slate-400" /> {prop.sqft.toLocaleString()} sqft
                          </span>
                        </div>
                      </div>
                    </div>

                    <div className="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2">
                      <select
                        value={prop.status}
                        onChange={(e) => handleUpdatePropertyStatus(prop, e.target.value)}
                        className="text-xs px-2 py-1 rounded-lg border border-slate-200 bg-white font-medium"
                      >
                        <option value="For Sale">For Sale</option>
                        <option value="For Rent">For Rent</option>
                        <option value="Pending">Pending</option>
                        <option value="Sold">Sold</option>
                      </select>
                      <button
                        type="button"
                        onClick={() => handleDeleteProperty(prop)}
                        className="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-white"
                        title="Delete property"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* ================= AGENTS DIRECTORY SECTION ================= */}
          {section === "agents" && (
            <div className="space-y-6">
              <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                  <p className="text-xs font-mono uppercase tracking-widest text-slate-400">
                    Brokerage Team
                  </p>
                  <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-950 mt-0.5">
                    Real Estate Agents & Advisors ({agentsList.length})
                  </h1>
                </div>
                <button
                  type="button"
                  onClick={() => setAgentModalOpen(true)}
                  className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700"
                >
                  <Plus className="w-4 h-4" /> Add Advisor
                </button>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                {agentsList.map((ag) => (
                  <div
                    key={ag.id}
                    className="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs"
                  >
                    <div className="relative h-48 bg-slate-100">
                      <img
                        src={ag.photoUrl}
                        alt={ag.name}
                        className="w-full h-full object-cover object-top"
                      />
                      <span className="absolute bottom-3 left-3 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-950/85 text-white text-[11px] font-semibold">
                        <Award className="w-3.5 h-3.5 text-amber-400" /> {ag.salesVolume}
                      </span>
                    </div>
                    <div className="p-5 space-y-2.5">
                      <div className="flex items-start justify-between gap-2">
                        <div>
                          <h3 className="text-base font-bold text-slate-950">{ag.name}</h3>
                          <p className="text-xs text-slate-500">{ag.role}</p>
                          <p className="text-[10px] font-mono text-slate-400 mt-0.5">{ag.licenseNumber}</p>
                        </div>
                        <button
                          type="button"
                          onClick={() => handleDeleteAgent(ag)}
                          className="p-1.5 text-slate-400 hover:text-red-600"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      </div>
                      <p className="text-xs text-slate-600">{ag.specialties}</p>
                      <div className="pt-2 border-t border-slate-100 space-y-1 text-xs text-slate-600">
                        <div className="flex items-center gap-2">
                          <Phone className="w-3.5 h-3.5 text-slate-400" /> {ag.phone}
                        </div>
                        <div className="flex items-center gap-2 truncate">
                          <Mail className="w-3.5 h-3.5 text-slate-400" /> {ag.email}
                        </div>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* ================= LEADS & TOUR REQUESTS INBOX ================= */}
          {section === "inquiries" && (
            <div className="space-y-6">
              <div>
                <p className="text-xs font-mono uppercase tracking-widest text-slate-400">
                  Real Estate CRM Inbox
                </p>
                <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-950 mt-0.5">
                  Tour Bookings & Property Leads ({inquiriesList.length})
                </h1>
                <p className="text-xs text-slate-500 mt-1">
                  All private tour requests and home valuation inquiries submitted from your live visual pages arrive here immediately.
                </p>
              </div>

              <div className="space-y-3">
                {inquiriesList.map((inq) => (
                  <div
                    key={inq.id}
                    className="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4"
                  >
                    <div className="space-y-1.5 flex-1">
                      <div className="flex flex-wrap items-center gap-2">
                        <span className="text-sm font-bold text-slate-950">{inq.name}</span>
                        <span className="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                          {inq.inquiryType}
                        </span>
                        {inq.tourMode && (
                          <span className="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-700">
                            {inq.tourMode}
                          </span>
                        )}
                      </div>
                      <div className="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span className="inline-flex items-center gap-1">
                          <Mail className="w-3.5 h-3.5" /> {inq.email}
                        </span>
                        {inq.phone && (
                          <span className="inline-flex items-center gap-1">
                            <Phone className="w-3.5 h-3.5" /> {inq.phone}
                          </span>
                        )}
                        {inq.preferredDate && (
                          <span className="inline-flex items-center gap-1 text-slate-700 font-medium">
                            <Calendar className="w-3.5 h-3.5 text-blue-600" /> {inq.preferredDate}
                          </span>
                        )}
                      </div>
                      {inq.propertyTitle && (
                        <div className="text-xs font-semibold text-slate-800">
                          Property: <span className="text-blue-700">{inq.propertyTitle}</span>
                        </div>
                      )}
                      {inq.message && (
                        <p className="text-xs text-slate-600 bg-slate-50 p-2.5 rounded-lg border border-slate-100">
                          {inq.message}
                        </p>
                      )}
                    </div>

                    <div className="flex items-center gap-2 shrink-0">
                      <select
                        value={inq.status}
                        onChange={(e) => handleUpdateInquiryStatus(inq, e.target.value)}
                        className={`text-xs font-semibold px-3 py-1.5 rounded-lg border ${
                          inq.status === "new"
                            ? "bg-emerald-50 border-emerald-300 text-emerald-800"
                            : inq.status === "scheduled"
                            ? "bg-blue-50 border-blue-300 text-blue-800"
                            : "bg-slate-50 border-slate-200 text-slate-700"
                        }`}
                      >
                        <option value="new">New Lead</option>
                        <option value="contacted">Contacted</option>
                        <option value="scheduled">Tour Scheduled</option>
                        <option value="closed">Closed</option>
                      </select>
                      <button
                        type="button"
                        onClick={() => handleDeleteInquiry(inq)}
                        className="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* ================= TEMPLATES SECTION ================= */}
          {section === "templates" && (
            <div className="space-y-6">
              <div>
                <p className="text-xs font-mono uppercase tracking-widest text-slate-400">
                  Real Estate Blueprints
                </p>
                <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-950 mt-0.5">
                  Starter Real Estate Page Templates
                </h1>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                {STARTER_PAGE_TEMPLATES.map((tpl) => (
                  <div
                    key={tpl.id}
                    className="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs hover:shadow-lg transition-all flex flex-col justify-between"
                  >
                    <div>
                      <div className="h-48 bg-slate-100 overflow-hidden border-b border-slate-100 relative">
                        {tpl.thumbnail ? (
                          <img src={tpl.thumbnail} alt={tpl.name} className="w-full h-full object-cover" />
                        ) : (
                          <div className="w-full h-full flex flex-col items-center justify-center bg-slate-50 text-slate-400 gap-2">
                            <Plus className="w-8 h-8" />
                            <span className="text-xs font-medium">Open Blank Canvas</span>
                          </div>
                        )}
                        <span className="absolute top-3 left-3 px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase bg-slate-900/80 text-white">
                          {tpl.category}
                        </span>
                      </div>
                      <div className="p-5 space-y-1.5">
                        <h3 className="text-base font-bold text-slate-950">{tpl.name}</h3>
                        <p className="text-xs text-slate-500 leading-relaxed">{tpl.description}</p>
                      </div>
                    </div>
                    <div className="px-5 py-3.5 border-t border-slate-100 bg-slate-50/70 flex justify-end">
                      <button
                        type="button"
                        onClick={() => {
                          setSelectedTemplateId(tpl.id);
                          setNewTitle(tpl.id === "blank" ? "New Real Estate Page" : tpl.name);
                          setNewSlug("");
                          setCreateOpen(true);
                        }}
                        className="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-blue-600"
                      >
                        Use Template <Plus className="w-3.5 h-3.5" />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* ================= MEDIA LIBRARY SECTION ================= */}
          {section === "media" && (
            <div className="space-y-6">
              <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                  <p className="text-xs font-mono uppercase tracking-widest text-slate-400">
                    Property Photography Repository
                  </p>
                  <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-950 mt-0.5">
                    Media Library
                  </h1>
                </div>
                <div>
                  <input
                    ref={fileRef}
                    type="file"
                    accept="image/*"
                    className="hidden"
                    onChange={(e) => {
                      const f = e.target.files?.[0];
                      if (f) handleUploadMedia(f);
                    }}
                  />
                  <button
                    type="button"
                    disabled={uploadingMedia}
                    onClick={() => fileRef.current?.click()}
                    className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50"
                  >
                    {uploadingMedia ? <Loader2 className="w-4 h-4 animate-spin" /> : <Upload className="w-4 h-4" />}
                    Upload Property Photo
                  </button>
                </div>
              </div>

              <form
                onSubmit={handleAddMediaUrl}
                className="flex flex-wrap items-center gap-2 bg-white p-3 rounded-xl border border-slate-200"
              >
                <Link2 className="w-4 h-4 text-slate-400 ml-1" />
                <input
                  type="text"
                  value={mediaUrlInput}
                  onChange={(e) => setMediaUrlInput(e.target.value)}
                  placeholder="Or paste an external image URL (https://...) to add to your CMS library"
                  className="flex-1 min-w-[220px] text-xs px-2 py-1.5 focus:outline-none"
                />
                <button
                  type="submit"
                  disabled={uploadingMedia || !mediaUrlInput.trim()}
                  className="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 disabled:opacity-40"
                >
                  Add URL
                </button>
              </form>

              <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                {mediaList.map((asset) => (
                  <div
                    key={asset.id}
                    className="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs group"
                  >
                    <div className="aspect-[4/3] bg-slate-100 overflow-hidden">
                      <img
                        src={asset.url}
                        alt={asset.altText}
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                      />
                    </div>
                    <div className="p-3 space-y-2">
                      <div>
                        <p className="text-xs font-semibold text-slate-900 truncate">{asset.filename}</p>
                        <p className="text-[11px] text-slate-400 truncate">{asset.altText || "No alt text"}</p>
                      </div>
                      <div className="flex items-center justify-between pt-1 border-t border-slate-100">
                        <button
                          type="button"
                          onClick={() => {
                            navigator.clipboard?.writeText(asset.url);
                            setCopiedId(asset.id);
                            setTimeout(() => setCopiedId(null), 1500);
                          }}
                          className="text-[11px] font-medium text-blue-600 hover:text-blue-700 inline-flex items-center gap-1"
                        >
                          {copiedId === asset.id ? (
                            <>
                              <Check className="w-3 h-3" /> Copied
                            </>
                          ) : (
                            <>
                              <Copy className="w-3 h-3" /> Copy URL
                            </>
                          )}
                        </button>
                        <button
                          type="button"
                          onClick={() => handleDeleteMedia(asset)}
                          className="text-slate-400 hover:text-red-600 p-1"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}
        </div>
      </main>

      {/* CREATE NEW VISUAL PAGE MODAL */}
      {createOpen && (
        <div
          onClick={() => setCreateOpen(false)}
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
          >
            <div className="flex items-center justify-between px-6 py-4 border-b border-slate-200">
              <div>
                <h2 className="text-base font-bold text-slate-950">Create New Real Estate Page</h2>
                <p className="text-xs text-slate-500">Pick a blueprint and launch the drag-and-drop visual editor.</p>
              </div>
              <button type="button" onClick={() => setCreateOpen(false)} className="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                <X className="w-4 h-4" />
              </button>
            </div>
            <form onSubmit={handleCreatePage} className="p-6 space-y-5">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">Page Title</label>
                  <input
                    type="text"
                    required
                    autoFocus
                    value={newTitle}
                    onChange={(e) => setNewTitle(e.target.value)}
                    placeholder="e.g. Malibu Waterfront Collection"
                    className="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-blue-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">URL Slug (optional)</label>
                  <div className="flex items-center border border-slate-300 rounded-lg overflow-hidden">
                    <span className="px-2.5 py-2 text-xs font-mono bg-slate-50 text-slate-400 border-r border-slate-200">/p/</span>
                    <input
                      type="text"
                      value={newSlug}
                      onChange={(e) => setNewSlug(e.target.value)}
                      placeholder="auto-generated"
                      className="flex-1 px-2.5 py-2 text-xs font-mono focus:outline-none"
                    />
                  </div>
                </div>
              </div>
              <div className="grid grid-cols-2 gap-3">
                {STARTER_PAGE_TEMPLATES.map((tpl) => {
                  const active = selectedTemplateId === tpl.id;
                  return (
                    <button
                      key={tpl.id}
                      type="button"
                      onClick={() => setSelectedTemplateId(tpl.id)}
                      className={`text-left p-3 rounded-xl border transition-all ${
                        active ? "border-blue-600 ring-2 ring-blue-600/20 bg-blue-50/30" : "border-slate-200 hover:border-slate-300"
                      }`}
                    >
                      <div className="flex items-center justify-between">
                        <span className="text-xs font-bold text-slate-900">{tpl.name}</span>
                        <span className="text-[10px] text-slate-400">{tpl.category}</span>
                      </div>
                      <p className="text-[11px] text-slate-500 mt-1 line-clamp-2">{tpl.description}</p>
                    </button>
                  );
                })}
              </div>
              <div className="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onClick={() => setCreateOpen(false)} className="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-100">
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={creating || !newTitle.trim()}
                  className="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50"
                >
                  {creating ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Sparkles className="w-3.5 h-3.5" />}
                  Launch Visual Editor
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* ADD PROPERTY LISTING MODAL */}
      {propModalOpen && (
        <div
          onClick={() => setPropModalOpen(false)}
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white rounded-2xl shadow-2xl border border-slate-200"
          >
            <div className="flex items-center justify-between px-6 py-4 border-b border-slate-200">
              <h2 className="text-base font-bold text-slate-950">Add New Property Listing</h2>
              <button type="button" onClick={() => setPropModalOpen(false)} className="p-1.5 text-slate-400 hover:bg-slate-100 rounded-lg">
                <X className="w-4 h-4" />
              </button>
            </div>
            <form onSubmit={handleCreateProperty} className="p-6 space-y-4 text-xs">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Listing Headline *</label>
                  <input
                    required
                    type="text"
                    value={propForm.title}
                    onChange={(e) => setPropForm((f) => ({ ...f, title: e.target.value }))}
                    placeholder="e.g. Oceanfront Glass Villa"
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Price (USD) *</label>
                  <input
                    required
                    type="number"
                    value={propForm.price}
                    onChange={(e) => setPropForm((f) => ({ ...f, price: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg font-mono"
                  />
                </div>
              </div>
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Status</label>
                  <select
                    value={propForm.status}
                    onChange={(e) => setPropForm((f) => ({ ...f, status: e.target.value }))}
                    className="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white"
                  >
                    <option value="For Sale">For Sale</option>
                    <option value="For Rent">For Rent</option>
                    <option value="Pending">Pending</option>
                    <option value="Sold">Sold</option>
                  </select>
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Type</label>
                  <select
                    value={propForm.propertyType}
                    onChange={(e) => setPropForm((f) => ({ ...f, propertyType: e.target.value }))}
                    className="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white"
                  >
                    <option value="Villa">Villa</option>
                    <option value="Penthouse">Penthouse</option>
                    <option value="Single Family">Single Family</option>
                    <option value="Estate">Estate</option>
                    <option value="Condo">Condo</option>
                  </select>
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Beds</label>
                  <input
                    type="number"
                    value={propForm.bedrooms}
                    onChange={(e) => setPropForm((f) => ({ ...f, bedrooms: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Baths</label>
                  <input
                    type="number"
                    value={propForm.bathrooms}
                    onChange={(e) => setPropForm((f) => ({ ...f, bathrooms: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Sq Ft</label>
                  <input
                    type="number"
                    value={propForm.sqft}
                    onChange={(e) => setPropForm((f) => ({ ...f, sqft: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Neighborhood</label>
                  <input
                    type="text"
                    value={propForm.neighborhood}
                    onChange={(e) => setPropForm((f) => ({ ...f, neighborhood: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">City, State</label>
                  <input
                    type="text"
                    value={propForm.city}
                    onChange={(e) => setPropForm((f) => ({ ...f, city: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
              </div>
              <div className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <img
                  src={propForm.featuredImage}
                  alt="Listing cover"
                  className="w-20 h-14 object-cover rounded-lg border border-slate-200"
                />
                <div className="flex-1">
                  <div className="font-semibold text-slate-800">Featured Property Photo</div>
                  <p className="text-[11px] text-slate-500">Pick from your uploaded CMS Media Library</p>
                </div>
                <button
                  type="button"
                  onClick={() => setMediaPickerTarget("property")}
                  className="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-blue-600"
                >
                  Choose Photo
                </button>
              </div>
              <div className="flex items-center justify-between pt-2 border-t border-slate-100">
                <label className="flex items-center gap-2 font-medium text-slate-700 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={propForm.featured}
                    onChange={(e) => setPropForm((f) => ({ ...f, featured: e.target.checked }))}
                  />
                  Mark as Featured Signature Listing
                </label>
                <div className="flex items-center gap-2">
                  <button type="button" onClick={() => setPropModalOpen(false)} className="px-4 py-2 rounded-lg text-slate-600 hover:bg-slate-100">
                    Cancel
                  </button>
                  <button
                    type="submit"
                    disabled={savingProp}
                    className="px-5 py-2 rounded-lg bg-blue-600 text-white font-semibold hover:bg-blue-700 disabled:opacity-50"
                  >
                    {savingProp ? "Saving..." : "Publish Listing"}
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* ADD AGENT MODAL */}
      {agentModalOpen && (
        <div
          onClick={() => setAgentModalOpen(false)}
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
          >
            <div className="flex items-center justify-between px-6 py-4 border-b border-slate-200">
              <h2 className="text-base font-bold text-slate-950">Add Real Estate Advisor</h2>
              <button type="button" onClick={() => setAgentModalOpen(false)} className="p-1.5 text-slate-400 hover:bg-slate-100 rounded-lg">
                <X className="w-4 h-4" />
              </button>
            </div>
            <form onSubmit={handleCreateAgent} className="p-6 space-y-3.5 text-xs">
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Full Name *</label>
                  <input
                    required
                    type="text"
                    value={agentForm.name}
                    onChange={(e) => setAgentForm((f) => ({ ...f, name: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Title / Role</label>
                  <input
                    type="text"
                    value={agentForm.role}
                    onChange={(e) => setAgentForm((f) => ({ ...f, role: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Email</label>
                  <input
                    type="email"
                    value={agentForm.email}
                    onChange={(e) => setAgentForm((f) => ({ ...f, email: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Phone</label>
                  <input
                    type="text"
                    value={agentForm.phone}
                    onChange={(e) => setAgentForm((f) => ({ ...f, phone: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">License #</label>
                  <input
                    type="text"
                    value={agentForm.licenseNumber}
                    onChange={(e) => setAgentForm((f) => ({ ...f, licenseNumber: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg font-mono"
                  />
                </div>
                <div>
                  <label className="block font-semibold text-slate-700 mb-1">Sales Volume</label>
                  <input
                    type="text"
                    value={agentForm.salesVolume}
                    onChange={(e) => setAgentForm((f) => ({ ...f, salesVolume: e.target.value }))}
                    className="w-full px-3 py-2 border border-slate-300 rounded-lg"
                  />
                </div>
              </div>
              <div className="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <img src={agentForm.photoUrl} alt="Agent" className="w-12 h-12 rounded-full object-cover" />
                <div className="flex-1 text-[11px] text-slate-600">Advisor Portrait</div>
                <button
                  type="button"
                  onClick={() => setMediaPickerTarget("agent")}
                  className="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-blue-600"
                >
                  Pick Portrait
                </button>
              </div>
              <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onClick={() => setAgentModalOpen(false)} className="px-4 py-2 rounded-lg text-slate-600 hover:bg-slate-100">
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={savingAgent}
                  className="px-5 py-2 rounded-lg bg-blue-600 text-white font-semibold hover:bg-blue-700 disabled:opacity-50"
                >
                  {savingAgent ? "Saving..." : "Save Advisor"}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* MEDIA LIBRARY PICKER FOR PROPERTY / AGENT MODALS */}
      <MediaLibraryModal
        open={mediaPickerTarget !== null}
        onClose={() => setMediaPickerTarget(null)}
        onSelect={(asset) => {
          if (mediaPickerTarget === "property") {
            setPropForm((f) => ({ ...f, featuredImage: asset.url }));
          } else if (mediaPickerTarget === "agent") {
            setAgentForm((f) => ({ ...f, photoUrl: asset.url }));
          }
          setMediaPickerTarget(null);
        }}
      />

      {toast && (
        <div className="fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-xl flex items-center gap-2">
          <Check className="w-3.5 h-3.5 text-emerald-400" />
          {toast}
        </div>
      )}
    </div>
  );
}

function StatCard({
  label,
  value,
  sub,
  accent,
}: {
  label: string;
  value: number;
  sub: string;
  accent?: "emerald" | "amber" | "blue";
}) {
  const dotColor =
    accent === "emerald"
      ? "bg-emerald-500"
      : accent === "amber"
      ? "bg-amber-400"
      : accent === "blue"
      ? "bg-blue-600"
      : "bg-slate-900";

  return (
    <div className="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
      <div className="flex items-center gap-2 text-xs font-medium text-slate-500">
        <span className={`w-2 h-2 rounded-full ${dotColor}`} />
        {label}
      </div>
      <div className="text-3xl font-bold tracking-tight text-slate-950 mt-2">{value}</div>
      <div className="text-[11px] text-slate-400 mt-1">{sub}</div>
    </div>
  );
}
