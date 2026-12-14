import { Suspense } from "react";
import { PaiementPage } from "@/components/site/PagesColis";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("en", "merci");

type Props = { searchParams: Promise<{ numero?: string; session_id?: string }> };

async function Merci({ searchParams }: Props) {
  const { numero, session_id } = await searchParams;
  return <PaiementPage lang="en" paye numero={numero} sessionId={session_id} />;
}

export default function Page(props: Props) {
  return (
    <Suspense fallback={<PaiementPage lang="en" paye />}>
      <Merci {...props} />
    </Suspense>
  );
}
