import api from '@/services/api';
import type { ApiResponse } from '@/types/api.types';
import type { GoogleApiSettings, UpdateGoogleApiSettingsPayload } from '@/types/google-api-settings.types';

const googleApiSettingsService = {
  async get(): Promise<GoogleApiSettings> {
    const response = await api.get<ApiResponse<GoogleApiSettings>>('/google-api-settings');
    return response.data.data;
  },

  async update(payload: UpdateGoogleApiSettingsPayload): Promise<GoogleApiSettings> {
    const response = await api.put<ApiResponse<GoogleApiSettings>>('/google-api-settings', payload);
    return response.data.data;
  },

  async uploadBillingCredentials(file: File): Promise<GoogleApiSettings> {
    const formData = new FormData();
    formData.append('credentials', file);

    const response = await api.post<ApiResponse<GoogleApiSettings>>(
      '/google-api-settings/billing-credentials',
      formData,
      {
        headers: {
          'Content-Type': 'multipart/form-data',
        },
      },
    );

    return response.data.data;
  },
};

export default googleApiSettingsService;
