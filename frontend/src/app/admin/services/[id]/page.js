"use client";

import { useParams } from "next/navigation";
import ServiceEditor from "@/components/admin/ServiceEditor";

export default function EditServiceRoute() {
  const params = useParams();
  return <ServiceEditor serviceId={params.id} />;
}
