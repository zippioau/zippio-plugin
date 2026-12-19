import { readFileSync } from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import type { ZippioAdminConfig } from '../admin-config';
import type { ZippioSetupWizardRuntimeConfig } from '../setup-wizard';

const srcRoot = path.join(process.cwd(), 'src');

function readSrc(relativePath: string): string {
  return readFileSync(path.join(srcRoot, relativePath), 'utf8');
}

describe('Zippio admin rebrand', () => {
  it('publishes the @zippio/plugin-admin package name', () => {
    const pkg = JSON.parse(readFileSync(path.join(process.cwd(), 'package.json'), 'utf8')) as {
      name: string;
    };

    expect(pkg.name).toBe('@zippio/plugin-admin');
  });

  it('exports ZippioAdminConfig while keeping the zippioAdmin global hook', () => {
    const adminConfigSource = readSrc('admin-config.ts');

    expect(adminConfigSource).toContain('export interface ZippioAdminConfig');
    expect(adminConfigSource).toContain('const zippioAdmin: ZippioAdminConfig');
    expect(adminConfigSource).not.toMatch(/CrmConnectAdminConfig/);

    const sample: ZippioAdminConfig = {
      ajaxUrl: '/wp-admin/admin-ajax.php',
      nonces: {
        loadJobStaffs: 'staff',
        loadJobCategories: 'category',
      },
    };
    expect(sample.ajaxUrl).toContain('admin-ajax.php');
  });

  it('exports Zippio setup wizard config types', () => {
    const setupWizardSource = readSrc('setup-wizard.ts');

    expect(setupWizardSource).toContain('export interface ZippioSetupWizardConfig');
    expect(setupWizardSource).toContain('export interface ZippioSetupWizardRuntimeConfig');
    expect(setupWizardSource).not.toMatch(/CrmConnectSetupWizard/);

    const sample: ZippioSetupWizardRuntimeConfig = {
      currentStep: 1,
      stepCount: 11,
    };
    expect(sample.currentStep).toBe(1);
  });
});
