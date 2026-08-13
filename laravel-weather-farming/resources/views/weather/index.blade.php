@extends('layouts.app')

@section('title', 'Weather for Your Farm — SmartFutureFarmers')

@section('content')
  <h1 class="page-title">🌱 Weather for Your Farm</h1>
  <p class="page-subtitle">Get simple, farm-relevant weather guidance for your exact location.</p>

  <div class="weather-card">

    {{-- Location controls --}}
    <section class="location-controls" aria-label="Choose your location">
      <button type="button" id="gps-btn" class="btn btn-primary btn-large" aria-describedby="gps-help">
        <span aria-hidden="true">📍</span> Use My Location
      </button>
      <p id="gps-help" class="help-text">
        We use your location only to show weather for your farm. Your location is not requested until you tap this button.
      </p>

      <div class="divider"><span>or</span></div>

      <form id="manual-form" class="manual-search" role="search">
        <label for="location-input" class="visually-hidden">Search for your town or city</label>
        <input
          type="text"
          id="location-input"
          name="location"
          placeholder="Enter town, city, or coordinates"
          autocomplete="off"
        >
        <button type="submit" class="btn btn-secondary">
          <span aria-hidden="true">🔎</span> Search
        </button>
      </form>
    </section>

    {{-- Status messages --}}
    <div id="error-message" class="alert alert-error" role="alert"></div>
    <div id="gps-notice" class="alert alert-info" role="status"></div>

    <div id="loading" class="loading" role="status" aria-live="polite">
      <div class="spinner" aria-hidden="true"></div>
      <p>Fetching weather data&hellip;</p>
    </div>

    {{-- Results --}}
    <div id="weather-info" class="weather-info">

      <div id="location-badge" class="location-badge">
        <span aria-hidden="true">📍</span>
        <span id="location-name">&mdash;</span>
        <span id="location-accuracy" class="location-accuracy"></span>
      </div>

      <section class="today-card" aria-label="Today's weather">
        <div class="today-card__header">
          <div>
            <div class="today-card__temp"><span id="temperature">&mdash;</span></div>
            <div class="today-card__condition">
              <span id="condition-emoji" aria-hidden="true"></span>
              <span id="condition">&mdash;</span>
            </div>
            <div class="today-card__feelslike">Feels like <span id="feels-like">&mdash;</span></div>
          </div>
        </div>

        <div class="stat-grid">
          <div class="stat">
            <div class="stat-label">💧 Humidity</div>
            <div class="stat-value" id="humidity">&mdash;</div>
          </div>
          <div class="stat">
            <div class="stat-label">🌧️ Rain chance</div>
            <div class="stat-value" id="rain-probability">&mdash;</div>
          </div>
          <div class="stat">
            <div class="stat-label">💨 Wind</div>
            <div class="stat-value" id="wind-speed">&mdash;</div>
          </div>
          <div class="stat" id="uv-stat" style="display:none;">
            <div class="stat-label">☀️ UV Index</div>
            <div class="stat-value" id="uv-index">&mdash;</div>
          </div>
          <div class="stat" id="sun-stat" style="display:none;">
            <div class="stat-label">🌅 Sunrise / Sunset</div>
            <div class="stat-value" id="sun-times">&mdash;</div>
          </div>
        </div>

        <ul id="indicators-list" class="indicators-list" aria-label="Quick conditions summary"></ul>
      </section>

      <section class="rain-forecast" aria-label="Rain forecast for the next few days">
        <div class="section-title">🌧️ Rain Forecast</div>
        <ul id="rain-forecast-list" class="rain-forecast-list"></ul>
      </section>

      <section class="advice-card" aria-label="Farming advice">
        <div class="section-title">🌾 Farming Advice</div>
        <ul id="advice-list" class="advice-list"></ul>
        <p class="advice-disclaimer">These are general suggestions based on the forecast above, not a guarantee — always use your own judgement for your specific farm conditions.</p>
      </section>

      <section class="forecast-section" aria-label="7-day forecast">
        <div class="section-title">📅 7-Day Forecast</div>
        <div class="forecast-grid" id="forecast-grid"></div>
      </section>
    </div>

    <div id="empty-state" class="empty-state">
      <p aria-hidden="true" style="font-size:2.5em;">🌦️</p>
      <p>Tap <strong>Use My Location</strong> or search above to see weather and farming advice for your area.</p>
    </div>
  </div>
@endsection
