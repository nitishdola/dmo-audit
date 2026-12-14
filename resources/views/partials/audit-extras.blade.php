{{-- Submission location (+ hospital authority, for Live / Infrastructure) on audit detail pages.
     @include('partials.audit-extras', ['a' => $audit, 'authority' => true]) --}}
@php
    $authority = $authority ?? false;
    $mapLink = fn ($lat, $lng) => 'https://www.google.com/maps?q=' . $lat . ',' . $lng;
    $hasGps = filled($a->submit_latitude ?? null) && filled($a->submit_longitude ?? null);
@endphp

<div class="audit-extras print-avoid-break" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;margin:0 0 1.5rem;">
    {{-- Submission location --}}
    <div style="border:1px solid #e2e8f0;border-radius:.9rem;padding:1rem 1.1rem;background:#fff;">
        <p style="font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#94a3b8;margin-bottom:.5rem;">
            <i class="fas fa-location-dot" style="margin-right:.3rem;"></i> Location at submission
        </p>
        @if ($hasGps)
            <p style="font-size:.9rem;color:#1e293b;font-weight:600;">
                {{ number_format((float) $a->submit_latitude, 6) }}, {{ number_format((float) $a->submit_longitude, 6) }}
                @if ($a->submit_accuracy) <span style="font-weight:400;color:#64748b;font-size:.8rem;">(±{{ (int) $a->submit_accuracy }} m)</span> @endif
            </p>
            <p style="font-size:.75rem;color:#64748b;margin-top:.2rem;">
                @if ($a->submit_gps_at) {{ \Illuminate\Support\Carbon::parse($a->submit_gps_at)->timezone(config('app.timezone'))->format('d M Y, h:i A') }} · @endif
                <a href="{{ $mapLink($a->submit_latitude, $a->submit_longitude) }}" target="_blank" rel="noopener" style="color:#047857;font-weight:600;">Open map ↗</a>
            </p>
        @else
            <p style="font-size:.85rem;color:#94a3b8;">Not recorded (submitted before location capture was added).</p>
        @endif
    </div>

    {{-- Hospital authority --}}
    @if ($authority)
        <div style="border:1px solid #e2e8f0;border-radius:.9rem;padding:1rem 1.1rem;background:#fff;">
            <p style="font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#94a3b8;margin-bottom:.5rem;">
                <i class="fas fa-user-tie" style="margin-right:.3rem;"></i> Hospital authority
            </p>
            @if (filled($a->authority_name ?? null))
                <div style="display:flex;gap:.9rem;align-items:flex-start;">
                    @if ($a->authority_photo_path)
                        <a href="{{ asset('storage/' . $a->authority_photo_path) }}" target="_blank" rel="noopener" style="flex-shrink:0;">
                            <img src="{{ asset('storage/' . $a->authority_photo_path) }}" alt="Photo with hospital authority"
                                 style="width:110px;height:82px;object-fit:cover;border-radius:.5rem;border:1px solid #e2e8f0;">
                        </a>
                    @endif
                    <div style="min-width:0;">
                        <p style="font-size:.9rem;color:#1e293b;font-weight:600;">{{ $a->authority_name }}</p>
                        <p style="font-size:.8rem;color:#475569;">{{ $a->authority_designation }}</p>
                        @if ($a->authority_photo_latitude)
                            <p style="font-size:.72rem;color:#64748b;margin-top:.35rem;">
                                Photo: {{ number_format((float) $a->authority_photo_latitude, 5) }}, {{ number_format((float) $a->authority_photo_longitude, 5) }}
                                @if ($a->authority_photo_taken_at) · {{ \Illuminate\Support\Carbon::parse($a->authority_photo_taken_at)->timezone(config('app.timezone'))->format('d M Y, h:i A') }} @endif
                                · <a href="{{ $mapLink($a->authority_photo_latitude, $a->authority_photo_longitude) }}" target="_blank" rel="noopener" style="color:#047857;font-weight:600;">Map ↗</a>
                            </p>
                        @endif
                    </div>
                </div>
            @else
                <p style="font-size:.85rem;color:#94a3b8;">Not recorded (submitted before this was added).</p>
            @endif
        </div>
    @endif
</div>
