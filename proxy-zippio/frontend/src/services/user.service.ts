import api from './api';
import { handleApiError } from '@/utils/error.utils';
import { type AxiosResponse } from 'axios';
import type { ApiResponse } from '@/types';
import type { User, CreateUserPayload, UpdateUserPayload, ProfilePayload, UpdatePasswordPayload, UsersQueryParams } from '@/types';

class UserService {
  async getUsers(params?: UsersQueryParams): Promise<ApiResponse<User[]>> {
    try {
      const response: AxiosResponse<ApiResponse<User[]>> = await api.get('/users', { params });
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async createUser(payload: CreateUserPayload): Promise<ApiResponse<User>> {
    try {
      const response: AxiosResponse<ApiResponse<User>> = await api.post('/users', payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async getUser(id: number): Promise<ApiResponse<User>> {
    try {
      const response: AxiosResponse<ApiResponse<User>> = await api.get(`/users/${id}`);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async updateUser(id: number, payload: UpdateUserPayload): Promise<ApiResponse<User>> {
    try {
      const response: AxiosResponse<ApiResponse<User>> = await api.put(`/users/${id}`, payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async deleteUser(id: number): Promise<ApiResponse<void>> {
    try {
      const response: AxiosResponse<ApiResponse<void>> = await api.delete(`/users/${id}`);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async batchDeleteUsers(ids: number[]): Promise<ApiResponse<{ deletedCount: number }>> {
    try {
      const response: AxiosResponse<ApiResponse<{ deletedCount: number }>> = await api.post('/users/batch-delete', { ids });
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async restoreUser(id: number): Promise<ApiResponse<User>> {
    try {
      const response: AxiosResponse<ApiResponse<User>> = await api.post(`/users/${id}/restore`);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async batchRestoreUsers(ids: number[]): Promise<ApiResponse<{ restoredCount: number }>> {
    try {
      const response: AxiosResponse<ApiResponse<{ restoredCount: number }>> = await api.post('/users/batch-restore', { ids });
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async listUsers(): Promise<ApiResponse<User[]>> {
    try {
      const response: AxiosResponse<ApiResponse<User[]>> = await api.get('/users/list');
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async updateProfile(payload: ProfilePayload): Promise<ApiResponse<User>> {
    try {
      const formData = new FormData();

      if (payload.lastname !== undefined) {
        formData.append('lastname', payload.lastname ?? '');
      }

      if (payload.firstname !== undefined) {
        formData.append('firstname', payload.firstname ?? '');
      }

      if (payload.email !== undefined) {
        formData.append('email', payload.email ?? '');
      }

      if (payload.avatar instanceof File) {
        formData.append('avatar', payload.avatar);
      } else if (payload.avatar === null) {
        formData.append('avatar', '');
      }

      const response: AxiosResponse<ApiResponse<User>> = await api.post('/profile', formData, {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      });
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async updatePassword(payload: UpdatePasswordPayload): Promise<ApiResponse<void>> {
    try {
      const response: AxiosResponse<ApiResponse<void>> = await api.put('/profile/password', payload);
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }

  async cancelSubscription(): Promise<ApiResponse<User>> {
    try {
      const response: AxiosResponse<ApiResponse<User>> = await api.post('/profile/subscription/cancel');
      return response.data;
    } catch (error) {
      throw handleApiError(error);
    }
  }
}

export default new UserService();
