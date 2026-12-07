"use client";

import { useEffect, useRef } from "react";

type Api = { render: (el: HTMLElement, o: object) => string; reset: (id: string) => void; remove: (id: string) => void };
declare global {
  interface Window {
    turnstile?: Api;
  }
}

const SRC = "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";

/** Anti-robot Cloudflare. Donne un jeton à usage unique via `onJeton` (null s'il expire ou échoue) ; changer `essai` en redemande un. */
export default function Turnstile({ onJeton, essai }: { onJeton: (j: string | null) => void; essai: number }) {
  const zone = useRef<HTMLDivElement>(null);
  const id = useRef<string | undefined>(undefined);

  useEffect(() => {
    const cle = process.env.NEXT_PUBLIC_TURNSTILE_SITE_KEY;
    if (!cle) return console.error("Turnstile : NEXT_PUBLIC_TURNSTILE_SITE_KEY manquant");
    let annule = false;
    const monter = () => {
      if (annule || !zone.current || !window.turnstile) return;
      id.current = window.turnstile.render(zone.current, {
        sitekey: cle,
        callback: (j: string) => onJeton(j),
        "expired-callback": () => onJeton(null),
        "error-callback": () => onJeton(null),
      });
    };
    if (window.turnstile) monter();
    else {
      let s = document.querySelector<HTMLScriptElement>(`script[src="${SRC}"]`);
      if (!s) {
        s = Object.assign(document.createElement("script"), { src: SRC, async: true });
        document.head.append(s);
      }
      s.addEventListener("load", monter);
    }
    return () => {
      annule = true;
      if (id.current) window.turnstile?.remove(id.current);
      id.current = undefined;
      onJeton(null);
    };
  }, [onJeton]);

  useEffect(() => {
    if (essai && id.current) window.turnstile?.reset(id.current);
  }, [essai]);

  return <div ref={zone} className="mt-4 flex justify-center" />;
}
