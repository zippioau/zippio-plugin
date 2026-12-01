export interface AuthRegisterPayload {
  lastname: string;
  firstname: string;
  email: string;
  password: string;
  username?: string;
}

export interface AuthVerifyEmailPayload {
  token: string;
  email: string;
}

export interface AuthForgotPasswordPayload {
  email: string;
}

export interface AuthResetPasswordPayload {
  token?: string;
  email?: string;
  password: string;
  password_confirmation: string;
}

export interface AuthLoginPayload {
  login: string;
  password: string;
  remember?: boolean;
}

export interface AuthUser {
  id: number;
  login: string;
  email: string;
  lastname: string;
  firstname: string;
  avatar: string | null;
  roles: string[];
  permissions: string[];
  accessToken?: string;
  username?: string;
}

export interface AuthUserExt extends AuthUser {
  username?: string;
}
