import { Suspense } from "react";
import Suivi from "@/components/portail/Suivi";

export default function Page({ params }: PageProps<"/suivi/[code]">) {
  return (
    <Suspense fallback={<p className="p-10 text-center text-body">Chargement…</p>}>
      {params.then(({ code }) => (
        <Suivi code={decodeURIComponent(code).toUpperCase()} />
      ))}
    </Suspense>
  );
}
