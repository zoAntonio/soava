import AboutPage from "@/components/site/AboutPage";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("fr", "about");

export default function Page() {
  return <AboutPage lang="fr" />;
}
