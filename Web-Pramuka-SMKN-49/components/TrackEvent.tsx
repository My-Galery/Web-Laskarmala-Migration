"use client";
import { useEffect } from "react";
import { track } from "@/lib/analytics";

export default function TrackEvent({ name, params }: { name: string; params: Record<string, string | number> }) {
  useEffect(() => { track(name, params); }, [name, params]);
  return null;
}
