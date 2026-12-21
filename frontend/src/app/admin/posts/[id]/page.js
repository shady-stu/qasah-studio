"use client";

import { useParams } from "next/navigation";
import PostEditor from "@/components/admin/PostEditor";

export default function EditPostRoute() {
  const params = useParams();
  return <PostEditor postId={params.id} />;
}
