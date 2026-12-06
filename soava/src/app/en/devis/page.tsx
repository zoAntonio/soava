import DevisPage from "@/components/DevisPage";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("en", "devis");

export default function Page() {
  return <DevisPage lang="en" />;
}
