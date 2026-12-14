import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { AppComponent } from './app.component';
import { AuthService } from './auth.service';

const overview = {
  data_year: 2015,
  source: 'BTS',
  delay_threshold_minutes: 15,
  overview: {
    total_flights: 10, completed_flights: 8, delayed_flights: 2, canceled_flights: 1,
    diverted_flights: 1, delay_rate: 0.25, cancellation_rate: 0.1, avg_arrival_delay_minutes: 4
  },
  monthly: [{ month: 1, completed_flights: 8, delayed_flights: 2, delay_rate: 0.25, avg_arrival_delay_minutes: 4 }]
};
const airline = {
  code: 'AA', name: 'American Airlines', total_flights: 10, canceled_flights: 1, diverted_flights: 1,
  cancellation_rate: 0.1, completed_flights: 8, delayed_flights: 2, delay_rate: 0.25, avg_arrival_delay_minutes: 4
};
const airport = (code: string) => ({
  code, departure_flights: 5, departure_delayed_flights: 1, departure_delay_rate: 0.2,
  departure_avg_arrival_delay_minutes: 3, arrival_flights: 5, arrival_delayed_flights: 1,
  arrival_delay_rate: 0.2, arrival_avg_arrival_delay_minutes: 3
});

describe('AppComponent', () => {
  let fixture: ComponentFixture<AppComponent>;
  let component: AppComponent;
  let http: HttpTestingController;

  function flushCatalog(): void {
    http.expectOne('/api/health').flush({ status: 'ok', database: 'ok', ml_service: 'ok' });
    http.expectOne('/api/catalog/overview').flush(overview);
    http.expectOne('/api/catalog/airlines').flush({ airlines: [airline] });
    http.expectOne('/api/catalog/airports').flush({ airports: [airport('LAX'), airport('JFK')] });
  }

  beforeEach(async () => {
    localStorage.clear();
    await TestBed.configureTestingModule({
      imports: [AppComponent],
      providers: [provideHttpClient(), provideHttpClientTesting()]
    }).compileComponents();

    fixture = TestBed.createComponent(AppComponent);
    component = fixture.componentInstance;
    http = TestBed.inject(HttpTestingController);
    fixture.detectChanges();
    flushCatalog();
    fixture.detectChanges();
  });

  afterEach(() => http.verify());

  it('loads the catalog from the PHP API', () => {
    expect(component.apiState).toBe('online');
    expect(component.mlState).toBe('online');
    expect(component.airports).toEqual(['JFK', 'LAX']);
    expect(component.airlineName).toBe('American Airlines');
  });

  it('sends logged-out users to the login form instead of predicting', () => {
    component.predict();
    expect(component.selectedView).toBe('account');
    http.expectNone('/api/predictions');
  });

  it('logs in, then predicts and shows the result', () => {
    component.show('account');
    component.credentials = { name: '', email: 's@example.com', password: 'secret-pass' };
    component.submitAuth();
    http.expectOne('/api/auth/login').flush({
      token: 'jwt', user: { id: 1, name: 'Saffi', email: 's@example.com', created_at: '' }
    });
    expect(TestBed.inject(AuthService).isLoggedIn).toBeTrue();
    expect(component.selectedView).toBe('predictor');

    component.predict();
    http.expectOne('/api/predictions').flush({
      prediction: {
        id: 1, airline: 'AA', origin_airport: 'LAX', destination_airport: 'JFK', month: 6, day: 15,
        day_of_week: 1, scheduled_departure_hour: 8, scheduled_time: 300, distance: 2475,
        delay_probability: 0.7, prediction: 'Delayed', threshold: 0.54, model: 'XGBoost',
        created_at: '2026-12-14T00:00:00Z'
      }
    });
    fixture.detectChanges();

    const result = fixture.nativeElement.querySelector('[data-testid="prediction-result"]') as HTMLElement;
    expect(result.textContent).toContain('Likely delayed');
  });

  it('shows the API validation error on a failed login', () => {
    component.credentials = { name: '', email: 's@example.com', password: 'wrong-pass' };
    component.submitAuth();
    http.expectOne('/api/auth/login').flush({ error: 'Incorrect email or password' }, { status: 401, statusText: 'Unauthorized' });

    expect(component.authError).toBe('Incorrect email or password');
  });

  it('opens an airline detail from the catalog', () => {
    component.openAirline('AA');
    http.expectOne('/api/catalog/airlines/AA').flush({ airline });
    expect(component.selectedAirline?.name).toBe('American Airlines');
  });

  it('sets the 2015 weekday from the chosen date', () => {
    component.form.MONTH = 7;
    component.form.DAY = 4;
    component.onDateChange();
    expect(component.form.DAY_OF_WEEK).toBe(6); // 4 July 2015 was a Saturday
  });
});
