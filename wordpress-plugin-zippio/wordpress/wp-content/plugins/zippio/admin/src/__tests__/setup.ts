import { vi } from 'vitest';

let vitestObjectUrlCounter = 0;

if (typeof URL.createObjectURL !== 'function') {
  URL.createObjectURL = () => {
    vitestObjectUrlCounter += 1;
    return `blob:vitest-${vitestObjectUrlCounter}`;
  };
}

if (typeof URL.revokeObjectURL !== 'function') {
  URL.revokeObjectURL = () => {};
}

// inputmask (pulled in via public form-widgets) reads matchMedia at module load time.
Object.defineProperty(window, 'matchMedia', {
  writable: true,
  value: vi.fn().mockImplementation((query: string) => ({
    matches: false,
    media: query,
    onchange: null,
    addListener: vi.fn(),
    removeListener: vi.fn(),
    addEventListener: vi.fn(),
    removeEventListener: vi.fn(),
    dispatchEvent: vi.fn(),
  })),
});

vi.mock('flatpickr', () => ({
  default: vi.fn(),
}));