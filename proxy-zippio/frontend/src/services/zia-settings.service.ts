import api from '@/services/api';
import type { ApiResponse } from '@/types/api.types';
import type {
  CreateZiaKnowledgePackPayload,
  TestZiaLlmPayload,
  TestZiaLlmResponse,
  UpdateZiaKnowledgePackPayload,
  UpdateZiaSettingsPayload,
  ZiaChatLog,
  ZiaChatLogsQueryParams,
  ZiaKnowledgePack,
  ZiaServiceM8Connection,
  ZiaSettings,
} from '@/types/zia-settings.types';

const ziaSettingsService = {
  async getSettings(): Promise<ZiaSettings> {
    const response = await api.get<ApiResponse<ZiaSettings>>('/zia-settings');
    return response.data.data;
  },

  async updateSettings(payload: UpdateZiaSettingsPayload): Promise<ZiaSettings> {
    const response = await api.put<ApiResponse<ZiaSettings>>('/zia-settings', payload);
    return response.data.data;
  },

  async testLlm(payload: TestZiaLlmPayload): Promise<TestZiaLlmResponse> {
    const response = await api.post<TestZiaLlmResponse>('/zia-settings/test-llm', payload);
    return response.data;
  },

  async listChatLogs(params?: ZiaChatLogsQueryParams): Promise<ApiResponse<ZiaChatLog[]>> {
    const response = await api.get<ApiResponse<ZiaChatLog[]>>('/zia-chat-logs', { params });
    return response.data;
  },

  async listKnowledgePacks(): Promise<ZiaKnowledgePack[]> {
    const response = await api.get<ApiResponse<ZiaKnowledgePack[]>>('/zia-knowledge-packs');
    return response.data.data;
  },

  async createKnowledgePack(payload: CreateZiaKnowledgePackPayload): Promise<ZiaKnowledgePack> {
    const response = await api.post<ApiResponse<ZiaKnowledgePack>>('/zia-knowledge-packs', payload);
    return response.data.data;
  },

  async updateKnowledgePack(id: number, payload: UpdateZiaKnowledgePackPayload): Promise<ZiaKnowledgePack> {
    const response = await api.put<ApiResponse<ZiaKnowledgePack>>(`/zia-knowledge-packs/${id}`, payload);
    return response.data.data;
  },

  async getServiceM8Connection(): Promise<ZiaServiceM8Connection> {
    const response = await api.get<ApiResponse<ZiaServiceM8Connection>>('/zia-servicem8-connection');
    return response.data.data;
  },

  async beginServiceM8Connect(returnUrl: string): Promise<{ authorize_url: string }> {
    const response = await api.post<ApiResponse<{ authorize_url: string; state: string }>>(
      '/zia-servicem8-connection/connect',
      { return_url: returnUrl },
    );
    return response.data.data;
  },

  async disconnectServiceM8(): Promise<ZiaServiceM8Connection> {
    const response = await api.delete<ApiResponse<ZiaServiceM8Connection>>('/zia-servicem8-connection');
    return response.data.data;
  },
};

export default ziaSettingsService;