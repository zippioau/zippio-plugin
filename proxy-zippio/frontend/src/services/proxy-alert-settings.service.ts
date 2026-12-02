import api from '@/services/api';
import type { ApiResponse } from '@/types/api.types';
import type {
  ProxyAlertSettings,
  ProxyAlertTestResponse,
  UpdateProxyAlertSettingsPayload,
} from '@/types/proxy-alert-settings.types';

const proxyAlertSettingsService = {
  async get(): Promise<ProxyAlertSettings> {
    const response = await api.get<ApiResponse<ProxyAlertSettings>>('/proxy-alert-settings');
    return response.data.data;
  },

  async update(payload: UpdateProxyAlertSettingsPayload): Promise<ProxyAlertSettings> {
    const response = await api.put<ApiResponse<ProxyAlertSettings>>('/proxy-alert-settings', payload);
    return response.data.data;
  },

  async test(): Promise<ProxyAlertTestResponse> {
    const response = await api.post<ProxyAlertTestResponse>('/proxy-alert-settings/test');
    return response.data;
  },
};

export default proxyAlertSettingsService;