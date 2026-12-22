import { normalizeHandoff } from './handoff';
import type { ZiaHandoff } from './types';

function decodeCapturedJsonString(raw: string): string {
  try {
    return JSON.parse(`"${raw}"`) as string;
  } catch {
    return raw;
  }
}

function structuredReplyFromJson(text: string): { reply: string; handoff: ZiaHandoff | null } | null {
  let decoded: unknown;
  try {
    decoded = JSON.parse(text);
  } catch {
    return null;
  }

  if (typeof decoded !== 'object' || decoded === null || Array.isArray(decoded)) {
    return null;
  }

  const record = decoded as Record<string, unknown>;
  const replyValue = record.reply;
  if (typeof replyValue !== 'string' || replyValue.trim() === '') {
    return null;
  }

  return {
    reply: replyValue.trim(),
    handoff: normalizeHandoff(record.handoff ?? null),
  };
}

/** Pulls the `reply` string when the model returned JSON that was truncated before `json_decode` could succeed. */
function extractReplyFieldFromBrokenJson(text: string): string | null {
  const complete = /"reply"\s*:\s*"((?:\\.|[^"\\])*)"/.exec(text);
  if (complete?.[1] !== undefined) {
    return decodeCapturedJsonString(complete[1]).trim();
  }

  const truncated = /"reply"\s*:\s*"((?:\\.|[^"\\])*)/.exec(text);
  if (truncated?.[1] !== undefined && truncated[1].length > 0) {
    return decodeCapturedJsonString(truncated[1]).trim();
  }

  return null;
}

/**
 * When the proxy cannot parse model JSON (e.g. truncated completion), `reply` may be a raw JSON fragment.
 * Prefer the top-level `handoff` from the API; fall back to a parsed handoff inside structured JSON.
 */
export function normalizeChatReply(
  reply: string,
  handoff: ZiaHandoff | null,
): { reply: string; handoff: ZiaHandoff | null } {
  const trimmed = reply.trim();
  if (!trimmed.startsWith('{')) {
    return { reply, handoff };
  }

  const structured = structuredReplyFromJson(trimmed);
  if (structured !== null) {
    return {
      reply: structured.reply,
      handoff: handoff ?? structured.handoff,
    };
  }

  const extracted = extractReplyFieldFromBrokenJson(trimmed);
  if (extracted !== null && extracted !== '') {
    return { reply: extracted, handoff };
  }

  return { reply, handoff };
}