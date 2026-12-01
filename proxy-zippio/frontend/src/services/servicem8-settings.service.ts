import api from '@/services/api';
import type { ApiResponse } from '@/types/api.types';
import type { ServiceM8Settings, UpdateServiceM8SettingsPayload } from '@/types/servicem8-settings.types';

const serviceM8SettingsService = {
  async get(): Promise<ServiceM8Settings> {
    const response = await api.get<ApiResponse<ServiceM8Settings>>('/servicem8-settings');
    return response.data.data;
  },

  async update(payload: UpdateServiceM8SettingsPayload): Promise<ServiceM8Settings> {
    const response = await api.put<ApiResponse<ServiceM8Settings>>('/servicem8-settings', payload);
    return response.data.data;
  },
};

export default serviceM8SettingsService;
