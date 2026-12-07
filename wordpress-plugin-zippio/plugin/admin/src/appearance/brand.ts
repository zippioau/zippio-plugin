import type { AppearanceSettingsBase } from './types';
import { DEFAULT_APPEARANCE_CALENDAR } from './types';

const SHORT_HEX_PATTERN = /^#([0-9a-fA-F]{3})$/;
const FULL_HEX_PATTERN = /^#([0-9a-fA-F]{6})$/;

export function normalizeBrandHex(value: string): string | null {
  const trimmed = value.trim();
  if (trimmed === '') {
    return null;
  }

  const shortMatch = SHORT_HEX_PATTERN.exec(trimmed);
  if (shortMatch) {
    const [r, g, b] = shortMatch[1];
    return `#${r}${r}${g}${g}${b}${b}`.toUpperCase();
  }

  const fullMatch = FULL_HEX_PATTERN.exec(trimmed);
  if (fullMatch) {
    return `#${fullMatch[1]}`.toUpperCase();
  }

  return null;
}

function parseHexChannels(hex: string): [number, number, number] | null {
  const normalized = normalizeBrandHex(hex);
  if (normalized === null) {
    return null;
  }

  const channels = normalized.slice(1);
  return [
    Number.parseInt(channels.slice(0, 2), 16),
    Number.parseInt(channels.slice(2, 4), 16),
    Number.parseInt(channels.slice(4, 6), 16),
  ];
}

export function darkenBrandHex(hex: string): string {
  const channels = parseHexChannels(hex);
  if (channels === null) {
    throw new Error(`Invalid brand hex: ${hex}`);
  }

  const darkened = channels.map((channel) => {
    const value = Math.round(channel * 0.82);
    return Math.min(255, Math.max(0, value));
  }) as [number, number, number];

  return channelsToHex(darkened);
}

function channelsToHex([r, g, b]: [number, number, number]): string {
  return `#${[r, g, b].map((channel) => channel.toString(16).padStart(2, '0').toUpperCase()).join('')}`;
}

function srgbChannelToLinear(channel: number): number {
  const normalized = channel / 255;
  if (normalized <= 0.03928) {
    return normalized / 12.92;
  }

  return ((normalized + 0.055) / 1.055) ** 2.4;
}

function relativeLuminance(hex: string): number {
  const channels = parseHexChannels(hex);
  if (channels === null) {
    throw new Error(`Invalid brand hex: ${hex}`);
  }

  const [r, g, b] = channels.map(srgbChannelToLinear);
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contrastRatio(foregroundHex: string, backgroundHex: string): number {
  const foreground = relativeLuminance(foregroundHex);
  const background = relativeLuminance(backgroundHex);
  const lighter = Math.max(foreground, background);
  const darker = Math.min(foreground, background);
  return (lighter + 0.05) / (darker + 0.05);
}

export function readableText(backgroundHex: string): '#000000' | '#FFFFFF' {
  const blackContrast = contrastRatio('#000000', backgroundHex);
  const whiteContrast = contrastRatio('#FFFFFF', backgroundHex);

  if (whiteContrast > blackContrast) {
    return '#FFFFFF';
  }

  return '#000000';
}

export function brandFocusRing(hex: string): string {
  const channels = parseHexChannels(hex);
  if (channels === null) {
    throw new Error(`Invalid brand hex: ${hex}`);
  }

  const [r, g, b] = channels;
  return `rgba(${r}, ${g}, ${b}, 0.35)`;
}

export function applyBrandToPreset(
  preset: AppearanceSettingsBase,
  brandHex: string,
): AppearanceSettingsBase {
  const brand = normalizeBrandHex(brandHex);
  if (brand === null) {
    throw new Error(`Invalid brand hex: ${brandHex}`);
  }

  const hover = darkenBrandHex(brand);
  const next = structuredClone(preset);

  next.fields.active.borderColor = brand;
  next.fields.active.textColor = brand;

  next.buttons.normal.backgroundColor = brand;
  next.buttons.normal.borderColor = brand;
  next.buttons.normal.textColor = readableText(brand);

  next.buttons.hover.backgroundColor = hover;
  next.buttons.hover.borderColor = hover;
  next.buttons.hover.textColor = readableText(hover);

  next.buttons.active.backgroundColor = hover;
  next.buttons.active.borderColor = hover;
  next.buttons.active.textColor = readableText(hover);

  next.calendar = {
    ...DEFAULT_APPEARANCE_CALENDAR,
    ...(next.calendar ?? {}),
    selectedDayBackground: brand,
    selectedDayColor: readableText(brand),
  };

  return next;
}