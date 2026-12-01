export interface Dict<T = string> {
  [key: number | string]: T;
};

export const rolesDict: Dict = {
  superadmin: 'Senior administrator',
  admin: 'Administrator',
  operator: 'Operator',
};

export const userStatusDict: Dict = {
  active: 'Active',
  deleted: 'Deleted',
};
