document.addEventListener('DOMContentLoaded', () => {
  const modal = document.createElement('div');
  modal.className = 'confirm-overlay'; modal.setAttribute('role','dialog'); modal.setAttribute('aria-modal','true'); modal.setAttribute('aria-labelledby','confirm-title');
  modal.innerHTML = `<div class="confirm-dialog"><h2 id="confirm-title">Please confirm</h2><p class="confirm-message"></p><div class="confirm-actions"><button type="button" class="btn btn-secondary confirm-cancel">Cancel</button><button type="button" class="btn btn-danger confirm-yes">Yes, continue</button></div></div>`;
  document.body.appendChild(modal);
  let pending = null;
  const close = () => { modal.classList.remove('open'); pending = null; };
  modal.querySelector('.confirm-cancel').addEventListener('click', close);
  modal.addEventListener('click', e => { if(e.target===modal) close(); });
  modal.querySelector('.confirm-yes').addEventListener('click', () => {
    const target = pending; close(); if(!target) return;
    if(target.tagName==='FORM') target.requestSubmit(); else if(target.tagName==='BUTTON' && target.form) target.form.requestSubmit(); else if(target.tagName==='A') window.location.href=target.href;
  });
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', event => {
      if(el.dataset.confirmed==='1'){el.dataset.confirmed='0';return;}
      event.preventDefault(); pending = el.tagName==='FORM'?el:(el.form||el);
      modal.querySelector('.confirm-message').textContent = el.dataset.confirm || 'Are you sure you want to continue?';
      modal.querySelector('.confirm-yes').textContent = /delete/i.test(el.dataset.confirm)?'Yes, delete':'Yes, continue';
      modal.classList.add('open'); modal.querySelector('.confirm-cancel').focus();
    });
  });
  document.querySelectorAll('form[data-validate]').forEach(form => form.addEventListener('submit', event => {
    if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); }
  }));
});

// Event-specific Open-Meteo forecast. Geocodes the event venue and requests the event date.
document.addEventListener('DOMContentLoaded', () => {
  const panel = document.querySelector('[data-event-weather]');
  if (!panel) return;
  const status = panel.querySelector('[data-weather-status]');
  const result = panel.querySelector('[data-weather-result]');
  const venue = panel.dataset.venue;
  const eventDate = panel.dataset.date;
  const describe = code => ({0:'Clear sky',1:'Mainly clear',2:'Partly cloudy',3:'Overcast',45:'Fog',48:'Rime fog',51:'Light drizzle',53:'Moderate drizzle',55:'Dense drizzle',61:'Slight rain',63:'Moderate rain',65:'Heavy rain',80:'Rain showers',81:'Moderate rain showers',82:'Heavy rain showers',95:'Thunderstorm',96:'Thunderstorm with hail',99:'Thunderstorm with heavy hail'})[code] || 'Weather conditions unavailable';
  const showMessage = message => { status.textContent = message; };
  (async () => {
    try {
      const today = new Date(); today.setHours(0,0,0,0);
      const target = new Date(`${eventDate}T00:00:00`);
      const daysAway = Math.round((target - today) / 86400000);
      if (daysAway < 0) { showMessage('This event has already passed.'); return; }
      if (daysAway > 15) { showMessage('A reliable event-day forecast is not available yet. Please check again closer to the event date.'); return; }
      showMessage('Finding the event location and loading its forecast…');
      const venueParts = venue.split(',').map(part => part.trim()).filter(Boolean);
      const searches = [venue, ...venueParts.slice(-2).reverse(), ...venueParts.slice(-1)];
      let matches = [];
      for (const query of [...new Set(searches)]) {
        const geo = new URL('https://geocoding-api.open-meteo.com/v1/search');
        geo.search = new URLSearchParams({name:query,count:'5',language:'en',format:'json'});
        const geoResponse = await fetch(geo);
        if (!geoResponse.ok) throw new Error('The location service is temporarily unavailable.');
        const geoData = await geoResponse.json();
        if (geoData.results?.length) { matches = geoData.results; break; }
      }
      if (!matches.length) throw new Error('Could not identify this venue. Ask the administrator to include its town or city in the venue field.');
      // Prefer a Philippines result when multiple matching venue names are returned.
      const location = matches.find(item => item.country_code === 'PH') || matches[0];
      const api = new URL('https://api.open-meteo.com/v1/forecast');
      api.search = new URLSearchParams({latitude:location.latitude,longitude:location.longitude,daily:'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',start_date:eventDate,end_date:eventDate,timezone:'auto'});
      const response = await fetch(api);
      if (!response.ok) throw new Error('The event-day forecast could not be retrieved.');
      const data = await response.json();
      if (!data.daily?.time?.length) throw new Error('No forecast is available for this event date yet.');
      const daily = data.daily;
      const place = document.createElement('h3'); place.textContent = [location.name,location.admin1,location.country].filter(Boolean).join(', ');
      const summary = document.createElement('p'); summary.className = 'weather-current'; summary.textContent = `${describe(daily.weather_code[0])} · ${Math.round(daily.temperature_2m_min[0])}°–${Math.round(daily.temperature_2m_max[0])}°C`;
      const rain = document.createElement('p'); rain.className = 'muted'; rain.textContent = `Chance of precipitation: ${daily.precipitation_probability_max?.[0] ?? 'Not available'}%`;
      result.replaceChildren(place,summary,rain); result.hidden = false;
      showMessage('Event-day forecast loaded. Forecast conditions may change as the date approaches.');
    } catch (error) { showMessage(error.message || 'Unable to load the event forecast. Please try again later.'); }
  })();
});
