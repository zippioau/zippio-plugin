import { inferHandoffFromReply, normalizeHandoff } from './handoff';
import type { ZiaHandoff } from './types';

const MAX_REPLY_UNWRAP_DEPTH = 4;

/** Strips markdown fences and leading prose so model JSON envelopes can be parsed. */
export function peelModelCompletionCandidate(text: string): string {
  let trimmed = text.trim();
  if (trimmed === '') {
    return trimmed;
  }

  const fenceMatch = /^```(?:json)?\s*\r?\n([\s\S]*?)\r?\n?```\s*$/i.exec(trimmed);
  if (fenceMatch?.[1] !== undefined) {
    trimmed = fenceMatch[1].trim();
  }

  if (!trimmed.startsWith('{') && trimmed.includes('"reply"')) {
    const start = trimmed.indexOf('{');
    const end = trimmed.lastIndexOf('}');
    if (start >= 0 && end > start) {
      trimmed = trimmed.slice(start, end + 1);
    }
  }

  return trimmed;
}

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

function normalizeChatReplyOnce(
  reply: string,
  handoff: ZiaHandoff | null,
): { reply: string; handoff: ZiaHandoff | null } {
  const trimmed = peelModelCompletionCandidate(reply);
  if (!trimmed.startsWith('{')) {
    return { reply: trimmed, handoff };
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

  return { reply: trimmed, handoff };
}

/**
 * When the proxy cannot parse model JSON (e.g. truncated completion), `reply` may be a raw JSON fragment.
 * Prefer the top-level `handoff` from the API; fall back to a parsed handoff inside structured JSON.
 */
export function normalizeChatReply(
  reply: string,
  handoff: ZiaHandoff | null,
): { reply: string; handoff: ZiaHandoff | null } {
  let current = normalizeChatReplyOnce(reply, handoff);

  for (let depth = 0; depth < MAX_REPLY_UNWRAP_DEPTH; depth += 1) {
    if (!current.reply.trim().startsWith('{')) {
      break;
    }

    const inner = normalizeChatReplyOnce(current.reply, current.handoff);
    if (inner.reply === current.reply && inner.handoff === current.handoff) {
      break;
    }

    current = {
      reply: inner.reply,
      handoff: current.handoff ?? inner.handoff,
    };
  }

  if (current.handoff === null && current.reply.trim() !== '') {
    current = {
      ...current,
      handoff: inferHandoffFromReply(current.reply),
    };
  }

  return current;
}