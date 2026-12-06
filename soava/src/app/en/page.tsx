import HomePage from "@/components/site/HomePage";
import { pageMetadata } from "@/lib/i18n";

export const metadata = pageMetadata("en", "home");

export default function Page() {
  return <HomePage lang="en" />;
}
