"use client";

import { useEffect } from "react";

// Pulsation au clic sur les boutons, les liens-boutons et les titres dépliables (classe .pulse, voir globals.css).
export default function Interactions() {
  useEffect(() => {
    const clic = (e: MouseEvent) => {
      const el = (e.target as Element).closest<HTMLElement>("button:not(:disabled), a.rounded-full, summary");
      if (!el) return;
      el.classList.remove("pulse");
      void el.offsetWidth; // relance l'animation si on clique plusieurs fois de suite
      el.classList.add("pulse");
    };
    const fin = (e: AnimationEvent) => {
      if (e.animationName === "pulse-clic") (e.target as Element).classList.remove("pulse");
    };
    document.addEventListener("click", clic);
    document.addEventListener("animationend", fin);
    return () => {
      document.removeEventListener("click", clic);
      document.removeEventListener("animationend", fin);
    };
  }, []);
  return null;
}
