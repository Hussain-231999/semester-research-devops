import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable, map } from 'rxjs';
import { environment } from '../environments/environment';
import {
  AirlineStats, AirportStats, AuthResponse, CatalogOverview, FlightForm, Health, Prediction
} from './models';

/**
 * Every call goes to the PHP backend; the PHP backend calls the ML service.
 */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);
  private readonly base = environment.apiUrl;

  health(): Observable<Health> {
    return this.http.get<Health>(`${this.base}/health`);
  }

  register(name: string, email: string, password: string): Observable<AuthResponse> {
    return this.http.post<AuthResponse>(`${this.base}/auth/register`, { name, email, password });
  }

  login(email: string, password: string): Observable<AuthResponse> {
    return this.http.post<AuthResponse>(`${this.base}/auth/login`, { email, password });
  }

  overview(): Observable<CatalogOverview> {
    return this.http.get<CatalogOverview>(`${this.base}/catalog/overview`);
  }

  airlines(): Observable<AirlineStats[]> {
    return this.http.get<{ airlines: AirlineStats[] }>(`${this.base}/catalog/airlines`)
      .pipe(map((body) => body.airlines));
  }

  airline(code: string): Observable<AirlineStats> {
    return this.http.get<{ airline: AirlineStats }>(`${this.base}/catalog/airlines/${encodeURIComponent(code)}`)
      .pipe(map((body) => body.airline));
  }

  airports(): Observable<AirportStats[]> {
    return this.http.get<{ airports: AirportStats[] }>(`${this.base}/catalog/airports`)
      .pipe(map((body) => body.airports));
  }

  airport(code: string): Observable<AirportStats> {
    return this.http.get<{ airport: AirportStats }>(`${this.base}/catalog/airports/${encodeURIComponent(code)}`)
      .pipe(map((body) => body.airport));
  }

  predict(form: FlightForm): Observable<Prediction> {
    return this.http.post<{ prediction: Prediction }>(`${this.base}/predictions`, form)
      .pipe(map((body) => body.prediction));
  }

  predictions(): Observable<Prediction[]> {
    return this.http.get<{ predictions: Prediction[] }>(`${this.base}/predictions`)
      .pipe(map((body) => body.predictions));
  }
}

/**
 * Turns an HTTP error from the API into a sentence for the user.
 */
export function apiErrorMessage(response: { status?: number; error?: unknown }): string {
  if (response.status === 0) {
    return 'Cannot reach the API. Make sure the backend is running.';
  }
  const body = response.error as { error?: string; details?: Record<string, string> } | null | undefined;
  if (body?.details) {
    const details = Object.entries(body.details).map(([field, reason]) => `${field} ${reason}`).join('; ');
    return `${body.error ?? 'Request failed'}: ${details}`;
  }
  return body?.error ?? 'The request failed. Please try again.';
}
