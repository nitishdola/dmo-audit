{{-- Required device location, captured live while the form is open and sent on submit.
     Include INSIDE the <form>:  @include('dmo.audits._gps', ['formId' => 'medicalAuditForm'])
     The form cannot be submitted until a location fix is available. --}}
<div id="gps-box" class="mb-5" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;padding:.75rem 1rem;border-radius:.9rem;border:1px solid #e2e8f0;background:#f8fafc;font-size:.85rem;">
    <i class="fas fa-location-crosshairs" id="gps-icon" style="color:#64748b"></i>
    <span id="gps-text" style="color:#475569">Getting your location… (required to submit)</span>
    <button type="button" id="gps-retry" style="display:none;margin-left:auto;font-weight:600;font-size:.75rem;color:#047857;background:none;border:0;cursor:pointer;text-decoration:underline;">Try again</button>
</div>
<input type="hidden" name="submit_latitude"  id="submit_latitude"  value="{{ old('submit_latitude') }}">
<input type="hidden" name="submit_longitude" id="submit_longitude" value="{{ old('submit_longitude') }}">
<input type="hidden" name="submit_accuracy"  id="submit_accuracy"  value="{{ old('submit_accuracy') }}">
<input type="hidden" name="submit_gps_at"    id="submit_gps_at"    value="{{ old('submit_gps_at') }}">
@if ($errors->has('submit_latitude') || $errors->has('submit_longitude'))
    <p class="text-rose-600 text-xs -mt-3 mb-4"><i class="fas fa-exclamation-circle mr-1"></i>{{ $errors->first('submit_latitude') ?: $errors->first('submit_longitude') }}</p>
@endif

<script>
(function () {
    const form = document.getElementById(@json($formId));
    if (!form) return;
    const box = document.getElementById('gps-box');
    form.insertBefore(box, form.firstElementChild);              // show it at the top of the form

    const lat = document.getElementById('submit_latitude'), lng = document.getElementById('submit_longitude'),
          acc = document.getElementById('submit_accuracy'), at  = document.getElementById('submit_gps_at');
    const text = document.getElementById('gps-text'), icon = document.getElementById('gps-icon'), retry = document.getElementById('gps-retry');
    let pending = null;      // submit button pressed before a fix arrived

    function state(kind, msg) {
        const c = { ok: ['#ecfdf5', '#a7f3d0', '#047857'], wait: ['#f8fafc', '#e2e8f0', '#475569'], bad: ['#fff1f2', '#fecdd3', '#be123c'] }[kind];
        box.style.background = c[0]; box.style.borderColor = c[1]; text.style.color = c[2]; icon.style.color = c[2];
        text.textContent = msg; retry.style.display = kind === 'bad' ? 'inline' : 'none';
    }
    function onFix(p) {
        lat.value = p.coords.latitude.toFixed(7); lng.value = p.coords.longitude.toFixed(7);
        acc.value = Math.round(p.coords.accuracy); at.value = new Date(p.timestamp).toISOString();
        window.dmoGps = { lat: +lat.value, lng: +lng.value, accuracy: +acc.value, at: at.value };
        state('ok', `Location captured: ${(+lat.value).toFixed(5)}, ${(+lng.value).toFixed(5)} (±${acc.value} m)`);
        if (pending) { const btn = pending; pending = null; form.requestSubmit(btn); }
    }
    function onErr(e) {
        const msg = e.code === 1 ? 'Location permission is blocked. Allow location for this site in the browser settings, then tap "Try again".'
                  : e.code === 3 ? 'Still looking for your location… move near a window or open sky, then tap "Try again".'
                  : 'Location is unavailable. Turn on device location (GPS), then tap "Try again".';
        state('bad', msg + ' Location is required to submit.');
    }
    function start() {
        if (!('geolocation' in navigator)) { state('bad', 'This browser cannot share location. Use Chrome on your phone to submit.'); return; }
        state('wait', 'Getting your location… (required to submit)');
        navigator.geolocation.getCurrentPosition(onFix, onErr, { enableHighAccuracy: true, timeout: 20000, maximumAge: 30000 });
        navigator.geolocation.watchPosition(onFix, () => {}, { enableHighAccuracy: true, maximumAge: 30000 });
    }
    retry.addEventListener('click', start);
    start();

    // Block submit until there is a fix (runs before the page's own submit checks)
    form.addEventListener('submit', function (e) {
        if (lat.value && lng.value) return;
        e.preventDefault(); e.stopImmediatePropagation();
        pending = e.submitter || form.querySelector('[type="submit"]');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        state('wait', 'Waiting for your location — the form will submit automatically once it is captured…');
        start();
    }, true);
})();
</script>
