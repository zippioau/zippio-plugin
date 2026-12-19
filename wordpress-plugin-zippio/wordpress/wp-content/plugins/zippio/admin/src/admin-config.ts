export interface ZippioAdminConfig {
  ajaxUrl: string;
  nonces: {
    loadJobStaffs: string;
    loadJobCategories: string;
  };
}

declare global {
  const zippioAdmin: ZippioAdminConfig | undefined;
}

export {};
