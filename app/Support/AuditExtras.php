<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Fields shared by several DMO audit forms:
 *   - submit_*     : device GPS captured when the form is submitted (required)
 *   - authority_*  : hospital authority name, designation and a camera photo with them (Live, Infrastructure)
 *
 * Usage in a store action:
 *   $request->validate(AuditExtras::rules(authority: true), AuditExtras::messages());
 *   ... create the audit ...
 *   $audit->forceFill(AuditExtras::attributes($request, authority: true, dir: 'live-audits/authority'))->save();
 */
class AuditExtras
{
    public static function rules(bool $authority = false): array
    {
        $rules = [
            'submit_latitude'  => ['required', 'numeric', 'between:-90,90'],
            'submit_longitude' => ['required', 'numeric', 'between:-180,180'],
            'submit_accuracy'  => ['nullable', 'numeric', 'min:0'],
            'submit_gps_at'    => ['nullable', 'date'],
        ];

        if ($authority) {
            $rules += [
                'authority_name'            => ['required', 'string', 'max:150'],
                'authority_designation'     => ['required', 'string', 'max:150'],
                'authority_photo'           => ['required', 'image', 'max:10240'],
                'authority_photo_latitude'  => ['required', 'numeric', 'between:-90,90'],
                'authority_photo_longitude' => ['required', 'numeric', 'between:-180,180'],
                'authority_photo_taken_at'  => ['nullable', 'date'],
            ];
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'submit_latitude.required'          => 'Your location could not be captured. Allow location access in the browser and submit again.',
            'submit_longitude.required'         => 'Your location could not be captured. Allow location access in the browser and submit again.',
            'authority_name.required'           => 'Enter the name of the hospital authority.',
            'authority_designation.required'    => 'Enter the designation of the hospital authority.',
            'authority_photo.required'          => 'Take a photo with the hospital authority.',
            'authority_photo_latitude.required' => 'The photo with the hospital authority has no location. Allow location access and take the photo again.',
            'authority_photo_longitude.required'=> 'The photo with the hospital authority has no location. Allow location access and take the photo again.',
        ];
    }

    /** Attributes to save on the audit (stores the authority photo file). */
    public static function attributes(Request $request, bool $authority = false, string $dir = 'authority-photos'): array
    {
        $attrs = [
            'submit_latitude'  => $request->input('submit_latitude'),
            'submit_longitude' => $request->input('submit_longitude'),
            'submit_accuracy'  => $request->input('submit_accuracy'),
            'submit_gps_at'    => self::time($request->input('submit_gps_at')),
        ];

        if ($authority) {
            $attrs += [
                'authority_name'            => trim((string) $request->input('authority_name')),
                'authority_designation'     => trim((string) $request->input('authority_designation')),
                'authority_photo_path'      => $request->hasFile('authority_photo')
                                                ? $request->file('authority_photo')->store($dir, 'public') : null,
                'authority_photo_latitude'  => $request->input('authority_photo_latitude'),
                'authority_photo_longitude' => $request->input('authority_photo_longitude'),
                'authority_photo_taken_at'  => self::time($request->input('authority_photo_taken_at')),
            ];
        }

        return $attrs;
    }

    private static function time($value): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : now();
        } catch (\Throwable) {
            return now();
        }
    }
}
