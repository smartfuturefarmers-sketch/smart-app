// ===========================================================
// SmartFutureFarmers — Weather Dashboard
// GPS location + manual search, both hitting the same backend.
// ===========================================================

// DOM Elements
const gpsBtn = document.getElementById('gps-btn')
const manualForm = document.getElementById('manual-form')
const locationInput = document.getElementById('location-input')

const errorMessage = document.getElementById('error-message')
const gpsNotice = document.getElementById('gps-notice')
const loadingElement = document.getElementById('loading')
const weatherInfo = document.getElementById('weather-info')
const emptyState = document.getElementById('empty-state')

const locationBadge = document.getElementById('location-badge')
const locationName = document.getElementById('location-name')
const locationAccuracy = document.getElementById('location-accuracy')

const temperature = document.getElementById('temperature')
const conditionEmoji = document.getElementById('condition-emoji')
const condition = document.getElementById('condition')
const feelsLike = document.getElementById('feels-like')
const humidity = document.getElementById('humidity')
const rainProbability = document.getElementById('rain-probability')
const windSpeed = document.getElementById('wind-speed')
const uvStat = document.getElementById('uv-stat')
const uvIndex = document.getElementById('uv-index')
const sunStat = document.getElementById('sun-stat')
const sunTimes = document.getElementById('sun-times')

const indicatorsList = document.getElementById('indicators-list')
const rainForecastList = document.getElementById('rain-forecast-list')
const adviceList = document.getElementById('advice-list')
const forecastGrid = document.getElementById('forecast-grid')

const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content')

const REQUEST_HEADERS = {
  'Content-Type': 'application/json',
  'Accept': 'application/json',
  'X-CSRF-TOKEN': csrfToken,
}

/**
 * "Use My Location" — only requested on click, never automatically.
 */
function handleGpsClick() {
  clearMessages()

  if (!('geolocation' in navigator)) {
    showError("Your browser doesn't support location detection. Please search for your location manually below.")
    return
  }

  setGpsButtonBusy(true)
  showLoading(true)

  navigator.geolocation.getCurrentPosition(
    onGpsSuccess,
    onGpsError,
    {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0,
    }
  )
}

async function onGpsSuccess(position) {
  const { latitude, longitude, accuracy } = position.coords

  try {
    const response = await fetch('/weather/gps', {
      method: 'POST',
      headers: REQUEST_HEADERS,
      body: JSON.stringify({ latitude, longitude, accuracy }),
    })

    const payload = await response.json()

    if (!response.ok) {
      throw new Error(payload.message || "We couldn't determine the weather for your location. Please try searching manually.")
    }

    renderWeather(payload, { accuracy: payload.accuracy })
  } catch (error) {
    showError(error.message || 'Something went wrong while fetching your weather. Please try again or search manually.')
    showWeatherInfo(false)
  } finally {
    showLoading(false)
    setGpsButtonBusy(false)
  }
}

function onGpsError(error) {
  showLoading(false)
  setGpsButtonBusy(false)

  let message

  switch (error.code) {
    case error.PERMISSION_DENIED:
      message = "We couldn't access your location. Please allow location access in your browser, or search for your location manually below."
      break
    case error.POSITION_UNAVAILABLE:
      message = "Your location isn't available right now. Please try again, or search for your location manually below."
      break
    case error.TIMEOUT:
      message = "Finding your location took too long. Please try again, or search for your location manually below."
      break
    default:
      message = "We couldn't determine your location. Please search for your location manually below."
  }

  showError(message)
}

/**
 * Manual search form ("Enter Location Manually" fallback) — always works,
 * with or without GPS.
 */
async function handleManualSubmit(event) {
  event.preventDefault()

  const location = locationInput.value.trim()

  if (!location) {
    showError('Please enter a town, city, or location to search for.')
    return
  }

  clearMessages()
  showLoading(true)

  try {
    const response = await fetch('/weather/lookup', {
      method: 'POST',
      headers: REQUEST_HEADERS,
      body: JSON.stringify({ location }),
    })

    const payload = await response.json()

    if (!response.ok) {
      throw new Error(payload.message || 'Failed to fetch weather data. Please check the location and try again.')
    }

    renderWeather(payload)
  } catch (error) {
    showError(error.message || 'Failed to fetch weather data. Please check the location and try again.')
    showWeatherInfo(false)
  } finally {
    showLoading(false)
  }
}

/**
 * Render a successful weather response (from either GPS or manual search).
 */
function renderWeather(payload, meta = {}) {
  const weatherData = payload.weather

  // Location badge
  locationName.textContent = weatherData.location
  locationAccuracy.textContent = meta.accuracy ? `(accurate to ~${meta.accuracy}m)` : ''

  // Today card
  temperature.textContent = `${Math.round(weatherData.temperature)}°C`
  conditionEmoji.textContent = weatherData.conditionEmoji || ''
  condition.textContent = weatherData.description
  feelsLike.textContent = `${Math.round(weatherData.feelsLike)}°C`
  humidity.textContent = `${weatherData.humidity}%`
  rainProbability.textContent = `${weatherData.rainProbability}%`
  windSpeed.textContent = `${Math.round(weatherData.windSpeed)} km/h`

  if (weatherData.uvIndex !== null && weatherData.uvIndex !== undefined) {
    uvStat.style.display = ''
    uvIndex.textContent = weatherData.uvIndex
  } else {
    uvStat.style.display = 'none'
  }

  if (weatherData.sunrise && weatherData.sunset) {
    sunStat.style.display = ''
    sunTimes.textContent = `${weatherData.sunrise} / ${weatherData.sunset}`
  } else {
    sunStat.style.display = 'none'
  }

  renderIndicators(payload.indicators || [])
  renderRainForecast(weatherData.forecast || [])
  renderAdvice(payload.recommendations || [])
  renderForecastGrid(weatherData.forecast || [])

  // Surface any weather alerts as an informational notice too.
  if (payload.alerts && payload.alerts.length > 0) {
    showGpsNotice(payload.alerts.join(' '))
  }

  showWeatherInfo(true)
}

function renderIndicators(indicators) {
  indicatorsList.innerHTML = ''

  indicators.forEach(indicator => {
    const li = document.createElement('li')
    li.dataset.level = indicator.level || 'info'
    li.textContent = `${indicator.icon} ${indicator.label}`
    indicatorsList.appendChild(li)
  })
}

function renderRainForecast(forecast) {
  rainForecastList.innerHTML = ''

  forecast.slice(0, 3).forEach((day, index) => {
    const li = document.createElement('li')
    const label = index === 0 ? 'Today' : (index === 1 ? 'Tomorrow' : day.day)
    li.innerHTML = `<span>${label}</span><span class="rain-pct">${day.rainProbability}%</span>`
    rainForecastList.appendChild(li)
  })
}

function renderAdvice(recommendations) {
  adviceList.innerHTML = ''

  recommendations.forEach(rec => {
    const li = document.createElement('li')
    li.textContent = rec
    adviceList.appendChild(li)
  })
}

function renderForecastGrid(forecast) {
  forecastGrid.innerHTML = ''

  if (!forecast || forecast.length === 0) {
    forecastGrid.innerHTML = '<p style="color:#6b7280;">No forecast data available.</p>'
    return
  }

  forecast.forEach(day => {
    const div = document.createElement('div')
    div.className = 'forecast-day'
    div.innerHTML = `
      <div class="forecast-day-name">${day.day}</div>
      <div class="forecast-emoji" aria-hidden="true">${day.conditionEmoji || ''}</div>
      <div class="forecast-temps">${Math.round(day.high)}° / ${Math.round(day.low)}°</div>
      <div class="forecast-rain">🌧️ ${day.rainProbability}%</div>
    `
    forecastGrid.appendChild(div)
  })
}

/**
 * UI state helpers
 */
function showLoading(show) {
  loadingElement.classList.toggle('show', show)
}

function setGpsButtonBusy(busy) {
  gpsBtn.disabled = busy
  gpsBtn.innerHTML = busy
    ? '<span aria-hidden="true">📍</span> Finding your location…'
    : '<span aria-hidden="true">📍</span> Use My Location'
}

function showWeatherInfo(show) {
  weatherInfo.classList.toggle('show', show)
  emptyState.style.display = show ? 'none' : 'block'
}

function showError(message) {
  errorMessage.textContent = message
  errorMessage.classList.add('show')
}

function showGpsNotice(message) {
  gpsNotice.textContent = message
  gpsNotice.classList.add('show')
}

function clearMessages() {
  errorMessage.textContent = ''
  errorMessage.classList.remove('show')
  gpsNotice.textContent = ''
  gpsNotice.classList.remove('show')
}

/**
 * Initialize
 */
function init() {
  gpsBtn.addEventListener('click', handleGpsClick)
  manualForm.addEventListener('submit', handleManualSubmit)
}

document.addEventListener('DOMContentLoaded', init)
