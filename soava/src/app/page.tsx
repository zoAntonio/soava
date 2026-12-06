import HomePage from "@/components/site/HomePage";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("fr", "home");

export default function Page() {
  return <HomePage lang="fr" />;
}
