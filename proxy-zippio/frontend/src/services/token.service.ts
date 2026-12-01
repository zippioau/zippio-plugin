import type { AuthUser } from '@/types';

const USER_KEY = 'user';

class TokenService {
  private getItem(key: string): string | null {
    const sessionValue = sessionStorage.getItem(key);
    if (sessionValue !== null) {
      return sessionValue;
    }

    return localStorage.getItem(key);
  }

  private getRememberPreference(key: string): boolean {
    if (sessionStorage.getItem(key) !== null) {
      return false;
    }

    if (localStorage.getItem(key) !== null) {
      return true;
    }

    return false;
  }

  private setItem(key: string, value: string, remember: boolean): void {
    if (remember) {
      localStorage.setItem(key, value);
      sessionStorage.removeItem(key);
      return;
    }

    sessionStorage.setItem(key, value);
    localStorage.removeItem(key);
  }

  private removeItem(key: string): void {
    sessionStorage.removeItem(key);
    localStorage.removeItem(key);
  }

  getAccessToken(): string | null {
    const userString = this.getItem(USER_KEY);
    if (!userString) return null;

    const user: AuthUser | null = JSON.parse(userString);
    return user?.accessToken || null;
  }

  getUser(): AuthUser | null {
    const userString = this.getItem(USER_KEY);
    return userString ? JSON.parse(userString) : null;
  }

  setUser(user: AuthUser, remember?: boolean): void {
    const useRemember =
      remember ??
      (this.getItem(USER_KEY) !== null
        ? this.getRememberPreference(USER_KEY)
        : true);
    this.setItem(USER_KEY, JSON.stringify(user), useRemember);
  }

  removeUser(): void {
    this.removeItem(USER_KEY);
  }
}

export default new TokenService();
