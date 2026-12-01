import { ref, computed } from 'vue';
import { defineStore } from 'pinia';
import api, { setUnauthorizedHandler } from '@/services/api';
import AuthService from '@/services/auth.service';
import TokenService from '@/services/token.service';
import { handleApiError } from '@/utils/error.utils';
import type {
  ApiResponse,
  AuthRegisterPayload,
  AuthVerifyEmailPayload,
  AuthLoginPayload,
  AuthForgotPasswordPayload,
  AuthResetPasswordPayload,
  AuthUser,
} from '@/types';

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(TokenService.getUser());

  const isAuthenticated = computed<boolean>(() => !!user.value);

  const hasRole = (role: string | string[]): boolean => {
    if (!user.value?.roles) return false;
    const roles = Array.isArray(role) ? role : [role];
    return user.value.roles.some(r => roles.includes(r));
  };

  const hasPermission = (permission: string | string[]): boolean => {
    if (!user.value?.permissions) return false;
    const permissions = Array.isArray(permission) ? permission : [permission];
    return user.value.permissions.some(p => permissions.includes(p));
  };

  const isAdmin = computed<boolean>(() => {
    return hasRole(['superadmin', 'admin', 'director']);
  });

  const isRegularUser = computed<boolean>(() => {
    return hasRole('operator');
  });

  const setAuthData = (data: AuthUser, remember?: boolean): void => {
    user.value = data;
    TokenService.setUser(user.value, remember);
    api.defaults.headers.common.Authorization = `Bearer ${data.accessToken}`;
  };

  const clearAuthData = (): void => {
    user.value = null;
    TokenService.removeUser();
    delete api.defaults.headers.common['Authorization'];
  };

  const register = async (payload: AuthRegisterPayload) => {
    const response: ApiResponse<void> = await AuthService.register(payload);

    if (!response.success) {
      throw handleApiError({ success: false, message: response.message || 'Unknown error occurred' });
    }

    return { success: true, message: response.message };
  };

  const verifyEmail = async (payload: AuthVerifyEmailPayload) => {
    const response: ApiResponse<AuthUser> = await AuthService.verifyEmail(payload);

    if (!response.success || !response.data) {
      throw handleApiError({ success: false, message: response.message || 'Unknown error occurred' });
    }

    setAuthData(response.data);
    return { success: true };
  };

  const forgotPassword = async (payload: AuthForgotPasswordPayload) => {
    const response: ApiResponse<void> = await AuthService.forgotPassword(payload);

    if (!response.success) {
      throw handleApiError({ success: false, message: response.message || 'Unknown error occurred' });
    }

    return { success: true, message: response.message };
  };

  const resetPassword = async (payload: AuthResetPasswordPayload) => {
    const response: ApiResponse<void> = await AuthService.resetPassword(payload);

    if (!response.success) {
      throw handleApiError({ success: false, message: response.message || 'Unknown error occurred' });
    }

    return { success: true, message: response.message };
  };

  const login = async (payload: AuthLoginPayload) => {
    const { remember, ...credentials } = payload;
    const response: ApiResponse<AuthUser> = await AuthService.login(credentials);

    if (!response.success || !response.data) {
      throw handleApiError({ success: false, message: response.message || 'Unknown error occurred' });
    }

    setAuthData(response.data, remember);
    return { success: true };
  };

  const logout = async () => {
    try {
      await AuthService.logout();
    } catch {
      // Logout is best-effort before clearing local auth state.
    }

    clearAuthData();
    window.location.href = '/auth/login';
  };

  const checkAuth = async () => {
    const storedUser = TokenService.getUser();
    if (!storedUser) {
      return;
    }

    user.value = storedUser;
    api.defaults.headers.common['Authorization'] = `Bearer ${storedUser.accessToken}`;

    try {
      const response: ApiResponse<AuthUser> = await AuthService.user();

      if (!response.success || !response.data) {
        return;
      }

      setAuthData(response.data);
    } catch {
    }
  };

  setUnauthorizedHandler(() => {
    void logout();
  });

  return {
    user,
    isAuthenticated,
    hasRole,
    hasPermission,
    isAdmin,
    isRegularUser,
    register,
    verifyEmail,
    forgotPassword,
    resetPassword,
    login,
    logout,
    checkAuth,
  };
});
