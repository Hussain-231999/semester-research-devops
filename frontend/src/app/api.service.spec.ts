import { TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { ApiService, apiErrorMessage } from './api.service';
import { FlightForm } from './models';

describe('ApiService', () => {
  let api: ApiService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()]
    });
    api = TestBed.inject(ApiService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('logs in through the PHP API', () => {
    api.login('a@example.com', 'secret-pass').subscribe((response) => {
      expect(response.token).toBe('jwt');
    });

    const request = http.expectOne('/api/auth/login');
    expect(request.request.method).toBe('POST');
    expect(request.request.body).toEqual({ email: 'a@example.com', password: 'secret-pass' });
    request.flush({ token: 'jwt', user: { id: 1, name: 'A', email: 'a@example.com', created_at: '' } });
  });

  it('unwraps the airline list', () => {
    api.airlines().subscribe((airlines) => expect(airlines.map((a) => a.code)).toEqual(['AA']));

    http.expectOne('/api/catalog/airlines').flush({ airlines: [{ code: 'AA', name: 'American Airlines' }] });
  });

  it('posts a flight to /predictions and returns the saved prediction', () => {
    const form: FlightForm = {
      MONTH: 6, DAY: 15, DAY_OF_WEEK: 1, AIRLINE: 'AA', ORIGIN_AIRPORT: 'LAX',
      DESTINATION_AIRPORT: 'JFK', SCHEDULED_TIME: 300, DISTANCE: 2475, SCHEDULED_DEPARTURE_HOUR: 8
    };
    api.predict(form).subscribe((prediction) => expect(prediction.id).toBe(7));

    const request = http.expectOne('/api/predictions');
    expect(request.request.body).toEqual(form);
    request.flush({ prediction: { id: 7 } });
  });

  it('encodes catalog codes in detail URLs', () => {
    api.airport('LAX').subscribe();
    http.expectOne('/api/catalog/airports/LAX').flush({ airport: { code: 'LAX' } });
  });
});

describe('apiErrorMessage', () => {
  it('explains a network failure', () => {
    expect(apiErrorMessage({ status: 0 })).toContain('Cannot reach the API');
  });

  it('lists validation details', () => {
    const message = apiErrorMessage({
      status: 422,
      error: { error: 'Invalid flight details', details: { MONTH: 'must be between 1 and 12' } }
    });
    expect(message).toBe('Invalid flight details: MONTH must be between 1 and 12');
  });

  it('falls back to a generic message', () => {
    expect(apiErrorMessage({ status: 500, error: null })).toContain('request failed');
  });
});
