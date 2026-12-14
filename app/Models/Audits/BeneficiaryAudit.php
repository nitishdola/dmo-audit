<?php

namespace App\Models\Audits;

use Illuminate\Database\Eloquent\Model;
use App\Models\PmjayTreatment;
use App\Models\District;
use App\Models\Hospital;
use App\Models\User;
class BeneficiaryAudit extends Model
{
    protected $fillable = [
        'audit_id', 'pmjay_family_id', 'name', 'guardian_name', 'address',
        'district_id', 'state', 'pin_code', 'contact_no',
        'ecard_made_at', 'ecard_charged', 'ecard_charge_amount',
        'availed_services', 'hospital_id', 'symptoms',
        'admission_date', 'discharge_date', 'days_hospitalized',
        'free_food', 'treatment_given', 'surgery_scar', 'surgery_scar_remarks',
        'photo_match',
        'gps_photo_path', 'gps_photo_latitude', 'gps_photo_longitude',
        'signed_audit_form_path',
        'other_remarks', 'recommendation', 'submitted_by',
    ];

    public function pmjay_treatment()
    {
        return $this->belongsTo(PmjayTreatment::class, 'audit_id');
    }

    public function district() { return $this->belongsTo(District::class); }
    public function hospital() { return $this->belongsTo(Hospital::class); }
    public function members() { return $this->hasMany(BeneficiaryAuditMember::class); }
    public function submittedBy() { return $this->belongsTo(User::class, 'submitted_by'); }
}
