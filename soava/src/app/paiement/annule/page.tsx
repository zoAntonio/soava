import { PaiementPage } from "@/components/site/PagesColis";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("fr", "annule");

export default function Page() {
  return <PaiementPage lang="fr" paye={false} />;
}
