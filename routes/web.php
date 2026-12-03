<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\laravel_example\UserManagement;
use App\Http\Controllers\dashboard\Analytics;
use App\Http\Controllers\dashboard\Crm;
use App\Http\Controllers\dashboard\UnifiedAnalyticsController;
use App\Http\Controllers\language\LanguageController;
use App\Http\Controllers\layouts\CollapsedMenu;
use App\Http\Controllers\layouts\ContentNavbar;
use App\Http\Controllers\layouts\ContentNavSidebar;
use App\Http\Controllers\layouts\Horizontal;
use App\Http\Controllers\layouts\Vertical;
use App\Http\Controllers\layouts\WithoutMenu;
use App\Http\Controllers\layouts\WithoutNavbar;
use App\Http\Controllers\layouts\Fluid;
use App\Http\Controllers\layouts\Container;
use App\Http\Controllers\layouts\Blank;
use App\Http\Controllers\front_pages\Landing;
use App\Http\Controllers\front_pages\Pricing;
use App\Http\Controllers\front_pages\Payment;
use App\Http\Controllers\front_pages\Checkout;
use App\Http\Controllers\front_pages\HelpCenter;
use App\Http\Controllers\front_pages\HelpCenterArticle;
use App\Http\Controllers\apps\Email;
use App\Http\Controllers\apps\Chat;
use App\Http\Controllers\apps\Calendar;
use App\Http\Controllers\apps\Kanban;
use App\Http\Controllers\apps\EcommerceDashboard;
use App\Http\Controllers\apps\EcommerceProductList;
use App\Http\Controllers\apps\EcommerceProductAdd;
use App\Http\Controllers\apps\EcommerceProductCategory;
use App\Http\Controllers\apps\EcommerceOrderList;
use App\Http\Controllers\apps\EcommerceOrderDetails;
use App\Http\Controllers\apps\EcommerceCustomerAll;
use App\Http\Controllers\apps\EcommerceCustomerDetailsOverview;
use App\Http\Controllers\apps\EcommerceCustomerDetailsSecurity;
use App\Http\Controllers\apps\EcommerceCustomerDetailsBilling;
use App\Http\Controllers\apps\EcommerceCustomerDetailsNotifications;
use App\Http\Controllers\apps\EcommerceManageReviews;
use App\Http\Controllers\apps\EcommerceReferrals;
use App\Http\Controllers\apps\EcommerceSettingsDetails;
use App\Http\Controllers\apps\EcommerceSettingsPayments;
use App\Http\Controllers\apps\EcommerceSettingsCheckout;
use App\Http\Controllers\apps\EcommerceSettingsShipping;
use App\Http\Controllers\apps\EcommerceSettingsLocations;
use App\Http\Controllers\apps\EcommerceSettingsNotifications;
use App\Http\Controllers\apps\AcademyDashboard;
use App\Http\Controllers\apps\AcademyCourse;
use App\Http\Controllers\apps\AcademyCourseDetails;
use App\Http\Controllers\apps\LogisticsDashboard;
use App\Http\Controllers\apps\LogisticsFleet;
use App\Http\Controllers\apps\InvoiceList;
use App\Http\Controllers\apps\InvoicePreview;
use App\Http\Controllers\apps\InvoicePrint;
use App\Http\Controllers\apps\InvoiceEdit;
use App\Http\Controllers\apps\InvoiceAdd;
use App\Http\Controllers\apps\UserList;
use App\Http\Controllers\apps\UserViewAccount;
use App\Http\Controllers\apps\UserViewSecurity;
use App\Http\Controllers\apps\UserViewBilling;
use App\Http\Controllers\apps\UserViewNotifications;
use App\Http\Controllers\apps\UserViewConnections;
use App\Http\Controllers\apps\AccessRoles;
use App\Http\Controllers\apps\AccessPermission;
use App\Http\Controllers\pages\UserProfile;
use App\Http\Controllers\pages\UserTeams;
use App\Http\Controllers\pages\UserProjects;
use App\Http\Controllers\pages\UserConnections;
use App\Http\Controllers\pages\AccountSettingsAccount;
use App\Http\Controllers\pages\AccountSettingsSecurity;
use App\Http\Controllers\pages\AccountSettingsBilling;
use App\Http\Controllers\pages\AccountSettingsNotifications;
use App\Http\Controllers\pages\AccountSettingsConnections;
use App\Http\Controllers\pages\Faq;
use App\Http\Controllers\pages\Pricing as PagesPricing;
use App\Http\Controllers\pages\MiscError;
use App\Http\Controllers\pages\MiscUnderMaintenance;
use App\Http\Controllers\pages\MiscComingSoon;
use App\Http\Controllers\pages\MiscNotAuthorized;
use App\Http\Controllers\pages\MiscServerError;
use App\Http\Controllers\authentications\LoginBasic;
use App\Http\Controllers\authentications\LoginCover;
use App\Http\Controllers\authentications\RegisterBasic;
use App\Http\Controllers\authentications\RegisterCover;
use App\Http\Controllers\authentications\RegisterMultiSteps;
use App\Http\Controllers\authentications\VerifyEmailBasic;
use App\Http\Controllers\authentications\VerifyEmailCover;
use App\Http\Controllers\authentications\ResetPasswordBasic;
use App\Http\Controllers\authentications\ResetPasswordCover;
use App\Http\Controllers\authentications\ForgotPasswordBasic;
use App\Http\Controllers\authentications\ForgotPasswordCover;
use App\Http\Controllers\authentications\TwoStepsBasic;
use App\Http\Controllers\authentications\TwoStepsCover;
use App\Http\Controllers\wizard_example\Checkout as WizardCheckout;
use App\Http\Controllers\wizard_example\PropertyListing;
use App\Http\Controllers\wizard_example\CreateDeal;
use App\Http\Controllers\modal\ModalExample;
use App\Http\Controllers\cards\CardBasic;
use App\Http\Controllers\cards\CardAdvance;
use App\Http\Controllers\cards\CardStatistics;
use App\Http\Controllers\cards\CardAnalytics;
use App\Http\Controllers\cards\CardGamifications;
use App\Http\Controllers\cards\CardActions;
use App\Http\Controllers\user_interface\Accordion;
use App\Http\Controllers\user_interface\Alerts;
use App\Http\Controllers\user_interface\Badges;
use App\Http\Controllers\user_interface\Buttons;
use App\Http\Controllers\user_interface\Carousel;
use App\Http\Controllers\user_interface\Collapse;
use App\Http\Controllers\user_interface\Dropdowns;
use App\Http\Controllers\user_interface\Footer;
use App\Http\Controllers\user_interface\ListGroups;
use App\Http\Controllers\user_interface\Modals;
use App\Http\Controllers\user_interface\Navbar;
use App\Http\Controllers\user_interface\Offcanvas;
use App\Http\Controllers\user_interface\PaginationBreadcrumbs;
use App\Http\Controllers\user_interface\Progress;
use App\Http\Controllers\user_interface\Spinners;
use App\Http\Controllers\user_interface\TabsPills;
use App\Http\Controllers\user_interface\Toasts;
use App\Http\Controllers\user_interface\TooltipsPopovers;
use App\Http\Controllers\user_interface\Typography;
use App\Http\Controllers\extended_ui\Avatar;
use App\Http\Controllers\extended_ui\BlockUI;
use App\Http\Controllers\extended_ui\DragAndDrop;
use App\Http\Controllers\extended_ui\MediaPlayer;
use App\Http\Controllers\extended_ui\PerfectScrollbar;
use App\Http\Controllers\extended_ui\StarRatings;
use App\Http\Controllers\extended_ui\SweetAlert;
use App\Http\Controllers\extended_ui\TextDivider;
use App\Http\Controllers\extended_ui\TimelineBasic;
use App\Http\Controllers\extended_ui\TimelineFullscreen;
use App\Http\Controllers\extended_ui\Tour;
use App\Http\Controllers\extended_ui\Treeview;
use App\Http\Controllers\extended_ui\Misc;
use App\Http\Controllers\icons\RiIcons;
use App\Http\Controllers\form_elements\BasicInput;
use App\Http\Controllers\form_elements\InputGroups;
use App\Http\Controllers\form_elements\CustomOptions;
use App\Http\Controllers\form_elements\Editors;
use App\Http\Controllers\form_elements\FileUpload;
use App\Http\Controllers\form_elements\Picker;
use App\Http\Controllers\form_elements\Selects;
use App\Http\Controllers\form_elements\Sliders;
use App\Http\Controllers\form_elements\Switches;
use App\Http\Controllers\form_elements\Extras;
use App\Http\Controllers\form_layouts\VerticalForm;
use App\Http\Controllers\form_layouts\HorizontalForm;
use App\Http\Controllers\form_layouts\StickyActions;
use App\Http\Controllers\form_wizard\Numbered as FormWizardNumbered;
use App\Http\Controllers\form_wizard\Icons as FormWizardIcons;
use App\Http\Controllers\form_validation\Validation;
use App\Http\Controllers\tables\Basic as TablesBasic;
use App\Http\Controllers\tables\DatatableBasic;
use App\Http\Controllers\tables\DatatableAdvanced;
use App\Http\Controllers\tables\DatatableExtensions;
use App\Http\Controllers\charts\ApexCharts;
use App\Http\Controllers\charts\ChartJs;
use App\Http\Controllers\maps\Leaflet;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PWRController;
use App\Http\Controllers\LIPController;
use App\Http\Controllers\TvetController;
use App\Http\Controllers\IGGController;
use App\Http\Controllers\SocialEngagementController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\PWRDashboardController;
use App\Http\Controllers\PSCDashboardController;
use App\Http\Controllers\PSCController;
use App\Http\Controllers\LIPDashboardController;
use App\Http\Controllers\EDTController;

// // Login pages
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::group(['middleware' => ['auth']], function() {

Route::get('/pwr-data', function () {

    $data = DB::connection('pgsql_odk')
        ->table('RISE_PWR')   // ✅ your correct view name
        ->limit(1000)
        ->get();

    return response()->json($data);

});

// ==================== DASHBOARDS GROUP ====================
Route::prefix('dashboard')->name('dashboard.')->group(function () {

    // PWR Dashboard
    Route::prefix('pwr')->name('pwr.')->group(function () {
        Route::get('/', [PWRDashboardController::class, 'index'])->name('index');
        Route::get('/filters', [PWRDashboardController::class, 'getFilterOptions'])->name('filters');
        Route::get('/data', [PWRDashboardController::class, 'getDashboardData'])->name('data');
    });
  
    // PSC Dashboard Routes
     Route::prefix('psc')->name('psc.')->group(function () {
     Route::get('/', [PSCDashboardController::class, 'index'])->name('index');
     Route::get('/filters', [PSCDashboardController::class, 'getFilterOptions'])->name('filters');
     Route::get('/data', [PSCDashboardController::class, 'getDashboardData'])->name('data');
     
    });

    // LIP Dashboard Routes
    Route::prefix('lip')->name('lip.')->group(function () {
    Route::get('/', [LIPDashboardController::class, 'index'])->name('index');
    Route::get('/filters', [LIPDashboardController::class, 'getFilterOptions'])->name('filters');
    Route::get('/data', [LIPDashboardController::class, 'getDashboardData'])->name('data');
    });


    // Unified Program Analytics Dashboard
    Route::get('/modules-analytics', [UnifiedAnalyticsController::class, 'index'])->name('modules-analytics');
    Route::get('/modules-analytics/filters', [UnifiedAnalyticsController::class, 'getFilterOptions'])->name('modules-analytics.filters');
    Route::get('/modules-analytics/data', [UnifiedAnalyticsController::class, 'getData'])->name('modules-analytics.data');

 // Poverty Dashboard
    Route::get('/poverty-dashboard', function () {
        return view('content.dashboard.dashboards-poverty-analytics');
    })->name('poverty-dashboard');

    // eCommerce Dashboard (placeholder)
    Route::get('/ecommerce', function () {
        return view('dashboards.ecommerce');
    })->name('ecommerce');

    // CRM Dashboard (placeholder)
    Route::get('/crm', function () {
        return view('dashboards.crm');
    })->name('crm');

    // Analytics Dashboard (placeholder)
    Route::get('/analytics', function () {
        return view('dashboards.analytics');
    })->name('analytics');

    // Logistics Dashboard (placeholder)
    Route::get('/logistics', function () {
        return view('dashboards.logistics');
    })->name('logistics');

    // Academy Dashboard (placeholder)
    Route::get('/academy', function () {
        return view('dashboards.academy');
    })->name('academy');
});

// PWR Routes
Route::get('/pwr', [PWRController::class, 'index'])->name('pwr-index');
Route::get('/get-pwr-data', [PWRController::class, 'getPWRData']);
Route::get('/get-pwr-filter-options', [PWRController::class, 'getFilterOptions']);
Route::get('/get-tehsils/{districtId}', [PWRController::class, 'getTehsilsByDistrict']);
Route::get('/get-ucs/{tehsilId}', [PWRController::class, 'getUcsByTehsil']);
Route::get('/get-villages/{ucId}', [PWRController::class, 'getVillagesByUc']);
Route::post('/pwr/sync', [PWRController::class, 'sync'])->name('pwr.sync');
Route::get('/pwr/{id}', [PWRController::class, 'show'])->name('pwr-show');

Route::get('/pwr/pending', [PWRController::class, 'pending'])->name('pwr.pending');
Route::put('/pwr/{id}', [PWRController::class, 'update'])->name('pwr.update');
Route::post('/pwr/{id}/approve', [PWRController::class, 'approve'])->name('pwr.approve');
Route::post('/pwr/{id}/reject', [PWRController::class, 'reject'])->name('pwr.reject');
Route::post('/pwr/{id}/archive', [PWRController::class, 'archive'])->name('pwr.archive');



// LIP Routes
Route::get('/lip', [LIPController::class, 'index'])->name('lip-index');
Route::get('/get-lip-data', [LIPController::class, 'getLipData']);
Route::get('/get-lip-filter-options', [LIPController::class, 'getFilterOptions']);
Route::get('/get-lip-tehsils/{districtId}', [LIPController::class, 'getTehsilsByDistrict']);
Route::get('/get-lip-ucs/{tehsilId}', [LIPController::class, 'getUcsByTehsil']);
Route::get('/get-lip-villages/{ucId}', [LIPController::class, 'getVillagesByUc']);
Route::post('/lip/search-cnic', [LIPController::class, 'searchCnic'])->name('lip.search-cnic');
Route::get('/lip/create', [LIPController::class, 'create'])->name('lip.create');
Route::post('/lip', [LIPController::class, 'store'])->name('lip.store');
Route::get('/lip/{id}', [LIPController::class, 'show'])->name('lip.show');
Route::put('/lip/{id}', [LIPController::class, 'update'])->name('lip.update');
Route::post('/lip/{id}/submit', [LIPController::class, 'submitForApproval'])->name('lip.submit');
Route::post('/lip/{id}/approve', [LIPController::class, 'approve'])->name('lip.approve');
Route::post('/lip/{id}/under-review', [LIPController::class, 'sendToUnderReview'])->name('lip.under-review');
Route::post('/lip/{id}/reject', [LIPController::class, 'reject'])->name('lip.reject');


// TVET Routes
Route::get('/tvet', [TvetController::class, 'index'])->name('tvet-index');
Route::get('/get-tvet-data', [TvetController::class, 'getTvetData']);
Route::get('/get-tvet-filter-options', [TvetController::class, 'getFilterOptions']);
Route::get('/get-tvet-tehsils/{districtId}', [TvetController::class, 'getTehsilsByDistrict']);
Route::get('/get-tvet-ucs/{tehsilId}', [TvetController::class, 'getUcsByTehsil']);
Route::get('/get-tvet-villages/{ucId}', [TvetController::class, 'getVillagesByUc']);
Route::get('/tvet/create', [TvetController::class, 'create'])->name('tvet.create');
Route::post('/tvet', [TvetController::class, 'store'])->name('tvet.store');
Route::get('/tvet/{id}', [TvetController::class, 'show'])->name('tvet.show');
Route::get('/tvet/{id}/edit', [TvetController::class, 'edit'])->name('tvet.edit');
Route::put('/tvet/{id}', [TvetController::class, 'update'])->name('tvet.update');
Route::post('/tvet/{id}/submit', [TvetController::class, 'submitForApproval'])->name('tvet.submit');
Route::post('/tvet/{id}/approve', [TvetController::class, 'approve'])->name('tvet.approve');
Route::post('/tvet/{id}/under-review', [TvetController::class, 'sendToUnderReview'])->name('tvet.under-review');
Route::post('/tvet/{id}/reject', [TvetController::class, 'reject'])->name('tvet.reject');
Route::post('/tvet/{id}/completion-status', [TvetController::class, 'updateCompletionStatus'])->name('tvet.completion-status');




// IGG Routes
Route::middleware(['auth'])->group(function () {
    Route::get('igg/nfr', [\App\Http\Controllers\IggNfrController::class, 'index'])->name('igg.nfr.index');
    Route::get('igg/nfr/generate', [\App\Http\Controllers\IggNfrController::class, 'generateForm'])->name('igg.nfr.generate-form');
    Route::post('igg/nfr/generate', [\App\Http\Controllers\IggNfrController::class, 'generate'])->name('igg.nfr.generate');
    Route::get('igg/nfr/{id}', [\App\Http\Controllers\IggNfrController::class, 'show'])->name('igg.nfr.show');
    Route::get('igg/nfr/{id}/download', [\App\Http\Controllers\IggNfrController::class, 'downloadPdf'])->name('igg.nfr.download');
    Route::post('igg/nfr/{nfrId}/remove/{iggId}', [\App\Http\Controllers\IggNfrController::class, 'removeBeneficiary'])->name('igg.nfr.remove-beneficiary');
    Route::post('igg/nfr/{id}/void', [\App\Http\Controllers\IggNfrController::class, 'void'])->name('igg.nfr.void');
});
// Eligible PSC list (HO/Admin only) - GET
Route::get('/igg/eligible', [IGGController::class, 'eligiblePscList'])
    ->name('igg.eligible')
    ->middleware('can:igg-list');

// Bulk approve and create IGG - POST
Route::post('/igg/approve-and-create-bulk', [IGGController::class, 'approveAndCreateBulk'])
    ->name('igg.approve-and-create-bulk')
    ->middleware('auth');

// Get data for DataTable
Route::get('/igg/get-data', [IGGController::class, 'getIggData'])
    ->name('igg.get-data')
    ->middleware('can:igg-list');

// Search related PSC/LIP data by CNIC
Route::post('/igg/search-related-data', [IGGController::class, 'searchRelatedData'])
    ->name('igg.search-related-data')
    ->middleware('can:igg-create');

// Bulk PDF report generation
Route::post('/igg/bulk-pdf', [IGGController::class, 'bulkPdfRequest'])
    ->name('igg.bulkPdf.request')
    ->middleware('auth');

Route::get('/igg/bulk-pdf/{id}/status', [IGGController::class, 'bulkPdfStatus'])
    ->name('igg.bulkPdf.status')
    ->middleware('auth');

Route::get('/igg/bulk-pdf/{id}/download', [IGGController::class, 'bulkPdfDownload'])
    ->name('igg.bulkPdf.download')
    ->middleware('auth');

// Create IGG form
Route::get('/igg/create', [IGGController::class, 'create'])
    ->name('igg.create')
    ->middleware('can:igg-create');

// Store IGG record
Route::post('/igg', [IGGController::class, 'store'])
    ->name('igg.store')
    ->middleware('can:igg-create');

// List IGG records (with status filter)
Route::get('/igg', [IGGController::class, 'index'])
    ->name('igg-index')
    ->middleware('can:igg-list');

// --- Wildcard {id} routes go LAST ---

// Route::get('/igg/{id}', [IGGController::class, 'show'])
//     ->name('igg.show')
//     ->middleware('can:igg-list');
//Route::get('igg/{id}', [IGGController::class, 'show'])->name('igg.show')->whereUuid('id');
Route::get('igg/{id}', [IGGController::class, 'show'])
    ->name('igg.show')
    ->middleware('can:igg-list')
    ->whereUuid('id');


Route::get('/igg/{id}/edit', [IGGController::class, 'edit'])
    ->name('igg.edit')
    ->middleware('can:igg-edit');

Route::put('/igg/{id}', [IGGController::class, 'update'])
    ->name('igg.update')
    ->middleware('can:igg-edit');

Route::delete('/igg/{id}', [IGGController::class, 'destroy'])
    ->name('igg.destroy')
    ->middleware('can:igg-delete');

Route::get('/igg/{id}/pdf', [IGGController::class, 'downloadPdf'])
    ->name('igg.pdf')
    ->middleware('can:igg-list');

Route::post('/igg/{id}/send-to-procurement', [IGGController::class, 'sendToProcurement'])
    ->name('igg.send-to-procurement')
    ->middleware('auth');

Route::post('/igg/{id}/return-to-account-trade', [IGGController::class, 'returnToAccountTrade'])
    ->name('igg.return-to-account-trade')
    ->middleware('auth');

Route::post('/igg/{id}/mark-distribution-done', [IGGController::class, 'markDistributionDone'])
    ->name('igg.mark-distribution-done')
    ->middleware('auth');

Route::post('/igg/{id}/return-to-procurement', [IGGController::class, 'returnToProcurement'])
    ->name('igg.return-to-procurement')
    ->middleware('auth');

Route::post('/igg/{id}/approve', [IGGController::class, 'approve'])
    ->name('igg.approve')
    ->middleware('auth');

// Location cascading endpoints
Route::get('/get-igg-tehsils/{districtId}', [IGGController::class, 'getTehsilsByDistrict'])
    ->name('igg.get-tehsils');

Route::get('/get-igg-ucs/{tehsilId}', [IGGController::class, 'getUcsByTehsil'])
    ->name('igg.get-ucs');

Route::get('/get-igg-villages/{ucId}', [IGGController::class, 'getVillagesByUc'])
    ->name('igg.get-villages');


// EDT Routes

Route::prefix('edt')->name('edt.')->group(function () {
    Route::get('/', [EDTController::class, 'index'])->name('index');
    Route::get('/get-data', [EDTController::class, 'getData'])->name('data');
    Route::post('/sync', [EDTController::class, 'sync'])->name('sync');

    Route::get('/{id}', [EDTController::class, 'show'])->whereUuid('id')->name('show');
    Route::put('/{id}', [EDTController::class, 'update'])->whereUuid('id')->name('update');
    Route::post('/{id}/forward', [EDTController::class, 'forward'])->whereUuid('id')->name('forward');
    Route::post('/{id}/under-review', [EDTController::class, 'underReview'])->whereUuid('id')->name('under-review');
    Route::post('/{id}/approve', [EDTController::class, 'approve'])->whereUuid('id')->name('approve');

    // EDT Roster members
    Route::post('/{id}/participants', [EDTController::class, 'storeParticipant'])->whereUuid('id')->name('participants.store');
    Route::put('/{id}/participants/{participant}', [EDTController::class, 'updateParticipant'])->whereUuid('id')->whereNumber('participant')->name('participants.update');
    Route::delete('/{id}/participants/{participant}', [EDTController::class, 'destroyParticipant'])->whereUuid('id')->whereNumber('participant')->name('participants.destroy');
    Route::post('/export', [EDTController::class, 'export'])->name('export');
    Route::get('/{id}/pdf', [EDTController::class, 'downloadPdf'])->whereUuid('id')->name('pdf');

});





//Social Engagements
Route::resource('social-engagement', SocialEngagementController::class)->names('social-engagement');
Route::post('/social-engagement/{id}/submit', [SocialEngagementController::class, 'submitForApproval'])->name('social-engagement.submit');
Route::post('/social-engagement/{id}/under-review', [SocialEngagementController::class, 'sendToUnderReview'])->name('social-engagement.under-review');
Route::post('/social-engagement/{id}/approve', [SocialEngagementController::class, 'approve'])->name('social-engagement.approve');




 // PSC Routes
    Route::prefix('psc')->group(function () {
        Route::get('/', [PSCController::class, 'index'])->name('psc.index');
        Route::get('/get-data', [PSCController::class, 'getPSCData'])->name('psc.get-data');
        Route::get('/get-filter-options', [PSCController::class, 'getFilterOptions'])->name('psc.filter-options');
        Route::post('/sync', [PSCController::class, 'sync'])->name('psc.sync');
        Route::get('/{id}', [PSCController::class, 'show'])->name('psc.show');
        Route::put('/{id}', [PSCController::class, 'update'])->name('psc.update');
        Route::post('/{id}/forward', [PSCController::class, 'forward'])->name('psc.forward');
        Route::post('/{id}/under-review', [PSCController::class, 'underReview'])->name('psc.under-review');
        Route::post('/{id}/approve', [PSCController::class, 'approve'])->name('psc.approve');


        Route::get('/test-score', [PSCController::class, 'testScore']);
    Route::get('/test-score/{id}', [PSCController::class, 'testSingleScore']);
    Route::get('/{id}/calculate-score', [PSCController::class, 'calculateScore']);
    Route::post('/recalculate-all-scores', [PSCController::class, 'recalculateAllScores']);

Route::post('/{id}/add-family-member', [PSCController::class, 'addFamilyMember'])->name('psc.add-family-member');
Route::delete('/{id}/family-member/{memberId}', [PSCController::class, 'deleteFamilyMember'])->name('psc.delete-family-member');
     Route::post('/{id}/image/{field}', [PSCController::class, 'updateImage'])->name('psc.update-image');

    });




    // Protected routes go here
// Main Page Route
Route::get('/', [Analytics::class, 'index'])->name('dashboard-analytics');
Route::get('/dashboard/analytics', [Analytics::class, 'index'])->name('dashboard-analytics-page');
Route::get('/dashboard/crm', [Crm::class, 'index'])->name('dashboard-crm');
// locale
Route::get('/lang/{locale}', [LanguageController::class, 'swap']);

//salman created controller
Route::resource('users', UserController::class);
Route::get('/getusers', [UserController::class, 'getUsers'])->name('users.get');
Route::get('/get-roles', [UserController::class, 'getRoles']);
Route::get('/get-districts', [UserController::class, 'getDistricts']);

Route::resource('roles', RoleController::class);
Route::prefix('settings')->name('settings-')->group(function () {
    Route::resource('locations', LocationController::class);
});


// Additional AJAX routes
Route::get('/get-roles-list', [RoleController::class, 'getRolesList']);
Route::get('/get-all-permissions', [RoleController::class, 'getAllPermissions']);
Route::get('/get-locations', [LocationController::class, 'getLocations']);
Route::post('/locations', [LocationController::class, 'store']);
Route::put('/locations/{id}', [LocationController::class, 'update']);
Route::delete('/locations/{id}', [LocationController::class, 'destroy']);


// layout
Route::get('/layouts/collapsed-menu', [CollapsedMenu::class, 'index'])->name('layouts-collapsed-menu');
Route::get('/layouts/content-navbar', [ContentNavbar::class, 'index'])->name('layouts-content-navbar');
Route::get('/layouts/content-nav-sidebar', [ContentNavSidebar::class, 'index'])->name('layouts-content-nav-sidebar');
Route::get('/layouts/horizontal', [Horizontal::class, 'index'])->name('layouts-horizontal');
Route::get('/layouts/vertical', [Vertical::class, 'index'])->name('layouts-vertical');
Route::get('/layouts/without-menu', [WithoutMenu::class, 'index'])->name('layouts-without-menu');
Route::get('/layouts/without-navbar', [WithoutNavbar::class, 'index'])->name('layouts-without-navbar');
Route::get('/layouts/fluid', [Fluid::class, 'index'])->name('layouts-fluid');
Route::get('/layouts/container', [Container::class, 'index'])->name('layouts-container');
Route::get('/layouts/blank', [Blank::class, 'index'])->name('layouts-blank');

// Front Pages
Route::get('/front-pages/landing', [Landing::class, 'index'])->name('front-pages-landing');
Route::get('/front-pages/pricing', [Pricing::class, 'index'])->name('front-pages-pricing');
Route::get('/front-pages/payment', [Payment::class, 'index'])->name('front-pages-payment');
Route::get('/front-pages/checkout', [Checkout::class, 'index'])->name('front-pages-checkout');
Route::get('/front-pages/help-center', [HelpCenter::class, 'index'])->name('front-pages-help-center');
Route::get('/front-pages/help-center-article', [HelpCenterArticle::class, 'index'])->name('front-pages-help-center-article');

// apps
Route::get('/app/email', [Email::class, 'index'])->name('app-email');
Route::get('/app/chat', [Chat::class, 'index'])->name('app-chat');
Route::get('/app/calendar', [Calendar::class, 'index'])->name('app-calendar');
Route::get('/app/kanban', [Kanban::class, 'index'])->name('app-kanban');
Route::get('/app/ecommerce/dashboard', [EcommerceDashboard::class, 'index'])->name('app-ecommerce-dashboard');
Route::get('/app/ecommerce/product/list', [EcommerceProductList::class, 'index'])->name('app-ecommerce-product-list');
Route::get('/app/ecommerce/product/add', [EcommerceProductAdd::class, 'index'])->name('app-ecommerce-product-add');
Route::get('/app/ecommerce/product/category', [EcommerceProductCategory::class, 'index'])->name('app-ecommerce-product-category');
Route::get('/app/ecommerce/order/list', [EcommerceOrderList::class, 'index'])->name('app-ecommerce-order-list');
Route::get('/app/ecommerce/order/details', [EcommerceOrderDetails::class, 'index'])->name('app-ecommerce-order-details');
Route::get('/app/ecommerce/customer/all', [EcommerceCustomerAll::class, 'index'])->name('app-ecommerce-customer-all');
Route::get('/app/ecommerce/customer/details/overview', [EcommerceCustomerDetailsOverview::class, 'index'])->name('app-ecommerce-customer-details-overview');
Route::get('/app/ecommerce/customer/details/security', [EcommerceCustomerDetailsSecurity::class, 'index'])->name('app-ecommerce-customer-details-security');
Route::get('/app/ecommerce/customer/details/billing', [EcommerceCustomerDetailsBilling::class, 'index'])->name('app-ecommerce-customer-details-billing');
Route::get('/app/ecommerce/customer/details/notifications', [EcommerceCustomerDetailsNotifications::class, 'index'])->name('app-ecommerce-customer-details-notifications');
Route::get('/app/ecommerce/manage/reviews', [EcommerceManageReviews::class, 'index'])->name('app-ecommerce-manage-reviews');
Route::get('/app/ecommerce/referrals', [EcommerceReferrals::class, 'index'])->name('app-ecommerce-referrals');
Route::get('/app/ecommerce/settings/details', [EcommerceSettingsDetails::class, 'index'])->name('app-ecommerce-settings-details');
Route::get('/app/ecommerce/settings/payments', [EcommerceSettingsPayments::class, 'index'])->name('app-ecommerce-settings-payments');
Route::get('/app/ecommerce/settings/checkout', [EcommerceSettingsCheckout::class, 'index'])->name('app-ecommerce-settings-checkout');
Route::get('/app/ecommerce/settings/shipping', [EcommerceSettingsShipping::class, 'index'])->name('app-ecommerce-settings-shipping');
Route::get('/app/ecommerce/settings/locations', [EcommerceSettingsLocations::class, 'index'])->name('app-ecommerce-settings-locations');
Route::get('/app/ecommerce/settings/notifications', [EcommerceSettingsNotifications::class, 'index'])->name('app-ecommerce-settings-notifications');
Route::get('/app/academy/dashboard', [AcademyDashboard::class, 'index'])->name('app-academy-dashboard');
Route::get('/app/academy/course', [AcademyCourse::class, 'index'])->name('app-academy-course');
Route::get('/app/academy/course-details', [AcademyCourseDetails::class, 'index'])->name('app-academy-course-details');
Route::get('/app/logistics/dashboard', [LogisticsDashboard::class, 'index'])->name('app-logistics-dashboard');
Route::get('/app/logistics/fleet', [LogisticsFleet::class, 'index'])->name('app-logistics-fleet');
Route::get('/app/invoice/list', [InvoiceList::class, 'index'])->name('app-invoice-list');
Route::get('/app/invoice/preview', [InvoicePreview::class, 'index'])->name('app-invoice-preview');
Route::get('/app/invoice/print', [InvoicePrint::class, 'index'])->name('app-invoice-print');
Route::get('/app/invoice/edit', [InvoiceEdit::class, 'index'])->name('app-invoice-edit');
Route::get('/app/invoice/add', [InvoiceAdd::class, 'index'])->name('app-invoice-add');
Route::get('/app/user/list', [UserList::class, 'index'])->name('app-user-list');
Route::get('/app/user/view/account', [UserViewAccount::class, 'index'])->name('app-user-view-account');
Route::get('/app/user/view/security', [UserViewSecurity::class, 'index'])->name('app-user-view-security');
Route::get('/app/user/view/billing', [UserViewBilling::class, 'index'])->name('app-user-view-billing');
Route::get('/app/user/view/notifications', [UserViewNotifications::class, 'index'])->name('app-user-view-notifications');
Route::get('/app/user/view/connections', [UserViewConnections::class, 'index'])->name('app-user-view-connections');
Route::get('/app/access-roles', [AccessRoles::class, 'index'])->name('app-access-roles');
Route::get('/app/access-permission', [AccessPermission::class, 'index'])->name('app-access-permission');

// pages
Route::get('/pages/profile-user', [UserProfile::class, 'index'])->name('pages-profile-user');
Route::get('/pages/profile-teams', [UserTeams::class, 'index'])->name('pages-profile-teams');
Route::get('/pages/profile-projects', [UserProjects::class, 'index'])->name('pages-profile-projects');
Route::get('/pages/profile-connections', [UserConnections::class, 'index'])->name('pages-profile-connections');
Route::get('/pages/account-settings-account', [AccountSettingsAccount::class, 'index'])->name('pages-account-settings-account');
Route::get('/pages/account-settings-security', [AccountSettingsSecurity::class, 'index'])->name('pages-account-settings-security');
Route::get('/pages/account-settings-billing', [AccountSettingsBilling::class, 'index'])->name('pages-account-settings-billing');
Route::get('/pages/account-settings-notifications', [AccountSettingsNotifications::class, 'index'])->name('pages-account-settings-notifications');
Route::get('/pages/account-settings-connections', [AccountSettingsConnections::class, 'index'])->name('pages-account-settings-connections');
Route::get('/pages/faq', [Faq::class, 'index'])->name('pages-faq');
Route::get('/pages/pricing', [PagesPricing::class, 'index'])->name('pages-pricing');
Route::get('/pages/misc-error', [MiscError::class, 'index'])->name('pages-misc-error');
Route::get('/pages/misc-under-maintenance', [MiscUnderMaintenance::class, 'index'])->name('pages-misc-under-maintenance');
Route::get('/pages/misc-comingsoon', [MiscComingSoon::class, 'index'])->name('pages-misc-comingsoon');
Route::get('/pages/misc-not-authorized', [MiscNotAuthorized::class, 'index'])->name('pages-misc-not-authorized');
Route::get('/pages/misc-server-error', [MiscServerError::class, 'index'])->name('pages-misc-server-error');

// authentication
Route::get('/auth/login-basic', [LoginBasic::class, 'index'])->name('auth-login-basic');
Route::get('/auth/login-cover', [LoginCover::class, 'index'])->name('auth-login-cover');
Route::get('/auth/register-basic', [RegisterBasic::class, 'index'])->name('auth-register-basic');
Route::get('/auth/register-cover', [RegisterCover::class, 'index'])->name('auth-register-cover');
Route::get('/auth/register-multisteps', [RegisterMultiSteps::class, 'index'])->name('auth-register-multisteps');
Route::get('/auth/verify-email-basic', [VerifyEmailBasic::class, 'index'])->name('auth-verify-email-basic');
Route::get('/auth/verify-email-cover', [VerifyEmailCover::class, 'index'])->name('auth-verify-email-cover');
Route::get('/auth/reset-password-basic', [ResetPasswordBasic::class, 'index'])->name('auth-reset-password-basic');
Route::get('/auth/reset-password-cover', [ResetPasswordCover::class, 'index'])->name('auth-reset-password-cover');
Route::get('/auth/forgot-password-basic', [ForgotPasswordBasic::class, 'index'])->name('auth-forgot-password-basic');
Route::get('/auth/forgot-password-cover', [ForgotPasswordCover::class, 'index'])->name('auth-forgot-password-cover');
Route::get('/auth/two-steps-basic', [TwoStepsBasic::class, 'index'])->name('auth-two-steps-basic');
Route::get('/auth/two-steps-cover', [TwoStepsCover::class, 'index'])->name('auth-two-steps-cover');

// wizard example
Route::get('/wizard/ex-checkout', [WizardCheckout::class, 'index'])->name('wizard-ex-checkout');
Route::get('/wizard/ex-property-listing', [PropertyListing::class, 'index'])->name('wizard-ex-property-listing');
Route::get('/wizard/ex-create-deal', [CreateDeal::class, 'index'])->name('wizard-ex-create-deal');

// modal
Route::get('/modal-examples', [ModalExample::class, 'index'])->name('modal-examples');

// cards
Route::get('/cards/basic', [CardBasic::class, 'index'])->name('cards-basic');
Route::get('/cards/advance', [CardAdvance::class, 'index'])->name('cards-advance');
Route::get('/cards/statistics', [CardStatistics::class, 'index'])->name('cards-statistics');
Route::get('/cards/analytics', [CardAnalytics::class, 'index'])->name('cards-analytics');
Route::get('/cards/gamifications', [CardGamifications::class, 'index'])->name('cards-gamifications');
Route::get('/cards/actions', [CardActions::class, 'index'])->name('cards-actions');

// User Interface
Route::get('/ui/accordion', [Accordion::class, 'index'])->name('ui-accordion');
Route::get('/ui/alerts', [Alerts::class, 'index'])->name('ui-alerts');
Route::get('/ui/badges', [Badges::class, 'index'])->name('ui-badges');
Route::get('/ui/buttons', [Buttons::class, 'index'])->name('ui-buttons');
Route::get('/ui/carousel', [Carousel::class, 'index'])->name('ui-carousel');
Route::get('/ui/collapse', [Collapse::class, 'index'])->name('ui-collapse');
Route::get('/ui/dropdowns', [Dropdowns::class, 'index'])->name('ui-dropdowns');
Route::get('/ui/footer', [Footer::class, 'index'])->name('ui-footer');
Route::get('/ui/list-groups', [ListGroups::class, 'index'])->name('ui-list-groups');
Route::get('/ui/modals', [Modals::class, 'index'])->name('ui-modals');
Route::get('/ui/navbar', [Navbar::class, 'index'])->name('ui-navbar');
Route::get('/ui/offcanvas', [Offcanvas::class, 'index'])->name('ui-offcanvas');
Route::get('/ui/pagination-breadcrumbs', [PaginationBreadcrumbs::class, 'index'])->name('ui-pagination-breadcrumbs');
Route::get('/ui/progress', [Progress::class, 'index'])->name('ui-progress');
Route::get('/ui/spinners', [Spinners::class, 'index'])->name('ui-spinners');
Route::get('/ui/tabs-pills', [TabsPills::class, 'index'])->name('ui-tabs-pills');
Route::get('/ui/toasts', [Toasts::class, 'index'])->name('ui-toasts');
Route::get('/ui/tooltips-popovers', [TooltipsPopovers::class, 'index'])->name('ui-tooltips-popovers');
Route::get('/ui/typography', [Typography::class, 'index'])->name('ui-typography');

// extended ui
Route::get('/extended/ui-avatar', [Avatar::class, 'index'])->name('extended-ui-avatar');
Route::get('/extended/ui-blockui', [BlockUI::class, 'index'])->name('extended-ui-blockui');
Route::get('/extended/ui-drag-and-drop', [DragAndDrop::class, 'index'])->name('extended-ui-drag-and-drop');
Route::get('/extended/ui-media-player', [MediaPlayer::class, 'index'])->name('extended-ui-media-player');
Route::get('/extended/ui-perfect-scrollbar', [PerfectScrollbar::class, 'index'])->name('extended-ui-perfect-scrollbar');
Route::get('/extended/ui-star-ratings', [StarRatings::class, 'index'])->name('extended-ui-star-ratings');
Route::get('/extended/ui-sweetalert2', [SweetAlert::class, 'index'])->name('extended-ui-sweetalert2');
Route::get('/extended/ui-text-divider', [TextDivider::class, 'index'])->name('extended-ui-text-divider');
Route::get('/extended/ui-timeline-basic', [TimelineBasic::class, 'index'])->name('extended-ui-timeline-basic');
Route::get('/extended/ui-timeline-fullscreen', [TimelineFullscreen::class, 'index'])->name('extended-ui-timeline-fullscreen');
Route::get('/extended/ui-tour', [Tour::class, 'index'])->name('extended-ui-tour');
Route::get('/extended/ui-treeview', [Treeview::class, 'index'])->name('extended-ui-treeview');
Route::get('/extended/ui-misc', [Misc::class, 'index'])->name('extended-ui-misc');

// icons
Route::get('/icons/icons-ri', [RiIcons::class, 'index'])->name('icons-ri');

// form elements
Route::get('/forms/basic-inputs', [BasicInput::class, 'index'])->name('forms-basic-inputs');
Route::get('/forms/input-groups', [InputGroups::class, 'index'])->name('forms-input-groups');
Route::get('/forms/custom-options', [CustomOptions::class, 'index'])->name('forms-custom-options');
Route::get('/forms/editors', [Editors::class, 'index'])->name('forms-editors');
Route::get('/forms/file-upload', [FileUpload::class, 'index'])->name('forms-file-upload');
Route::get('/forms/pickers', [Picker::class, 'index'])->name('forms-pickers');
Route::get('/forms/selects', [Selects::class, 'index'])->name('forms-selects');
Route::get('/forms/sliders', [Sliders::class, 'index'])->name('forms-sliders');
Route::get('/forms/switches', [Switches::class, 'index'])->name('forms-switches');
Route::get('/forms/extras', [Extras::class, 'index'])->name('forms-extras');

// form layouts
Route::get('/form/layouts-vertical', [VerticalForm::class, 'index'])->name('form-layouts-vertical');
Route::get('/form/layouts-horizontal', [HorizontalForm::class, 'index'])->name('form-layouts-horizontal');
Route::get('/form/layouts-sticky', [StickyActions::class, 'index'])->name('form-layouts-sticky');

// form wizards
Route::get('/form/wizard-numbered', [FormWizardNumbered::class, 'index'])->name('form-wizard-numbered');
Route::get('/form/wizard-icons', [FormWizardIcons::class, 'index'])->name('form-wizard-icons');
Route::get('/form/validation', [Validation::class, 'index'])->name('form-validation');

// tables
Route::get('/tables/basic', [TablesBasic::class, 'index'])->name('tables-basic');
Route::get('/tables/datatables-basic', [DatatableBasic::class, 'index'])->name('tables-datatables-basic');
Route::get('/tables/datatables-advanced', [DatatableAdvanced::class, 'index'])->name('tables-datatables-advanced');
Route::get('/tables/datatables-extensions', [DatatableExtensions::class, 'index'])->name('tables-datatables-extensions');

// charts
Route::get('/charts/apex', [ApexCharts::class, 'index'])->name('charts-apex');
Route::get('/charts/chartjs', [ChartJs::class, 'index'])->name('charts-chartjs');

// maps
Route::get('/maps/leaflet', [Leaflet::class, 'index'])->name('maps-leaflet');

// laravel example
Route::get('/laravel/user-management', [UserManagement::class, 'UserManagement'])->name('laravel-example-user-management');
Route::resource('/user-list', UserManagement::class);

});
