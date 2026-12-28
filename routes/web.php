<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PlanServiceController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check() && auth()->user()->hasRole('patient')) {
        return redirect()->route('patient.dashboard');
    }
    return redirect()->route('app.dashboard');
});

// Orthanc Webhook Routes (outside auth middleware)
Route::prefix('api/orthanc')->group(function () {
    Route::post('study-uploaded', [\App\Http\Controllers\OrthancWebhookController::class, 'studyUploaded'])->name('api.orthanc.study-uploaded');
    Route::any('debug', [\App\Http\Controllers\OrthancWebhookController::class, 'debug'])->name('api.orthanc.debug');
    Route::get('test', [\App\Http\Controllers\OrthancWebhookController::class, 'test'])->name('api.orthanc.test');
});

// VideoSDK Recording Webhook (no auth)
Route::post('api/videosdk/webhook', [\App\Http\Controllers\OnlineConsultationController::class, 'recordingWebhook'])->name('api.videosdk.webhook');

// DICOM Upload Routes (outside auth middleware for API)
Route::prefix('api/dicom')->group(function () {
    Route::post('upload', [\App\Http\Controllers\DicomUploadController::class, 'upload'])->name('api.dicom.upload');
    Route::get('status', [\App\Http\Controllers\DicomUploadController::class, 'status'])->name('api.dicom.status');
});

Route::get('editor', function () {
    return view('editor');
})->name('editor');

Auth::routes();
// Branch selector + backup routes — auth only, exempt from EnsureActiveBranch and license check
Route::group(['prefix' => 'app', 'as' => 'app.', 'middleware' => ['auth']], function () {
    Route::get('select-branch', [\App\Http\Controllers\BranchSelectorController::class, 'show'])->name('select-branch');
    Route::post('select-branch', [\App\Http\Controllers\BranchSelectorController::class, 'store'])->name('select-branch.store');
    Route::get('backup/download', [\App\Http\Controllers\BackupController::class, 'download'])->name('backup.download');
});

// Patient Portal Routes
Route::group(['prefix' => 'patient', 'as' => 'patient.', 'middleware' => ['auth', 'license', 'role:patient']], function () {
    Route::get('dashboard', [\App\Http\Controllers\PatientPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('appointments', [\App\Http\Controllers\PatientPortalController::class, 'appointments'])->name('appointments');
    Route::get('lab-results', [\App\Http\Controllers\PatientPortalController::class, 'labResults'])->name('lab-results');
    Route::get('billing', [\App\Http\Controllers\PatientPortalController::class, 'billing'])->name('billing');
    Route::get('radiology', [\App\Http\Controllers\PatientPortalController::class, 'radiology'])->name('radiology');
    Route::get('consultations', [\App\Http\Controllers\PatientPortalController::class, 'consultations'])->name('consultations');
    Route::get('consultations/create', [\App\Http\Controllers\PatientPortalController::class, 'createConsultation'])->name('consultations.create');
    Route::post('consultations', [\App\Http\Controllers\PatientPortalController::class, 'storeConsultation'])->name('consultations.store');
    Route::get('consultations/{id}/join', [\App\Http\Controllers\PatientPortalController::class, 'joinConsultation'])->name('consultations.join');
    Route::get('consultations/{id}/precall', [\App\Http\Controllers\PatientPortalController::class, 'precall'])->name('consultations.precall');
    Route::get('consultations/{id}', [\App\Http\Controllers\PatientPortalController::class, 'showConsultation'])->name('consultations.show');
    Route::get('lab-results/{id}/print', [\App\Http\Controllers\PatientPortalController::class, 'printLabResult'])->name('lab-results.print');
    Route::get('radiology/{id}/print', [\App\Http\Controllers\PatientPortalController::class, 'printRadiologyResult'])->name('radiology.print');
});

Route::group(['prefix' => 'app', 'as' => 'app.', 'middleware' => ['auth', 'ensure-active-branch', 'license', 'not-patient']], function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::prefix('migration')->name('migration.')->middleware('role:admin')->group(function () {
        Route::get('/', [\App\Modules\DataMigration\Controllers\MigrationDashboardController::class, 'index'])->name('index');
        Route::post('{module}/run', [\App\Modules\DataMigration\Controllers\MigrationDashboardController::class, 'run'])->name('run')->where('module', '[a-z]+');
    });
    Route::post('trix/attachments', [\App\Http\Controllers\TrixAttachmentController::class, 'store'])->name('trix.attachments');
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
    // Search must be registered BEFORE the resource so it isn't swallowed by patients/{patient}
    Route::get('patients/search', [\App\Http\Controllers\PatientController::class, 'search'])->name('patients.search');
    Route::resource('patients', \App\Http\Controllers\PatientController::class);
    Route::post('patients/{patient}/wallet/fund', [\App\Http\Controllers\WalletController::class, 'fund'])->name('patients.wallet.fund');
    Route::post('patients/{patient}/wallet/set-limit', [\App\Http\Controllers\WalletController::class, 'setLimit'])->name('patients.wallet.set-limit');
    Route::post('patients/{patient}/wallet/settle-credit', [\App\Http\Controllers\WalletController::class, 'settleCredit'])->name('patients.wallet.settle-credit');
    Route::get('patients/{patient}/wallet/transactions', [\App\Http\Controllers\WalletController::class, 'transactions'])->name('patients.wallet.transactions');
    Route::get('patients/{patient}/misc-charge', [\App\Http\Controllers\BillingController::class, 'miscChargeForm'])->name('patients.misc-charge');
    Route::get('patients/{patient}/invoices', [\App\Http\Controllers\BillingController::class, 'invoicesForm'])->name('patients.invoices');
    Route::post('patients/{patient}/misc-charge', [\App\Http\Controllers\BillingController::class, 'storeMiscCharge'])->name('patients.misc-charge.store');
    Route::get('billing/creditors/{patient}/refund', [\App\Http\Controllers\WalletController::class, 'refundForm'])->name('billing.creditors.refund.form');
    Route::post('billing/creditors/{patient}/refund', [\App\Http\Controllers\WalletController::class, 'refund'])->name('billing.creditors.refund.store')->middleware('permission:approve-refunds');
    Route::get('/admissions/tab/{tab}', [\App\Http\Controllers\AdmissionController::class, 'loadTab'])->name('admissions.tabs.load');
    Route::get('admissions/create/{patient}', [\App\Http\Controllers\AdmissionController::class, 'create'])->name('admissions.create');
    Route::get('admissions/beds', [\App\Http\Controllers\AdmissionController::class, 'beds'])->name('admissions.beds');
    Route::get('admissions/{admission}/assign-bed', [\App\Http\Controllers\AdmissionController::class, 'assignBedForm'])->name('admissions.assign-bed.form');
    Route::get('admissions/{admission}/nursing-task', [\App\Http\Controllers\AdmissionController::class, 'nursingTaskForm'])->name('admissions.nursing-task.form');
    Route::post('admissions/{admission}/nursing-tasks', [\App\Http\Controllers\AdmissionController::class, 'storeNursingTasks'])->name('admissions.nursing-tasks.store');
    Route::get('admissions/{admission}/nursing-note', [\App\Http\Controllers\AdmissionController::class, 'nursingNoteForm'])->name('admissions.nursing-note.form');
    Route::post('admissions/{admission}/nursing-notes', [\App\Http\Controllers\AdmissionController::class, 'storeNursingNotes'])->name('admissions.nursing-notes.store');
    Route::get('admissions/{admission}/progress-report', [\App\Http\Controllers\AdmissionController::class, 'progressReportForm'])->name('admissions.progress-report.form');
    Route::post('admissions/{admission}/progress-reports', [\App\Http\Controllers\AdmissionController::class, 'storeProgressReports'])->name('admissions.progress-reports.store');
    Route::post('admissions/{admission}/assign-bed', [\App\Http\Controllers\AdmissionController::class, 'assignBed'])->name('admissions.assign-bed');
    Route::get('admissions/{admission}/history', [\App\Http\Controllers\AdmissionController::class, 'history'])->name('admissions.history');
    Route::get('admissions/{admission}/requests/{type}', [\App\Http\Controllers\AdmissionController::class, 'requestTab'])
        ->where('type', 'lab|radiology|pharmacy')
        ->name('admissions.requests');
    Route::get('admissions/{admission}/certificate', [\App\Http\Controllers\AdmissionController::class, 'certificate'])->name('admissions.certificate');
    Route::get('admissions/{admission}/discharge', [\App\Http\Controllers\AdmissionController::class, 'dischargeForm'])->name('admissions.discharge.form');
    Route::post('admissions/{admission}/discharge', [\App\Http\Controllers\AdmissionController::class, 'discharge'])->name('admissions.discharge');
    Route::post('admissions/{admission}/critical', [\App\Http\Controllers\AdmissionController::class, 'setCritical'])->name('admissions.critical');
    Route::resource('admissions', \App\Http\Controllers\AdmissionController::class)->except(['create']);
    Route::get('procedure-orders/create/{patient}', [\App\Http\Controllers\ProcedureOrderController::class, 'create'])->name('procedure-orders.create');
    Route::resource('procedure-orders', \App\Http\Controllers\ProcedureOrderController::class)->except(['create']);
    // Antenatal enrolments and structured visits. Mutating routes carry their
    // own permission so create/update/delete cannot be reached with read only.
    Route::middleware('permission:read-antenatal')->group(function () {
        Route::get('antenatal-enrollments', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'index'])->name('antenatal-enrollments.index');
        Route::get('antenatal-enrollments/create', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'create'])->name('antenatal-enrollments.create');
        Route::get('antenatal-enrollments/{antenatal_enrollment}', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'show'])->name('antenatal-enrollments.show');
        Route::get('antenatal-enrollments/{antenatal_enrollment}/edit', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'edit'])->name('antenatal-enrollments.edit');

        Route::get('antenatal-enrollments/{antenatal_enrollment}/visits', [\App\Http\Controllers\AntenatalVisitController::class, 'index'])->name('antenatal-enrollments.visits.index');
        Route::get('antenatal-enrollments/{antenatal_enrollment}/visits/create', [\App\Http\Controllers\AntenatalVisitController::class, 'create'])->name('antenatal-enrollments.visits.create');
        Route::get('visits/{visit}', [\App\Http\Controllers\AntenatalVisitController::class, 'show'])->name('antenatal-enrollments.visits.show');
        Route::get('visits/{visit}/edit', [\App\Http\Controllers\AntenatalVisitController::class, 'edit'])->name('antenatal-enrollments.visits.edit');
    });

    Route::middleware('permission:create-antenatal')->group(function () {
        Route::post('antenatal-enrollments', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'store'])->name('antenatal-enrollments.store');
        Route::post('antenatal-enrollments/{antenatal_enrollment}/visits', [\App\Http\Controllers\AntenatalVisitController::class, 'store'])->name('antenatal-enrollments.visits.store');
    });

    Route::middleware('permission:update-antenatal')->group(function () {
        Route::match(['put', 'patch'], 'antenatal-enrollments/{antenatal_enrollment}', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'update'])->name('antenatal-enrollments.update');
        Route::post('antenatal-enrollments/{antenatal_enrollment}/complete', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'complete'])->name('antenatal-enrollments.complete');
        Route::post('antenatal-enrollments/{antenatal_enrollment}/reopen', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'reopen'])->name('antenatal-enrollments.reopen');
        Route::match(['put', 'patch'], 'visits/{visit}', [\App\Http\Controllers\AntenatalVisitController::class, 'update'])->name('antenatal-enrollments.visits.update');
    });

    Route::middleware('permission:delete-antenatal')->group(function () {
        Route::delete('antenatal-enrollments/{antenatal_enrollment}', [\App\Http\Controllers\AntenatalEnrollmentController::class, 'destroy'])->name('antenatal-enrollments.destroy');
        Route::delete('visits/{visit}', [\App\Http\Controllers\AntenatalVisitController::class, 'destroy'])->name('antenatal-enrollments.visits.destroy');
    });

    // Phase 5 ANC reports. All reads are guarded by read-antenatal; exports and
    // prints are reads too, so no separate permission is required.
    Route::prefix('antenatal/reports')->name('antenatal.reports.')->middleware('permission:read-antenatal')->group(function () {
        Route::get('/', [\App\Http\Controllers\AntenatalReportController::class, 'register'])->name('register');
        Route::get('/export-register', [\App\Http\Controllers\AntenatalReportController::class, 'exportRegister'])->name('export-register');
        Route::get('/visits', [\App\Http\Controllers\AntenatalReportController::class, 'visits'])->name('visits');
        Route::get('/export-visits', [\App\Http\Controllers\AntenatalReportController::class, 'exportVisits'])->name('export-visits');
        Route::get('/reconcile/{antenatal_enrollment}', [\App\Http\Controllers\AntenatalReportController::class, 'reconcile'])->name('reconcile');
        Route::get('/print-visit/{visit}', [\App\Http\Controllers\AntenatalReportController::class, 'printVisit'])->name('print-visit');
    });
    Route::get('appointments/create/{patient}', [\App\Http\Controllers\AppointmentController::class, 'create'])->name('appointments.create.patient');
    Route::resource('appointments', \App\Http\Controllers\AppointmentController::class);
    Route::get('appointments-events', [\App\Http\Controllers\AppointmentController::class, 'events'])->name('appointments.events');
    Route::get('vitals/create/{patient}', [\App\Http\Controllers\VitalsController::class, 'create'])->name('vitals.create');
    Route::get('checkins/complaint/{checkIn}', [\App\Http\Controllers\CheckInController::class, 'complaint'])->name('checkins.complaint')->middleware('permission:chart-patients');
    Route::get('checkins/view/{checkIn}', [\App\Http\Controllers\CheckInController::class, 'viewChart'])->name('checkins.view')->middleware('permission:chart-patients');
    Route::post('checkins/charting/{checkIn}', [\App\Http\Controllers\CheckInController::class, 'storeCharting'])->name('checkins.charting.store')->middleware('permission:chart-patients');
    Route::get('checkins/charting/drugs/{store}', [\App\Http\Controllers\CheckInController::class, 'getDrugsByStore'])->name('checkins.charting.drugs');
    Route::get('checkins/{checkIn}/print', [\App\Http\Controllers\CheckInController::class, 'printChart'])->name('checkins.print')->middleware('permission:chart-patients');
    Route::get('allergies/create/{patient}', [\App\Http\Controllers\AllergyController::class, 'create'])->name('allergies.create');
    Route::get('allergies/edit/{allergy}', [\App\Http\Controllers\AllergyController::class, 'edit'])->name('allergies.edit');
    Route::delete('allergies/{allergy}', [\App\Http\Controllers\AllergyController::class, 'destroy'])->name('allergies.destroy')->middleware('permission:chart-patients');

    Route::get('queue/waiting-list', [\App\Http\Controllers\Queue\QueueController::class, 'index'])->name('waiting-list');
    Route::get('queue/entries', [\App\Http\Controllers\Queue\QueueController::class, 'entries'])->name('app.queue.entries');
    Route::post('queue/entries', [\App\Http\Controllers\Queue\QueueController::class, 'store'])->name('app.queue.store');
    Route::post('queue/entries/{entry}/attend', [\App\Http\Controllers\Queue\QueueController::class, 'attend'])->name('app.queue.attend');
    Route::post('queue/entries/{entry}/call', [\App\Http\Controllers\Queue\QueueController::class, 'call'])->name('app.queue.call');
    Route::post('queue/entries/{entry}/hold', [\App\Http\Controllers\Queue\QueueController::class, 'hold'])->name('app.queue.hold');
    Route::post('queue/entries/{entry}/release', [\App\Http\Controllers\Queue\QueueController::class, 'release'])->name('app.queue.release');
    Route::post('queue/entries/{entry}/complete', [\App\Http\Controllers\Queue\QueueController::class, 'complete'])->name('app.queue.complete');
    Route::post('queue/entries/{entry}/cancel', [\App\Http\Controllers\Queue\QueueController::class, 'cancel'])->name('app.queue.cancel');
    Route::post('queue/entries/{entry}/redirect', [\App\Http\Controllers\Queue\QueueController::class, 'redirect'])->name('app.queue.redirect');
    Route::get('lab-requests/create/{patient}', [\App\Http\Controllers\LabRequestController::class, 'create'])->name('lab-requests.create');
    Route::resource('lab-requests', \App\Http\Controllers\LabRequestController::class)->except(['create']);
    Route::get('lab-requests/{labRequest}/findings', [\App\Http\Controllers\LabRequestController::class, 'findings'])->name('lab-requests.findings');
    Route::post('lab-requests/findings', [\App\Http\Controllers\LabRequestController::class, 'addFindings'])->name('lab-requests.add_findings');
    Route::get('lab-requests/{labRequest}/print', [\App\Http\Controllers\LabRequestController::class, 'print'])->name('lab-requests.print');
    Route::post('lab-requests/{labRequest}/approve', [\App\Http\Controllers\LabRequestController::class, 'approve'])->name('lab-requests.approve');
    Route::post('lab-requests/{labRequest}/cancel', [\App\Http\Controllers\LabRequestController::class, 'cancel'])->name('lab-requests.cancel');
    Route::get('radiology-requests/create/{patient}', [\App\Http\Controllers\RadiologyRequestController::class, 'create'])->name('radiology-requests.create');
    Route::resource('radiology-requests', \App\Http\Controllers\RadiologyRequestController::class)->except(['create']);
    Route::get('radiology-requests/{radiologyRequest}/findings', [\App\Http\Controllers\RadiologyRequestController::class, 'findings'])->name('radiology-requests.findings');
    Route::post('radiology-requests/findings', [\App\Http\Controllers\RadiologyRequestController::class, 'addFindings'])->name('radiology-requests.add_findings');
    Route::get('radiology-requests/{radiologyRequest}/add-study-uid', [\App\Http\Controllers\RadiologyRequestController::class, 'addStudyUid'])->name('radiology-requests.add-study-uid');
    Route::post('radiology-requests/{radiologyRequest}/store-study-uid', [\App\Http\Controllers\RadiologyRequestController::class, 'storeStudyUid'])->name('radiology-requests.store-study-uid');
    Route::get('radiology-requests/{radiologyRequest}/print', [\App\Http\Controllers\RadiologyRequestController::class, 'print'])->name('radiology-requests.print');
    Route::post('radiology-requests/{radiologyRequest}/approve', [\App\Http\Controllers\RadiologyRequestController::class, 'approve'])->name('radiology-requests.approve');
    Route::post('radiology-requests/{radiologyRequest}/cancel', [\App\Http\Controllers\RadiologyRequestController::class, 'cancel'])->name('radiology-requests.cancel');
    Route::get('radiology-requests/{radiologyRequest}/weasis-manifest', [\App\Http\Controllers\RadiologyRequestController::class, 'weasisManifest'])->name('radiology-requests.weasis_manifest');
    Route::get('radiology-test-viewer', function() {
        return view('radiology-requests.test-viewer');
    })->name('radiology-requests.test_viewer');
    Route::get('radiology-requests/{radiologyRequest}/viewer', [\App\Http\Controllers\RadiologyViewerController::class, 'show'])->name('radiology-requests.viewer');
    Route::get('radiology-requests/{radiologyRequest}/dicom-json', [\App\Http\Controllers\RadiologyViewerController::class, 'dicomJson'])->name('radiology-requests.dicom_json');
    Route::prefix('insurance')->name('insurance.')->middleware('permission:read-billing')->group(function () {
        Route::get('/', [\App\Http\Controllers\InsuranceBillingController::class, 'index'])->name('bills');
        Route::get('bills', [\App\Http\Controllers\InsuranceBillingController::class, 'billsFragment'])->name('bills.fragment');
        Route::get('awaiting-review', [\App\Http\Controllers\InsuranceBillingController::class, 'awaitingReview'])->name('reviews');
        Route::get('debtors', [\App\Http\Controllers\InsuranceBillingController::class, 'debtors'])->name('debtors');
        Route::get('debtors/tab', [\App\Http\Controllers\InsuranceBillingController::class, 'debtorsTab'])->name('debtors.tab');
        Route::get('bills/tab', [\App\Http\Controllers\InsuranceBillingController::class, 'billsTab'])->name('bills.tab');
        Route::get('review/tab', [\App\Http\Controllers\InsuranceBillingController::class, 'reviewTab'])->name('review.tab');
        Route::post('bulk', [\App\Http\Controllers\InsuranceBillingController::class, 'bulk'])->name('bulk');
        Route::get('{billing}/authorize', [\App\Http\Controllers\InsuranceBillingController::class, 'authoriseForm'])->name('authorize')->middleware('permission:billing-sensitive');
        Route::post('{billing}/authorize', [\App\Http\Controllers\InsuranceBillingController::class, 'authorise'])->name('authorize.store')->middleware('permission:billing-sensitive');
        Route::post('{billing}/transfer', [\App\Http\Controllers\InsuranceBillingController::class, 'transfer'])->name('transfer')->middleware('permission:billing-sensitive');
        Route::post('{billing}/cancel', [\App\Http\Controllers\InsuranceBillingController::class, 'cancel'])->name('cancel')->middleware('permission:billing-sensitive');
        Route::get(
            '/services-report',
            [\App\Http\Controllers\InsuranceBillingController::class, 'servicesReport']
        )->name('services-report');
    });

    Route::get('billing/sponsors', [\App\Http\Controllers\SponsorBillingController::class, 'index'])->name('billing.sponsors');
    Route::get('billing/sponsors/plan/{plan}/invoices', [\App\Http\Controllers\SponsorBillingController::class, 'invoices'])->name('billing.sponsors.invoices');
    Route::post('billing/sponsors/plan/{plan}/invoices', [\App\Http\Controllers\SponsorBillingController::class, 'storeInvoice'])->name('billing.sponsors.invoices.store')->middleware('permission:billing-sensitive');
    Route::post('billing/sponsors/plan/{plan}/invoices/{invoice}/add', [\App\Http\Controllers\SponsorBillingController::class, 'addBills'])->name('billing.sponsors.invoices.add')->middleware('permission:billing-sensitive');
    Route::post('billing/sponsors/plan/{plan}/invoices/{invoice}/remove/{billingId}', [\App\Http\Controllers\SponsorBillingController::class, 'removeBill'])->name('billing.sponsors.invoices.remove')->middleware('permission:billing-sensitive');
    Route::post('billing/sponsors/invoices/{invoice}/issue', [\App\Http\Controllers\SponsorBillingController::class, 'issue'])->name('billing.sponsors.invoices.issue')->middleware('permission:billing-sensitive');
    Route::get('billing/sponsors/plan/{plan}/payment', [\App\Http\Controllers\SponsorBillingController::class, 'paymentForm'])->name('billing.sponsors.payment');
    Route::post('billing/sponsors/plan/{plan}/payment', [\App\Http\Controllers\SponsorBillingController::class, 'receivePayment'])->name('billing.sponsors.payment.store')->middleware('permission:billing-sensitive');
    Route::get('billing/sponsors/plan/{plan}/payment/{payment}', [\App\Http\Controllers\SponsorBillingController::class, 'paymentReceipt'])->name('billing.sponsors.payment.receipt');
    Route::post('billing/sponsors/invoice', [\App\Http\Controllers\SponsorBillingController::class, 'invoice'])->name('billing.sponsors.invoice')->middleware('permission:billing-sensitive');
    Route::get('billing/sponsors/invoice/{invoice}', [\App\Http\Controllers\SponsorBillingController::class, 'showInvoice'])->name('billing.sponsor-invoice');
    Route::get('billing/new-payment', [\App\Http\Controllers\BillingController::class, 'newPaymentForm'])->name('billing.new-payment');
    Route::post('billing/new-payment', [\App\Http\Controllers\BillingController::class, 'storeNewPayment'])->name('billing.new-payment.store');
    Route::get('billing/refunds', [\App\Http\Controllers\BillingController::class, 'refunds'])->name('billing.refunds')->middleware('permission:approve-refunds');
    Route::get('billing/proformas', [\App\Http\Controllers\BillingController::class, 'proformas'])->name('billing.proformas');
    Route::post('billing/refunds/{refundRequest}/resolve', [\App\Http\Controllers\BillingController::class, 'resolveRefund'])->name('billing.refunds.resolve')->middleware('permission:approve-refunds');
    Route::post('billing/refunds/{refundRequest}/decline', [\App\Http\Controllers\BillingController::class, 'declineRefund'])->name('billing.refunds.decline')->middleware('permission:approve-refunds');
    Route::resource('billing', \App\Http\Controllers\BillingController::class);
    Route::get('billing/payment/{ref}', [\App\Http\Controllers\BillingController::class, 'paymentForm'])->name('billing.payment_form');
    Route::post('billing/payment', [\App\Http\Controllers\BillingController::class, 'processPayment'])->name('billing.process_payment');
    Route::get('billing/receipt/{ref}', [\App\Http\Controllers\BillingController::class, 'receipt'])->name('billing.receipt');
    Route::get('billing/invoice/{ref}', [\App\Http\Controllers\BillingController::class, 'invoice'])->name('billing.invoice');

    Route::get('drug-requests/create/{patient}', [\App\Http\Controllers\DrugRequestController::class, 'create'])->name('drug-requests.create');
    Route::get('drug-requests/tab/pending',  [\App\Http\Controllers\DrugRequestController::class, 'pending'])->name('drug-requests.tab.pending');
    Route::get('drug-requests/tab/packaged', [\App\Http\Controllers\DrugRequestController::class, 'packaged'])->name('drug-requests.tab.packaged');
    Route::get('drug-requests/count',        [\App\Http\Controllers\DrugRequestController::class, 'pendingCount'])->name('drug-requests.count');
    Route::resource('drug-requests', \App\Http\Controllers\DrugRequestController::class)->except(['create']);
    Route::get('drug-requests/{drugRequest}/print', [\App\Http\Controllers\DrugRequestController::class, 'print'])->name('drug-requests.print');
    Route::get('drug-requests/{drugRequest}/fill', [\App\Http\Controllers\DrugRequestController::class, 'fill'])->name('drug-requests.fill');
    Route::post('drug-requests/{drugRequest}/dispense', [\App\Http\Controllers\DrugRequestController::class, 'dispense'])->name('drug-requests.dispense');
    Route::post('drug-requests/{drugRequest}/collect', [\App\Http\Controllers\DrugRequestController::class, 'collect'])->name('drug-requests.collect');
    Route::post('drug-requests/{drugRequest}/cancel', [\App\Http\Controllers\DrugRequestController::class, 'cancel'])->name('drug-requests.cancel');
    Route::post('drug-requests/{drugRequest}/return', [\App\Http\Controllers\DrugRequestController::class, 'returnDrug'])->name('drug-requests.return');

    // Helper AJAX endpoints used by the pharmacy new-request modal
    Route::get('drug-generics-list', [\App\Http\Controllers\DrugRequestController::class, 'genericsList'])->name('drug-generics.list');

    Route::get('consumable-requests/create/{patient}', [\App\Http\Controllers\ConsumableRequestController::class, 'create'])->name('consumable-requests.create');

    // Online Consultations (staff management)
    Route::get('online-consultations', [\App\Http\Controllers\OnlineConsultationController::class, 'index'])->name('online-consultations.index');
    Route::get('online-consultations/{id}', [\App\Http\Controllers\OnlineConsultationController::class, 'show'])->name('online-consultations.show');
    Route::put('online-consultations/{id}', [\App\Http\Controllers\OnlineConsultationController::class, 'update'])->name('online-consultations.update');
    Route::post('online-consultations/{id}/accept', [\App\Http\Controllers\OnlineConsultationController::class, 'accept'])->name('online-consultations.accept');
    Route::post('online-consultations/{id}/decline', [\App\Http\Controllers\OnlineConsultationController::class, 'decline'])->name('online-consultations.decline');
    Route::get('online-consultations/{id}/room', [\App\Http\Controllers\OnlineConsultationController::class, 'startRoom'])->name('online-consultations.room');
    Route::get('online-consultations/{id}/room/join', [\App\Http\Controllers\OnlineConsultationController::class, 'joinRoom'])->name('online-consultations.room.join');
    Route::get('online-consultations/{id}/precall', [\App\Http\Controllers\OnlineConsultationController::class, 'precall'])->name('online-consultations.precall');
    Route::post('online-consultations/{id}/recording/start', [\App\Http\Controllers\OnlineConsultationController::class, 'startRecording'])->name('online-consultations.recording.start');
    Route::post('online-consultations/{id}/recording/stop', [\App\Http\Controllers\OnlineConsultationController::class, 'stopRecording'])->name('online-consultations.recording.stop');
    Route::post('online-consultations/{id}/complete', [\App\Http\Controllers\OnlineConsultationController::class, 'complete'])->name('online-consultations.complete');
    Route::get('notifications/read/{id}', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Reports Routes
    Route::prefix('reports')->name('reports.')->middleware('permission:read-report')->group(function () {
        Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/general', [\App\Http\Controllers\ReportController::class, 'general'])->name('general');
        Route::get('/radiology', [\App\Http\Controllers\ReportController::class, 'radiology'])->name('radiology');
        Route::get('/laboratory', [\App\Http\Controllers\ReportController::class, 'laboratory'])->name('laboratory');
        Route::get('/pharmacy', [\App\Http\Controllers\ReportController::class, 'pharmacy'])->name('pharmacy');
        Route::get('/billing', [\App\Http\Controllers\ReportController::class, 'billing'])->name('billing');
        Route::get('/radiologists', [\App\Http\Controllers\ReportController::class, 'radiologists'])->name('radiologists');
        Route::get('/revenue', [\App\Http\Controllers\ReportController::class, 'revenue'])->name('revenue');
        Route::get('/cashpoint-revenue', [\App\Http\Controllers\ReportController::class, 'cashpointRevenue'])->name('cashpoint-revenue');
        Route::get('/cashier-end-of-day', [\App\Http\Controllers\ReportController::class, 'cashierEndOfDay'])->name('cashier-end-of-day');
        Route::get('/billing/cancelled', [\App\Http\Controllers\ReportController::class, 'cancelledBills'])->name('billing.cancelled');
        Route::get('/billing/cancelled/{billing}', [\App\Http\Controllers\ReportController::class, 'cancelledBillDetails'])->name('billing.cancelled.details');
        Route::get('/billing/cancelled/{billing}/print', [\App\Http\Controllers\ReportController::class, 'cancelledBillPrint'])->name('billing.cancelled.print');
        Route::get('/billing/enrollees', [\App\Http\Controllers\ReportController::class, 'enrollees'])->name('billing.enrollees');
        // Phase 5 specialty reports still require the owning module permission
        // in addition to read-report; the controller repeats the gate.
        Route::get('/dental', [\App\Http\Controllers\ReportController::class, 'dental'])->name('dental')->middleware('permission:read-dental');
        Route::get('/ophthalmology', [\App\Http\Controllers\ReportController::class, 'ophthalmology'])->name('ophthalmology')->middleware('permission:read-ophthalmology');
        Route::get('/antenatal', [\App\Http\Controllers\ReportController::class, 'antenatal'])->name('antenatal')->middleware('permission:read-antenatal');
        Route::get('/dialysis', [\App\Http\Controllers\ReportController::class, 'dialysis'])->name('dialysis')->middleware('permission:read-dialysis');
        Route::get('/procedures', [\App\Http\Controllers\ReportController::class, 'procedures'])->name('procedures')->middleware('permission:read-procedures');
        Route::get('/revenue/export', [\App\Http\Controllers\ReportController::class, 'exportRevenue'])->name('revenue.export');
        Route::get('/cashier-end-of-day/export', [\App\Http\Controllers\ReportController::class, 'exportCashierEndOfDay'])->name('cashier-end-of-day.export');
        Route::get('/{report}/excel', [\App\Http\Controllers\ReportController::class, 'exportReport'])->name('export');
    });

    // Medical report workflow. Every page requires read-medical-report;
    // mutations are authorised inside the Livewire components with their own
    // create/update/approve/cancel permissions.
    Route::prefix('medical-reports')->name('medical-reports.')->middleware('permission:read-medical-report')->group(function () {
        Route::get('/', [\App\Http\Controllers\MedicalReportController::class, 'index'])->name('index');
        Route::get('settings', [\App\Http\Controllers\MedicalReportController::class, 'settings'])
            ->middleware('permission:read-settings')
            ->name('settings');
        Route::get('{patientMedicalReport}', [\App\Http\Controllers\MedicalReportController::class, 'show'])->name('show');
        Route::get('{patientMedicalReport}/print', [\App\Http\Controllers\MedicalReportController::class, 'print'])->name('print');
    });

    // Radiologists Routes
    Route::resource('radiologists', \App\Http\Controllers\RadiologistController::class);
    Route::post('radiologists/{radiologist}/pay-earnings', [\App\Http\Controllers\RadiologistController::class, 'payEarnings'])->name('radiologists.pay-earnings');

    Route::resource('consumable-requests', \App\Http\Controllers\ConsumableRequestController::class)->except(['create']);
    Route::get('consumable-requests/{consumableRequest}/print', [\App\Http\Controllers\ConsumableRequestController::class, 'print'])->name('consumable-requests.print');
    Route::get('consumable-requests/{consumableRequest}/fill', [\App\Http\Controllers\ConsumableRequestController::class, 'fill'])->name('consumable-requests.fill');
    Route::post('consumable-requests/{consumableRequest}/dispense', [\App\Http\Controllers\ConsumableRequestController::class, 'dispense'])->name('consumable-requests.dispense');
    Route::post('consumable-requests/{consumableRequest}/complete', [\App\Http\Controllers\ConsumableRequestController::class, 'complete'])->name('consumable-requests.complete');
    Route::post('consumable-requests/{consumableRequest}/cancel', [\App\Http\Controllers\ConsumableRequestController::class, 'cancel'])->name('consumable-requests.cancel');
    Route::post('consumable-requests/{consumableRequest}/return', [\App\Http\Controllers\ConsumableRequestController::class, 'returnToPending'])->name('consumable-requests.return');

    // Dialysis sessions. Reads are guarded by read-dialysis; each mutation
    // carries its own permission so read-only users cannot change a session.
    Route::middleware('permission:read-dialysis')->group(function () {
        Route::get('dialysis', [\App\Http\Controllers\DialysisSessionController::class, 'index'])->name('dialysis.index');
        Route::get('dialysis/maintenance', [\App\Http\Controllers\DialysisSessionController::class, 'maintenance'])->name('dialysis.maintenance');
        Route::prefix('dialysis/reports')->name('dialysis.reports.')->group(function () {
            Route::get('register', [\App\Http\Controllers\DialysisReportController::class, 'register'])->name('register');
            Route::get('register/export', [\App\Http\Controllers\DialysisReportController::class, 'exportRegister'])->name('register.export');
            Route::get('utilisation', [\App\Http\Controllers\DialysisReportController::class, 'utilisation'])->name('utilisation');
            Route::get('{dialysisSession}/summary', [\App\Http\Controllers\DialysisReportController::class, 'summary'])->name('summary');
            Route::get('{dialysisSession}/export', [\App\Http\Controllers\DialysisReportController::class, 'exportSession'])->name('export');
        });
        Route::get('dialysis/{dialysisSession}/consent/{consent}/print', [\App\Http\Controllers\DialysisSessionController::class, 'printConsent'])->name('dialysis.consent.print');
        Route::get('dialysis/{dialysisSession}', [\App\Http\Controllers\DialysisSessionController::class, 'show'])->name('dialysis.show');
    });

    Route::middleware('permission:create-dialysis')->group(function () {
        Route::post('dialysis', [\App\Http\Controllers\DialysisSessionController::class, 'store'])->name('dialysis.store');
    });

    Route::middleware('permission:update-dialysis')->group(function () {
        Route::post('dialysis/{dialysisSession}/start', [\App\Http\Controllers\DialysisSessionController::class, 'start'])->name('dialysis.start');
        Route::post('dialysis/{dialysisSession}/complete', [\App\Http\Controllers\DialysisSessionController::class, 'complete'])->name('dialysis.complete');
        Route::post('dialysis/{dialysisSession}/cancel', [\App\Http\Controllers\DialysisSessionController::class, 'cancel'])->name('dialysis.cancel');
        Route::post('dialysis/{dialysisSession}/room', [\App\Http\Controllers\DialysisSessionController::class, 'scheduleRoom'])->name('dialysis.room');
    });

    Route::middleware('permission:delete-dialysis')->group(function () {
        Route::delete('dialysis/{dialysisSession}', [\App\Http\Controllers\DialysisSessionController::class, 'destroy'])->name('dialysis.destroy');
    });

    // Dental Module
    Route::resource('dental', \App\Http\Controllers\DentalController::class);

    // Ophthalmology Module
    Route::get('patients/{patient}/optometry-exam', [\App\Http\Controllers\OphthalmologyController::class, 'optometryExam'])->name('ophthalmology.optometry-exam')->middleware('permission:request-optometry');
    Route::post('patients/{patient}/optometry-requests', [\App\Http\Controllers\OphthalmologyController::class, 'storeOptometryRequest'])->name('ophthalmology.optometry-request.store')->middleware('permission:request-optometry');
    Route::get('optometry-requests/{optometryRequest}/exam', [\App\Http\Controllers\OphthalmologyController::class, 'takeOptometryExam'])->name('ophthalmology.optometry-request.exam')->middleware('permission:create-ophthalmology');
    Route::post('optometry-requests/{optometryRequest}/cancel', [\App\Http\Controllers\OphthalmologyController::class, 'cancelOptometryRequest'])->name('ophthalmology.optometry-request.cancel')->middleware('permission:request-optometry');
    Route::post('checkins/{checkIn}/ophthalmology', [\App\Http\Controllers\OphthalmologyController::class, 'storeForCheckIn'])->name('ophthalmology.checkin.store')->middleware('permission:create-ophthalmology');
    Route::resource('ophthalmology', \App\Http\Controllers\OphthalmologyController::class);

    // Lab AI
    Route::post('lab-ai/analyze', [\App\Http\Controllers\LabAiController::class, 'analyze'])->name('lab-ai.analyze');
    Route::post('lab-ai/{labRequest}/generate', [\App\Http\Controllers\LabAiController::class, 'generate'])->name('lab-ai.generate');
    Route::post('lab-ai/{report}/update', [\App\Http\Controllers\LabAiController::class, 'update'])->name('lab-ai.update');
    Route::post('lab-ai/{report}/approve', [\App\Http\Controllers\LabAiController::class, 'approve'])->name('lab-ai.approve');
    Route::post('lab-ai/{report}/reject', [\App\Http\Controllers\LabAiController::class, 'reject'])->name('lab-ai.reject');

    // HR Module
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('my-profile', [\App\Http\Controllers\StaffController::class, 'myProfile'])->name('staff.my-profile');
        Route::put('my-profile', [\App\Http\Controllers\StaffController::class, 'updateMyProfile'])->name('staff.my-profile.update');
        Route::post('my-profile/experience', [\App\Http\Controllers\StaffController::class, 'storeMyExperience'])->name('staff.my-profile.experience.store');
        Route::post('my-profile/education', [\App\Http\Controllers\StaffController::class, 'storeMyEducation'])->name('staff.my-profile.education.store');
        Route::resource('staff', \App\Http\Controllers\StaffController::class);
        Route::post('staff/{staff}/experience', [\App\Http\Controllers\StaffController::class, 'storeExperience'])->name('staff.experience.store');
        Route::delete('experience/{experience}', [\App\Http\Controllers\StaffController::class, 'destroyExperience'])->name('staff.experience.destroy');
        Route::post('staff/{staff}/education', [\App\Http\Controllers\StaffController::class, 'storeEducation'])->name('staff.education.store');
        Route::delete('education/{education}', [\App\Http\Controllers\StaffController::class, 'destroyEducation'])->name('staff.education.destroy');

        // Leave Requests
        Route::get('leaves', [\App\Http\Controllers\LeaveRequestController::class, 'index'])->name('leaves.index');
        Route::get('leaves/my', [\App\Http\Controllers\LeaveRequestController::class, 'myLeaves'])->name('leaves.my');
        Route::post('leaves', [\App\Http\Controllers\LeaveRequestController::class, 'store'])->name('leaves.store');
        Route::post('leaves/{leave}/cancel', [\App\Http\Controllers\LeaveRequestController::class, 'cancel'])->name('leaves.cancel');
        Route::get('leaves/pending', [\App\Http\Controllers\LeaveRequestController::class, 'pendingForManager'])->name('leaves.pending');
        Route::post('leaves/{leave}/review', [\App\Http\Controllers\LeaveRequestController::class, 'review'])->name('leaves.review');
    });

    // Settings
    Route::group(['prefix' => 'settings', 'as' => 'settings.', 'middleware' => ['permission:read-settings']], function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/', [SettingsController::class, 'update'])->name('update');
        Route::get('/admissions', [SettingsController::class, 'admissions'])->name('admissions');
        Route::get('/consultation', [SettingsController::class, 'consultation'])->name('consultation');
        Route::get('/pharmacy', [SettingsController::class, 'pharmacy'])->name('pharmacy');
        Route::get('/lab', [SettingsController::class, 'lab'])->name('lab');
        Route::get('/lab/tests/create', [SettingsController::class, 'labTestForm'])->name('lab.tests.create');
        Route::get('/lab/tests/{labTest}/edit', [SettingsController::class, 'labTestForm'])->name('lab.tests.edit');
        Route::get('/radiology', [SettingsController::class, 'radiology'])->name('radiology');
        Route::get('/antenatal', [SettingsController::class, 'antenatal'])->name('antenatal');
        Route::get('/consumables', [SettingsController::class, 'consumables'])->name('consumables');
        Route::get('/procedure', [SettingsController::class, 'procedure'])->name('procedure');
        Route::get('/dialysis', [SettingsController::class, 'dialysis'])->name('dialysis');
        Route::get('/ophthalmology', [SettingsController::class, 'ophthalmology'])->name('ophthalmology');
        Route::get('/dental', [SettingsController::class, 'dental'])->name('dental');
        Route::resource('branches', \App\Http\Controllers\BranchController::class);
        Route::get('branches/{branch}/settings', [\App\Http\Controllers\BranchSettingsController::class, 'edit'])->name('branches.settings.edit');
        Route::put('branches/{branch}/settings', [\App\Http\Controllers\BranchSettingsController::class, 'update'])->name('branches.settings.update');

        // Plans (replaces HMO group/plan manager in settings)
        Route::get('plans', [PlanServiceController::class, 'plans'])->name('plans.index');
        Route::get('plans/create', [PlanServiceController::class, 'createPlan'])->name('plans.create');
        Route::get('plans/create/new', [PlanServiceController::class, 'planForm'])->name('plan.form');
        Route::get('plans/{plan}/edit', [PlanServiceController::class, 'editPlan'])->name('plans.edit');
        Route::post('plans', [PlanServiceController::class, 'storePlan'])->name('plans.store');
        Route::put('plans/{plan}', [PlanServiceController::class, 'updatePlan'])->name('plans.update');
        Route::delete('plans/{plan}', [PlanServiceController::class, 'destroyPlan'])->name('plans.destroy');
        Route::post('plans/{plan}/copy', [PlanServiceController::class, 'copyPlan'])->name('plans.copy');
        // HMO Groups
        Route::get('hmo-groups/create', [PlanServiceController::class, 'createGroup'])->name('hmo-groups.create');
        Route::get('hmo-groups/{group}/edit', [PlanServiceController::class, 'editGroup'])->name('hmo-groups.edit');
        Route::post('hmo-groups', [PlanServiceController::class, 'storeGroup'])->name('hmo-groups.store');
        Route::put('hmo-groups/{group}', [PlanServiceController::class, 'updateGroup'])->name('hmo-groups.update');
        Route::delete('hmo-groups/{group}', [PlanServiceController::class, 'destroyGroup'])->name('hmo-groups.destroy');
    });

    // License & Feature Unlock
    Route::prefix('license')->name('license.')->group(function () {
        Route::get('/', [\App\Http\Controllers\LicenseController::class, 'show'])->name('index');
        Route::post('activate', [\App\Http\Controllers\LicenseController::class, 'activate'])->name('activate');
        Route::post('unlock', [\App\Http\Controllers\LicenseController::class, 'unlock'])->name('unlock');
        Route::post('unlock-license-panel', [\App\Http\Controllers\LicenseController::class, 'unlockLicensePanel'])->name('unlock-license-panel');
        Route::post('lock', [\App\Http\Controllers\LicenseController::class, 'lock'])->name('lock');
    });

    // Config Routes
    Route::prefix('config')->name('config.')->middleware('permission:read-billing')->group(function () {
        Route::get('plan-services', [PlanServiceController::class, 'index'])->name('plan-services.index');
        Route::post('plan-services', [PlanServiceController::class, 'store'])->name('plan-services.store');
        Route::get('plan-services/serviceables', [PlanServiceController::class, 'serviceablesByCategory'])->name('plan-services.serviceables');
        Route::get('plan-services/{plan}/export', [PlanServiceController::class, 'export'])->name('plan-services.export');
        Route::post('plan-services/{plan}/import', [PlanServiceController::class, 'import'])->name('plan-services.import');
        Route::post('plan-services/bulk-increment', [PlanServiceController::class, 'bulkIncrement'])->name('plan-services.bulk-increment');
        Route::post('plan-services/bulk-copay', [PlanServiceController::class, 'bulkCopay'])->name('plan-services.bulk-copay');
        Route::post('plan-services/load-all', [PlanServiceController::class, 'loadAllServices'])->name('plan-services.load-all');
        Route::delete('plan-services/{item}/detach', [PlanServiceController::class, 'detach'])->name('plan-services.detach');
        Route::put('plan-services/{cost}', [PlanServiceController::class, 'update'])->name('plan-services.update')->where('cost', '[0-9]+');
        Route::get('plan-services/create-modal', [PlanServiceController::class, 'createModal'])->name('plan-services.create-modal');
        Route::get('plan-services/table/{category}', [PlanServiceController::class, 'table'])
            ->name('plan-services.table');
    });

    // RIS Routes
    Route::prefix('ris')->name('ris.')->middleware('ris.enabled')->group(function () {
        // RisOrderController routes
        Route::get('orders', [\App\Http\Controllers\RisOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [\App\Http\Controllers\RisOrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [\App\Http\Controllers\RisOrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{risOrder}', [\App\Http\Controllers\RisOrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{risOrder}/edit', [\App\Http\Controllers\RisOrderController::class, 'edit'])->name('orders.edit');
        Route::put('orders/{risOrder}', [\App\Http\Controllers\RisOrderController::class, 'update'])->name('orders.update');
        Route::post('orders/{risOrder}/assign', [\App\Http\Controllers\RisOrderController::class, 'assign'])->name('orders.assign');
        Route::post('orders/{risOrder}/link-patient', [\App\Http\Controllers\RisOrderController::class, 'linkPatient'])->name('orders.link-patient');
        Route::get('orders/{risOrder}/add-study-uid', [\App\Http\Controllers\RisOrderController::class, 'addStudyUid'])->name('orders.add-study-uid');
        Route::post('orders/{risOrder}/store-study-uid', [\App\Http\Controllers\RisOrderController::class, 'storeStudyUid'])->name('orders.store-study-uid');
        Route::get('orders/{risOrder}/viewer', [\App\Http\Controllers\RisOrderController::class, 'viewer'])->name('orders.viewer');

        // RisReportController routes
        Route::get('orders/{risOrder}/report', [\App\Http\Controllers\RisReportController::class, 'create'])->name('reports.create');
        Route::post('orders/{risOrder}/report', [\App\Http\Controllers\RisReportController::class, 'store'])->name('reports.store');
        Route::get('reports/{risReport}/edit', [\App\Http\Controllers\RisReportController::class, 'edit'])->name('reports.edit');
        Route::put('reports/{risReport}', [\App\Http\Controllers\RisReportController::class, 'update'])->name('reports.update');
        Route::post('reports/{risReport}/approve', [\App\Http\Controllers\RisReportController::class, 'approve'])->name('reports.approve');
        Route::get('reports/{risReport}/print', [\App\Http\Controllers\RisReportController::class, 'print'])->name('reports.print');
    });
});
