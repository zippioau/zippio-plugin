import api from './api';
import { handleApiError } from '@/utils/error.utils';
import { type AxiosResponse } from 'axios';
import type {
  ApiResponse,
  AuthRegisterPayload,
  AuthVerifyEmailPayload,
  AuthLoginPayload,
  AuthForgotPasswordPayload,
  AuthResetPasswordPayload,
  AuthUser,
} from '@/types';

class AuthService {
  async register(payload: AuthRegisterPayload): Promise<ApiResponse<void>> {
    try {
      const response: AxiosResponse<ApiResponse<void>> = await api.post('/auth/register', payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async verifyEmail(payload: AuthVerifyEmailPayload): Promise<ApiResponse<AuthUser>> {
    try {
      const response: AxiosResponse<ApiResponse<AuthUser>> = await api.post('/auth/verify-email', payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async forgotPassword(payload: AuthForgotPasswordPayload): Promise<ApiResponse<void>> {
    try {
      const response: AxiosResponse<ApiResponse<void>> = await api.post('/auth/forgot-password', payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async resetPassword(payload: AuthResetPasswordPayload): Promise<ApiResponse<void>> {
    try {
      const response: AxiosResponse<ApiResponse<void>> = await api.post('/auth/reset-password', payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async login(payload: AuthLoginPayload): Promise<ApiResponse<AuthUser>> {
    try {
      const response: AxiosResponse<ApiResponse<AuthUser>> = await api.post('/auth/login', payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async logout(): Promise<ApiResponse> {
    try {
      const response: AxiosResponse<ApiResponse<void>> = await api.post('/auth/logout');
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async user(): Promise<ApiResponse<AuthUser>> {
    try {
      const response: AxiosResponse<ApiResponse<AuthUser>> = await api.get('/auth/user');
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }
}

export default new AuthService();
