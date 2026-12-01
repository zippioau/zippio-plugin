export interface User {
  id: number;
  lastname: string;
  firstname: string;
  username: string;
  email: string;
  avatar?: string | null;
  roles: string[];
  permissions?: string[];
  email_verified_at?: string;
  created_at?: string;
  updated_at?: string;
}

type UserCore = Pick<User, 'lastname' | 'firstname' | 'username' | 'email'>;

export interface CreateUserPayload extends UserCore {
  password: string;
  password_confirmation: string;
  role: string;
}

export type UpdateUserPayload = Omit<CreateUserPayload, 'password' | 'password_confirmation'> &
  Partial<Pick<CreateUserPayload, 'password' | 'password_confirmation'>>;

export interface ProfilePayload {
  lastname?: string;
  firstname?: string;
  username?: string;
  email?: string;
  avatar?: File | string | null;
}

export type UpdateProfilePayload = Partial<ProfilePayload>;

export interface UpdatePasswordPayload {
  current_password: string;
  password: string;
  password_confirmation: string;
}

export interface UsersQueryParams {
  per_page?: number;
  page?: number;
  name?: string;
  username?: string;
  email?: string;
  role?: string | string[];
  status?: 'active' | 'deleted' | string;
  created_from?: string;
  created_to?: string;
}
