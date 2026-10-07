import { ModerationQueue } from "@/components/admin/ModerationQueue";

export const metadata = {
  title: "Modération — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default function AdminModerationPage() {
  return <ModerationQueue />;
}
