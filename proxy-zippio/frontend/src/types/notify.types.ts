export interface NotifyData {
  type: 'success' | 'error' | 'warning' | 'info';
  message: string | string[];
}

export interface NotifyState {
  type: 'success' | 'error' | 'warning' | 'info';
  message: string;
}
