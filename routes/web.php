<?php



use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DMO\DmoDashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PmjayController;
use App\Http\Controllers\Admin\DmoDistrictController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\DMO\AuditController;
use App\Http\Controllers\DMO\VisionController;
use App\Http\Controllers\DMO\LiveAuditController;
use App\Http\Controllers\DMO\InfrastructureAuditController;
use App\Http\Controllers\DMO\TelephonicAuditController;
use App\Http\Controllers\DMO\MedicalAuditController;
use App\Http\Controllers\DMO\BeneficiaryAuditController;

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AuditInsightController;
use App\Http\Controllers\Admin\MisController;
use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\AdminTelephonicAuditController;
use App\Http\Controllers\Admin\AdminFieldVisitController;
use App\Http\Controllers\Admin\AdminLiveAuditController;
use App\Http\Controllers\Admin\AdminInfrastructureAuditController;
use App\Http\Controllers\Admin\AuditSummaryImageController;
use App\Http\Controllers\Admin\AuditSummaryController;
use App\Http\Controllers\Admin\AdminMedicalAuditController;
use App\Http\Controllers\Admin\AdminBeneficiaryAuditController;
use App\Http\Controllers\Admin\DmoController;
use App\Http\Controllers\Admin\HospitalController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/


// Redirect root to login
Route::get('/', fn () => redirect()->route('auth.login'));

// ─── Authentication Routes (guests only) ─────────────────────────────────────
Route::middleware('guest')->prefix('auth')->name('auth.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');

    Route::post('send-otp', [AuthController::class, 'sendOtp'])->name('send.otp');
    Route::get('verify', [AuthController::class, 'showVerifyForm'])->name('verify.form');
    Route::post('verify', [AuthController::class, 'verifyOtp'])->name('otp.verify');
    Route::post('resend', [AuthController::class, 'resendOtp'])->name('otp.resend');
});
// ─── Logout ───────────────────────────────────────────────────────────────────


Route::post('logout', [AuthController::class, 'logout'])
     ->middleware('auth')
     ->name('auth.logout');
// ─── Admin Routes ─────────────────────────────────────────────────────────────

Route::middleware(['auth', 'role:admin'])
     ->prefix('admin')
     ->name('admin.')
     ->group(function () {
         Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
         Route::prefix('mis')->name('mis.')->group(function () {
              Route::get('dmo',      [MisController::class, 'dmo'])->name('dmo');
              Route::get('hospital', [MisController::class, 'hospital'])->name('hospital');
         });
         Route::get('alerts/{type?}', [AlertController::class, 'index'])
              ->whereIn('type', ['oop', 'bed_money', 'not_found', 'infra_due', 'no_ot', 'no_home'])
              ->name('alerts');
         Route::get('dashboard/ai-summary', [AuditInsightController::class, 'show'])
              ->middleware('throttle:20,1')
              ->name('dashboard.ai-summary');

         Route::prefix('audit-summary')->name('audit-summary.')->group(function () {

               Route::get('send-whatsapp',  [AuditSummaryController::class, 'sendWhatsApp'])->name('send-whatsapp');
          });

          Route::get('/pmjay', [PmjayController::class,'index'])
          ->name('pmjay.index');

          Route::get('/pmjay/upload', [PmjayController::class,'uploadForm'])
               ->name('pmjay.upload');

          Route::post('/pmjay/import', [PmjayController::class,'import'])
               ->name('pmjay.import');

          Route::get('/dmo/{user}/districts',
               [DmoDistrictController::class,'assignForm']
          )->name('dmo.districts');

          Route::post('/dmo/{user}/districts',
               [DmoDistrictController::class,'assignDistricts']
          )->name('dmo.districts.store');


          Route::get('/generate-audits', [AdminController::class, 'generateAuditsPage']);
          Route::post('/generate-audits', [AdminController::class, 'generateAudits']);

          Route::prefix('users')
                    ->name('users.')
                    ->group(function () {
                         Route::get('/', [AuditController::class, 'telephonicAudits'])->name('index');
               });

          Route::prefix('dmos')
               ->name('dmos.')
               ->group(function () {
                    Route::get('/',                 [DmoController::class, 'index'])->name('index');
                    Route::get('/create',           [DmoController::class, 'create'])->name('create');
                    Route::post('/',                [DmoController::class, 'store'])->name('store');
                    Route::get('/{user}/edit',      [DmoController::class, 'edit'])->name('edit');
                    Route::put('/{user}',           [DmoController::class, 'update'])->name('update');
                    Route::patch('/{user}/deactivate', [DmoController::class, 'deactivate'])->name('deactivate');
                    Route::patch('/{user}/activate',   [DmoController::class, 'activate'])->name('activate');
                    Route::get('/{user}/districts', [DmoDistrictController::class, 'assignForm'])->name('districts');
                    Route::post('/{user}/districts',[DmoDistrictController::class, 'assignDistricts'])->name('districts.store');
               });

          Route::prefix('hospitals')
                    ->name('hospitals.')
                    ->group(function () {
                         Route::get('/',                [HospitalController::class, 'index'])->name('index');
                         Route::get('/create',          [HospitalController::class, 'create'])->name('create');
                         Route::post('/',               [HospitalController::class, 'store'])->name('store');
                         Route::get('/{hospital}/edit', [HospitalController::class, 'edit'])->name('edit');
                         Route::put('/{hospital}',      [HospitalController::class, 'update'])->name('update');
               });

          Route::prefix('districts')
                    ->name('districts.')
                    ->group(function () {
                         Route::get('/', [AuditController::class, 'telephonicAudits'])->name('index');
               });

          Route::prefix('audits')
          ->name('audits.')
          ->group(function () {
               Route::prefix('telephonic')
                    ->name('telephonic.')
                    ->group(function () {
                         Route::get('/', [AdminTelephonicAuditController::class, 'index'])->name('index');
                         Route::get('/{id}',    [AdminTelephonicAuditController::class, 'show']) ->name('show');
               });

               Route::prefix('field')
                    ->name('field.')
                    ->group(function () {
                         Route::get('/', [AdminFieldVisitController::class, 'index'])->name('index');
                         Route::get('/{id}',    [AdminFieldVisitController::class, 'show']) ->name('show');
               });

               Route::prefix('live')
                    ->name('live.')
                    ->group(function () {
                         Route::get('/', [AdminLiveAuditController::class, 'index'])->name('index');
                         Route::get('/{id}',    [AdminLiveAuditController::class, 'show']) ->name('show');
               });

               Route::prefix('beneficiary')
                    ->name('beneficiary.')
                    ->group(function () {
                         Route::get('/',     [AdminBeneficiaryAuditController::class, 'index'])->name('index');
                         Route::get('/{id}', [AdminBeneficiaryAuditController::class, 'show'])->name('show');
                    });

               Route::prefix('medical')
                    ->name('medical.')
                    ->group(function () {
                         Route::get('/',     [AdminMedicalAuditController::class, 'index'])->name('index');
                         Route::get('/{id}', [AdminMedicalAuditController::class, 'show'])->name('show');
                    });

               Route::prefix('infra-audit')
                    ->name('infra_audit.')
                    ->group(function () {
                         Route::get('/', [AdminInfrastructureAuditController::class, 'index'])->name('index');
                         Route::get('/{id}',    [AdminInfrastructureAuditController::class, 'show']) ->name('show');
               });
          });
     });



// ─── DMO Routes ───────────────────────────────────────────────────────────────

Route::middleware(['auth', 'role:dmo'])
     ->prefix('dmo')
     ->name('dmo.')
     ->group(function () {
          Route::get('dashboard', [DmoDashboardController::class, 'index'])->name('dashboard');

          // Save as draft (Medical, Home Visit, Live, Infrastructure) — answers only
          Route::post('drafts/{form}/{key}',   [\App\Http\Controllers\DMO\AuditDraftController::class, 'save'])->name('drafts.save');
          Route::delete('drafts/{form}/{key}', [\App\Http\Controllers\DMO\AuditDraftController::class, 'destroy'])->name('drafts.destroy');

          Route::prefix('audits')
          ->name('audits.')
          ->group(function () {
               Route::post('/validate-photo', [VisionController::class, 'validatePhoto'])
                    ->name('validate.photo');

               Route::post('/validate-bed-photo', [VisionController::class, 'validateBedPhoto'])
                    ->name('validate.bed.photo');
               
               Route::get('/', [AuditController::class, 'viewAllAudits'])->name('all');
               Route::get('/view/{id}', [AuditController::class, 'viewAudit'])->name('view');

               Route::prefix('telephonic')
                    ->name('telephonic.')
                    ->group(function () {
                         
                         Route::get('/', [TelephonicAuditController::class, 'viewAudits'])->name('all');
                         Route::get('/view/{id}', [TelephonicAuditController::class, 'telephonicAuditForm'])->name('view');
                         Route::post('/view/{id}', [TelephonicAuditController::class, 'storeTelephonicObservation'])->name('store');
               });

               Route::prefix('medical')
                    ->name('medical.')
                    ->group(function () {
                         Route::get('/', [MedicalAuditController::class, 'viewAudits'])->name('all');
                         Route::get('/view/{id}', [MedicalAuditController::class, 'medicalAuditForm'])->name('view');
                         Route::post('/view/{id}', [MedicalAuditController::class, 'storeMedicalAudit'])->name('store');
                         Route::get('/show/{id}', [MedicalAuditController::class, 'showMedicalAudit'])->name('show');
               });

               Route::prefix('beneficiary-audit')
                    ->name('beneficiary_audit.')
                    ->group(function () {
                         Route::get('/', [BeneficiaryAuditController::class, 'viewAudits'])->name('all');
                         Route::get('/view/{id}', [BeneficiaryAuditController::class, 'beneficiaryyAuditForm'])->name('view');
                         Route::post('/view/{id}', [BeneficiaryAuditController::class, 'storeBeneficiaryAudit'])->name('store');
                         Route::get('/show/{id}', [BeneficiaryAuditController::class, 'showBeneficiaryAudit'])->name('show');
               });


               Route::prefix('live-audit')
                    ->name('live_audit.')
                    ->group(function () {
                         Route::get( '/=',    [LiveAuditController::class, 'viewAll'])->name('all');
                         Route::get( '/create',    [LiveAuditController::class, 'create'])->name('create');
                         Route::post('/store',           [LiveAuditController::class, 'store']) ->name('store');
                         Route::get( '/show/{id}',      [LiveAuditController::class, 'show'])  ->name('show');
               });


               Route::prefix('infra-audit')
                    ->name('infra-audit.')
                    ->group(function () {
                         Route::get('/', [InfrastructureAuditController::class,'index'])->name('index');
                         Route::get('/create', [InfrastructureAuditController::class,'create'])->name('create');
                         Route::post('/infra-audit/store', [InfrastructureAuditController::class,'store'])->name('store');
                         Route::post  ('verify-banner',        [InfrastructureAuditController::class, 'verifyBanner'])
                         ->name('verify-banner');
                         Route::get( '/show/{id}',      [InfrastructureAuditController::class, 'show'])  ->name('show');
               });

               


          });
          
     });

