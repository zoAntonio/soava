import { Suspense } from "react";
import { PaiementPage } from "@/components/site/PagesColis";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("fr", "merci");

type Props = { searchParams: Promise<{ numero?: string }> };

async function Merci({ searchParams }: Props) {
  const { numero } = await searchParams;
  return <PaiementPage lang="fr" paye numero={numero} />;
}

export default function Page(props: Props) {
  return (
    <Suspense fallback={<PaiementPage lang="fr" paye />}>
      <Merci {...props} />
    </Suspense>
  );
}
