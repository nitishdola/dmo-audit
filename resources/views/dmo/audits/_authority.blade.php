{{-- Hospital authority met during the audit: name, designation and a live camera photo with them
     (location + time stamped). Include INSIDE the <form> (which must have enctype="multipart/form-data"):
       @include('dmo.audits._authority') --}}
<div class="authority-block" style="border:1px solid #e2e8f0;border-radius:1rem;padding:1.1rem;background:#fff;margin-bottom:1.25rem;">
    <p style="font-size:.95rem;font-weight:700;color:#1e293b;margin-bottom:.25rem;">
        <i class="fas fa-user-tie" style="color:#059669;margin-right:.35rem;"></i> Hospital authority <span style="color:#e11d48">*</span>
    </p>
    <p style="font-size:.75rem;color:#64748b;margin-bottom:.9rem;">Name and designation of the hospital official present, and a photo of you with them (upload a photo taken within the last 5 hours).</p>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.75rem;margin-bottom:.9rem;">
        <label style="display:block;">
            <span style="display:block;font-size:.75rem;font-weight:600;color:#475569;margin-bottom:.3rem;">Name <span style="color:#e11d48">*</span></span>
            <input type="text" name="authority_name" value="{{ old('authority_name') }}" maxlength="150" required
                   placeholder="e.g. Dr. A. Das"
                   style="width:100%;height:2.6rem;padding:0 .75rem;border:1px solid #cbd5e1;border-radius:.65rem;font-size:.875rem;">
            @error('authority_name') <span style="display:block;color:#e11d48;font-size:.75rem;margin-top:.25rem;">{{ $message }}</span> @enderror
        </label>
        <label style="display:block;">
            <span style="display:block;font-size:.75rem;font-weight:600;color:#475569;margin-bottom:.3rem;">Designation <span style="color:#e11d48">*</span></span>
            <input type="text" name="authority_designation" value="{{ old('authority_designation') }}" maxlength="150" required
                   placeholder="e.g. Medical Superintendent"
                   style="width:100%;height:2.6rem;padding:0 .75rem;border:1px solid #cbd5e1;border-radius:.65rem;font-size:.875rem;">
            @error('authority_designation') <span style="display:block;color:#e11d48;font-size:.75rem;margin-top:.25rem;">{{ $message }}</span> @enderror
        </label>
    </div>

    <input type="file" name="authority_photo" id="authority_photo" accept="image/*" style="display:none">
    <input type="hidden" name="authority_photo_latitude"  id="authority_photo_latitude">
    <input type="hidden" name="authority_photo_longitude" id="authority_photo_longitude">
    <input type="hidden" name="authority_photo_taken_at"  id="authority_photo_taken_at">

    <div style="display:flex;align-items:center;gap:.9rem;flex-wrap:wrap;">
        <button type="button" id="authority-photo-btn"
                style="display:inline-flex;align-items:center;gap:.5rem;padding:.65rem 1.1rem;border-radius:.7rem;background:#059669;color:#fff;font-weight:600;font-size:.85rem;border:0;cursor:pointer;">
            <i class="fas fa-upload"></i> <span>Upload photo with authority</span>
        </button>
        <img id="authority-photo-preview" alt="" style="display:none;height:72px;width:96px;object-fit:cover;border-radius:.5rem;border:1px solid #e2e8f0;">
        <span id="authority-photo-info" style="font-size:.75rem;color:#64748b;"></span>
    </div>
    @foreach (['authority_photo', 'authority_photo_latitude'] as $f)
        @error($f) <span style="display:block;color:#e11d48;font-size:.75rem;margin-top:.4rem;">{{ $message }}</span> @enderror
    @endforeach
</div>

<script>
(function () {
    const input = document.getElementById('authority_photo');
    const btn = document.getElementById('authority-photo-btn'), info = document.getElementById('authority-photo-info');
    const preview = document.getElementById('authority-photo-preview');
    const lat = document.getElementById('authority_photo_latitude'), lng = document.getElementById('authority_photo_longitude'),
          at  = document.getElementById('authority_photo_taken_at');

    const MAX_AGE_MIN = 300;  // photo must have been taken within the last 5 hours

    btn.addEventListener('click', () => input.click());

    function fail(msg) {
        input.value = ''; lat.value = ''; lng.value = ''; at.value = '';
        preview.style.display = 'none';
        info.style.color = '#be123c'; info.textContent = msg;
        btn.querySelector('span').textContent = 'Upload photo with authority';
    }

    input.addEventListener('change', () => {
        const f = input.files && input.files[0];
        if (!f) return;
        if (!f.type.startsWith('image/')) return fail('Please upload an image file.');
        if (Date.now() - f.lastModified > MAX_AGE_MIN * 60 * 1000) {
            return fail('This photo is older than 5 hours. Upload a photo of you with the hospital authority taken within the last 5 hours.');
        }
        const fix = () => {
            if (window.dmoGps && window.dmoGps.lat) return Promise.resolve(window.dmoGps);
            return new Promise((ok, no) => navigator.geolocation
                ? navigator.geolocation.getCurrentPosition(p => ok({ lat: p.coords.latitude, lng: p.coords.longitude }), no,
                                                           { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 })
                : no());
        };
        info.style.color = '#64748b'; info.textContent = 'Getting location for the photo…';
        fix().then(g => {
            const when = new Date();
            lat.value = (+g.lat).toFixed(7); lng.value = (+g.lng).toFixed(7); at.value = when.toISOString();
            preview.src = URL.createObjectURL(f); preview.style.display = 'block';
            info.style.color = '#047857';
            info.textContent = `📍 ${(+g.lat).toFixed(5)}, ${(+g.lng).toFixed(5)} · ${when.toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })}`;
            btn.querySelector('span').textContent = 'Change photo';
        }).catch(() => fail('Location is needed for this photo. Allow location access and upload the photo again.'));
    });

    // Required: stop submit with a clear message if the photo is missing
    const form = input.form;
    if (form) form.addEventListener('submit', e => {
        if (input.files.length && lat.value) return;
        e.preventDefault(); e.stopImmediatePropagation();
        fail('Take a photo with the hospital authority before submitting.');
        btn.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, true);
})();
</script>
