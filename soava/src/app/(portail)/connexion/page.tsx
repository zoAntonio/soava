"use client";

import { useRouter } from "next/navigation";
import { Connexion } from "@/components/portail/ui";

export default function Page() {
  const router = useRouter();
  return <Connexion onConnecte={(role) => router.push(role === "admin" ? "/admin" : "/espace")} />;
}
