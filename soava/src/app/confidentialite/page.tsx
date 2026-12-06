import ConfidentialitePage from "@/components/ConfidentialitePage";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("fr", "confidentialite");

export default function Page() {
  return <ConfidentialitePage lang="fr" />;
}
