import axios, { type AxiosError, type InternalAxiosRequestConfig } from 'axios';
import TokenService from '@/services/token.service';

type RetryableAxiosRequestConfig = InternalAxiosRequestConfig & {
  _retry?: boolean;
};

type UnauthorizedHandler = () => void | Promise<void>;

let unauthorizedHandler: UnauthorizedHandler | null = null;

export function setUnauthorizedHandler(handler: UnauthorizedHandler): void {
  unauthorizedHandler = handler;
}

const api = axios.create({
  baseURL: '/api',
  headers: {
    'Accept': 'application/json',
  },
});

api.interceptors.request.use(
  (config) => {
    const accessToken = TokenService.getAccessToken();
    if (accessToken) {
      config.headers.Authorization = `Bearer ${accessToken}`;
    }
    return config;
  },
  (err) => Promise.reject(err)
);

api.interceptors.response.use(
  (response) => response,
  (err: AxiosError) => {
    if (!err.config) return Promise.reject(err);

    const originalConfig = err.config as RetryableAxiosRequestConfig;
    const authEndpoints = ['/auth/login', '/auth/register', '/auth/logout'];
    const isAuthEndpoint = authEndpoints.some(endpoint => originalConfig.url?.includes(endpoint));

    if (!isAuthEndpoint && err.response?.status === 401 && !originalConfig._retry) {
      originalConfig._retry = true;
      void unauthorizedHandler?.();
    }

    return Promise.reject(err);
  }
);

export default api;
