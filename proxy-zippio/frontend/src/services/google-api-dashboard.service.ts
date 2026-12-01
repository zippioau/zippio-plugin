import api from '@/services/api';
import type { ApiResponse } from '@/types/api.types';
import type { GoogleApiDashboardBalance } from '@/types/google-api-dashboard.types';

const googleApiDashboardService = {
  async getBalance(): Promise<GoogleApiDashboardBalance> {
    const response = await api.get<ApiResponse<GoogleApiDashboardBalance>>('/google-api-dashboard/balance');
    return response.data.data;
  },
};

export default googleApiDashboardService;
