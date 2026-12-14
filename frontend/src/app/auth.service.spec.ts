import { TestBed } from '@angular/core/testing';
import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { AuthService } from './auth.service';
import { authInterceptor } from './auth.interceptor';

const user = { id: 3, name: 'Saffi', email: 's@example.com', created_at: '2026-12-14T00:00:00Z' };

describe('AuthService', () => {
  let auth: AuthService;

  beforeEach(() => {
    localStorage.clear();
    auth = TestBed.inject(AuthService);
  });

  it('starts logged out', () => {
    expect(auth.isLoggedIn).toBeFalse();
    expect(auth.user).toBeNull();
  });

  it('stores and clears the session', () => {
    auth.save({ token: 'jwt-token', user });
    expect(auth.isLoggedIn).toBeTrue();
    expect(auth.user?.name).toBe('Saffi');

    auth.logout();
    expect(auth.token).toBeNull();
    expect(auth.isLoggedIn).toBeFalse();
  });
});

describe('authInterceptor', () => {
  let http: HttpClient;
  let controller: HttpTestingController;
  let auth: AuthService;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideHttpClient(withInterceptors([authInterceptor])), provideHttpClientTesting()]
    });
    http = TestBed.inject(HttpClient);
    controller = TestBed.inject(HttpTestingController);
    auth = TestBed.inject(AuthService);
  });

  afterEach(() => controller.verify());

  it('adds the bearer token when logged in', () => {
    auth.save({ token: 'jwt-token', user });
    http.get('/api/predictions').subscribe();

    const request = controller.expectOne('/api/predictions');
    expect(request.request.headers.get('Authorization')).toBe('Bearer jwt-token');
    request.flush({ predictions: [] });
  });

  it('sends no Authorization header when logged out', () => {
    http.get('/api/health').subscribe();

    const request = controller.expectOne('/api/health');
    expect(request.request.headers.has('Authorization')).toBeFalse();
    request.flush({});
  });

  it('logs out when the API rejects the token', () => {
    auth.save({ token: 'expired', user });
    http.get('/api/auth/me').subscribe({ error: () => undefined });

    controller.expectOne('/api/auth/me').flush({ error: 'Invalid or expired token' }, { status: 401, statusText: 'Unauthorized' });
    expect(auth.isLoggedIn).toBeFalse();
  });
});
