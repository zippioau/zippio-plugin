import { vi } from 'vitest';

vi.mock('flatpickr', () => ({
  default: vi.fn(),
}));