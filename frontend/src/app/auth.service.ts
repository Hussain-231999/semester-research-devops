import { Injectable } from '@angular/core';
import { AuthResponse, User } from './models';

const TOKEN_KEY = 'flight-delay.token';
const USER_KEY = 'flight-delay.user';

/**
 * Keeps the JWT and the signed-in user in localStorage.
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  get token(): string | null {
    return localStorage.getItem(TOKEN_KEY);
  }

  get user(): User | null {
    const raw = localStorage.getItem(USER_KEY);
    if (!raw) {
      return null;
    }
    try {
      return JSON.parse(raw) as User;
    } catch {
      return null;
    }
  }

  get isLoggedIn(): boolean {
    return this.token !== null && this.user !== null;
  }

  save(response: AuthResponse): void {
    localStorage.setItem(TOKEN_KEY, response.token);
    localStorage.setItem(USER_KEY, JSON.stringify(response.user));
  }

  logout(): void {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
  }
}
