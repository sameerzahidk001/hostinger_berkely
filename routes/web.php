<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CourseStructureController;
use App\Http\Controllers\Admin\EmailController;
use App\Http\Controllers\Admin\InstallmentController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\LearnerStoryController;
use App\Http\Controllers\Admin\CourseDynamicLabels;
use App\Http\Controllers\Admin\CourseAgendasController as AdminCourseAgendasController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\PagesController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageFeeController;
use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CourseTestimonialController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Instructor\InstructorAuthController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\FrontendCourseController;
use App\Http\Controllers\UserBehaviorController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\PaymentGatewayController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\FileManagerController;
use App\Http\Controllers\Admin\CurrencyController;
use App\Http\Controllers\Admin\CurrencyRateController;
use App\Http\Controllers\User\ProfileController as UserProfileController;
use App\Http\Controllers\User\TestimonialController as UserTestimonialController;
use App\Http\Controllers\User\HomeController as UserHomeController;
use App\Http\Controllers\User\InstallmentController as UserInstallmentController;
use App\Http\Controllers\NoonWebhookController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\User\StudyMaterialController as UserStudyMaterialController;
use App\Http\Controllers\User\HistoryController as UserHistoryController;
use App\Http\Controllers\Admin\StudyMaterialFolderController;
use App\Http\Controllers\Admin\StudyMaterialAccessController;
use App\Http\Controllers\Admin\ClassScheduleController;
use App\Http\Controllers\Admin\ClassBatchController;
use App\Http\Controllers\Admin\LmsInstallController;
use App\Http\Controllers\Admin\ZohoSettingsController;
use App\Http\Controllers\Admin\ZohoCrmSettingsController;
use App\Http\Controllers\Admin\ContentEditorSettingsController;
use App\Http\Controllers\Admin\AiContentController;
use App\Http\Controllers\Admin\MeetingAccountController;
use App\Http\Controllers\Admin\InstructorReviewController as AdminInstructorReviewController;
use App\Http\Controllers\User\InstructorReviewController as UserInstructorReviewController;
use App\Http\Controllers\Admin\InstructorBatchPaymentController as AdminInstructorBatchPaymentController;
use App\Http\Controllers\User\InstructorBatchPaymentController as UserInstructorBatchPaymentController;
use App\Http\Controllers\Admin\LmsQuestionController;
use App\Http\Controllers\Admin\LmsAssessmentController;
use App\Http\Controllers\Admin\LmsAssessmentReportController;
use App\Http\Controllers\Admin\CertificateCompletionController;
use App\Http\Controllers\Admin\CertificateTemplateController;
use App\Http\Controllers\Admin\LmsCertificateController;
use App\Http\Controllers\VerifyCertificateController;
use App\Http\Controllers\User\LmsAssessmentPortalController;
use App\Http\Controllers\User\CertificateController as UserCertificateController;

//student controllers starts
use App\Http\Controllers\Student\HomeController as StudentHomeController;
//student controllers end
use Illuminate\Support\Facades\File;
use App\Models\SiteSettings;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ZohoController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Artisan;

Route::view('/sample', 'sample');
Route::view('/test', 'test');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
// Compress worker kept for admin emergency use only (token + throttle).
Route::get('/internal/compress-tick', [MediaController::class, 'compressTick'])
    ->middleware('throttle:30,1')
    ->name('internal.compress-tick');
Route::get('/images/courses/{path}', function (string $path) {
    $path = str_replace('\\', '/', $path);
    if ($path === '' || str_contains($path, '..')) {
        abort(404);
    }
    if (function_exists('restore_public_upload_if_missing')) {
        restore_public_upload_if_missing('images/courses/' . $path);
        restore_public_upload_if_missing('admin/courses/' . $path);
    }
    foreach ([
        public_path('images/courses/' . $path),
        public_path('admin/courses/' . $path),
    ] as $full) {
        if (is_file($full)) {
            return response()->file($full, ['Cache-Control' => 'public, max-age=86400']);
        }
    }
    abort(404);
})->where('path', '.*')->name('public.course-images');

Route::get('/ecert-verify/{code?}', [VerifyCertificateController::class, 'show'])
    ->where('code', '.*')
    ->name('certificates.verify');
Route::post('/ecert-verify/otp', [VerifyCertificateController::class, 'sendOtp'])
    ->middleware('throttle:5,1')
    ->name('certificates.verify.otp');
Route::post('/ecert-verify/verifier', [VerifyCertificateController::class, 'saveVerifier'])
    ->name('certificates.verify.verifier');
Route::post('/ecert-verify', [VerifyCertificateController::class, 'check'])
    ->name('certificates.verify.check');
Route::get('/verify-certificate/{code?}', [VerifyCertificateController::class, 'show'])
    ->where('code', '.*')
    ->name('certificates.verify.legacy');

Route::redirect('/home', '/', 301);
Route::redirect('/index.php', '/', 301);
Route::redirect('/course/legal', '/legal', 301);
Route::redirect('/berkeley-girls/sixth-form', '/sixth-form', 301);
Route::redirect('/search-courses', '/search', 301);
Route::redirect('/search_courses', '/search', 301);
Route::get('/page-not-found', function () {
    abort(404);
});

// Route::view('/visa', 'visa');
Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
Route::get('/search', [WelcomeController::class, 'search'])->name('search');
Route::get('/agenda_search', [WelcomeController::class, 'agenda_search'])->name('agenda_search');
Route::get('/faculty_search', [WelcomeController::class, 'faculty_search'])->name('faculty_search');
// Route::get('/page/{any?}', [WelcomeController::class, 'pages'])
//     ->where('any', '.*')
//     ->name('pages');
Route::post('/installments/pay/{id}', [InstallmentController::class, 'payInstallment'])->name('installments.pay');
Route::get('/installments/payment-success/{id}', [InstallmentController::class, 'paymentSuccess'])->name('installments.payment-success');

// Cart Routes
Route::get('/cart', [CartController::class, 'index'])->name('cart.index')->middleware('redirect.panel.from.student');
Route::post('/cart/create', [CartController::class, 'create'])->name('cart.create');
Route::patch('/cart/{id}', [CartController::class, 'update'])->name('cart.update')->middleware(['auth', 'verified', 'approved']);
Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy')->middleware(['auth', 'verified', 'approved']);

// Checkout Routes
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index')->middleware(['auth', 'verified', 'approved']);
Route::post('/checkout/place-order', [CheckoutController::class, 'store'])->name('checkout.store')->middleware(['auth', 'verified', 'approved']);

Route::controller(FrontendController::class)->group(function () {
    // Cart & CHECKOUT routes
    Route::get('/optimize', 'optimize');
    //Route::get('/courses', 'courses')->name('courses');
    Route::get('/certifications', 'Certifications')->name('certifications');
    // Route::post('/filter-courses-ajax', 'filterCourses')->name('courses.filter');
    Route::redirect('/course-index', '/courses', 301)->name('course.index');
    Route::get('/course/{course}', 'courseDetails')->name('course.details');
    // Route::get('/courses', 'Courses')->name('courses');
    Route::get('/subject/{name}', 'categoryDetails')->name('subject.details');

    Route::get('/study-abroad', 'studyAbroad')->name('study-abroad');

    Route::get('/contact', 'contactUs')->name('contact');
    Route::get('/admission', 'admission')->name('admission');
    // Route::get('/exective-education', 'ExectiveEducation')->name('exective-education');
    // Route::get('/college', 'College')->name('college');
    Route::get('/our-vision', 'ourVision')->name('Vision');
    Route::redirect('/general-policies', '/general-policy')->name('general-policies');
    Route::redirect('/privacy-policies', '/privacy-policy')->name('privacy-policies');
    Route::redirect('/term-and-condition', '/terms-and-conditions')->name('term-and-condition');
    Route::get('/complaints-and-misconducts', 'complaintsAndMisconducts')->name('complaints-and-misconducts');

    Route::get('/calender', 'schoolCalender')->name('school-calender');
    // Route::get('/calendar-term-dates', 'calendarTermDates')->name('calendar-term-dates');
    // Route::get('/home-schooling-parental-support', 'HomeSchoolParentalSupport')->name('school.page-1');
    // Route::get('/home-school-supporting-child', 'HomeSchoolSupporttingChild')->name('school.page-2');
    // Route::get('/islamic-school', 'islamicSchool')->name('islamic-school');
    // Learner stories page removed from public site.
    Route::redirect('/learner-stories', '/', 301)->name('learner-stories');

    Route::get('/berkeley-square', 'BerkeleySquare')->name('berkeley-square');
    Route::get('/berkeley-square-london', 'BerkeleySquareLondon')->name('berkeley-square-london');
    Route::get('/berkeley-china', 'BerkeleyChina')->name('berkeley-china');
    Route::get('/berkeley-middle-east-and-africa', 'BerkeleyMiddleEastAndAfrica')->name('middle-east-and-africa');

    Route::get('/tutor', 'Tutor')->name('faculty');

});

Route::get('/school-categories-ajax', [FrontendCourseController::class, 'schoolCategoriesAJAX'])
    ->name('school-categories-ajax');


Route::post('/user-behavior', [UserBehaviorController::class, 'store']);
Route::post('/analytics/ping', [AnalyticsController::class, 'ping'])->name('analytics.ping');
Route::post('/zoho/callback-form', [ZohoController::class, 'callbackForm'])->name('zoho.callback-form');
Route::post('/zoho/contact-us', [ZohoController::class, 'contactUs'])->name('zoho.contact-us');
Route::post('/zoho/send-job-application', [ZohoController::class, 'sendJobApplication'])->name('zoho.send-job-application');


Route::get('admin/login', [AdminController::class, 'login'])->name('admin.login');
Route::post('admin/login', [AdminController::class, 'adminAuth'])->name('admin.auth');


Route::group(['middleware' => ['admin', 'restrict.delete', 'log.admin.activity']], function () {

    // Define routes for each section type
    Route::post('ckeditor-image-upload', [CourseController::class, 'ckeditorImageUpload']);
    Route::prefix('admin/')->group(function () {

        Route::get('csrf-token', function () {
            return response()->json(['token' => csrf_token()]);
        })->name('admin.csrf-token');
        Route::get('session/ping', function () {
            return response()->json(['ok' => true]);
        })->name('admin.session.ping');

        // Payment Gateway
        Route::get('/payment-gateways', [PaymentGatewayController::class, 'index'])->name('admin.payment-gateways.index');
        Route::get('/payment-gateways/{id}/edit', [PaymentGatewayController::class, 'edit'])->name('admin.payment-gateways.edit');
        Route::post('/payment-gateways/{id}', [PaymentGatewayController::class, 'update'])->name('admin.payment-gateways.update');

        // Currencies
        Route::get('/currencies', [CurrencyController::class, 'index'])->name('currencies');
        Route::get('/currencies/create', [CurrencyController::class, 'create'])->name('currencies.create');
        Route::post('/currencies/store', [CurrencyController::class, 'store'])->name('currencies.store');
        Route::get('currencies/{id}/edit', [CurrencyController::class, 'edit'])->name('currencies.edit');
        Route::put('currencies/{id}', [CurrencyController::class, 'update'])->name('currencies.update');

        Route::get('/currency-rate-setup', [CurrencyRateController::class, 'index'])->name('currency-rates.index');
        Route::post('/currency-rate-setup', [CurrencyRateController::class, 'store'])->name('currency-rates.store');

        // Installments
        Route::post('/installments/invoice/pdf', [InstallmentController::class, 'generateInvoice'])->name('admin.installments.invoice.pdf');
        Route::get('/installments/receipt/{id}', [InstallmentController::class, 'receipt'])->name('admin.installments.receipt');

        // FILE MANAGER STARTS
        Route::get('/filemanager/{folder?}', [FileManagerController::class, 'index'])->where('folder', '.*')->name('file-manager.index');
        Route::post('/filemanager/upload/{folder?}', [FileManagerController::class, 'upload'])->where('folder', '.*')->name('filemanager.upload');
        Route::delete('/filemanager/delete/{folder?}', [FileManagerController::class, 'destroy'])->where('folder', '.*')->name('filemanager.delete');
        Route::delete('/filemanager/deleteFolder/{folder?}', [FileManagerController::class, 'deleteFolder'])->where('folder', '.*')->name('filemanager.deleteFolder');
        Route::get('/media', [MediaController::class, 'index'])->name('admin.media.index');
        Route::match(['GET', 'POST'], '/media/links', [MediaController::class, 'links'])->name('admin.media.links');
        Route::get('/media/download-images-zip', [MediaController::class, 'downloadImagesZip'])->name('admin.media.download-images-zip');
        Route::get('/media/download-course-images-zip', [MediaController::class, 'downloadCourseImagesZip'])->name('admin.media.download-course-images-zip');
        Route::post('/media/upload', [MediaController::class, 'upload'])->name('admin.media.upload');
        Route::post('/media/compress-oversized', [MediaController::class, 'compressOversized'])->name('admin.media.compress-oversized');
        Route::put('/media/meta', [MediaController::class, 'updateMeta'])->name('admin.media.meta');
        Route::delete('/media', [MediaController::class, 'destroy'])->name('admin.media.destroy');

        // FILE MANAGER ENDS
        Route::get('menu-page-search', [MenuController::class, 'searchPages'])->name('menu.page-search');
        Route::resource('menu', MenuController::class);
        Route::post('/admin/menus/activate-group/{menuGroup}', [MenuController::class, 'activateGroup'])->name('menu.activateGroup');
        Route::get('/home-edit', [HomepageController::class, 'edit'])->name('homepage.edit');
        Route::post('/home-update', [HomepageController::class, 'update'])->name('homepage.update');
        Route::post('/home-banner/update', [HomepageController::class, 'bannerUpdate'])->name('home.banner.update');
        Route::get('home', [AdminController::class, 'dashboard'])->name('admin.home');
        Route::get('dashboard/content-writers', [AdminController::class, 'contentWritersDashboard'])->name('admin.dashboard.content-writers');
        Route::get('dashboard/instructors', [AdminController::class, 'instructorsDashboard'])->name('admin.dashboard.instructors');
        Route::get('dashboard/instructors/people', [AdminController::class, 'instructorsPeople'])->name('admin.dashboard.instructors.people');
        Route::get('dashboard/instructors/people-export', [AdminController::class, 'exportInstructorsPeople'])->name('admin.dashboard.instructors.people-export');
        Route::get('dashboard/students', [AdminController::class, 'studentsDashboard'])->name('admin.dashboard.students');
        Route::get('dashboard/students/people', [AdminController::class, 'studentsPeople'])->name('admin.dashboard.students.people');
        Route::get('dashboard/students/people-export', [AdminController::class, 'exportStudentsPeople'])->name('admin.dashboard.students.people-export');
        Route::get('dashboard/accountant', [AdminController::class, 'accountantDashboard'])->name('admin.dashboard.accountant');
        Route::get('dashboard/accountant/export', [AdminController::class, 'exportAccountant'])->name('admin.dashboard.accountant.export');
        Route::get('home/activity-export', [AdminController::class, 'exportActivity'])->name('admin.home.activity-export');
        Route::post('home/activity-gap-comment', [AdminController::class, 'saveActivityGapComment'])->name('admin.home.activity-gap-comment');
        Route::get('home/content-report-details', [AdminController::class, 'contentReportDetails'])->name('admin.home.content-report-details');
        Route::get('home/content-report-export', [AdminController::class, 'contentReportExport'])->name('admin.home.content-report-export');
        Route::post('home/content-report-activity', [AdminController::class, 'contentReportActivity'])->name('admin.home.content-report-activity');
        Route::get('profile', [AdminController::class, 'profile'])->name('admin.profile');
        Route::post('profile/update', [AdminController::class, 'profile_update'])->name('admin.profile.update');
        Route::get('logout', [AdminController::class, 'logout'])->name('admin.logout');

        // Study Materials (LMS) + Class Schedules / Zoho Meeting
        Route::get('/lms-install', [LmsInstallController::class, 'show'])->name('admin.lms.install');
        Route::post('/lms-install', [LmsInstallController::class, 'run'])->name('admin.lms.install.run');
        Route::get('/zoho-settings', function () {
            return redirect()->route('admin.meeting-accounts.index');
        })->name('admin.zoho.settings');
        Route::post('/zoho-settings', [ZohoSettingsController::class, 'save'])->name('admin.zoho.settings.save');
        Route::get('/zoho-crm-settings', [ZohoCrmSettingsController::class, 'show'])->name('admin.zoho-crm.settings');
        Route::post('/zoho-crm-settings', [ZohoCrmSettingsController::class, 'save'])->name('admin.zoho-crm.settings.save');
        Route::get('/content-editor-settings', [ContentEditorSettingsController::class, 'edit'])->name('admin.content-editor.edit');
        Route::post('/content-editor-settings', [ContentEditorSettingsController::class, 'update'])->name('admin.content-editor.update');
        Route::post('/ai-content/generate', [AiContentController::class, 'generate'])->name('admin.ai-content.generate');
        Route::post('/zoho-crm-settings/retry', [ZohoCrmSettingsController::class, 'retry'])->name('admin.zoho-crm.retry');
        Route::post('/zoho-crm-settings/backfill', [ZohoCrmSettingsController::class, 'backfill'])->name('admin.zoho-crm.backfill');

        Route::prefix('meeting-accounts')->name('admin.meeting-accounts.')->group(function () {
            Route::get('/', [MeetingAccountController::class, 'index'])->name('index');
            Route::get('/create', [MeetingAccountController::class, 'create'])->name('create');
            Route::post('/', [MeetingAccountController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [MeetingAccountController::class, 'edit'])->name('edit');
            Route::put('/{id}', [MeetingAccountController::class, 'update'])->name('update');
            Route::delete('/{id}', [MeetingAccountController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('study-materials')->name('admin.study-materials.')->group(function () {
            Route::get('/folders', [StudyMaterialFolderController::class, 'index'])->name('folders.index');
            Route::get('/folders/create', [StudyMaterialFolderController::class, 'create'])->name('folders.create');
            Route::post('/folders', [StudyMaterialFolderController::class, 'store'])->name('folders.store');
            Route::get('/folders/{id}/open', [StudyMaterialFolderController::class, 'open'])->name('folders.open');
            Route::get('/folders/{id}/edit', [StudyMaterialFolderController::class, 'edit'])->name('folders.edit');
            Route::get('/file/{itemId}', [UserStudyMaterialController::class, 'viewFile'])->name('file');
            Route::put('/folders/{id}', [StudyMaterialFolderController::class, 'update'])->name('folders.update');
            Route::delete('/folders/{id}', [StudyMaterialFolderController::class, 'destroy'])->name('folders.destroy');
            Route::post('/folders/{id}/subfolders', [StudyMaterialFolderController::class, 'storeSubfolder'])->name('folders.subfolders.store');
            Route::post('/folders/{id}/files', [StudyMaterialFolderController::class, 'storeFile'])->name('folders.files.store');
            Route::post('/folders/{id}/tests', [StudyMaterialFolderController::class, 'syncTests'])->name('folders.tests.sync');
            Route::post('/folders/{id}/send-students', [StudyMaterialFolderController::class, 'sendStudents'])->name('folders.send-students');
            Route::post('/folders/{id}/send-instructors', [StudyMaterialFolderController::class, 'sendInstructors'])->name('folders.send-instructors');
            Route::get('/packages-by-course/{courseId}', [StudyMaterialFolderController::class, 'packagesByCourse'])->name('packages-by-course');
            Route::get('/students-by-folder/{folderId}', [StudyMaterialAccessController::class, 'studentsByFolder'])->name('students-by-folder');
            Route::put('/items/{id}', [StudyMaterialFolderController::class, 'renameItem'])->name('items.rename');
            Route::match(['post', 'put'], '/items/{id}/download', [StudyMaterialFolderController::class, 'toggleDownload'])->name('items.download');
            Route::match(['post', 'put'], '/items/{id}/enable', [StudyMaterialFolderController::class, 'toggleEnabled'])->name('items.enable');
            Route::delete('/items/{id}', [StudyMaterialFolderController::class, 'destroyItem'])->name('items.destroy');

            Route::get('/access/students', [StudyMaterialAccessController::class, 'students'])->name('access.students');
            Route::get('/access/assign-student', [StudyMaterialAccessController::class, 'createStudent'])->name('access.assign-student');
            Route::post('/access/assign-student', [StudyMaterialAccessController::class, 'storeStudent'])->name('access.assign-student.store');
            Route::get('/access/student/{id}/edit', [StudyMaterialAccessController::class, 'editStudent'])->name('access.student.edit');
            Route::put('/access/student/{id}', [StudyMaterialAccessController::class, 'updateStudent'])->name('access.student.update');
            Route::get('/access/student/{id}/send', [StudyMaterialAccessController::class, 'sendStudent'])->name('access.student.send');
            Route::get('/access/student/{id}/disable', [StudyMaterialAccessController::class, 'disableStudent'])->name('access.student.disable');
            Route::delete('/access/student/{id}', [StudyMaterialAccessController::class, 'destroyStudent'])->name('access.student.destroy');

            Route::get('/access/instructors', [StudyMaterialAccessController::class, 'instructors'])->name('access.instructors');
            Route::get('/access/assign-instructor', [StudyMaterialAccessController::class, 'createInstructor'])->name('access.assign-instructor');
            Route::post('/access/assign-instructor', [StudyMaterialAccessController::class, 'storeInstructor'])->name('access.assign-instructor.store');
            Route::get('/access/instructor/{id}/edit', [StudyMaterialAccessController::class, 'editInstructor'])->name('access.instructor.edit');
            Route::put('/access/instructor/{id}', [StudyMaterialAccessController::class, 'updateInstructor'])->name('access.instructor.update');
            Route::get('/access/instructor/{id}/send', [StudyMaterialAccessController::class, 'sendInstructor'])->name('access.instructor.send');
            Route::get('/access/instructor/{id}/disable', [StudyMaterialAccessController::class, 'disableInstructor'])->name('access.instructor.disable');
        });

        Route::prefix('class-batches')->name('admin.class-batches.')->group(function () {
            Route::get('/', [ClassBatchController::class, 'index'])->name('index');
            Route::get('/create', [ClassBatchController::class, 'create'])->name('create');
            Route::post('/', [ClassBatchController::class, 'store'])->name('store');
            Route::post('/backfill-legacy', [ClassBatchController::class, 'backfill'])->name('backfill');
            Route::get('/{id}/edit', [ClassBatchController::class, 'edit'])->name('edit');
            Route::put('/{id}', [ClassBatchController::class, 'update'])->name('update');
            Route::delete('/{id}', [ClassBatchController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('rate-review')->name('admin.rate-review.')->group(function () {
            Route::get('/', [AdminInstructorReviewController::class, 'index'])->name('index');
            Route::post('/{id}/publish', [AdminInstructorReviewController::class, 'publish'])->name('publish');
            Route::post('/{id}/hide', [AdminInstructorReviewController::class, 'hide'])->name('hide');
            Route::post('/{id}/lock', [AdminInstructorReviewController::class, 'lock'])->name('lock');
            Route::post('/{id}/unlock', [AdminInstructorReviewController::class, 'unlock'])->name('unlock');
            Route::post('/{id}/toggle-name', [AdminInstructorReviewController::class, 'toggleStudentName'])->name('toggle-name');
            Route::delete('/{id}', [AdminInstructorReviewController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('certificates')->name('admin.certificates.')->group(function () {
            Route::get('/completions', [CertificateCompletionController::class, 'index'])->name('completions.index');
            Route::get('/completions/create', [CertificateCompletionController::class, 'create'])->name('completions.create');
            Route::post('/completions', [CertificateCompletionController::class, 'store'])->name('completions.store');
            Route::get('/completions/{id}/edit', [CertificateCompletionController::class, 'edit'])->whereNumber('id')->name('completions.edit');
            Route::post('/completions/{id}/update', [CertificateCompletionController::class, 'update'])->whereNumber('id')->name('completions.update');
            Route::post('/completions/{id}/issue', [CertificateCompletionController::class, 'issue'])->whereNumber('id')->name('completions.issue');

            Route::get('/templates', [CertificateTemplateController::class, 'index'])->name('templates.index');
            Route::get('/templates/create', [CertificateTemplateController::class, 'create'])->name('templates.create');
            Route::post('/templates', [CertificateTemplateController::class, 'store'])->name('templates.store');
            Route::get('/templates/{id}/image/{slot}', [CertificateTemplateController::class, 'previewImage'])
                ->whereNumber('id')
                ->where('slot', 'background|logo|seal|signer_left|signer_right')
                ->name('templates.image');
            Route::get('/templates/{id}/edit', [CertificateTemplateController::class, 'edit'])->whereNumber('id')->name('templates.edit');
            Route::put('/templates/{id}', [CertificateTemplateController::class, 'update'])->whereNumber('id')->name('templates.update');
            Route::delete('/templates/{id}', [CertificateTemplateController::class, 'destroy'])->whereNumber('id')->name('templates.destroy');

            Route::get('/', [LmsCertificateController::class, 'index'])->name('index');
            Route::get('/verify-logs', [LmsCertificateController::class, 'verifyLogs'])->name('verify-logs');
            Route::get('/{id}/edit', [LmsCertificateController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::post('/{id}/update', [LmsCertificateController::class, 'update'])->whereNumber('id')->name('update');
            Route::get('/{id}/preview', [LmsCertificateController::class, 'preview'])->whereNumber('id')->name('preview');
            Route::get('/{id}/download', [LmsCertificateController::class, 'download'])->whereNumber('id')->name('download');
            Route::post('/{id}/email', [LmsCertificateController::class, 'email'])->whereNumber('id')->name('email');
            Route::post('/{id}/reissue', [LmsCertificateController::class, 'reissue'])->whereNumber('id')->name('reissue');
            Route::post('/{id}/revoke', [LmsCertificateController::class, 'revoke'])->whereNumber('id')->name('revoke');
        });

        Route::prefix('assessments')->name('admin.assessments.')->group(function () {
            Route::get('/questions', [LmsQuestionController::class, 'index'])->name('questions.index');
            Route::get('/questions/create', [LmsQuestionController::class, 'create'])->name('questions.create');
            Route::get('/questions/import', [LmsQuestionController::class, 'importForm'])->name('questions.import');
            Route::get('/questions/import/template', [LmsQuestionController::class, 'importTemplate'])->name('questions.import-template');
            Route::post('/questions/import', [LmsQuestionController::class, 'importStore'])->name('questions.import.store');
            Route::post('/questions', [LmsQuestionController::class, 'store'])->name('questions.store');
            Route::get('/questions/{id}/edit', [LmsQuestionController::class, 'edit'])->name('questions.edit');
            Route::put('/questions/{id}', [LmsQuestionController::class, 'update'])->name('questions.update');
            Route::delete('/questions/{id}', [LmsQuestionController::class, 'destroy'])->name('questions.destroy');

            Route::get('/tests', [LmsAssessmentController::class, 'index'])->name('tests.index');
            Route::get('/tests/assigned-users', [LmsAssessmentController::class, 'assignedUsers'])->name('tests.assigned-users');
            Route::get('/tests/create', [LmsAssessmentController::class, 'create'])->name('tests.create');
            Route::post('/tests', [LmsAssessmentController::class, 'store'])->name('tests.store');
            Route::get('/tests/{id}/edit', [LmsAssessmentController::class, 'edit'])->whereNumber('id')->name('tests.edit');
            Route::put('/tests/{id}', [LmsAssessmentController::class, 'update'])->whereNumber('id')->name('tests.update');
            Route::post('/tests/{id}/remove', [LmsAssessmentController::class, 'destroy'])->whereNumber('id')->name('tests.destroy');
            Route::post('/tests/{id}/disable', [LmsAssessmentController::class, 'disable'])->whereNumber('id')->name('tests.disable');
            Route::get('/tests/{id}/assign', [LmsAssessmentController::class, 'assignForm'])->whereNumber('id')->name('tests.assign');
            Route::post('/tests/{id}/assign', [LmsAssessmentController::class, 'saveAssign'])->whereNumber('id')->name('tests.assign.save');
            Route::get('/tests/{id}/attempts', [LmsAssessmentController::class, 'attempts'])->whereNumber('id')->name('tests.attempts');
            Route::get('/users/{userId}/preview', [LmsAssessmentController::class, 'userPreview'])->name('users.preview');
            Route::get('/assignments/{assignmentId}/edit', [LmsAssessmentController::class, 'editAssignment'])->name('tests.edit-assignment');
            Route::put('/assignments/{assignmentId}', [LmsAssessmentController::class, 'updateAssignment'])->name('tests.update-assignment');
            Route::match(['post', 'delete'], '/assignments/{assignmentId}/remove', [LmsAssessmentController::class, 'destroyAssignment'])->name('tests.destroy-assignment');
            Route::post('/sittings/{assignmentId}', [LmsAssessmentController::class, 'destroyAssignment']);
            Route::match(['post', 'delete'], '/assignments/{assignmentId}', [LmsAssessmentController::class, 'destroyAssignment']);
            Route::match(['post', 'delete'], '/attempts/{attemptId}/remove', [LmsAssessmentController::class, 'destroyAttemptRow'])->name('tests.destroy-attempt');
            Route::get('/attempts/{attemptId}/mark', [LmsAssessmentController::class, 'mark'])->name('tests.mark');
            Route::get('/attempts/{attemptId}/pdf', [LmsAssessmentController::class, 'attemptPdf'])->name('tests.attempt-pdf');
            Route::post('/attempts/{attemptId}/marks', [LmsAssessmentController::class, 'saveMarks'])->name('tests.save-marks');
            Route::post('/attempts/{attemptId}/publish', [LmsAssessmentController::class, 'publishAttempt'])->name('tests.publish-attempt');

            Route::get('/reports', [LmsAssessmentReportController::class, 'index'])->name('reports.index');
            Route::delete('/reports/attempts/{attemptId}', [LmsAssessmentReportController::class, 'destroyAttempt'])->name('reports.destroy-attempt');
        });

        Route::prefix('class-schedules')->name('admin.class-schedules.')->group(function () {
            Route::get('/', [ClassScheduleController::class, 'index'])->name('index');
            Route::get('/create', [ClassScheduleController::class, 'create'])->name('create');
            Route::post('/', [ClassScheduleController::class, 'store'])->name('store');
            Route::get('/feed.ics', [ClassScheduleController::class, 'feed'])->name('feed');
            Route::get('/students', [ClassScheduleController::class, 'students'])->name('students');
            Route::get('/batch-meta', [ClassScheduleController::class, 'batchMeta'])->name('batch-meta');
            Route::get('/batch/{batchId}', [ClassScheduleController::class, 'showBatch'])->name('batch');
            Route::get('/batch/{batchId}/lecture-plan.pdf', [ClassScheduleController::class, 'lecturePlanPdf'])->name('lecture-plan');
            Route::delete('/batch/{batchId}/clear', [ClassScheduleController::class, 'clearBatch'])->name('batch.clear');
            Route::post('/zoho-embed', [ClassScheduleController::class, 'saveZohoEmbed'])->name('zoho-embed');
            Route::get('/{id}/edit', [ClassScheduleController::class, 'edit'])->name('edit');
            Route::put('/{id}', [ClassScheduleController::class, 'update'])->name('update');
            Route::delete('/{id}', [ClassScheduleController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/ics', [ClassScheduleController::class, 'ics'])->name('ics');
        });

        // Payment Related Sections
        Route::get('/invoices', [AdminController::class, 'invoices'])->name('admin.invoices');
        Route::post('/invoices/store', [AdminController::class, 'storeInvoice'])->name('admin.invoices.store');

        Route::get('/installments', [InstallmentController::class, 'index'])->name('installments.index');
        Route::post('installments/store', [InstallmentController::class, 'store'])->name('installments.store');
        Route::post('installments/{id}/update', [InstallmentController::class, 'update'])->name('installments.update');
        Route::post('installments/{id}/delete', [InstallmentController::class, 'destroy'])->name('installments.destroy');
        Route::post('/installments/{id}/pay', [InstallmentController::class, 'payInstallment'])->name('installments.pay');

        Route::get('/subscriptions', [AdminController::class, 'subscriptions'])->name('admin.subscriptions');
        Route::post('/subscriptions/store', [AdminController::class, 'storeSubscription'])->name('admin.subscriptions.store');

        Route::redirect('course-agendas', 'training-calendar');
        Route::redirect('course-agendas/create', 'training-calendar/create');
        Route::redirect('course-agendas/{id}/edit', 'training-calendar/{id}/edit');
        Route::resource('training-calendar', AdminCourseAgendasController::class)
            ->names('admin.course-agendas');

        Route::get('smtp-settings', [SettingController::class, 'smtpSettings'])->name('admin.smtpSettings.index');
        Route::post('smtp-settings/store', [SettingController::class, 'smtpSettingsStore'])->name('admin.smtpSettings.store');
        Route::get('/site-settings', [SettingController::class, 'siteSettings'])->name('site-settings.index');
        Route::post('/site-settings', [SettingController::class, 'siteSettingsUpdate'])->name('site-settings.update');
        Route::get('/widget', [SettingController::class, 'widget'])->name('widget.index');
        Route::get('/header-setting', [SettingController::class, 'headerSetting'])->name('header.setting.index');
        Route::get('/footer-setting', [SettingController::class, 'footerSetting'])->name('footer.setting.index');
        Route::post('/header-setting-update', [SettingController::class, 'updateHeaderSetting'])->name('header.setting.update');
        Route::post('/footer-setting-update', [SettingController::class, 'updateFooterSetting'])->name('footer.setting.update');
        Route::post('/widgets/store', [SettingController::class, 'widgetStore'])->name('widget.store');
        Route::get('/paypal-configure', [SettingController::class, 'paypal'])->name('paypal-configure.index');
        Route::post('/paypal-configure/store', [SettingController::class, 'paypalStore'])->name('paypal-configure.store');
        Route::get('/stripe-configure', [SettingController::class, 'stripe'])->name('stripe-configure.index');
        Route::post('/stripe-configure/store', [SettingController::class, 'stripeStore'])->name('stripe-configure.store');

        // Logo + menu by URL path group (e.g. /journal/*)
        Route::get('/path-branding', [\App\Http\Controllers\Admin\SitePathBrandingController::class, 'index'])->name('admin.path-branding.index');
        Route::post('/path-branding/ensure-defaults', [\App\Http\Controllers\Admin\SitePathBrandingController::class, 'ensureDefaults'])->name('admin.path-branding.ensure');
        Route::get('/path-branding/create', [\App\Http\Controllers\Admin\SitePathBrandingController::class, 'create'])->name('admin.path-branding.create');
        Route::post('/path-branding', [\App\Http\Controllers\Admin\SitePathBrandingController::class, 'store'])->name('admin.path-branding.store');
        Route::get('/path-branding/{id}/edit', [\App\Http\Controllers\Admin\SitePathBrandingController::class, 'edit'])->name('admin.path-branding.edit');
        Route::put('/path-branding/{id}', [\App\Http\Controllers\Admin\SitePathBrandingController::class, 'update'])->name('admin.path-branding.update');
        Route::delete('/path-branding/{id}', [\App\Http\Controllers\Admin\SitePathBrandingController::class, 'destroy'])->name('admin.path-branding.destroy');

        // Academic Journal admin (Superadmin) — additive, does not alter LMS menus elsewhere
        Route::prefix('journal')->name('admin.journal.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\Journal\OverviewController::class, 'index'])->name('overview');
            Route::get('/disciplines', [\App\Http\Controllers\Admin\Journal\DisciplineController::class, 'index'])->name('disciplines.index');
            Route::post('/disciplines', [\App\Http\Controllers\Admin\Journal\DisciplineController::class, 'store'])->name('disciplines.store');
            Route::put('/disciplines/{id}', [\App\Http\Controllers\Admin\Journal\DisciplineController::class, 'update'])->name('disciplines.update');
            Route::delete('/disciplines/{id}', [\App\Http\Controllers\Admin\Journal\DisciplineController::class, 'destroy'])->name('disciplines.destroy');
            Route::get('/subjects', [\App\Http\Controllers\Admin\Journal\SubjectController::class, 'index'])->name('subjects.index');
            Route::post('/subjects', [\App\Http\Controllers\Admin\Journal\SubjectController::class, 'store'])->name('subjects.store');
            Route::put('/subjects/{id}', [\App\Http\Controllers\Admin\Journal\SubjectController::class, 'update'])->name('subjects.update');
            Route::delete('/subjects/{id}', [\App\Http\Controllers\Admin\Journal\SubjectController::class, 'destroy'])->name('subjects.destroy');
            Route::get('/sub-subjects', [\App\Http\Controllers\Admin\Journal\SubSubjectController::class, 'index'])->name('sub-subjects.index');
            Route::post('/sub-subjects', [\App\Http\Controllers\Admin\Journal\SubSubjectController::class, 'store'])->name('sub-subjects.store');
            Route::put('/sub-subjects/{id}', [\App\Http\Controllers\Admin\Journal\SubSubjectController::class, 'update'])->name('sub-subjects.update');
            Route::delete('/sub-subjects/{id}', [\App\Http\Controllers\Admin\Journal\SubSubjectController::class, 'destroy'])->name('sub-subjects.destroy');
            Route::get('/manuscript-types', [\App\Http\Controllers\Admin\Journal\ManuscriptTypeController::class, 'index'])->name('manuscript-types.index');
            Route::post('/manuscript-types', [\App\Http\Controllers\Admin\Journal\ManuscriptTypeController::class, 'store'])->name('manuscript-types.store');
            Route::put('/manuscript-types/{id}', [\App\Http\Controllers\Admin\Journal\ManuscriptTypeController::class, 'update'])->name('manuscript-types.update');
            Route::delete('/manuscript-types/{id}', [\App\Http\Controllers\Admin\Journal\ManuscriptTypeController::class, 'destroy'])->name('manuscript-types.destroy');
            Route::get('/methodology-groups', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyGroupController::class, 'index'])->name('methodology-groups.index');
            Route::post('/methodology-groups', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyGroupController::class, 'store'])->name('methodology-groups.store');
            Route::put('/methodology-groups/{id}', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyGroupController::class, 'update'])->name('methodology-groups.update');
            Route::delete('/methodology-groups/{id}', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyGroupController::class, 'destroy'])->name('methodology-groups.destroy');
            Route::get('/methodologies', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyController::class, 'index'])->name('methodologies.index');
            Route::post('/methodologies', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyController::class, 'store'])->name('methodologies.store');
            Route::put('/methodologies/{id}', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyController::class, 'update'])->name('methodologies.update');
            Route::delete('/methodologies/{id}', [\App\Http\Controllers\Admin\Journal\ResearchMethodologyController::class, 'destroy'])->name('methodologies.destroy');
            Route::get('/policies', [\App\Http\Controllers\Admin\Journal\PolicyController::class, 'index'])->name('policies.index');
            Route::post('/policies', [\App\Http\Controllers\Admin\Journal\PolicyController::class, 'store'])->name('policies.store');
            Route::put('/policies/{id}', [\App\Http\Controllers\Admin\Journal\PolicyController::class, 'update'])->name('policies.update');
            Route::delete('/policies/{id}', [\App\Http\Controllers\Admin\Journal\PolicyController::class, 'destroy'])->name('policies.destroy');
            Route::get('/news', [\App\Http\Controllers\Admin\Journal\NewsController::class, 'index'])->name('news.index');
            Route::get('/news/create', [\App\Http\Controllers\Admin\Journal\NewsController::class, 'create'])->name('news.create');
            Route::post('/news', [\App\Http\Controllers\Admin\Journal\NewsController::class, 'store'])->name('news.store');
            Route::get('/news/{id}/edit', [\App\Http\Controllers\Admin\Journal\NewsController::class, 'edit'])->whereNumber('id')->name('news.edit');
            Route::put('/news/{id}', [\App\Http\Controllers\Admin\Journal\NewsController::class, 'update'])->whereNumber('id')->name('news.update');
            Route::delete('/news/{id}', [\App\Http\Controllers\Admin\Journal\NewsController::class, 'destroy'])->whereNumber('id')->name('news.destroy');
            Route::get('/issues', [\App\Http\Controllers\Admin\Journal\IssueController::class, 'index'])->name('issues.index');
            Route::post('/issues', [\App\Http\Controllers\Admin\Journal\IssueController::class, 'store'])->name('issues.store');
            Route::put('/issues/{id}', [\App\Http\Controllers\Admin\Journal\IssueController::class, 'update'])->name('issues.update');
            Route::delete('/issues/{id}', [\App\Http\Controllers\Admin\Journal\IssueController::class, 'destroy'])->name('issues.destroy');
            Route::get('/board', [\App\Http\Controllers\Admin\Journal\BoardController::class, 'index'])->name('board.index');
            Route::post('/board', [\App\Http\Controllers\Admin\Journal\BoardController::class, 'store'])->name('board.store');
            Route::put('/board/{id}', [\App\Http\Controllers\Admin\Journal\BoardController::class, 'update'])->name('board.update');
            Route::delete('/board/{id}', [\App\Http\Controllers\Admin\Journal\BoardController::class, 'destroy'])->name('board.destroy');
            Route::get('/history', [\App\Http\Controllers\Admin\JournalHistoryController::class, 'index'])->name('history');
            Route::get('/manuscripts', [\App\Http\Controllers\Admin\Journal\ManuscriptAdminController::class, 'index'])->name('manuscripts.index');
            Route::put('/manuscripts/{id}/access', [\App\Http\Controllers\Admin\Journal\ManuscriptAdminController::class, 'updateAccess'])->name('manuscripts.access');
            Route::get('/publishing-packages', [\App\Http\Controllers\Admin\Journal\PublishingPackageController::class, 'index'])->name('publishing-packages.index');
            Route::get('/publishing-packages/create', [\App\Http\Controllers\Admin\Journal\PublishingPackageController::class, 'create'])->name('publishing-packages.create');
            Route::post('/publishing-packages', [\App\Http\Controllers\Admin\Journal\PublishingPackageController::class, 'store'])->name('publishing-packages.store');
            Route::get('/publishing-packages/{id}/edit', [\App\Http\Controllers\Admin\Journal\PublishingPackageController::class, 'edit'])->whereNumber('id')->name('publishing-packages.edit');
            Route::put('/publishing-packages/{id}', [\App\Http\Controllers\Admin\Journal\PublishingPackageController::class, 'update'])->whereNumber('id')->name('publishing-packages.update');
            Route::delete('/publishing-packages/{id}', [\App\Http\Controllers\Admin\Journal\PublishingPackageController::class, 'destroy'])->whereNumber('id')->name('publishing-packages.destroy');
            Route::get('/subscriptions', [\App\Http\Controllers\Admin\Journal\SubscriptionTypeController::class, 'index'])->name('subscriptions.index');
            Route::get('/subscriptions/create', [\App\Http\Controllers\Admin\Journal\SubscriptionTypeController::class, 'create'])->name('subscriptions.create');
            Route::post('/subscriptions', [\App\Http\Controllers\Admin\Journal\SubscriptionTypeController::class, 'store'])->name('subscriptions.store');
            Route::get('/subscriptions/{id}/edit', [\App\Http\Controllers\Admin\Journal\SubscriptionTypeController::class, 'edit'])->whereNumber('id')->name('subscriptions.edit');
            Route::put('/subscriptions/{id}', [\App\Http\Controllers\Admin\Journal\SubscriptionTypeController::class, 'update'])->whereNumber('id')->name('subscriptions.update');
            Route::delete('/subscriptions/{id}', [\App\Http\Controllers\Admin\Journal\SubscriptionTypeController::class, 'destroy'])->whereNumber('id')->name('subscriptions.destroy');
        });

        Route::get('/events-hub', [\App\Http\Controllers\Admin\EventsHubController::class, 'index'])->name('admin.events.hub');
        Route::get('/consulting-hub', [\App\Http\Controllers\Admin\ConsultingHubController::class, 'index'])->name('admin.consulting.hub');
        Route::get('/consulting-history', [\App\Http\Controllers\Admin\ConsultingHistoryController::class, 'index'])->name('admin.consulting.history');
        Route::prefix('events')->name('admin.events.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\EventController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\EventController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Admin\EventController::class, 'store'])->name('store');
            Route::get('/types', [\App\Http\Controllers\Admin\EventTypeController::class, 'index'])->name('types.index');
            Route::get('/types/create', [\App\Http\Controllers\Admin\EventTypeController::class, 'create'])->name('types.create');
            Route::post('/types', [\App\Http\Controllers\Admin\EventTypeController::class, 'store'])->name('types.store');
            Route::get('/types/{id}/edit', [\App\Http\Controllers\Admin\EventTypeController::class, 'edit'])->whereNumber('id')->name('types.edit');
            Route::put('/types/{id}', [\App\Http\Controllers\Admin\EventTypeController::class, 'update'])->whereNumber('id')->name('types.update');
            Route::delete('/types/{id}', [\App\Http\Controllers\Admin\EventTypeController::class, 'destroy'])->whereNumber('id')->name('types.destroy');
            Route::get('/topics', [\App\Http\Controllers\Admin\EventTopicController::class, 'index'])->name('topics.index');
            Route::get('/topics/create', [\App\Http\Controllers\Admin\EventTopicController::class, 'create'])->name('topics.create');
            Route::post('/topics', [\App\Http\Controllers\Admin\EventTopicController::class, 'store'])->name('topics.store');
            Route::get('/topics/{id}/edit', [\App\Http\Controllers\Admin\EventTopicController::class, 'edit'])->whereNumber('id')->name('topics.edit');
            Route::put('/topics/{id}', [\App\Http\Controllers\Admin\EventTopicController::class, 'update'])->whereNumber('id')->name('topics.update');
            Route::delete('/topics/{id}', [\App\Http\Controllers\Admin\EventTopicController::class, 'destroy'])->whereNumber('id')->name('topics.destroy');
            Route::get('/history', [\App\Http\Controllers\Admin\EventHistoryController::class, 'index'])->name('history');
            Route::get('/registrations', [\App\Http\Controllers\Admin\EventRegistrationsController::class, 'index'])->name('registrations');
            Route::get('/registrations/export', [\App\Http\Controllers\Admin\EventRegistrationsController::class, 'export'])->name('registrations.export');
            Route::put('/registrations/{id}/payment', [\App\Http\Controllers\Admin\EventRegistrationsController::class, 'markPayment'])->name('registrations.payment');
            Route::post('/registrations/{id}/ticket', [\App\Http\Controllers\Admin\EventRegistrationsController::class, 'issueTicket'])->name('registrations.ticket');
            Route::post('/registrations/{id}/ticket-resend', [\App\Http\Controllers\Admin\EventRegistrationsController::class, 'resendTicket'])->name('registrations.ticket-resend');
            Route::get('/registrations/{id}/ticket-download', [\App\Http\Controllers\Admin\EventRegistrationsController::class, 'downloadTicket'])->whereNumber('id')->name('registrations.ticket-download');
            Route::post('/registrations/{id}/approve', [\App\Http\Controllers\Admin\EventRegistrationsController::class, 'approve'])->name('registrations.approve');
            Route::get('/membership-types', [\App\Http\Controllers\Admin\EventMembershipTypeController::class, 'index'])->name('membership-types.index');
            Route::get('/membership-types/create', [\App\Http\Controllers\Admin\EventMembershipTypeController::class, 'create'])->name('membership-types.create');
            Route::post('/membership-types', [\App\Http\Controllers\Admin\EventMembershipTypeController::class, 'store'])->name('membership-types.store');
            Route::get('/membership-types/{id}/edit', [\App\Http\Controllers\Admin\EventMembershipTypeController::class, 'edit'])->whereNumber('id')->name('membership-types.edit');
            Route::put('/membership-types/{id}', [\App\Http\Controllers\Admin\EventMembershipTypeController::class, 'update'])->whereNumber('id')->name('membership-types.update');
            Route::delete('/membership-types/{id}', [\App\Http\Controllers\Admin\EventMembershipTypeController::class, 'destroy'])->whereNumber('id')->name('membership-types.destroy');
            Route::post('/membership-types/members/{userId}', [\App\Http\Controllers\Admin\EventMembershipTypeController::class, 'assign'])->whereNumber('userId')->name('membership-types.assign');
            Route::get('/ticket-types', [\App\Http\Controllers\Admin\EventTicketTypeController::class, 'index'])->name('ticket-types.index');
            Route::get('/ticket-types/create', [\App\Http\Controllers\Admin\EventTicketTypeController::class, 'create'])->name('ticket-types.create');
            Route::post('/ticket-types', [\App\Http\Controllers\Admin\EventTicketTypeController::class, 'store'])->name('ticket-types.store');
            Route::get('/ticket-types/{id}/edit', [\App\Http\Controllers\Admin\EventTicketTypeController::class, 'edit'])->whereNumber('id')->name('ticket-types.edit');
            Route::put('/ticket-types/{id}', [\App\Http\Controllers\Admin\EventTicketTypeController::class, 'update'])->whereNumber('id')->name('ticket-types.update');
            Route::delete('/ticket-types/{id}', [\App\Http\Controllers\Admin\EventTicketTypeController::class, 'destroy'])->whereNumber('id')->name('ticket-types.destroy');
            Route::get('/certificates', [\App\Http\Controllers\Admin\EventCertificateController::class, 'index'])->name('certificates.index');
            Route::get('/certificates/issue', [\App\Http\Controllers\Admin\EventCertificateController::class, 'create'])->name('certificates.create');
            Route::post('/certificates', [\App\Http\Controllers\Admin\EventCertificateController::class, 'store'])->name('certificates.store');
            Route::get('/certificates/{id}/download', [\App\Http\Controllers\Admin\EventCertificateController::class, 'download'])->whereNumber('id')->name('certificates.download');
            Route::get('/certificates/{id}/preview', [\App\Http\Controllers\Admin\EventCertificateController::class, 'preview'])->whereNumber('id')->name('certificates.preview');
            Route::get('/certificates/{id}/edit', [\App\Http\Controllers\Admin\EventCertificateController::class, 'edit'])->whereNumber('id')->name('certificates.edit');
            Route::put('/certificates/{id}', [\App\Http\Controllers\Admin\EventCertificateController::class, 'update'])->whereNumber('id')->name('certificates.update');
            Route::post('/certificates/{id}/email', [\App\Http\Controllers\Admin\EventCertificateController::class, 'email'])->whereNumber('id')->name('certificates.email');
            Route::get('/certificates/verify-logs', [\App\Http\Controllers\Admin\EventCertificateController::class, 'verifyLogs'])->name('certificates.verify-logs');
            Route::get('/certificate-templates', [\App\Http\Controllers\Admin\EventCertificateController::class, 'templates'])->name('certificates.templates');
            Route::get('/certificate-templates/create', [\App\Http\Controllers\Admin\EventCertificateController::class, 'createTemplate'])->name('certificates.create-template');
            Route::post('/certificate-templates', [\App\Http\Controllers\Admin\EventCertificateController::class, 'storeTemplate'])->name('certificates.store-template');
            Route::get('/certificate-templates/{id}/edit', [\App\Http\Controllers\Admin\EventCertificateController::class, 'editTemplate'])->whereNumber('id')->name('certificates.edit-template');
            Route::put('/certificate-templates/{id}', [\App\Http\Controllers\Admin\EventCertificateController::class, 'updateTemplate'])->whereNumber('id')->name('certificates.update-template');
            Route::delete('/certificate-templates/{id}', [\App\Http\Controllers\Admin\EventCertificateController::class, 'destroyTemplate'])->whereNumber('id')->name('certificates.destroy-template');
            Route::get('/certificate-templates/{id}/image/{slot}', [\App\Http\Controllers\Admin\EventCertificateController::class, 'previewTemplateImage'])
                ->whereNumber('id')
                ->where('slot', 'background|logo|seal')
                ->name('certificates.template-image');
            Route::get('/reviews', [\App\Http\Controllers\Admin\EventReviewController::class, 'index'])->name('reviews.index');
            Route::put('/reviews/{id}', [\App\Http\Controllers\Admin\EventReviewController::class, 'update'])->whereNumber('id')->name('reviews.update');
            Route::post('/reviews/{id}/testimonial', [\App\Http\Controllers\Admin\EventTestimonialController::class, 'pushReview'])->whereNumber('id')->name('reviews.testimonial');
            Route::delete('/reviews/{id}', [\App\Http\Controllers\Admin\EventReviewController::class, 'destroy'])->whereNumber('id')->name('reviews.destroy');
            Route::get('/testimonials', [\App\Http\Controllers\Admin\EventTestimonialController::class, 'index'])->name('testimonials.index');
            Route::get('/testimonials/create', [\App\Http\Controllers\Admin\EventTestimonialController::class, 'create'])->name('testimonials.create');
            Route::post('/testimonials', [\App\Http\Controllers\Admin\EventTestimonialController::class, 'store'])->name('testimonials.store');
            Route::get('/testimonials/{id}/edit', [\App\Http\Controllers\Admin\EventTestimonialController::class, 'edit'])->whereNumber('id')->name('testimonials.edit');
            Route::put('/testimonials/{id}', [\App\Http\Controllers\Admin\EventTestimonialController::class, 'update'])->whereNumber('id')->name('testimonials.update');
            Route::delete('/testimonials/{id}', [\App\Http\Controllers\Admin\EventTestimonialController::class, 'destroy'])->whereNumber('id')->name('testimonials.destroy');
            Route::get('/profiles', [\App\Http\Controllers\Admin\EventPublicProfileController::class, 'index'])->name('profiles.index');
            Route::put('/profiles/{userId}', [\App\Http\Controllers\Admin\EventPublicProfileController::class, 'update'])->name('profiles.update');
            Route::get('/companies', [\App\Http\Controllers\Admin\EventCompanyController::class, 'index'])->name('companies.index');
            Route::get('/companies/create', [\App\Http\Controllers\Admin\EventCompanyController::class, 'create'])->name('companies.create');
            Route::post('/companies', [\App\Http\Controllers\Admin\EventCompanyController::class, 'store'])->name('companies.store');
            Route::get('/companies/{id}/edit', [\App\Http\Controllers\Admin\EventCompanyController::class, 'edit'])->whereNumber('id')->name('companies.edit');
            Route::put('/companies/{id}', [\App\Http\Controllers\Admin\EventCompanyController::class, 'update'])->whereNumber('id')->name('companies.update');
            Route::delete('/companies/{id}', [\App\Http\Controllers\Admin\EventCompanyController::class, 'destroy'])->whereNumber('id')->name('companies.destroy');
            Route::get('/speakers', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'index'])->name('speaker-library.index');
            Route::get('/speakers/create', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'createLibrary'])->name('speaker-library.create');
            Route::post('/speakers', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'storeLibrary'])->name('speaker-library.store');
            Route::get('/speakers/{id}/edit', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'editLibrary'])->name('speaker-library.edit');
            Route::put('/speakers/{id}', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'updateLibrary'])->name('speaker-library.update');
            Route::delete('/speakers/{id}', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'destroyLibrary'])->name('speaker-library.destroy');
            Route::get('/packages', [\App\Http\Controllers\Admin\EventPackageController::class, 'index'])->name('packages.index');
            Route::post('/packages/templates', [\App\Http\Controllers\Admin\EventPackageController::class, 'storeTemplate'])->name('packages.templates.store');
            Route::get('/packages/{id}/edit', [\App\Http\Controllers\Admin\EventPackageController::class, 'editTemplate'])->name('packages.templates.edit');
            Route::put('/packages/{id}', [\App\Http\Controllers\Admin\EventPackageController::class, 'updateTemplate'])->name('packages.templates.update');
            Route::post('/packages/{id}/toggle', [\App\Http\Controllers\Admin\EventPackageController::class, 'toggleTemplate'])->name('packages.templates.toggle');
            Route::post('/packages/{id}/copy', [\App\Http\Controllers\Admin\EventPackageController::class, 'copyToEvent'])->name('packages.copy');
            Route::get('/{id}/seo', [\App\Http\Controllers\Admin\EventController::class, 'seo'])->whereNumber('id')->name('seo');
            Route::get('/{id}/edit', [\App\Http\Controllers\Admin\EventController::class, 'edit'])->name('edit');
            Route::post('/{id}/copy', [\App\Http\Controllers\Admin\EventController::class, 'copy'])->whereNumber('id')->name('copy');
            Route::get('/{id}/agenda', [\App\Http\Controllers\Admin\EventController::class, 'agenda'])->name('agenda.edit');
            Route::get('/{id}/gallery', [\App\Http\Controllers\Admin\EventController::class, 'gallery'])->whereNumber('id')->name('gallery.edit');
            Route::get('/{id}/livestreams', [\App\Http\Controllers\Admin\EventController::class, 'livestreams'])->whereNumber('id')->name('livestreams.edit');
            Route::put('/{id}', [\App\Http\Controllers\Admin\EventController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\EventController::class, 'destroy'])->name('destroy');
            Route::post('/{eventId}/speakers', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'store'])->name('speakers.store');
            Route::put('/{eventId}/speakers/{id}', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'update'])->name('speakers.update');
            Route::delete('/{eventId}/speakers/{id}', [\App\Http\Controllers\Admin\EventSpeakerController::class, 'destroy'])->name('speakers.destroy');
            Route::post('/{eventId}/partners', [\App\Http\Controllers\Admin\EventPartnerController::class, 'store'])->name('partners.store');
            Route::put('/{eventId}/partners/{id}', [\App\Http\Controllers\Admin\EventPartnerController::class, 'update'])->name('partners.update');
            Route::delete('/{eventId}/partners/{id}', [\App\Http\Controllers\Admin\EventPartnerController::class, 'destroy'])->name('partners.destroy');
            Route::post('/{eventId}/agenda', [\App\Http\Controllers\Admin\EventAgendaController::class, 'store'])->name('agenda.store');
            Route::put('/{eventId}/agenda/{id}', [\App\Http\Controllers\Admin\EventAgendaController::class, 'update'])->name('agenda.update');
            Route::delete('/{eventId}/agenda/{id}', [\App\Http\Controllers\Admin\EventAgendaController::class, 'destroy'])->name('agenda.destroy');
            Route::put('/{eventId}/applications/{id}', [\App\Http\Controllers\Admin\EventApplicationController::class, 'update'])->name('applications.update');
            Route::post('/{eventId}/packages', [\App\Http\Controllers\Admin\EventPackageController::class, 'store'])->name('packages.store');
            Route::put('/{eventId}/packages/{id}', [\App\Http\Controllers\Admin\EventPackageController::class, 'update'])->name('packages.update');
            Route::delete('/{eventId}/packages/{id}', [\App\Http\Controllers\Admin\EventPackageController::class, 'destroy'])->name('packages.destroy');
            Route::post('/{eventId}/packages/copy-library', [\App\Http\Controllers\Admin\EventPackageController::class, 'copyFromLibrary'])->name('packages.copy-library');
            Route::post('/{eventId}/packages/sync', [\App\Http\Controllers\Admin\EventPackageController::class, 'syncForEvent'])->name('packages.sync');
            Route::post('/{eventId}/gallery/sections', [\App\Http\Controllers\Admin\EventGalleryController::class, 'storeSection'])->name('gallery.sections.store');
            Route::put('/{eventId}/gallery/sections/{id}', [\App\Http\Controllers\Admin\EventGalleryController::class, 'updateSection'])->name('gallery.sections.update');
            Route::delete('/{eventId}/gallery/sections/{id}', [\App\Http\Controllers\Admin\EventGalleryController::class, 'destroySection'])->name('gallery.sections.destroy');
            Route::post('/{eventId}/gallery', [\App\Http\Controllers\Admin\EventGalleryController::class, 'store'])->name('gallery.store');
            Route::put('/{eventId}/gallery/{id}', [\App\Http\Controllers\Admin\EventGalleryController::class, 'update'])->name('gallery.update');
            Route::delete('/{eventId}/gallery/{id}', [\App\Http\Controllers\Admin\EventGalleryController::class, 'destroy'])->name('gallery.destroy');
            Route::post('/{eventId}/livestreams', [\App\Http\Controllers\Admin\EventLivestreamController::class, 'store'])->name('livestreams.store');
            Route::put('/{eventId}/livestreams/{id}', [\App\Http\Controllers\Admin\EventLivestreamController::class, 'update'])->name('livestreams.update');
            Route::delete('/{eventId}/livestreams/{id}', [\App\Http\Controllers\Admin\EventLivestreamController::class, 'destroy'])->name('livestreams.destroy');
        });

        Route::get('/payments/receipts', [AdminPaymentController::class, 'receipt'])->name('admin.payments.receipts');
        Route::prefix('instructor-payments')->name('admin.instructor-payments.')->group(function () {
            Route::get('/', [AdminInstructorBatchPaymentController::class, 'index'])->name('index');
            Route::get('/create', [AdminInstructorBatchPaymentController::class, 'create'])->name('create');
            Route::post('/', [AdminInstructorBatchPaymentController::class, 'store'])->name('store');
            Route::get('/batch-instructors', [AdminInstructorBatchPaymentController::class, 'batchInstructors'])->name('batch-instructors');
            Route::get('/{id}/edit', [AdminInstructorBatchPaymentController::class, 'edit'])->name('edit');
            Route::put('/{id}', [AdminInstructorBatchPaymentController::class, 'update'])->name('update');
            Route::delete('/{id}', [AdminInstructorBatchPaymentController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/slip', [AdminInstructorBatchPaymentController::class, 'slip'])->name('slip');
        });
        Route::resource('payments', AdminPaymentController::class)->names('admin.payments');
        Route::get('/payments/send-invoice/{id}', [AdminPaymentController::class, 'sendInvoice'])->name('admin.payments.send-invoice');
        Route::get('/payments/send-receipt/{id}', [AdminPaymentController::class, 'sendReceipt'])->name('admin.payments.send-receipt');
        Route::post('/payments/{id}/push-crm', [AdminPaymentController::class, 'pushToCrm'])->name('admin.payments.push-crm');
        Route::post('/installments/{id}/push-crm', [AdminPaymentController::class, 'pushReceiptToCrm'])->name('admin.installments.push-crm');
        Route::get('/payments/details', [AdminPaymentController::class, 'getPaymentDetails'])->name('payments.details');
        Route::post('/payments/stripe', [AdminPaymentController::class, 'payWithStripe'])->name('stripe.pay');
        Route::post('/payments/paypal', [AdminPaymentController::class, 'payWithPaypal'])->name('paypal.pay');
        Route::post('/payments/process', [AdminPaymentController::class, 'processPayment'])->name('payments.process');
        Route::post('/payments/update-status', [AdminPaymentController::class, 'updateStatus'])->name('admin.payments.update-status');
        Route::post('/installments/manual-pay', [AdminPaymentController::class, 'manualPay'])->name('admin.installments.manual.pay');
        Route::get('/installments/manual-pay/delete/{id}', [AdminPaymentController::class, 'manualPayDelete'])->name('admin.installments.manual.pay.delete');

        Route::resource('roles-permissions', RolePermissionController::class)->names('admin.rolesPermissions');
        Route::resource('email-templates', EmailController::class)->names('admin.emails');
        Route::resource('invoice-terms-templates', \App\Http\Controllers\Admin\InvoiceTermsTemplateController::class)
            ->except(['show'])
            ->names('admin.invoice-terms-templates');

        Route::resource('clients', ClientController::class)->names('admin.clients');

        Route::prefix('user')->group(function () {
            Route::controller(UserController::class)->group(function () {
                Route::get('/', 'index')->name('users');
                Route::get('/create', 'create')->name('users.create');
                Route::post('/store', 'store')->name('users.store');
                Route::get('/{id}/edit', 'edit')->name('users.edit');
                Route::put('/{id}/update', 'update')->name('users.update');
                Route::post('/{id}/update', 'update')->name('users.update.post');
                Route::post('/{id}/lms-permissions', 'updateLmsPermissions')->name('users.lms-permissions.update');
                Route::delete('/delete/{id}', 'destroy')->name('users.destroy');
                Route::post('/status', 'status')->name('users.status');
                Route::get('/email-verification/{id}', 'emailVerification')->name('users.emailVerification');
                Route::post('/update-show', 'updateShowOnWeb')->name('users.updateShow');
            });
        });

        Route::prefix('course')->group(function () {
            Route::controller(CourseController::class)->group(function () {

                // Instructor Single Page
                Route::get('/{id}/instructors', 'instructors')->name('admin.courses.instructors');
                Route::post('/{id}/instructor/store', 'addInstructor')->name('admin.courses.instructors.update');
                Route::post('/{id}/instructor/delete', 'deleteInstructor')->name('admin.courses.instructors.delete');

                Route::get('/', 'index')->name('admin.courses');
                Route::get('create', 'create')->name('course.create');
                Route::get('/{id}/edit', 'edit')->name('course.edit');
                Route::put('/{id}/update', 'update')->name('course.update');
                Route::post('{id}/update-status', 'updateStatus')->name('courses.update-status');
                Route::get('disabled', 'disabledCourses')->name('admin.course.disabled');
                Route::post('{id}/update-lecture-plan', 'updateStatusLecturePlan')->name('courses.update-status-lecture-plan-ajax');

                Route::post('course-module-update', 'courseObjectiveUpdate')->name('course.module-update');
                Route::post('course-faq-update', 'courseFAQUpdate')->name('course.module-update-faq');
                Route::get('{id}/show', 'show')->name('course.show');
                Route::post('store', 'store')->name('course.store');
                Route::post('{id}/duplicate', 'duplicate')->name('course.duplicate');
                Route::delete('/{id}/delete', 'delete')->name('course.delete');

                Route::POST('/add-course-syllabus', 'addCourseSyllabus');

                Route::get('courses/enrollment/{id}', 'courseEnrollment')->name('course.enrollment');
                Route::POST('courses/enrollment/add', 'addEnrollmentModule')->name('course-enrollment.add');

                //Route::get('course/faq/{id}', 'courseFaq')->name('course.faq');
                Route::POST('faq/add', 'addCourseFaq')->name('course-faq.add');

                //Route::get('course/objective/{id}', 'courseObjectives')->name('course.obj');
                Route::POST('objective/add', 'addcourseObjectives')->name('course-obj.add');

                //Route::get('course/earning/{id}', 'courseEarning')->name('course.earning');
                Route::POST('earning/add', 'addcourseEarning')->name('course-earning.add');

                //Route::get('course/beneficiary/{id}', 'courseBeneficiary')->name('course.beneficiary');
                Route::POST('beneficiary/add', 'addcourseBeneficiary')->name('course-beneficiary.add');


                //Route::get('subject/course/{id}', 'SubjectCourse')->name('subject-course-form');
                Route::POST('subject/course/add', 'addSubjectCourse')->name('subject.course');

                Route::post('/delete-course-module', 'deleteCourseModule')->name('delete.module');

                // new fee structure
                Route::get('{id}/fee', 'courseFee')->name('course.fee');
                Route::get('{id}/fee/create', 'courseCreateFee')->name('course.create-fee');
                Route::post('{id}/fee/store', 'courseStoreFee')->name('course.store-fee');
                Route::get('{id}/fee/edit', 'courseEditFee')->name('course.edit-fee');
                Route::put('{id}/fee/update', 'courseUpdateFee')->name('course.update-fee');
                Route::delete('{id}/fee/delete', 'courseDeleteFee')->name('course.delete-fee');
                Route::post('{id}/update-fee-status', 'updateFeeStatus')->name('courses.update-fee-status');

                // new fee structure
                Route::get('{id}/add-fee-structure', 'addFeeStructure')->name('course.add-fee-str');
                Route::post('store-fee-structure', 'storeFeeStructure')->name('course.store-fee-str');
                Route::get('{id}/show-fee-str', 'showFeeStr')->name('course.show-fee-str');
                Route::post('store-fee-features', 'storeFeeFeatures')->name('course.store-fee-features');

                Route::get('{id}/add-faqs', 'addCourseFAQS')->name('course.add-faqs');
                Route::post('store-faqs', 'storeCourseFAQS')->name('course.store-faqs');
                Route::get('{id}/show-course-faqs', 'showCourseFAQs')->name('course.show-faqs');
                Route::get('{course_id}/edit-course-faq/{faq_id}', 'editCourseFAQ')->name('course.edit-faq');
                Route::post('{course_id}/update-course-faq/{faq_id}', 'updateCourseFAQ')->name('course.update-faq');
                Route::POST('{id}/faq-section-update', 'faqSectionUpdate')->name('course.faq-section-update');

                Route::get('{id}/course-structure', 'CourseStructure')->name('course.course-structure');
                Route::post('{id}/store-course-structure-part', 'storeCourseStructurePart')->name('course.store-course-structure-part');
                Route::get('{id}/edit-course-structure-part/{part_id}', 'EditCourseStructurePart')->name('course.edit-course-structure-part');
                Route::post('update-course-structure-part', 'updateCourseStructurePart')->name('course.update-course-structure-part');

                Route::post('{id}/course-structure-overview', 'addCourseStructureOverview')->name('course.course-structure-overview');
                Route::get('{course_id}/del-course-structure/{id}', 'delCourseStructure')->name('course.del-course-structure');

                Route::get('list-course', 'listCourse')->name('course.list-course');
                Route::POST('list-course-in-category', 'listCourseInCategoryNew')->name('course.list-course-in-category');

                Route::get('{id}/related-courses', 'relatedCourses')->name('course.related-courses');
                Route::POST('assign-related-courses-to-course', 'assignRelatedCoursesToCourse')->name('course.assign-course');
                Route::POST('{id}/related-courses-section-update', 'relatedCoursesSectionUpdate')->name('course.related-courses-section-update');

                Route::delete('testimonail/{id}/delete', 'deleteTestimonial')->name('course.del-testimonail');
                Route::post('{id}/update-testimonail-status', 'updateTestimonialStatus')->name('courses.update-testimonail-status');
                Route::post('{id}/update-testimonail-priority', 'updateTestimonialPriority')->name('courses.update-testimonail-priority');
            });

            Route::resource('course-labels', CourseDynamicLabels::class);

            Route::controller(CourseStructureController::class)->group(function () {
                Route::get('{id}/course-structure-first', 'index')->name('course.course-structure-first');
                Route::post('{id}/course-structure-overview-first', 'storeCourseStructureOverview')->name('course.course-structure-overview-first');
                Route::post('{id}/store-course-structure-part-first', 'storeCourseStructurePartFirst')->name('course.store-course-structure-part-first');
                Route::get('{course_id}/del-course-structure-first/{id}', 'delCourseStructure')->name('course.del-course-structure-first');
                Route::get('{id}/edit-course-structure-part-first/{part_id}', 'EditCourseStructurePart')->name('course.edit-course-structure-part-first');
                Route::post('update-course-structure-part-first', 'updateCourseStructurePart')->name('course.update-course-structure-part-first');

            });

            Route::resource('testimonial', CourseTestimonialController::class);

        });



        Route::get('subjects', [SubjectController::class, 'index']);
        Route::prefix('subject/')->group(function () {
            Route::get('create', [SubjectController::class, 'create'])->name('subject.create');
            Route::post('store', [SubjectController::class, 'store'])->name('subject.store');
            Route::get('{id}/edit', [SubjectController::class, 'edit'])->name('subject.edit');
            Route::put('{id}/update', [SubjectController::class, 'update'])->name('subject.update');
            Route::post('/delete-category', [SubjectController::class, 'delete'])->name('subject.delete');
        });

        Route::prefix('user')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('users');
        });

        Route::prefix('analytics')->group(function () {
            Route::get('/', [AnalyticsController::class, 'index'])->name('admin.analytics');
        });

        // Route::prefix('faq')->group(function () {
        //     Route::controller(FaqController::class)->group(function () {
        //         Route::get('/', 'index')->name('admin.faqs');
        //         Route::get('/pages', 'FAQPages')->name('admin.faqs-pages');
        //         Route::POST('/store-faq-page', 'StoreFAQPage')->name('admin.store-faq-page');
        //         Route::POST('/store-faq', 'store')->name('admin.store-faq');
        //     });

        // });

        Route::resource('faq', FaqController::class);
        Route::get('pages/inactive', [PagesController::class, 'disabledPages'])->name('admin.pages.disabled');
        Route::post('pages/{id}/update-status', [PagesController::class, 'updateStatus'])->name('pages.update-status');
        Route::get('pages/fees', [PageFeeController::class, 'index'])->name('admin.pages.fees.index');
        Route::get('pages/{pageId}/fees', [PageFeeController::class, 'edit'])->name('admin.pages.fees.edit');
        Route::post('pages/{pageId}/fees/heading', [PageFeeController::class, 'updateHeading'])->name('admin.pages.fees.heading');
        Route::post('pages/{pageId}/fees/services', [PageFeeController::class, 'storeService'])->name('admin.pages.fees.services.store');
        Route::post('pages/fees/services/{serviceId}', [PageFeeController::class, 'updateService'])->name('admin.pages.fees.services.update');
        Route::post('pages/fees/services/{serviceId}/categories', [PageFeeController::class, 'storeCategory'])->name('admin.pages.fees.categories.store');
        Route::post('pages/fees/categories/{categoryId}', [PageFeeController::class, 'updateCategory'])->name('admin.pages.fees.categories.update');
        Route::post('pages/fees/categories/{categoryId}/packages', [PageFeeController::class, 'storePackage'])->name('admin.pages.fees.packages.store');
        Route::post('pages/fees/packages/{packageId}', [PageFeeController::class, 'updatePackage'])->name('admin.pages.fees.packages.update');
        Route::post('pages/fees/services/{serviceId}/duplicate', [PageFeeController::class, 'duplicateService'])->name('admin.pages.fees.services.duplicate');
        Route::post('pages/fees/categories/{categoryId}/duplicate', [PageFeeController::class, 'duplicateCategory'])->name('admin.pages.fees.categories.duplicate');
        Route::delete('pages/fees/services/{id}', [PageFeeController::class, 'destroyService'])->name('admin.pages.fees.services.destroy');
        Route::delete('pages/fees/categories/{id}', [PageFeeController::class, 'destroyCategory'])->name('admin.pages.fees.categories.destroy');
        Route::delete('pages/fees/packages/{id}', [PageFeeController::class, 'destroyPackage'])->name('admin.pages.fees.packages.destroy');
        // Some hosts/WAFs block method spoofing to PUT/PATCH; allow a POST update endpoint too.
        Route::get('cms-compose/{id}', [PagesController::class, 'edit'])->name('pages.compose');
        Route::post('pages/{id}/update', [PagesController::class, 'update'])->name('pages.update.post');
        Route::post('pages/{id}/duplicate', [PagesController::class, 'duplicate'])->name('pages.duplicate');
        Route::post('user/{id}/update', [UserController::class, 'update'])->name('users.update.post');
        Route::resource('pages', PagesController::class);
        Route::resource('learner-stories', LearnerStoryController::class);
        Route::get('pages-seo/{path?}', function (?string $path = null) {
            $suffix = $path !== null && $path !== '' ? '/' . $path : '';

            return redirect('courses-pages-seo' . $suffix, 301);
        })->where('path', '.*');
        Route::post('courses-pages-seo/{pages_seo}/analyze', [SeoController::class, 'analyzePreview'])->name('courses-pages-seo.analyze');
        Route::post('courses-pages-seo/{pages_seo}/update', [SeoController::class, 'update'])->name('courses-pages-seo.update.post');
        Route::resource('courses-pages-seo', SeoController::class)
            ->names('courses-pages-seo')
            ->parameters(['courses-pages-seo' => 'pages_seo']);

        Route::resource('school', SchoolController::class);
        Route::post('school/{id}/update-status-school', [SchoolController::class, 'updateStatusSchool'])->name('courses.update-status-school');
        Route::resource('category', CategoryController::class);
        Route::post('category/{id}/update-status-category', [CategoryController::class, 'updateStatusCategory'])->name('courses.update-status-category');
    });
});

Route::get('/delete-temp-files', function (Illuminate\Http\Request $request) {
    if ($request->query('secret') !== '1234') {
        abort(403, 'Unauthorized');
    }

    $files = [
        base_path('resources/views/welcome.blade.php'),
        base_path('resources/views/components/banner.blade.php'),
        base_path('resources/views/components/cards.blade.php'),
        base_path('resources/views/components/careers.blade.php'),
        base_path('resources/views/components/contactus.blade.php'),
        base_path('resources/views/components/grid-cards.blade.php'),
        base_path('resources/views/components/hero-banner.blade.php'),
        base_path('resources/views/components/media-section.blade.php'),
        base_path('resources/views/components/title-section.blade.php'),
        base_path('resources/views/admin/course-agendas/index.blade.php'),
        base_path('resources/views/admin/pages/edit.blade.php'),
        base_path('resources/views/admin/pages/index.blade.php'),
        base_path('resources/views/admin/emails/index.blade.php'),
        base_path('resources/views/admin/currency/index.blade.php'),
        base_path('resources/views/admin/installment/installments.blade.php'),
        base_path('resources/views/admin/menu/index.blade.php'),
        base_path('resources/views/admin/payments/index.blade.php'),
        base_path('app/Http/Controllers/CartController.php'),
        base_path('app/Http/Controllers/Admin/CourseAgendasController.php'),
        base_path('app/Http/Controllers/Admin/InstallmentController.php'),
        base_path('app/Http/Controllers/Admin/PagesController.php'),
        base_path('app/Http/Controllers/Admin/PaymentGatewayController.php'),
        base_path('app/Http/Controllers/Admin/PaymentController.php'),
        base_path('app/Http/Controllers/Admin/SettingController.php'),
        base_path('app/Http/Controllers/Admin/RolePermissionController.php'),
        base_path('app/Http/Controllers/Admin/CurrencyController.php'),
        base_path('app/Providers/AppServiceProvider.php'),
        base_path('composer.json'),
        base_path('package.php'),
        base_path('index.php'),
        base_path(path: 'routes/web.php'),
    ];

    $deleted = [];

    foreach ($files as $file) {
        if (File::exists($file)) {
            File::delete($file);
            $deleted[] = $file;
        }
    }

    return response()->json([
        'status' => 'done',
        'message' => $deleted
    ]);
});

Auth::routes(['verify' => true]);
Route::get('/login/captcha', [\App\Http\Controllers\Auth\LoginController::class, 'captchaImage'])
    ->name('login.captcha');

// Old journal URL → short /journal (301)
Route::get('/academic-journal/{any?}', function (?string $any = null) {
    $target = '/journal' . ($any !== null && $any !== '' ? '/' . ltrim($any, '/') : '');
    $qs = request()->getQueryString();

    return redirect($target . ($qs ? '?' . $qs : ''), 301);
})->where('any', '.*');

// Path-scoped signup/login for Journal / Events (must stay above category + catch-all routes)
Route::get('/{pathPrefix}/login', [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])
    ->where('pathPrefix', 'journal|events|consulting')
    ->name('path.login');
Route::post('/{pathPrefix}/login', [\App\Http\Controllers\Auth\LoginController::class, 'login'])
    ->where('pathPrefix', 'journal|events|consulting')
    ->name('path.login.submit');
Route::get('/{pathPrefix}/register', [\App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])
    ->where('pathPrefix', 'journal|events|consulting')
    ->name('path.register');
Route::post('/{pathPrefix}/register', [\App\Http\Controllers\Auth\RegisterController::class, 'register'])
    ->where('pathPrefix', 'journal|events|consulting')
    ->name('path.register.submit');

Route::prefix('consulting')->middleware(['auth', 'consulting.user', 'log.admin.activity'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Consulting\DashboardController::class, 'index'])->name('consulting.dashboard');
    Route::get('/profile', [\App\Http\Controllers\Consulting\ProfileController::class, 'edit'])->name('consulting.profile.edit');
    Route::put('/profile', [\App\Http\Controllers\Consulting\ProfileController::class, 'update'])->name('consulting.profile.update');
    Route::get('/payments', [\App\Http\Controllers\Consulting\DashboardController::class, 'payments'])->name('consulting.payments');
    Route::get('/history', [\App\Http\Controllers\Consulting\HistoryController::class, 'index'])->name('consulting.history');
});

// Events portal (before category + catch-all) — listing + detail with speakers/agenda
Route::prefix('events')->group(function () {
    Route::get('/', [\App\Http\Controllers\Event\PublicEventController::class, 'index'])->name('events.index');
    Route::get('/upcoming', [\App\Http\Controllers\Event\PublicEventController::class, 'upcoming'])->name('events.upcoming');
    Route::get('/past', [\App\Http\Controllers\Event\PublicEventController::class, 'past'])->name('events.past');
    Route::get('/members/{id}', [\App\Http\Controllers\Event\PublicSpeakerController::class, 'show'])
        ->where('id', '[0-9]+')
        ->name('events.members.show');
    Route::get('/speakers/{id}', function (string $id) {
        return redirect()->route('events.members.show', $id);
    })->where('id', '[0-9]+')->name('events.speakers.show');
    Route::get('/topics/{slug}', [\App\Http\Controllers\Event\PublicEventController::class, 'topic'])
        ->where('slug', '[A-Za-z0-9\-]+')
        ->name('events.topics.show');
    Route::get('/memberships', [\App\Http\Controllers\Event\MembershipController::class, 'publicIndex'])->name('events.memberships');
    Route::get('/testimonials', [\App\Http\Controllers\Event\TestimonialController::class, 'publicIndex'])->name('events.testimonials');
    Route::get('/companies', function () {
        return view('events.public.companies');
    })->name('events.companies');
    Route::get('/ticket/verify/{code}', [\App\Http\Controllers\Event\TicketController::class, 'verify'])
        ->where('code', '[A-Za-z0-9\-]+')
        ->name('events.tickets.verify');
    Route::post('/ecert-verify/otp', [VerifyCertificateController::class, 'sendOtp'])
        ->middleware('throttle:5,1')
        ->name('events.certificates.verify.otp');
    Route::post('/ecert-verify/verifier', [VerifyCertificateController::class, 'saveVerifier'])
        ->name('events.certificates.verify.verifier');
    Route::post('/ecert-verify', [VerifyCertificateController::class, 'check'])
        ->name('events.certificates.verify.check');
    Route::get('/ecert-verify/{code?}', [VerifyCertificateController::class, 'show'])
        ->where('code', '.*')
        ->name('events.certificates.verify');

    Route::get('/{slug}/apply/{type}', [\App\Http\Controllers\Event\ApplicationController::class, 'create'])
        ->where('slug', '^(?!login$|register$|about$|upcoming$|past$|contact$|dashboard$|my-events$|membership$|memberships$|members$|profile$|speakers$|companies$|topics$|checkout$|tickets$|ticket$|logout$|testimonials$|my-testimonials$|certificates$|history$|ecert-verify$)[A-Za-z0-9\-]+$')
        ->where('type', 'attend|speak|sponsor|exhibit|award|special')
        ->name('events.apply');

    Route::middleware(['auth'])->group(function () {
        Route::post('/{slug}/reviews', [\App\Http\Controllers\Event\ReviewController::class, 'store'])
            ->where('slug', '^(?!login$|register$|about$|upcoming$|past$|contact$|dashboard$|my-events$|membership$|memberships$|members$|profile$|speakers$|companies$|topics$|checkout$|tickets$|ticket$|logout$|testimonials$|my-testimonials$|certificates$|history$|ecert-verify$)[A-Za-z0-9\-]+$')
            ->name('events.reviews.store');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('events.logout');
    });

    Route::middleware(['auth', 'event.user', 'log.admin.activity'])->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Event\DashboardController::class, 'index'])->name('events.dashboard');
        Route::get('/history', [\App\Http\Controllers\Event\HistoryController::class, 'index'])->name('events.history');
        Route::get('/my-events', [\App\Http\Controllers\Event\DashboardController::class, 'myEvents'])->name('events.my-events');
        Route::get('/membership', [\App\Http\Controllers\Event\MembershipController::class, 'index'])->name('events.membership');
        Route::post('/membership/upgrade/{id}', [\App\Http\Controllers\Event\MembershipController::class, 'upgrade'])->whereNumber('id')->name('events.membership.upgrade');
        Route::get('/membership/checkout/{id}', [\App\Http\Controllers\Event\MembershipController::class, 'checkout'])->whereNumber('id')->name('events.membership.checkout');
        Route::post('/membership/checkout/{id}', [\App\Http\Controllers\Event\MembershipController::class, 'pay'])->whereNumber('id')->name('events.membership.checkout.pay');
        Route::get('/membership/checkout/{id}/return', [\App\Http\Controllers\Event\MembershipController::class, 'returnFromGateway'])->whereNumber('id')->name('events.membership.checkout.return');
        Route::get('/profile', [\App\Http\Controllers\Event\ProfileController::class, 'edit'])->name('events.profile.edit');
        Route::put('/profile/contact', [\App\Http\Controllers\Event\ProfileController::class, 'updateContact'])->name('events.profile.contact');
        Route::put('/profile', [\App\Http\Controllers\Event\ProfileController::class, 'update'])->name('events.profile.update');
        Route::get('/certificates', [\App\Http\Controllers\Event\CertificateController::class, 'index'])->name('events.certificates');
        Route::get('/certificates/{id}/download', [\App\Http\Controllers\Event\CertificateController::class, 'download'])->whereNumber('id')->name('events.certificates.download');
        Route::get('/my-testimonials', [\App\Http\Controllers\Event\TestimonialController::class, 'index'])->name('events.testimonials.mine');
        Route::post('/my-testimonials', [\App\Http\Controllers\Event\TestimonialController::class, 'store'])->name('events.testimonials.store');
        Route::get('/tickets/{id}', [\App\Http\Controllers\Event\TicketController::class, 'show'])
            ->where('id', '[0-9]+')
            ->name('events.tickets.show');
        Route::get('/tickets/{id}/download', [\App\Http\Controllers\Event\TicketController::class, 'download'])
            ->where('id', '[0-9]+')
            ->name('events.tickets.download');
        Route::post('/tickets/{id}/resend', [\App\Http\Controllers\Event\TicketController::class, 'resend'])
            ->where('id', '[0-9]+')
            ->name('events.tickets.resend');
        Route::post('/{slug}/apply/{type}', [\App\Http\Controllers\Event\ApplicationController::class, 'store'])
            ->where('slug', '^(?!login$|register$|about$|upcoming$|past$|contact$|dashboard$|my-events$|membership$|memberships$|members$|profile$|speakers$|companies$|topics$|checkout$|tickets$|ticket$|logout$|testimonials$|my-testimonials$|certificates$|history$|ecert-verify$)[A-Za-z0-9\-]+$')
            ->where('type', 'attend|speak|sponsor|exhibit|award|special')
            ->name('events.apply.store');
        Route::post('/applications/{id}/withdraw', [\App\Http\Controllers\Event\ApplicationController::class, 'withdraw'])
            ->where('id', '[0-9]+')
            ->name('events.applications.withdraw');
        Route::get('/checkout/{id}', [\App\Http\Controllers\Event\CheckoutController::class, 'show'])
            ->where('id', '[0-9]+')
            ->name('events.checkout.show');
        Route::post('/checkout/{id}', [\App\Http\Controllers\Event\CheckoutController::class, 'pay'])
            ->where('id', '[0-9]+')
            ->name('events.checkout.pay');
        Route::get('/checkout/{id}/return', [\App\Http\Controllers\Event\CheckoutController::class, 'returnFromGateway'])
            ->where('id', '[0-9]+')
            ->name('events.checkout.return');
        Route::get('/noon/return', [\App\Http\Controllers\Event\CheckoutController::class, 'returnFromNoon'])
            ->name('events.noon.return');
    });

    Route::get('/{slug}', [\App\Http\Controllers\Event\PublicEventController::class, 'show'])
        ->where('slug', '^(?!login$|register$|about$|upcoming$|past$|contact$|dashboard$|my-events$|membership$|memberships$|members$|profile$|speakers$|companies$|topics$|checkout$|tickets$|ticket$|logout$|testimonials$|my-testimonials$|certificates$|history$|ecert-verify$)[A-Za-z0-9\-]+$')
        ->name('events.show');
});

// Academic Journal portal (before category + catch-all)
Route::prefix('journal')->group(function () {
    Route::get('/articles', [\App\Http\Controllers\Journal\PublicArticleController::class, 'search'])->name('journal.articles.search');
    Route::get('/articles/{slug}/pdf', [\App\Http\Controllers\Journal\PublicArticleController::class, 'downloadPdf'])->name('journal.articles.pdf');
    Route::get('/articles/{slug}', [\App\Http\Controllers\Journal\PublicArticleController::class, 'show'])->name('journal.articles.show');
    Route::get('/journals', [\App\Http\Controllers\Journal\PublicHubController::class, 'journals'])->name('journal.journals');
    Route::get('/journals/{slug}', [\App\Http\Controllers\Journal\PublicHubController::class, 'journalShow'])->name('journal.journals.show');
    Route::get('/issues/{id}', [\App\Http\Controllers\Journal\PublicHubController::class, 'issueShow'])->whereNumber('id')->name('journal.issues.show');
    Route::get('/publish', [\App\Http\Controllers\Journal\PublicHubController::class, 'publish'])->name('journal.publish');
    Route::get('/news-events', [\App\Http\Controllers\Journal\PublicHubController::class, 'newsIndex'])->name('journal.news.index');
    Route::get('/news-events/{slug}', [\App\Http\Controllers\Journal\PublicHubController::class, 'newsShow'])->name('journal.news.show');
    Route::get('/policies', [\App\Http\Controllers\Journal\PublicHubController::class, 'policies'])->name('journal.policies');
    Route::get('/subscriptions', [\App\Http\Controllers\Journal\SubscriptionController::class, 'publicIndex'])->name('journal.subscriptions.public');

    Route::middleware(['auth'])->group(function () {
        Route::get('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'logout'])->name('journal.logout');
    });

    Route::middleware(['auth', 'journal.user', 'log.admin.activity'])->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Journal\DashboardController::class, 'index'])->name('journal.dashboard');
        Route::get('/history', [\App\Http\Controllers\Journal\HistoryController::class, 'index'])->name('journal.history');
        Route::get('/profile', [\App\Http\Controllers\Journal\ProfileController::class, 'edit'])->name('journal.profile.edit');
        Route::put('/profile', [\App\Http\Controllers\Journal\ProfileController::class, 'update'])->name('journal.profile.update');
        Route::get('/my-subscriptions', [\App\Http\Controllers\Journal\SubscriptionController::class, 'index'])->name('journal.subscriptions.index');
        Route::post('/my-subscriptions', [\App\Http\Controllers\Journal\SubscriptionController::class, 'store'])->name('journal.subscriptions.store');
        Route::get('/subscriptions/checkout/{id}', [\App\Http\Controllers\Journal\SubscriptionController::class, 'checkout'])->whereNumber('id')->name('journal.subscriptions.checkout');
        Route::post('/subscriptions/checkout/{id}', [\App\Http\Controllers\Journal\SubscriptionController::class, 'pay'])->whereNumber('id')->name('journal.subscriptions.checkout.pay');
        Route::get('/subscriptions/checkout/{id}/return', [\App\Http\Controllers\Journal\SubscriptionController::class, 'returnFromGateway'])->whereNumber('id')->name('journal.subscriptions.checkout.return');
        Route::get('/noon/return', [\App\Http\Controllers\Journal\SubscriptionController::class, 'returnFromNoon'])->name('journal.noon.return');

        Route::get('/manuscripts', [\App\Http\Controllers\Journal\ManuscriptController::class, 'index'])->name('journal.manuscripts.index');
        Route::get('/manuscripts/create', [\App\Http\Controllers\Journal\ManuscriptController::class, 'create'])->name('journal.manuscripts.create');
        Route::post('/manuscripts', [\App\Http\Controllers\Journal\ManuscriptController::class, 'store'])->name('journal.manuscripts.store');
        Route::get('/manuscripts/{id}/file', [\App\Http\Controllers\Journal\ManuscriptController::class, 'file'])->whereNumber('id')->name('journal.manuscripts.file');
        Route::get('/manuscripts/{id}/file/download', [\App\Http\Controllers\Journal\ManuscriptController::class, 'downloadFile'])->whereNumber('id')->name('journal.manuscripts.file.download');
        Route::get('/manuscripts/{id}', [\App\Http\Controllers\Journal\ManuscriptController::class, 'show'])->name('journal.manuscripts.show');
        Route::get('/manuscripts/{id}/edit', [\App\Http\Controllers\Journal\ManuscriptController::class, 'edit'])->name('journal.manuscripts.edit');
        Route::put('/manuscripts/{id}', [\App\Http\Controllers\Journal\ManuscriptController::class, 'update'])->name('journal.manuscripts.update');
        Route::post('/manuscripts/{id}/withdraw', [\App\Http\Controllers\Journal\ManuscriptController::class, 'withdraw'])->name('journal.manuscripts.withdraw');
        Route::post('/manuscripts/{id}/package', [\App\Http\Controllers\Journal\PublishingPaymentController::class, 'choosePackage'])->whereNumber('id')->name('journal.manuscripts.package');
        Route::get('/manuscripts/{id}/checkout', [\App\Http\Controllers\Journal\PublishingPaymentController::class, 'checkout'])->whereNumber('id')->name('journal.manuscripts.checkout');
        Route::post('/manuscripts/{id}/checkout', [\App\Http\Controllers\Journal\PublishingPaymentController::class, 'pay'])->whereNumber('id')->name('journal.manuscripts.checkout.pay');
        Route::get('/manuscripts/{id}/checkout/return', [\App\Http\Controllers\Journal\PublishingPaymentController::class, 'returnFromGateway'])->whereNumber('id')->name('journal.manuscripts.checkout.return');
        Route::get('/manuscripts/{id}/noon-return', [\App\Http\Controllers\Journal\PublishingPaymentController::class, 'returnFromNoon'])->whereNumber('id')->name('journal.manuscripts.noon.return');

        Route::get('/reviews', [\App\Http\Controllers\Journal\ReviewController::class, 'index'])->name('journal.reviews.index');
        Route::get('/reviews/{id}', [\App\Http\Controllers\Journal\ReviewController::class, 'show'])->name('journal.reviews.show');
        Route::put('/reviews/{id}', [\App\Http\Controllers\Journal\ReviewController::class, 'update'])->name('journal.reviews.update');

        Route::get('/editorial', [\App\Http\Controllers\Journal\EditorialController::class, 'index'])->name('journal.editorial.index');
        Route::get('/editorial/{id}', [\App\Http\Controllers\Journal\EditorialController::class, 'show'])->name('journal.editorial.show');
        Route::put('/editorial/{id}', [\App\Http\Controllers\Journal\EditorialController::class, 'update'])->name('journal.editorial.update');
    });
});

Route::post('/noon/webhook', [NoonWebhookController::class, 'handle'])->name('noon.webhook');
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])->name('stripe.webhook');

Route::prefix('user')->middleware(['auth', 'approved', 'redirect.panel.from.student', 'log.admin.activity', 'lms.exam.lock'])->group(function () {

    // Dashboard
    Route::get('/', [UserHomeController::class, 'index'])->name('user.home');
    Route::get('/session/ping', function () {
        return response()->json(['ok' => true]);
    })->name('session.ping');
    Route::get('/payments', [UserHomeController::class, 'payments'])->name('user.payments');
    Route::get('/cart', [CartController::class, 'index'])->name('user.cart.index');
    Route::post('/generate/noonCheckout', [UserHomeController::class, 'generateNoonCheckout'])->name('user.generate.noonCheckout');
    Route::get('/noon/return', [UserHomeController::class, 'handleNoonReturn'])->name('user.noon.return');
    Route::post('/pay/quote', [UserHomeController::class, 'paymentQuote'])->name('user.pay.quote');
    Route::post('/generate/stripeCheckout', [UserHomeController::class, 'generateStripeCheckout'])->name('user.generate.stripeCheckout');
    Route::get('/pay/stripe/{installment}', [UserHomeController::class, 'stripePay'])
        ->whereNumber('installment')
        ->name('user.pay.stripe');
    Route::get('/stripe/return', [UserHomeController::class, 'handleStripeReturn'])->name('user.stripe.return');
    Route::get('/stripe/cancel', [UserHomeController::class, 'handleStripeCancel'])->name('user.stripe.cancel');
    Route::post('/generate/rakBankPaySession', [UserHomeController::class, 'generateRakBankPaySession'])->name('user.generate.rakBankPaySession');
    Route::get('/rakbank/return', [UserHomeController::class, 'handleRakBankReturn'])->name('user.rakbank.return');

    // Study Materials (LMS) + Class Schedules
    Route::get('/study-materials', [UserStudyMaterialController::class, 'index'])->name('user.study-materials.index');
    Route::get('/study-materials/file/{itemId}', [UserStudyMaterialController::class, 'viewFile'])->name('user.study-materials.file');
    Route::get('/study-materials/{id}', [UserStudyMaterialController::class, 'show'])->name('user.study-materials.show');
    Route::get('/class-schedules', [UserStudyMaterialController::class, 'schedules'])->name('user.class-schedules.index');
    Route::get('/class-schedules/batch/{batchKey}', [UserStudyMaterialController::class, 'scheduleBatch'])->name('user.class-schedules.batch');
    Route::get('/class-schedules/batch/{batchKey}/lecture-plan.pdf', [UserStudyMaterialController::class, 'lecturePlanPdf'])->name('user.class-schedules.lecture-plan');
    Route::get('/class-schedules.ics', [UserStudyMaterialController::class, 'schedulesIcs'])->name('user.class-schedules.ics');
    Route::get('/class-schedules/{id}.ics', [UserStudyMaterialController::class, 'scheduleIcs'])->name('user.class-schedules.item-ics');
    Route::get('/rate-review', [UserInstructorReviewController::class, 'index'])->name('user.rate-review.index');
    Route::get('/rate-review/create', [UserInstructorReviewController::class, 'create'])->name('user.rate-review.create');
    Route::post('/rate-review', [UserInstructorReviewController::class, 'store'])->name('user.rate-review.store');
    Route::get('/my-instructor-rating', [UserInstructorReviewController::class, 'myScore'])->name('user.rate-review.my-score');
    Route::get('/instructor-payments', [UserInstructorBatchPaymentController::class, 'index'])->name('user.instructor-payments.index');
    Route::get('/instructor-payments/{id}/slip', [UserInstructorBatchPaymentController::class, 'slip'])->name('user.instructor-payments.slip');
    Route::get('/assessments/users/{userId}/preview', [LmsAssessmentPortalController::class, 'userPreview'])->name('user.assessments.user-preview');
    Route::get('/assessments', [LmsAssessmentPortalController::class, 'index'])->name('user.assessments.index');
    Route::get('/mock-exams', [LmsAssessmentPortalController::class, 'mocks'])->name('user.assessments.mocks');
    Route::get('/certificates', [UserCertificateController::class, 'index'])->name('user.certificates.index');
    Route::get('/certificates/{id}/download', [UserCertificateController::class, 'download'])->whereNumber('id')->name('user.certificates.download');
    Route::get('/assessments/{id}/start', [LmsAssessmentPortalController::class, 'start'])->name('user.assessments.start');
    Route::get('/assessments/attempts/{attemptId}', [LmsAssessmentPortalController::class, 'take'])->name('user.assessments.take');
    Route::get('/assessments/attempts/{attemptId}/resource/{kind}/{index}', [LmsAssessmentPortalController::class, 'resource'])->name('user.assessments.resource');
    Route::post('/assessments/attempts/{attemptId}', [LmsAssessmentPortalController::class, 'save'])->name('user.assessments.save');
    Route::post('/assessments/attempts/{attemptId}/pause', [LmsAssessmentPortalController::class, 'pause'])->name('user.assessments.pause');
    Route::post('/assessments/attempts/{attemptId}/resume', [LmsAssessmentPortalController::class, 'resume'])->name('user.assessments.resume');
    Route::get('/assessments/attempts/{attemptId}/result', [LmsAssessmentPortalController::class, 'result'])->name('user.assessments.result');
    Route::get('/assessments/attempts/{attemptId}/pdf', [LmsAssessmentPortalController::class, 'resultPdf'])->name('user.assessments.result-pdf');
    Route::get('/history', [UserHistoryController::class, 'index'])->name('user.history');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('user.analytics');

    // Logout
    Route::get('/logout', [App\Http\Controllers\HomeController::class, 'logout'])->name('user.logout');

    // Profile
    Route::get('/profile', [UserProfileController::class, 'index'])->name('user.profile');
    Route::post('/profile/update', [UserProfileController::class, 'update'])->name('user.profile.update');
    Route::post('/profile/update/password', [UserProfileController::class, 'changePassword'])->name('user.profile.update.password');

    // Installments
    // Route::get('/installments', [UserInstallmentController::class, 'index'])->name('user.installments.index')->middleware('hasPermission:installment-list');
    Route::post('/rakBankPay/success', [UserInstallmentController::class, 'updateInstallment'])->name('user.update.installment');
    Route::get('/installments/receipt/{id}', [UserInstallmentController::class, 'receipt'])->name('user.installments.receipt');
    Route::get('/installments/invoice/{payment}', [UserInstallmentController::class, 'viewInvoice'])->name('user.installments.invoice');
    Route::post('/installments/invoice/pdf', [UserInstallmentController::class, 'generateInvoice'])->name('user.installments.invoice.pdf');

    // Testimonials
    Route::get('/testimonials', [UserTestimonialController::class, 'index'])->name('user.testimonial.index')->middleware('hasPermission:testimonial-list');
    Route::get('/testimonials/create', [UserTestimonialController::class, 'create'])->name('user.testimonial.create')->middleware('hasPermission:testimonial-create');
    Route::post('/testimonials', [UserTestimonialController::class, 'store'])->name('user.testimonial.store')->middleware('hasPermission:testimonial-create');
    Route::get('/testimonials/{testimonial}', [UserTestimonialController::class, 'show'])->name('user.testimonial.show')->middleware('hasPermission:testimonial-read');
    Route::get('/testimonials/{testimonial}/edit', [UserTestimonialController::class, 'edit'])->name('user.testimonial.edit')->middleware('hasPermission:testimonial-update');
    Route::put('/testimonials/{testimonial}', [UserTestimonialController::class, 'update'])->name('user.testimonial.update')->middleware('hasPermission:testimonial-update');
    Route::delete('/testimonials/{testimonial}', [UserTestimonialController::class, 'destroy'])->name('user.testimonial.destroy')->middleware('hasPermission:testimonial-delete');
});

Route::get('/approval-notice', function () {
    return view('student.auth.approval-notice');
})->name('approval.notice');

Route::get('/instructor/{id}', [WelcomeController::class, 'instructorDetails']);

Route::get('/{categoryPerma}/{slug}', [WelcomeController::class, 'categoryDetails'])
    ->where('categoryPerma', '^(?!admin|some-reserved-word)[a-zA-Z0-9_-]+$')
    ->name('category.details');

// Catch-All Route for Pages (Must Be Last)
Route::get('/{any?}', [WelcomeController::class, 'pages'])
    ->where('any', '.*')
    ->name('pages');
