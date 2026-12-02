import type { Metadata } from "next";

// Écrans du prototype : hors moteurs de recherche. La vitrine n'est pas concernée.
export const metadata: Metadata = {
  title: "Suivi de colis | SOAVA (démo)",
  robots: { index: false, follow: false },
};

export default function Layout({ children }: { children: React.ReactNode }) {
  return children;
}
