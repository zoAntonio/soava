import ContactPage from "@/components/site/ContactPage";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("fr", "contact");

export default function Page() {
  return <ContactPage lang="fr" />;
}
