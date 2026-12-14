import { CommonModule } from '@angular/common';
import { Component, OnInit, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { forkJoin } from 'rxjs';
import { ApiService, apiErrorMessage } from './api.service';
import { AuthService } from './auth.service';
import {
  AirlineStats, AirportStats, CatalogOverview, FlightForm, Prediction, User
} from './models';

interface Choice {
  value: number;
  label: string;
}

type ApiState = 'loading' | 'online' | 'offline';
type LoadState = 'loading' | 'ready' | 'error';
export type AppView = 'predictor' | 'insights' | 'history' | 'account';
type AuthMode = 'login' | 'register';

// The model was trained on 2015 flights, so dates follow the 2015 calendar.
const DATA_YEAR = 2015;

const MONTH_NAMES = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
];

// Dataset convention: 1 = Monday ... 7 = Sunday.
const WEEKDAY_NAMES = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

function range(start: number, end: number, step = 1): number[] {
  const values: number[] = [];
  for (let value = start; value <= end; value += step) {
    values.push(value);
  }
  return values;
}

function pad(value: number): string {
  return value.toString().padStart(2, '0');
}

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './app.component.html',
  styleUrl: './app.component.css'
})
export class AppComponent implements OnInit {
  private readonly api = inject(ApiService);
  readonly auth = inject(AuthService);

  readonly dataYear = DATA_YEAR;
  readonly monthNames = MONTH_NAMES;
  readonly weekdayNames = WEEKDAY_NAMES;

  readonly months: Choice[] = MONTH_NAMES.map((label, index) => ({ value: index + 1, label }));
  readonly weekdays: Choice[] = WEEKDAY_NAMES.map((label, index) => ({ value: index + 1, label }));
  readonly hours: Choice[] = range(0, 23).map((hour) => ({
    value: hour,
    label: `${pad(hour)}:00 – ${pad(hour)}:59`
  }));
  readonly durations: Choice[] = range(30, 720, 5).map((minutes) => ({
    value: minutes,
    label: `${Math.floor(minutes / 60)}h ${pad(minutes % 60)}m · ${minutes} min`
  }));
  readonly distances: Choice[] = range(25, 5000, 25).map((miles) => ({
    value: miles,
    label: `${miles.toLocaleString('en-US')} mi`
  }));
  days: Choice[] = [];

  apiState: ApiState = 'loading';
  mlState: ApiState = 'loading';
  selectedView: AppView = 'predictor';

  // Catalog
  catalogState: LoadState = 'loading';
  overview: CatalogOverview | null = null;
  airlines: AirlineStats[] = [];
  airportStats: AirportStats[] = [];
  airports: string[] = [];
  airportSearch = '';
  selectedAirline: AirlineStats | null = null;
  selectedAirport: AirportStats | null = null;

  // Account
  authMode: AuthMode = 'login';
  credentials = { name: '', email: '', password: '' };
  authError = '';
  authLoading = false;

  // History
  historyState: LoadState = 'loading';
  history: Prediction[] = [];

  readonly form: FlightForm = {
    MONTH: 6,
    DAY: 15,
    DAY_OF_WEEK: 1,
    AIRLINE: 'AA',
    ORIGIN_AIRPORT: 'LAX',
    DESTINATION_AIRPORT: 'JFK',
    SCHEDULED_TIME: 300,
    DISTANCE: 2475,
    SCHEDULED_DEPARTURE_HOUR: 8
  };

  result: Prediction | null = null;
  error = '';
  loading = false;

  ngOnInit(): void {
    this.onDateChange();
    this.loadCatalog();
  }

  get user(): User | null {
    return this.auth.user;
  }

  get sameAirport(): boolean {
    return this.form.ORIGIN_AIRPORT === this.form.DESTINATION_AIRPORT;
  }

  get airlineName(): string {
    return this.airlineNameFor(this.form.AIRLINE);
  }

  get dateLabel(): string {
    const weekday = WEEKDAY_NAMES[this.form.DAY_OF_WEEK - 1];
    return `${weekday}, ${MONTH_NAMES[this.form.MONTH - 1]} ${this.form.DAY}`;
  }

  airlineNameFor(code: string): string {
    return this.airlines.find((airline) => airline.code === code)?.name ?? code;
  }

  show(view: AppView): void {
    this.selectedView = view;
    if (view === 'history' && this.auth.isLoggedIn) {
      this.loadHistory();
    }
  }

  loadCatalog(): void {
    this.apiState = 'loading';
    this.catalogState = 'loading';

    this.api.health().subscribe({
      next: (health) => (this.mlState = health.ml_service === 'ok' ? 'online' : 'offline'),
      error: () => (this.mlState = 'offline')
    });

    forkJoin({
      overview: this.api.overview(),
      airlines: this.api.airlines(),
      airports: this.api.airports()
    }).subscribe({
      next: ({ overview, airlines, airports }) => {
        this.overview = overview;
        this.airlines = [...airlines].sort((left, right) => left.name.localeCompare(right.name));
        this.airportStats = airports;
        this.airports = airports.map((airport) => airport.code).sort();
        this.apiState = 'online';
        this.catalogState = 'ready';
      },
      error: () => {
        this.apiState = 'offline';
        this.catalogState = 'error';
      }
    });
  }

  // ---- Catalog / insights ----

  get airlinesByDelayRate(): AirlineStats[] {
    return [...this.airlines].sort((left, right) => right.delay_rate - left.delay_rate);
  }

  get filteredAirports(): AirportStats[] {
    const query = this.airportSearch.trim().toUpperCase();
    return this.airportStats.filter((airport) => airport.code.includes(query));
  }

  get maxMonthlyDelayRate(): number {
    return Math.max(0, ...(this.overview?.monthly ?? []).map((month) => month.delay_rate));
  }

  monthBarWidth(rate: number): number {
    return this.maxMonthlyDelayRate > 0 ? rate / this.maxMonthlyDelayRate * 100 : 0;
  }

  openAirline(code: string): void {
    this.selectedAirport = null;
    this.api.airline(code).subscribe({ next: (airline) => (this.selectedAirline = airline) });
  }

  openAirport(code: string): void {
    this.selectedAirline = null;
    this.api.airport(code).subscribe({ next: (airport) => (this.selectedAirport = airport) });
  }

  closeDetail(): void {
    this.selectedAirline = null;
    this.selectedAirport = null;
  }

  // ---- Predictor ----

  onDateChange(): void {
    const daysInMonth = new Date(DATA_YEAR, this.form.MONTH, 0).getDate();
    this.days = range(1, daysInMonth).map((day) => ({ value: day, label: day.toString() }));
    this.form.DAY = Math.min(this.form.DAY, daysInMonth);
    const jsWeekday = new Date(DATA_YEAR, this.form.MONTH - 1, this.form.DAY).getDay();
    this.form.DAY_OF_WEEK = ((jsWeekday + 6) % 7) + 1;
    this.clearResult();
  }

  swapAirports(): void {
    [this.form.ORIGIN_AIRPORT, this.form.DESTINATION_AIRPORT] =
      [this.form.DESTINATION_AIRPORT, this.form.ORIGIN_AIRPORT];
    this.clearResult();
  }

  clearResult(): void {
    this.result = null;
    this.error = '';
  }

  ringOffset(probability: number): number {
    const circumference = 2 * Math.PI * 52;
    return circumference * (1 - probability);
  }

  predict(): void {
    if (!this.auth.isLoggedIn) {
      this.show('account');
      return;
    }
    this.loading = true;
    this.clearResult();
    this.api.predict(this.form).subscribe({
      next: (result) => {
        this.result = result;
        this.loading = false;
      },
      error: (response: { status?: number; error?: unknown }) => {
        this.error = response.status === 401
          ? 'Your session expired. Please log in again.'
          : apiErrorMessage(response);
        this.loading = false;
      }
    });
  }

  // ---- Account ----

  setAuthMode(mode: AuthMode): void {
    this.authMode = mode;
    this.authError = '';
  }

  submitAuth(): void {
    this.authLoading = true;
    this.authError = '';
    const { name, email, password } = this.credentials;
    const request = this.authMode === 'register'
      ? this.api.register(name, email, password)
      : this.api.login(email, password);

    request.subscribe({
      next: (response) => {
        this.auth.save(response);
        this.credentials = { name: '', email: '', password: '' };
        this.authLoading = false;
        this.show('predictor');
      },
      error: (response: { status?: number; error?: unknown }) => {
        this.authError = apiErrorMessage(response);
        this.authLoading = false;
      }
    });
  }

  logout(): void {
    this.auth.logout();
    this.history = [];
    this.result = null;
    this.show('account');
  }

  // ---- History ----

  loadHistory(): void {
    this.historyState = 'loading';
    this.api.predictions().subscribe({
      next: (predictions) => {
        this.history = predictions;
        this.historyState = 'ready';
      },
      error: () => (this.historyState = 'error')
    });
  }
}
