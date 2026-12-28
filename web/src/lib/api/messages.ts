import { apiRequest } from "./client";

export interface ApiConversation {
  id: number;
  listing_id: number;
  listing_title?: string | null;
  phone_numbers_visible: boolean;
  other_participant: { id: number; display_name: string; phone: string | null };
  last_message_at: string | null;
}

export interface ApiMessage {
  id: number;
  sender_id: number;
  type: "text" | "photo" | "listing_share" | "visit_request";
  content: string | null;
  attachment_url: string | null;
  metadata: Record<string, unknown> | null;
  created_at: string;
}

export interface Page<T> {
  data: T[];
  meta: { current_page: number; last_page: number };
}

export function getConversations(page = 1): Promise<Page<ApiConversation>> {
  return apiRequest(`/conversations?page=${page}`);
}

/** Les plus récents d'abord. */
export function getMessages(conversationId: number, page = 1): Promise<Page<ApiMessage>> {
  return apiRequest(`/conversations/${conversationId}/messages?page=${page}`);
}

export function sendText(conversationId: number, content: string): Promise<ApiMessage> {
  return apiRequest(`/conversations/${conversationId}/messages`, "POST", { type: "text", content });
}
