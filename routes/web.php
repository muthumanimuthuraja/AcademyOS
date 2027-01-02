<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\StudentPasswordController;
use App\Http\Controllers\StudentProfileController;
use App\Http\Controllers\JeeMockAdminController;
use App\Http\Controllers\PrimeMockAdminController;
use App\Http\Controllers\MockPdfImportController;
use App\Http\Controllers\MockExamAdminController;
use App\Http\Controllers\MockResultsCertificatesController;
use App\Http\Controllers\MockAssetController;
use App\Http\Controllers\PwaAssetController;
use App\Http\Controllers\PwaPushController;
use App\Http\Controllers\MockQuestionEditorController;
use App\Http\Controllers\MockQuestionErrorReportController;
use App\Http\Controllers\MockProofreadController;
use App\Http\Controllers\FacultyReviewerAdminController;
use App\Http\Controllers\PasswordManagerController;
use App\Http\Controllers\EmergencyPanelController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\StaffManagementController;
use App\Http\Controllers\StaffScheduleController;
use App\Http\Controllers\TeacherTimetableController;
use App\Http\Controllers\NeetMockAdminController;
use App\Http\Controllers\NeetMockStudentController;
use App\Http\Controllers\MockTestPortalController;
use App\Http\Controllers\JeeMockStudentController;
use App\Http\Controllers\PrimeMockStudentController;
use App\Http\Controllers\WrittenModerationController;
use App\Http\Controllers\OmrReviewController;
use App\Http\Controllers\TeamChannelController;
use App\Http\Controllers\FacultyWorkController;
use App\Http\Controllers\StudentResultsController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\QuestionPaperController;
use App\Http\Controllers\ExamRegistrationController;
use App\Http\Controllers\StudentRecordsController;
use App\Http\Controllers\SchoolCompletionController;
use App\Http\Controllers\StudentRosterImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StaffOperationsController;
use App\Http\Controllers\ReportingCenterController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
])->group(function () {
    Route::get('/brand/{file}', function (string $file) {
        [$filename, $type] = match ($file) {
            'stylesheet' => ['simplify-connect.css', 'text/css; charset=UTF-8'],
            'horizontal' => ['simplify-connect.webp', 'image/webp'],
            'square' => ['simplify-connect-square.webp', 'image/webp'],
            'touch' => ['simplify-connect-touch.png', 'image/png'],
            'session-script' => ['session-refresh.js', 'text/javascript; charset=UTF-8'],
        };

        return response()->file(resource_path('brand/'.$filename), [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $type,
        ]);
    })->whereIn('file', ['stylesheet', 'horizontal', 'square', 'touch', 'session-script'])->name('brand.asset');

    // PWA/KaTeX statics: public_html only routes to public/index.php, so
    // public/* files 404 live unless Laravel serves them.
    Route::get('/.well-known/assetlinks.json', [PwaAssetController::class, 'assetLinks'])->name('pwa.assetlinks');
    Route::get('/manifest.webmanifest', [PwaAssetController::class, 'manifest'])->name('pwa.manifest');
    Route::get('/sw.js', [PwaAssetController::class, 'serviceWorker'])->name('pwa.service-worker');
    Route::get('/pwa.js', [PwaAssetController::class, 'pwaScript'])->name('pwa.script');
    Route::get('/offline.html', [PwaAssetController::class, 'offline'])->name('pwa.offline');
    Route::get('/icons/{file}', [PwaAssetController::class, 'icon'])
        ->where('file', '[A-Za-z0-9_.-]+')->name('pwa.icon');
    Route::get('/vendor/katex/{path}', [PwaAssetController::class, 'katex'])
        ->where('path', '[A-Za-z0-9_./-]+')->name('pwa.katex');

    Route::view('/', 'home')->name('home');
});
Route::get('/mock-tests', [MockTestPortalController::class, 'index'])->name('mock.tests.index');
Route::post('/pwa/subscribe', [PwaPushController::class, 'subscribe'])->middleware('throttle:30,1')->name('pwa.subscribe');
Route::post('/pwa/unsubscribe', [PwaPushController::class, 'unsubscribe'])->middleware('throttle:30,1')->name('pwa.unsubscribe');
Route::get('/certificates/verify/{id}', [MockResultsCertificatesController::class, 'verify'])->where('id', '[A-Za-z0-9-]+')->middleware('throttle:30,1')->name('certificates.verify');
Route::get('/mock-assets/gt10/{track}/{file}', [MockAssetController::class, 'gt10'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt10');
Route::get('/mock-assets/gt09/{track}/{file}', [MockAssetController::class, 'gt09'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt09');
Route::get('/mock-assets/gt11/{track}/{file}', [MockAssetController::class, 'gt11'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt11');
Route::get('/mock-assets/gt12/{track}/{file}', [MockAssetController::class, 'gt12'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt12');
Route::get('/mock-assets/gt13/{track}/{file}', [MockAssetController::class, 'gt13'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt13');
Route::get('/mock-assets/gt14/{track}/{file}', [MockAssetController::class, 'gt14'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt14');
Route::get('/mock-assets/gt15/{track}/{file}', [MockAssetController::class, 'gt15'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt15');
Route::get('/mock-assets/gt16/{track}/{file}', [MockAssetController::class, 'gt16'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt16');
Route::get('/mock-assets/gt17/{track}/{file}', [MockAssetController::class, 'gt17'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt17');
Route::get('/mock-assets/fpot1/{track}/{file}', [MockAssetController::class, 'fpot1'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.fpot1');
Route::get('/mock-assets/fpot2/{track}/{file}', [MockAssetController::class, 'fpot2'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.fpot2');
Route::get('/mock-assets/{gt}/{track}/{file}', [MockAssetController::class, 'gt'])
    ->whereIn('gt', ['gt01','gt02','gt03','gt04','gt05','gt06','gt07','gt08'])
    ->whereIn('track', ['jee', 'neet'])->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.gt-library');
Route::get('/mock-assets/{tenant}/{uuid}/{file}', [MockAssetController::class, 'imported'])
    ->whereNumber('tenant')->where('uuid', '[0-9a-fA-F-]{36}')->where('file', '[A-Za-z0-9_.-]+')->name('mock.assets.imported');
Route::get('/session/token', fn () => response()->json(['token' => csrf_token()])
    ->header('Cache-Control', 'private, no-store'))->middleware('throttle:60,1')->name('session.token');
Route::get('/healthz', [SystemHealthController::class, 'probe'])
    ->middleware('throttle:30,1')->name('healthz');
Route::post('/mock-tests/access', [MockTestPortalController::class, 'enter'])->middleware('throttle:exam-access')->name('mock.tests.access');
Route::post('/mock-tests/exit', [MockTestPortalController::class, 'exit'])->name('mock.tests.exit');
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordRecoveryController::class, 'requestReset'])->name('password.request');
    Route::post('/forgot-password', [PasswordRecoveryController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:5,1')->name('password.reset.submit');
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:exam-login')->name('login.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware('auth')->group(function () {
    Route::get('/password/change', [StudentPasswordController::class, 'edit'])->name('password.edit');
    Route::post('/password/change', [StudentPasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware(['auth', 'password.change'])->group(function () {
    Route::get('/my-profile', [StudentProfileController::class, 'edit'])->name('student.profile.edit');
    Route::post('/my-profile', [StudentProfileController::class, 'update'])->middleware('throttle:10,1')->name('student.profile.update');
    Route::get('/my-profile/photo', [StudentProfileController::class, 'photo'])->name('student.profile.photo');
    Route::get('/my-results', [StudentResultsController::class, 'index'])->name('student.results.index');
    Route::get('/my-certificates', [MockResultsCertificatesController::class, 'mine'])->name('student.certificates.index');
    Route::get('/my-certificates/top/{track}/{mock}/{record}', [MockResultsCertificatesController::class, 'myTopper'])->whereIn('track', ['jee','neet','prime'])->whereNumber(['mock','record'])->name('student.certificates.top');
    Route::get('/my-certificates/{certificate}', [SchoolCompletionController::class, 'myDownload'])->whereNumber('certificate')->name('student.certificates.download');
    Route::get('/my-profile/academic-progress', [StudentResultsController::class, 'academic'])->name('student.academic');
    Route::post('/my-profile/academic-progress/parent-suggestion', [StudentResultsController::class, 'parentSuggestion'])->middleware('throttle:10,1')->name('student.parent-suggestion');
    Route::get('/my-results/progress', [StudentResultsController::class, 'progress'])->name('student.results.progress');
    Route::get('/my-results/{publication}', [StudentResultsController::class, 'show'])->whereNumber('publication')->name('student.results.show');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::prefix('/t/{tenant:slug}')->middleware(ResolveTenant::class)->name('tenant.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'tenant'])->name('dashboard');
        Route::get('/reports', [ReportingCenterController::class, 'index'])->name('reports.index');
        Route::get('/exam-results', [MockResultsCertificatesController::class, 'results'])->name('exam-results.index');
        Route::get('/subjective-marks', [\App\Http\Controllers\SubjectiveMarksController::class, 'index'])->name('subjective.index');
        Route::post('/subjective-marks', [\App\Http\Controllers\SubjectiveMarksController::class, 'store'])->middleware('throttle:30,1')->name('subjective.store');
        Route::get('/gr11-analytics', [\App\Http\Controllers\Gr11AnalyticsController::class, 'index'])->name('gr11-analytics.index');
        Route::get('/student-feedback', [\App\Http\Controllers\SubjectiveMarksController::class, 'feedbackIndex'])->name('student-feedback.index');
        Route::post('/student-feedback', [\App\Http\Controllers\SubjectiveMarksController::class, 'feedbackStore'])->middleware('throttle:30,1')->name('student-feedback.store');
        Route::get('/certificates', [MockResultsCertificatesController::class, 'certificates'])->name('certificates.index');
        Route::get('/certificates/{track}/{mock}/{record}', [MockResultsCertificatesController::class, 'certificate'])->whereIn('track', ['jee','neet','prime'])->whereNumber(['mock','record'])->name('certificates.show');
        Route::get('/question-errors', [MockQuestionErrorReportController::class, 'index'])->name('question-errors.index');
        Route::get('/question-editor', [MockQuestionEditorController::class, 'hub'])->name('question-editor.index');
        Route::get('/question-editor/{track}/{mock}', [MockQuestionEditorController::class, 'console'])->whereIn('track', ['jee','neet','prime'])->whereNumber('mock')->name('question-editor.console');
        Route::post('/question-errors', [MockQuestionErrorReportController::class, 'store'])->middleware('throttle:30,1')->name('question-errors.store');
        Route::post('/question-errors/{report}/fixed', [MockQuestionErrorReportController::class, 'fixed'])->whereNumber('report')->name('question-errors.fixed');
        Route::post('/question-errors/{report}/reopen', [MockQuestionErrorReportController::class, 'reopen'])->whereNumber('report')->name('question-errors.reopen');
        Route::get('/faculty-reviewers', [FacultyReviewerAdminController::class, 'index'])->name('faculty-reviewers.index');
        Route::post('/faculty-reviewers/{user}', [FacultyReviewerAdminController::class, 'update'])->whereNumber('user')->name('faculty-reviewers.update');
        Route::post('/faculty-reviewers/{user}/reset-password', [FacultyReviewerAdminController::class, 'resetPassword'])->whereNumber('user')->name('faculty-reviewers.reset');
        Route::get('/faculty-reviewers.xlsx', [FacultyReviewerAdminController::class, 'download'])->name('faculty-reviewers.download');
        Route::post('/faculty-reviewers-upload', [FacultyReviewerAdminController::class, 'upload'])->middleware('throttle:10,1')->name('faculty-reviewers.upload');
        Route::post('/faculty-reviewers-upload/confirm', [FacultyReviewerAdminController::class, 'confirmUpload'])->name('faculty-reviewers.upload.confirm');
        Route::get('/super-admin', [SuperAdminController::class, 'index'])->name('super-admin.index');
        Route::get('/principal', [\App\Http\Controllers\PrincipalDashboardController::class, 'index'])->name('principal.index');
        Route::get('/emergency', [EmergencyPanelController::class, 'index'])->name('emergency.index');
        Route::post('/emergency/action', [EmergencyPanelController::class, 'action'])->middleware('throttle:30,1')->name('emergency.action');
        Route::get('/password-manager', [PasswordManagerController::class, 'index'])->name('password-manager.index');
        Route::post('/password-manager/bulk', [PasswordManagerController::class, 'bulk'])->middleware('throttle:10,1')->name('password-manager.bulk');
        Route::post('/password-manager/{user}/reset', [PasswordManagerController::class, 'reset'])->whereNumber('user')->middleware('throttle:30,1')->name('password-manager.reset');
        Route::post('/password-manager/{user}/set-roll', [PasswordManagerController::class, 'setRoll'])->whereNumber('user')->name('password-manager.set-roll');
        Route::post('/password-manager/{user}/force-logout', [PasswordManagerController::class, 'forceLogout'])->whereNumber('user')->name('password-manager.force-logout');
        Route::post('/password-manager/{user}/toggle', [PasswordManagerController::class, 'toggleActive'])->whereNumber('user')->name('password-manager.toggle');
        Route::get('/password-manager.xlsx', [PasswordManagerController::class, 'download'])->name('password-manager.download');
        Route::post('/password-manager-upload', [PasswordManagerController::class, 'upload'])->middleware('throttle:10,1')->name('password-manager.upload');
        Route::post('/password-manager-upload/confirm', [PasswordManagerController::class, 'confirmUpload'])->name('password-manager.upload.confirm');
        Route::get('/staff', [StaffManagementController::class, 'index'])->name('staff.index');
        Route::post('/staff-upload', [StaffManagementController::class, 'upload'])->middleware('throttle:10,1')->name('staff.upload');
        Route::post('/staff-upload/confirm', [StaffManagementController::class, 'confirmUpload'])->name('staff.upload.confirm');
        Route::get('/staff.xlsx', [StaffManagementController::class, 'download'])->name('staff.download');
        Route::get('/staff/logins.xlsx', [StaffManagementController::class, 'downloadLoginTemplate'])->name('staff.logins.template');
        Route::post('/staff/logins-upload', [StaffManagementController::class, 'uploadLogins'])->middleware('throttle:10,1')->name('staff.logins.upload');
        Route::post('/staff/logins-upload/confirm', [StaffManagementController::class, 'confirmUploadLogins'])->middleware('throttle:10,1')->name('staff.logins.upload.confirm');
        Route::get('/staff/attendance', [StaffManagementController::class, 'attendance'])->name('staff.attendance');
        Route::post('/staff/attendance', [StaffManagementController::class, 'saveAttendance'])->middleware('throttle:30,1')->name('staff.attendance.save');
        Route::post('/staff/attendance/all-present', [StaffManagementController::class, 'allPresent'])->middleware('throttle:30,1')->name('staff.attendance.all-present');
        Route::get('/staff/leave', [StaffManagementController::class, 'leave'])->name('staff.leave');
        Route::post('/staff/leave', [StaffManagementController::class, 'storeLeave'])->middleware('throttle:30,1')->name('staff.leave.store');
        Route::post('/staff/leave/{leaveRequest}/review', [StaffManagementController::class, 'reviewLeave'])->whereNumber('leaveRequest')->middleware('throttle:30,1')->name('staff.leave.review');
        Route::post('/staff/{staff}', [StaffManagementController::class, 'update'])->whereNumber('staff')->name('staff.update');
        Route::post('/staff/{staff}/proofreader', [StaffManagementController::class, 'proofreader'])->whereNumber('staff')->middleware('throttle:30,1')->name('staff.proofreader');
        Route::post('/staff/{staff}/create-login', [StaffManagementController::class, 'createLogin'])->whereNumber('staff')->middleware('throttle:10,1')->name('staff.create-login');
        Route::get('/staff/work-reports', [StaffManagementController::class, 'workReports'])->name('staff.work-reports');
        Route::get('/staff/work-reports.xlsx', [StaffManagementController::class, 'exportWorkReports'])->name('staff.work-reports.export');
        Route::post('/staff/schedule-creators', [StaffManagementController::class, 'scheduleCreators'])->middleware('throttle:30,1')->name('staff.schedule-creators');
        Route::post('/staff/hods', [StaffManagementController::class, 'hods'])->middleware('throttle:30,1')->name('staff.hods');
        Route::post('/staff/{staff}/roles', [StaffManagementController::class, 'roles'])->whereNumber('staff')->middleware('throttle:30,1')->name('staff.roles');
        Route::get('/my-staff', [StaffManagementController::class, 'myStaff'])->name('my-staff.index');
        Route::post('/my-staff/work-report', [StaffManagementController::class, 'saveWorkReport'])->middleware('throttle:30,1')->name('my-staff.work-report');
        Route::post('/my-staff/leave', [StaffManagementController::class, 'myLeave'])->middleware('throttle:30,1')->name('my-staff.leave');
        Route::post('/my-staff/attendance', [StaffManagementController::class, 'myAttendance'])->middleware('throttle:30,1')->name('my-staff.attendance');
        Route::post('/my-staff/notifications/read', [StaffManagementController::class, 'markNotificationsRead'])->middleware('throttle:30,1')->name('my-staff.notifications.read');
        Route::get('/schedule', [StaffScheduleController::class, 'index'])->name('schedule.index');
        Route::post('/schedule/save', [StaffScheduleController::class, 'save'])->middleware('throttle:30,1')->name('schedule.save');
        Route::post('/schedule/copy-previous', [StaffScheduleController::class, 'copyPrevious'])->middleware('throttle:30,1')->name('schedule.copy-previous');
        Route::post('/schedule/assign-prime', [StaffScheduleController::class, 'assignPrime'])->middleware('throttle:30,1')->name('schedule.assign-prime');
        Route::get('/schedule/yearly-teachers', [TeacherTimetableController::class, 'index'])->name('schedule.yearly');
        Route::post('/schedule/yearly-teachers/cell', [TeacherTimetableController::class, 'saveCell'])->middleware('throttle:60,1')->name('schedule.yearly.cell');
        Route::post('/schedule/yearly-teachers/copy-day', [TeacherTimetableController::class, 'copyDay'])->middleware('throttle:30,1')->name('schedule.yearly.copy-day');
        Route::get('/schedule/yearly-teachers.xlsx', [TeacherTimetableController::class, 'download'])->name('schedule.yearly.download');
        Route::post('/schedule/yearly-teachers-upload', [TeacherTimetableController::class, 'upload'])->middleware('throttle:10,1')->name('schedule.yearly.upload');
        Route::get('/system-health', [SystemHealthController::class, 'index'])->name('system-health.index');
        Route::prefix('/jee-mocks')->name('jee.')->controller(JeeMockAdminController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/template', 'template')->name('template');
            Route::post('/questions', 'import')->middleware('throttle:15,1')->name('import');
            Route::post('/publish', 'publish')->middleware('throttle:10,1')->name('publish');
            Route::post('/pdf-import', [MockPdfImportController::class, 'storeJee'])->middleware('throttle:10,1')->name('pdf.import');
            Route::get('/pdf-import/{import}', [MockPdfImportController::class, 'previewJee'])->whereNumber('import')->name('pdf.preview');
            Route::get('/pdf-import/{import}/excel', [MockPdfImportController::class, 'excelJee'])->whereNumber('import')->name('pdf.excel');
            Route::post('/pdf-import/{import}/publish', [MockPdfImportController::class, 'publishJee'])->whereNumber('import')->middleware('throttle:10,1')->name('pdf.publish');
            Route::get('/questions', [MockQuestionEditorController::class, 'indexJee'])->name('questions.index');
            Route::get('/questions/{source}/{id}/{number?}', [MockQuestionEditorController::class, 'editJee'])
                ->whereIn('source', ['mock', 'bank', 'import'])->whereNumber(['id', 'number'])->name('questions.edit');
            Route::post('/questions/invalid/{mock}', [MockExamAdminController::class, 'invalidJee'])->whereNumber('mock')->middleware('throttle:30,1')->name('questions.invalid');
            Route::post('/exam/{mock}/settings', [MockExamAdminController::class, 'settingsJee'])->whereNumber('mock')->name('exam.settings');
            Route::post('/exam/{mock}/candidate', [MockExamAdminController::class, 'candidateJee'])->whereNumber('mock')->name('exam.candidate');
            Route::get('/exam/{mock}/solutions.pdf', [MockExamAdminController::class, 'solutionsJee'])->whereNumber('mock')->name('exam.solutions');
            Route::get('/exam/{mock}/results', [MockExamAdminController::class, 'totalJee'])->whereNumber('mock')->name('exam.results');
            Route::get('/exam/{mock}/results.csv', [MockExamAdminController::class, 'totalCsvJee'])->whereNumber('mock')->name('exam.results.csv');
            Route::get('/exam/{mock}/report.pdf', [MockExamAdminController::class, 'reportPdfJee'])->whereNumber('mock')->name('exam.report.pdf');
            Route::get('/exam/{mock}/results/{record}', [MockExamAdminController::class, 'previewJee'])->whereNumber(['mock','record'])->name('exam.results.preview');
            Route::get('/exam/{mock}/set-key/{set?}', [MockExamAdminController::class, 'setKeyJee'])->whereIn('set', ['A','B','C','D','E'])->name('exam.set-key');
            Route::get('/exam/{mock}/live', [MockExamAdminController::class, 'liveJee'])->whereNumber('mock')->name('exam.live');
            Route::get('/exam/{mock}/live/changes/{record}', [MockExamAdminController::class, 'liveChangesJee'])->whereNumber(['mock','record'])->name('exam.live.changes');
            Route::post('/questions/image', [MockQuestionEditorController::class, 'imageJee'])->middleware('throttle:60,1')->name('questions.image');
            Route::post('/questions/{source}/{id}/{number?}', [MockQuestionEditorController::class, 'updateJee'])
                ->whereIn('source', ['mock', 'bank', 'import'])->whereNumber(['id', 'number'])
                ->middleware('throttle:30,1')->name('questions.update');
        });
        Route::prefix('/prime-mocks')->name('prime.')->controller(PrimeMockAdminController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/template', 'template')->name('template');
            Route::post('/questions', 'import')->middleware('throttle:15,1')->name('import');
            Route::post('/publish', 'publish')->middleware('throttle:10,1')->name('publish');
            Route::get('/questions', [MockQuestionEditorController::class, 'indexPrime'])->name('questions.index');
            Route::get('/questions/{source}/{id}/{number?}', [MockQuestionEditorController::class, 'editPrime'])
                ->whereIn('source', ['mock', 'bank', 'import'])->whereNumber(['id', 'number'])->name('questions.edit');
            Route::post('/questions/invalid/{mock}', [MockExamAdminController::class, 'invalidPrime'])->whereNumber('mock')->middleware('throttle:30,1')->name('questions.invalid');
            Route::post('/exam/{mock}/settings', [MockExamAdminController::class, 'settingsPrime'])->whereNumber('mock')->name('exam.settings');
            Route::post('/exam/{mock}/candidate', [MockExamAdminController::class, 'candidatePrime'])->whereNumber('mock')->name('exam.candidate');
            Route::get('/exam/{mock}/solutions.pdf', [MockExamAdminController::class, 'solutionsPrime'])->whereNumber('mock')->name('exam.solutions');
            Route::get('/exam/{mock}/results', [MockExamAdminController::class, 'totalPrime'])->whereNumber('mock')->name('exam.results');
            Route::get('/exam/{mock}/results.csv', [MockExamAdminController::class, 'totalCsvPrime'])->whereNumber('mock')->name('exam.results.csv');
            Route::get('/exam/{mock}/report.pdf', [MockExamAdminController::class, 'reportPdfPrime'])->whereNumber('mock')->name('exam.report.pdf');
            Route::get('/exam/{mock}/results/{record}', [MockExamAdminController::class, 'previewPrime'])->whereNumber(['mock','record'])->name('exam.results.preview');
            Route::get('/exam/{mock}/set-key/{set?}', [MockExamAdminController::class, 'setKeyPrime'])->whereIn('set', ['A','B','C','D','E'])->name('exam.set-key');
            Route::get('/exam/{mock}/live', [MockExamAdminController::class, 'livePrime'])->whereNumber('mock')->name('exam.live');
            Route::get('/exam/{mock}/live/changes/{record}', [MockExamAdminController::class, 'liveChangesPrime'])->whereNumber(['mock','record'])->name('exam.live.changes');
            Route::post('/questions/image', [MockQuestionEditorController::class, 'imagePrime'])->middleware('throttle:60,1')->name('questions.image');
            Route::post('/questions/{source}/{id}/{number?}', [MockQuestionEditorController::class, 'updatePrime'])
                ->whereIn('source', ['mock', 'bank', 'import'])->whereNumber(['id', 'number'])
                ->middleware('throttle:30,1')->name('questions.update');
        });
        Route::prefix('/neet-mocks')->name('neet.')->controller(NeetMockAdminController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/template', 'template')->name('template');
            Route::post('/questions', 'import')->middleware('throttle:15,1')->name('import');
            Route::post('/publish', 'publish')->middleware('throttle:10,1')->name('publish');
            Route::post('/pdf-import', [MockPdfImportController::class, 'storeNeet'])->middleware('throttle:10,1')->name('pdf.import');
            Route::get('/pdf-import/{import}', [MockPdfImportController::class, 'previewNeet'])->whereNumber('import')->name('pdf.preview');
            Route::get('/pdf-import/{import}/excel', [MockPdfImportController::class, 'excelNeet'])->whereNumber('import')->name('pdf.excel');
            Route::post('/pdf-import/{import}/publish', [MockPdfImportController::class, 'publishNeet'])->whereNumber('import')->middleware('throttle:10,1')->name('pdf.publish');
            Route::get('/questions', [MockQuestionEditorController::class, 'indexNeet'])->name('questions.index');
            Route::get('/questions/{source}/{id}/{number?}', [MockQuestionEditorController::class, 'editNeet'])
                ->whereIn('source', ['mock', 'bank', 'import'])->whereNumber(['id', 'number'])->name('questions.edit');
            Route::post('/questions/invalid/{mock}', [MockExamAdminController::class, 'invalidNeet'])->whereNumber('mock')->middleware('throttle:30,1')->name('questions.invalid');
            Route::post('/exam/{mock}/settings', [MockExamAdminController::class, 'settingsNeet'])->whereNumber('mock')->name('exam.settings');
            Route::post('/exam/{mock}/candidate', [MockExamAdminController::class, 'candidateNeet'])->whereNumber('mock')->name('exam.candidate');
            Route::get('/exam/{mock}/solutions.pdf', [MockExamAdminController::class, 'solutionsNeet'])->whereNumber('mock')->name('exam.solutions');
            Route::get('/exam/{mock}/results', [MockExamAdminController::class, 'totalNeet'])->whereNumber('mock')->name('exam.results');
            Route::get('/exam/{mock}/results.csv', [MockExamAdminController::class, 'totalCsvNeet'])->whereNumber('mock')->name('exam.results.csv');
            Route::get('/exam/{mock}/report.pdf', [MockExamAdminController::class, 'reportPdfNeet'])->whereNumber('mock')->name('exam.report.pdf');
            Route::get('/exam/{mock}/results/{record}', [MockExamAdminController::class, 'previewNeet'])->whereNumber(['mock','record'])->name('exam.results.preview');
            Route::get('/exam/{mock}/live', [MockExamAdminController::class, 'liveNeet'])->whereNumber('mock')->name('exam.live');
            Route::get('/exam/{mock}/live/changes/{record}', [MockExamAdminController::class, 'liveChangesNeet'])->whereNumber(['mock','record'])->name('exam.live.changes');
            Route::post('/questions/image', [MockQuestionEditorController::class, 'imageNeet'])->middleware('throttle:60,1')->name('questions.image');
            Route::post('/questions/{source}/{id}/{number?}', [MockQuestionEditorController::class, 'updateNeet'])
                ->whereIn('source', ['mock', 'bank', 'import'])->whereNumber(['id', 'number'])
                ->middleware('throttle:30,1')->name('questions.update');
        });
        Route::prefix('/records')->name('records.')->controller(StudentRosterImportController::class)->group(function () {
            Route::get('/import', 'index')->name('import');
            Route::get('/passwords', 'passwords')->name('passwords');
            Route::get('/passwords/template', 'passwordTemplate')->name('passwords.template');
            Route::post('/passwords', 'updatePasswords')->middleware('throttle:5,1')->name('passwords.update');
            Route::get('/import/credentials/{export}', 'downloadCredentials')->whereNumber('export')->middleware('throttle:5,1')->name('import.credentials');
            Route::post('/import/preview', 'preview')->middleware('throttle:10,1')->name('import.preview');
            Route::post('/import', 'store')->middleware('throttle:10,1')->name('import.store');
        });
        Route::prefix('/records')->name('records.')->controller(StudentRecordsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/branches', 'branch')->name('branch');
            Route::post('/batches', 'batch')->name('batch');
            Route::get('/batches/{batch}', 'show')->whereNumber('batch')->name('show');
            Route::post('/batches/{batch}/students', 'student')->whereNumber('batch')->name('student');
            Route::get('/batches/{batch}/admissions', 'admissions')->whereNumber('batch')->name('admissions');
            Route::post('/batches/{batch}/admissions', 'apply')->whereNumber('batch')->name('admissions.apply');
            Route::post('/batches/{batch}/admissions/{application}/enroll', 'enroll')->whereNumber(['batch', 'application'])->name('admissions.enroll');
            Route::get('/batches/{batch}/attendance', 'attendance')->whereNumber('batch')->name('attendance');
            Route::get('/batches/{batch}/attendance/report', 'attendanceReport')->whereNumber('batch')->name('attendance.report');
            Route::post('/batches/{batch}/attendance', 'saveAttendance')->whereNumber('batch')->name('attendance.save');
            Route::post('/batches/{batch}/attendance/all-present', 'markAllPresent')->whereNumber('batch')->name('attendance.all-present');
            Route::get('/batches/{batch}/students/{student}/edit', 'editStudent')->whereNumber(['batch', 'student'])->name('student.edit');
            Route::post('/batches/{batch}/students/{student}/edit', 'updateStudent')->whereNumber(['batch', 'student'])->name('student.update');
            Route::get('/batches/{batch}/roster', 'roster')->whereNumber('batch')->name('roster');
        });
        Route::post('/records/batches/{batch}/students/{student}/completion', [SchoolCompletionController::class, 'issue'])->whereNumber(['batch', 'student'])->name('records.completion.issue');
        Route::post('/records/batches/{batch}/students/{student}/completion/revoke', [SchoolCompletionController::class, 'revoke'])->whereNumber(['batch', 'student'])->name('records.completion.revoke');
        Route::get('/records/batches/{batch}/students/{student}/completion', [SchoolCompletionController::class, 'download'])->whereNumber(['batch', 'student'])->name('records.completion.download');
        Route::prefix('/exam-registrations')->name('exam-registrations.')->controller(ExamRegistrationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{sitting}', 'show')->whereNumber('sitting')->name('show');
            Route::post('/{sitting}/assign', 'assign')->whereNumber('sitting')->name('assign');
            Route::post('/{sitting}/assign-many', 'assignMany')->whereNumber('sitting')->name('assign-many');
        });
        Route::prefix('/faculty-work')->name('faculty-work.')->controller(FacultyWorkController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'preview')->middleware('throttle:30,1')->name('preview');
            Route::post('/save', 'store')->middleware('throttle:30,1')->name('store');
        });
        Route::prefix('/team')->name('team.')->controller(TeamChannelController::class)->group(function () {
            Route::get('/{channel?}', 'index')->name('index');
            Route::get('/{channel}/threads/{thread}', 'thread')->whereNumber('thread')->name('thread');
            Route::post('/{channel}', 'store')->middleware('throttle:30,1')->name('store');
        });
        Route::prefix('/staff-operations')->name('staff-operations.')->controller(StaffOperationsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/attendance', 'attendance')->name('attendance');
            Route::post('/reports', 'report')->name('reports');
        });
        Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
        Route::post('/exams', [ExamController::class, 'store'])->middleware('throttle:20,1')->name('exams.store');
        Route::prefix('/exams/omr-review')->name('exams.omr.')->controller(OmrReviewController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'preview')->middleware('throttle:30,1')->name('preview');
            Route::post('/export', 'export')->middleware('throttle:30,1')->name('export');
            Route::post('/analysis', 'analysis')->middleware('throttle:10,1')->name('analysis');
        });
        Route::prefix('/exams/written-moderation')->name('exams.written.')->controller(WrittenModerationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'preview')->middleware('throttle:30,1')->name('preview');
            Route::get('/{run}', 'show')->whereNumber('run')->name('show');
            Route::get('/{run}/report', 'downloadReport')->whereNumber('run')->middleware('throttle:15,1')->name('report');
            Route::post('/{run}/evidence', 'uploadEvidence')->whereNumber('run')->middleware('throttle:10,1')->name('evidence.upload');
            Route::get('/{run}/evidence/{evidence}', 'downloadEvidence')->whereNumber(['run', 'evidence'])->name('evidence.download');
        });
        Route::get('/exams/paper-builder', [QuestionPaperController::class, 'index'])->name('exams.paper.index');
        Route::post('/exams/paper-builder', [QuestionPaperController::class, 'render'])->middleware('throttle:30,1')->name('exams.paper.render');
        Route::get('/faculty-results', [ExamController::class, 'facultyResults'])->name('faculty.results');
        Route::get('/exams/{run}', [ExamController::class, 'show'])->whereNumber('run')->name('exams.show');
        Route::post('/exams/{run}/students/{student}/account', [ExamController::class, 'linkStudentAccount'])->whereNumber(['run', 'student'])->name('exams.link-account');
        Route::post('/exams/{run}/students/{student}/publish', [ExamController::class, 'publish'])->whereNumber(['run', 'student'])->name('exams.publish');
        Route::get('/exams/{run}/students/{student}', [ExamController::class, 'student'])->whereNumber(['run', 'student'])->name('exams.student');
        Route::get('/branches/{branch}', [DashboardController::class, 'branch'])->name('branch');
    });
});

Route::middleware('mock.portal')->group(function () {
    Route::prefix('/jee')->name('jee.')->controller(JeeMockStudentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{mock}/{record}', 'show')->whereNumber(['mock', 'record'])->name('attempt');
        Route::post('/{mock}/{record}/start', 'start')->whereNumber(['mock', 'record'])->middleware('throttle:exam-start')->name('start');
        Route::post('/{mock}/{record}/reset', 'reset')->whereNumber(['mock', 'record'])->middleware('throttle:30,1')->name('reset');
        Route::get('/{mock}/{record}/solutions.pdf', 'solutions')->whereNumber(['mock', 'record'])->name('solutions');
        Route::post('/{mock}/{record}', 'save')->whereNumber(['mock', 'record'])->middleware('throttle:exam-save')->name('save');
        Route::post('/{mock}/{record}/proofread/done', [MockProofreadController::class, 'doneJee'])->whereNumber(['mock', 'record'])->middleware('throttle:120,1')->name('proofread.done');
        Route::post('/{mock}/{record}/proofread/error', [MockProofreadController::class, 'errorJee'])->whereNumber(['mock', 'record'])->middleware('throttle:60,1')->name('proofread.error');
        Route::post('/{mock}/{record}/proofread/change', [MockProofreadController::class, 'changeJee'])->whereNumber(['mock', 'record'])->middleware('throttle:60,1')->name('proofread.change');
    });
    Route::prefix('/prime')->name('prime.')->controller(PrimeMockStudentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{mock}/{record}', 'show')->whereNumber(['mock', 'record'])->name('attempt');
        Route::post('/{mock}/{record}/start', 'start')->whereNumber(['mock', 'record'])->middleware('throttle:exam-start')->name('start');
        Route::post('/{mock}/{record}/reset', 'reset')->whereNumber(['mock', 'record'])->middleware('throttle:30,1')->name('reset');
        Route::get('/{mock}/{record}/solutions.pdf', 'solutions')->whereNumber(['mock', 'record'])->name('solutions');
        Route::post('/{mock}/{record}', 'save')->whereNumber(['mock', 'record'])->middleware('throttle:exam-save')->name('save');
        Route::post('/{mock}/{record}/proofread/done', [MockProofreadController::class, 'donePrime'])->whereNumber(['mock', 'record'])->middleware('throttle:120,1')->name('proofread.done');
        Route::post('/{mock}/{record}/proofread/error', [MockProofreadController::class, 'errorPrime'])->whereNumber(['mock', 'record'])->middleware('throttle:60,1')->name('proofread.error');
        Route::post('/{mock}/{record}/proofread/change', [MockProofreadController::class, 'changePrime'])->whereNumber(['mock', 'record'])->middleware('throttle:60,1')->name('proofread.change');
    });
    Route::prefix('/neet')->name('neet.')->controller(NeetMockStudentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{mock}/{record}', 'show')->whereNumber(['mock', 'record'])->name('attempt');
        Route::post('/{mock}/{record}/start', 'start')->whereNumber(['mock', 'record'])->middleware('throttle:exam-start')->name('start');
        Route::post('/{mock}/{record}/reset', 'reset')->whereNumber(['mock', 'record'])->middleware('throttle:30,1')->name('reset');
        Route::get('/{mock}/{record}/solutions.pdf', 'solutions')->whereNumber(['mock', 'record'])->name('solutions');
        Route::post('/{mock}/{record}', 'save')->whereNumber(['mock', 'record'])->middleware('throttle:exam-save')->name('save');
        Route::post('/{mock}/{record}/proofread/done', [MockProofreadController::class, 'doneNeet'])->whereNumber(['mock', 'record'])->middleware('throttle:120,1')->name('proofread.done');
        Route::post('/{mock}/{record}/proofread/error', [MockProofreadController::class, 'errorNeet'])->whereNumber(['mock', 'record'])->middleware('throttle:60,1')->name('proofread.error');
        Route::post('/{mock}/{record}/proofread/change', [MockProofreadController::class, 'changeNeet'])->whereNumber(['mock', 'record'])->middleware('throttle:60,1')->name('proofread.change');
    });
});
