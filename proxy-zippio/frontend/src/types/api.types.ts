export interface ApiResponse<T = any> {
  success: boolean;
  data?: T;
  pagination?: {
    current_page: number;
    per_page: number;
    from?: number;
    to?: number;
    total: number;
    last_page: number;
    has_more?: boolean;
  };
  meta?: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
    from?: number;
    to?: number;
  };
  message?: string;
  errors?: string;
}

export interface ApiErrorInfo {
  success: false;
  message: string;
}
