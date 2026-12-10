import type { MetadataRoute } from "next";

// Le plan du site a besoin de l'adresse réelle du site (NEXT_PUBLIC_SITE_URL).
export default function sitemap(): MetadataRoute.Sitemap {
  const siteUrl = process.env.NEXT_PUBLIC_SITE_URL?.replace(/\/$/, "");
  if (!siteUrl) return [];
  return ["", "/about", "/contact", "/devis", "/mon-colis", "/confidentialite", "/en", "/en/about", "/en/contact", "/en/devis", "/en/mon-colis", "/en/confidentialite"].map((p) => ({
    url: `${siteUrl}${p}` || siteUrl,
    changeFrequency: "monthly" as const,
    priority: p === "" || p === "/en" ? 1 : 0.7,
  }));
}
