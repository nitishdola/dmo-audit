<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A DMO's partially filled audit form (answers only — photos/attachments are not kept). */
class AuditDraft extends Model
{
    public const FORMS = [
        'medical' => 'Medical Audit',
        'home'    => 'Home Visit',
        'live'    => 'Live Audit',
        'infra'   => 'Infrastructure Audit',
    ];

    protected $fillable = ['user_id', 'form', 'draft_key', 'data'];

    protected $casts = ['data' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** The current DMO's draft for a form (and case), if any. */
    public static function mine(string $form, string|int $key = 'new'): ?self
    {
        return auth()->check()
            ? static::where('user_id', auth()->id())->where('form', $form)->where('draft_key', (string) $key)->first()
            : null;
    }

    /** Remove the current DMO's draft once the form has been submitted. */
    public static function forget(string $form, string|int $key = 'new'): void
    {
        if (auth()->check()) {
            static::where('user_id', auth()->id())->where('form', $form)->where('draft_key', (string) $key)->delete();
        }
    }

    /** Where to continue this draft. */
    public function resumeUrl(): string
    {
        return match ($this->form) {
            'medical' => route('dmo.audits.medical.view', $this->draft_key),
            'home'    => route('dmo.audits.beneficiary_audit.view', $this->draft_key),
            'live'    => route('dmo.audits.live_audit.create'),
            'infra'   => route('dmo.audits.infra-audit.create'),
        };
    }
}
