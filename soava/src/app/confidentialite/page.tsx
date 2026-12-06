import ConfidentialitePage from "@/components/site/ConfidentialitePage";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("fr", "confidentialite");

export default function Page() {
  return <ConfidentialitePage lang="fr" />;
}
