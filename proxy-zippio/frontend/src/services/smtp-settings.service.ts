import api from '@/services/api';
import type { ApiResponse } from '@/types/api.types';
import type { SmtpSettings, UpdateSmtpSettingsPayload } from '@/types/smtp-settings.types';

const smtpSettingsService = {
  async get(): Promise<SmtpSettings> {
    const response = await api.get<ApiResponse<SmtpSettings>>('/smtp-settings');
    return response.data.data;
  },

  async update(payload: UpdateSmtpSettingsPayload): Promise<SmtpSettings> {
    const response = await api.put<ApiResponse<SmtpSettings>>('/smtp-settings', payload);
    return response.data.data;
  },
};

export default smtpSettingsService;
