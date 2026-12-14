export interface User {
  id: number;
  name: string;
  email: string;
  created_at: string;
}

export interface AuthResponse {
  token: string;
  user: User;
}

export interface Airline {
  code: string;
  name: string;
}

export interface CompletedFlightStats {
  completed_flights: number;
  delayed_flights: number;
  delay_rate: number;
  avg_arrival_delay_minutes: number;
}

export interface AirlineStats extends Airline, CompletedFlightStats {
  total_flights: number;
  canceled_flights: number;
  diverted_flights: number;
  cancellation_rate: number;
}

export interface AirportStats {
  code: string;
  departure_flights: number;
  departure_delayed_flights: number;
  departure_delay_rate: number;
  departure_avg_arrival_delay_minutes: number;
  arrival_flights: number;
  arrival_delayed_flights: number;
  arrival_delay_rate: number;
  arrival_avg_arrival_delay_minutes: number;
}

export interface MonthlyStats extends CompletedFlightStats {
  month: number;
}

export interface CatalogOverview {
  data_year: number;
  source: string;
  delay_threshold_minutes: number;
  overview: {
    total_flights: number;
    completed_flights: number;
    delayed_flights: number;
    canceled_flights: number;
    diverted_flights: number;
    delay_rate: number;
    cancellation_rate: number;
    avg_arrival_delay_minutes: number;
  };
  monthly: MonthlyStats[];
}

export interface FlightForm {
  MONTH: number;
  DAY: number;
  DAY_OF_WEEK: number;
  AIRLINE: string;
  ORIGIN_AIRPORT: string;
  DESTINATION_AIRPORT: string;
  SCHEDULED_TIME: number;
  DISTANCE: number;
  SCHEDULED_DEPARTURE_HOUR: number;
}

export interface Prediction {
  id: number;
  airline: string;
  origin_airport: string;
  destination_airport: string;
  month: number;
  day: number;
  day_of_week: number;
  scheduled_departure_hour: number;
  scheduled_time: number;
  distance: number;
  delay_probability: number;
  prediction: string;
  threshold: number;
  model: string;
  created_at: string;
}

export interface Health {
  status: string;
  database: string;
  ml_service: string;
}
