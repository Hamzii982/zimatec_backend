<?php

use App\Http\Controllers\Admin\ActivityTimelineController;
use App\Http\Controllers\Admin\AdminLagerController;
use App\Http\Controllers\Admin\BauteilController;
use App\Http\Controllers\Admin\EmailController;
use App\Http\Controllers\Admin\FeedbackController;
use App\Http\Controllers\Admin\FraesdataController as AdminFraesdataController;
use App\Http\Controllers\Admin\HomeController as AdminHome;
use App\Http\Controllers\Admin\MaterialTypeController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\ProjectController as AdminProject;
use App\Http\Controllers\Admin\ProjectOfferController;
use App\Http\Controllers\Admin\Settings\EmailTemplateController;
use App\Http\Controllers\Admin\Settings\MachineController;
use App\Http\Controllers\Admin\Settings\MachineSettingsController;
use App\Http\Controllers\Admin\Settings\MaterialThresholdController;
use App\Http\Controllers\Admin\Settings\ProjectServicesController;
use App\Http\Controllers\Admin\Settings\ProjectSettingsController;
use App\Http\Controllers\Admin\Settings\RoleController;
use App\Http\Controllers\Admin\ShelfController as AdminShelfController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\SupplierOfferController;
use App\Http\Controllers\Admin\SupplierProjectController;
use App\Http\Controllers\Admin\TablarController as AdminTablarController;
use App\Http\Controllers\Admin\TimeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\Workflow\AssignmentController as AdminWorkflowAssignmentController;
use App\Http\Controllers\Admin\Workflow\StageController as AdminWorkflowStageController;
use App\Http\Controllers\AiChatController;
use App\Http\Controllers\FeedbackController as PublicFeedbackController;
use App\Http\Controllers\FraesdataController as PublicFraesdataController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\PrinterProblemAttachmentController;
use App\Http\Controllers\PrinterProblemController;
use App\Http\Controllers\PrinterProblemEmailController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SchedulerController;
use App\Http\Controllers\SheetManagementController;
use App\Http\Controllers\TablarController;
use App\Http\Controllers\TimeRecordController;
use App\Http\Controllers\UserController as User;
use App\Http\Controllers\Workflow\ProjectStepController as WorkflowProjectStepController;
use App\Http\Controllers\Workflow\WorkflowController as WorkflowWorkflowController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes();

Route::get('/ping', function () {
    return response()->json(['status' => 'alive']);
});

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home', [HomeController::class, 'index']);
Route::post('/assistant/ask-recommendations', [AiChatController::class, 'ask'])->name('assistant.recommendations');

// Project routes
Route::get('/projects/index', [ProjectController::class, 'index'])->name('projects');
Route::get('/projects/logs', [ProjectController::class, 'projectLogs'])->name('projects.logs');
Route::get('/parse-log', [ProjectController::class, 'parseLog'])->name('parse.log');

if (config('modules.projects')) {
    Route::get('/projects/{project}/cnc-data', [PublicFraesdataController::class, 'projectIndex'])->name('projects.cnc-data');
    Route::get('/projects/{project}/cnc-data/{fraesdata}/print', [PublicFraesdataController::class, 'printDocument'])
        ->name('projects.cnc-data.print');
    Route::get('/projects/{project}/cnc-data/{fraesdata}/download', [PublicFraesdataController::class, 'download'])
        ->name('projects.cnc-data.download');
}

// Feedback routes
Route::prefix('feedback')->controller(PublicFeedbackController::class)->name('feedback.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'ask')->name('ask');
});

Route::post('/push/subscribe', [App\Http\Controllers\PushSubscriptionController::class, 'subscribe'])->middleware('auth');
Route::delete('/push/unsubscribe', [App\Http\Controllers\PushSubscriptionController::class, 'unsubscribe'])->middleware('auth');

// Scheduler routes (publicly accessible in workshop)
if (config('modules.scheduler')) {
    Route::prefix('scheduler')->name('scheduler.')->group(function () {
        Route::get('/', [SchedulerController::class, 'index'])->name('index');
        Route::get('/events', [SchedulerController::class, 'getEvents'])->name('events');
        Route::post('/', [SchedulerController::class, 'store'])->name('store');
        Route::put('/{id}', [SchedulerController::class, 'update'])->name('update');
        Route::delete('/{id}', [SchedulerController::class, 'destroy'])->name('destroy');
    });
}

Route::get('/sheets', [SheetManagementController::class, 'index'])->name('sheets.index');
Route::post('/sheets', [SheetManagementController::class, 'store'])->name('sheets.store');
Route::post('/sheets/{id}/cut', [SheetManagementController::class, 'cut'])->name('sheets.cut');
Route::delete('/sheets/{id}', [SheetManagementController::class, 'destroy'])->name('sheets.destroy');

Route::middleware(['auth'])->group(function () {

    Route::get('/profile', [User::class, 'profile'])->name('profile');
    Route::put('/profile', [User::class, 'updateProfile'])->name('profile.update');

    Route::resource('printer-problems', PrinterProblemController::class);

    // Attachment routes nested under a problem
    Route::prefix('printer-problems/{problem}/attachments')
        ->name('printer-problems.attachments.')
        ->group(function () {

            // POST   /printer-problems/{problem}/attachments
            Route::post('/',
                [PrinterProblemAttachmentController::class, 'store']
            )->name('store');

            // GET    /printer-problems/{problem}/attachments/{attachment}/download
            Route::get('/{attachment}/download',
                [PrinterProblemAttachmentController::class, 'download']
            )->name('download');

            // DELETE /printer-problems/{problem}/attachments/{attachment}
            Route::delete('/{attachment}',
                [PrinterProblemAttachmentController::class, 'destroy']
            )->name('destroy');

        });

    Route::prefix('printer-problems/{problem}/emails')
        ->name('printer-problems.emails.')
        ->group(function () {

            // GET    — full thread (JSON, consumed by modal)
            Route::get('/', [PrinterProblemEmailController::class, 'index'])->name('index');

            // POST   — generate first AI draft
            Route::post('/generate', [PrinterProblemEmailController::class, 'generate'])->name('generate');

            // POST   — rewrite with remarks
            Route::post('/rewrite', [PrinterProblemEmailController::class, 'rewrite'])->name('rewrite');

            // POST   — save approved draft
            Route::post('/save', [PrinterProblemEmailController::class, 'save'])->name('save');

            // POST   — store manufacturer reply
            Route::post('/reply', [PrinterProblemEmailController::class, 'storeReply'])->name('reply');
        });
});

// Project workflow routes (auth + workflow.access)
if (config('modules.projects')) {
    Route::middleware(['auth', 'workflow.access'])
        ->prefix('workflow')
        ->name('workflow.')
        ->group(function () {
            Route::get('/', [WorkflowWorkflowController::class, 'index'])->name('index');
            Route::get('/projects/{project}', [WorkflowWorkflowController::class, 'show'])->name('show');
            Route::get('/projects/{project}/history', [WorkflowWorkflowController::class, 'history'])->name('history');

            Route::post('/projects/{project}/steps/{step}/goals', [WorkflowProjectStepController::class, 'addGoal'])->name('steps.goals.store');
            Route::delete('/projects/{project}/steps/{step}/goals/{goal}', [WorkflowProjectStepController::class, 'destroyGoal'])->name('steps.goals.destroy');
            Route::post('/projects/{project}/steps/{step}/complete', [WorkflowProjectStepController::class, 'complete'])->name('steps.complete');
            Route::post('/projects/{project}/steps/{step}/assignees', [WorkflowProjectStepController::class, 'assignStep'])->name('steps.assignees.store');
            Route::delete('/projects/{project}/steps/{step}/assignees/{user}', [WorkflowProjectStepController::class, 'unassignStep'])->name('steps.assignees.destroy');
            Route::post('/projects/{project}/advance', [WorkflowProjectStepController::class, 'advance'])->name('advance');
            Route::post('/projects/{project}/reassign', [WorkflowProjectStepController::class, 'reassign'])->name('reassign');
        });
}

// Time Recording Routes
Route::prefix('time-records')->name('time-records.')->group(function () {
    Route::get('/', [TimeRecordController::class, 'index'])->name('list');
    Route::get('/create', [TimeRecordController::class, 'create'])->name('create');
    Route::get('/show/{id}', [TimeRecordController::class, 'show'])->name('show');
    Route::get('/change-request/{id}', [TimeRecordController::class, 'changeRequest'])->name('change-request');
    Route::post('/store-change-request/{id}', [TimeRecordController::class, 'storeChangeRequest'])->name('store-change-request');
    Route::post('/store', [TimeRecordController::class, 'store'])->name('store');
    Route::post('/end/{id}', [TimeRecordController::class, 'end'])->name('end');
    Route::post('/switch/{log}', [TimeRecordController::class, 'switch'])->name('switch');
    Route::post('/processes/{process}/end', [TimeRecordController::class, 'endProcess'])->name('processes.end');
    Route::get('/last-week', [TimeRecordController::class, 'lastWeekOverview'])->name('overview.last-week');
});

// Lager selection page (new)
Route::get('/lager', [TablarController::class, 'lagerSelect'])->name('lager.select');
Route::get('/lager/material-search', [TablarController::class, 'searchMaterials'])->name('tablar.material-search');
Route::get('/materials/{material}/scan', [TablarController::class, 'scan'])->name('materials.scan');

// Lager-scoped material view
Route::get('/lager/{lager_id}/tablar', [TablarController::class, 'index'])->name('tablar.index');
Route::post('/lager/{lager_id}/tablar/consume', [TablarController::class, 'consume'])->name('tablar.consume');
Route::post('/lager/{lager_id}/tablar/return', [TablarController::class, 'return'])->name('tablar.return');
Route::post('/lager/{lager_id}/tablar/reserve', [TablarController::class, 'reserve'])->name('tablar.reserve');
Route::post('/lager/{lager_id}/tablar/reserve/settle', [TablarController::class, 'settleReservation'])->name('tablar.reserve.settle');
Route::post('/lager/{lager_id}/tablar/reserve/release', [TablarController::class, 'releaseReservation'])->name('tablar.reserve.release');
Route::post('/lager/{lager_id}/tablar/reserve/damage', [TablarController::class, 'damageReservation'])->name('tablar.reserve.damage');
Route::post('/lager/{lager_id}/tablar/order-request/{materialId}', [TablarController::class, 'orderRequest'])->name('tablar.order-request');
Route::post('/lager/{lager_id}/tablar/materials/{id}/cancel-notification', [TablarController::class, 'cancelNotification'])->name('tablar.order.cancel');
Route::post('/lager/{lager_id}/tablar/materials/{id}/confirm-delivery', [TablarController::class, 'confirmDelivery'])->name('tablar.order.confirm');
Route::get('/lager/{lager_id}/tablar/materials/{material}/sheet-options', [TablarController::class, 'sheetOptions'])->name('tablar.sheets.options');
Route::post('/lager/{lager_id}/tablar/sheets/ungroup', [TablarController::class, 'ungroupSiblings'])->name('tablar.sheets.ungroup');
Route::post('/lager/{lager_id}/tablar/sheets/cut', [TablarController::class, 'cutSheet'])->name('tablar.sheets.cut');
Route::post('/lager/{lager_id}/tablar/materials/{material_id}/sheet-search', [TablarController::class, 'findSheetForSize'])->name('tablar.sheets.search');

// Language routes
Route::get('/language/{locale}', [LanguageController::class, 'switchLanguage'])->name('language.switch');

// Admin Routes
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Admin Home Views
        Route::get('/emails', [AdminHome::class, 'emails'])->name('emails');
        Route::get('/dashboard', [AdminHome::class, 'index'])->name('dashboard');
        Route::get('/search/suggestions', [AdminHome::class, 'suggestions'])->name('search.suggestions');
        Route::get('/search', [AdminHome::class, 'search'])->name('search');
        Route::post('/notifications/read/{id}', [AdminHome::class, 'markRead'])->name('notifications.read');
        Route::delete('/notifications/{id}', [AdminHome::class, 'deleteNotification'])->name('notifications.delete');

        // Emails management Views
        if (config('modules.emails')) {
            Route::middleware('module:emails,read')->group(function () {
                Route::get('/emails', [EmailController::class, 'emails'])->name('emails');
                Route::get('/emails/sent', [EmailController::class, 'emailsSent'])->name('emails.sent');
                Route::get('/emails/show/{id}', [EmailController::class, 'show'])->name('emails.show');
                Route::get('/emails/new', [EmailController::class, 'compose'])->name('emails.new');
                Route::post('/emails/send', [EmailController::class, 'send'])->name('emails.send');
            });
        }

        // Projects Routes
        if (config('modules.projects')) {
            Route::middleware('module:projects,read')->group(function () {
                Route::get('/projects', [AdminProject::class, 'index'])->name('projects');
                Route::get('/projects/show/{project}', [AdminProject::class, 'show'])->name('projects.show');
                Route::get('/bauteile/filter/{type}', [BauteilController::class, 'filter'])->name('bauteile.filter');
                Route::prefix('projects')->name('projects.')->group(function () {
                    Route::get('{project}/positions', [PositionController::class, 'index'])->name('positions.index');
                });
            });

            Route::middleware('module:projects,write')->group(function () {
                Route::get('/projects/create', [AdminProject::class, 'create'])->name('projects.create');
                Route::post('/projects/store', [AdminProject::class, 'store'])->name('projects.store');
                Route::get('/projects/edit/{project}', [AdminProject::class, 'edit'])->name('projects.edit');
                Route::put('/projects/{project}', [AdminProject::class, 'update'])->name('projects.update');
                Route::patch('/projects/{project}/status', [AdminProject::class, 'updateStatus'])->name('projects.update-status');
                Route::get('/projects/{project}/fraesdata/create', [AdminFraesdataController::class, 'create'])->name('fraesdata.create');
                Route::post('/projects/{project}/fraesdata', [AdminFraesdataController::class, 'store'])->name('fraesdata.store');
                Route::get('/fraesdata/materials/search', [AdminFraesdataController::class, 'searchMaterials'])->name('fraesdata.materials.search');
                Route::resource('bauteile', BauteilController::class);
                Route::prefix('projects')->name('projects.')->group(function () {
                    Route::get('{project}/positions/create', [PositionController::class, 'create'])->name('positions.create');
                    Route::post('{project}/positions', [PositionController::class, 'store'])->name('positions.store');
                    Route::get('{project}/positions/{position}/edit', [PositionController::class, 'edit'])->name('positions.edit');
                    Route::put('{project}/positions/{position}', [PositionController::class, 'update'])->name('positions.update');
                });
            });

            Route::middleware('module:projects,delete')->group(function () {
                Route::delete('/projects/{project}', [AdminProject::class, 'destroy'])->name('projects.destroy');
                Route::delete('/projects/{project}/positions/{position}', [PositionController::class, 'destroy'])->name('projects.positions.destroy');
                Route::delete('/projects/{project}/fraesdata/{fraesdata}', [AdminFraesdataController::class, 'destroy'])->name('fraesdata.destroy');
            });

            Route::middleware('module:projects,read')->group(function () {
                Route::get('/offers', [SupplierOfferController::class, 'index'])->name('offers');
                Route::get('/offers/{offer}', [SupplierOfferController::class, 'show'])->name('offers.show');
                Route::get('/supplier-projects', [SupplierProjectController::class, 'index'])->name('supplier-projects.index');
                Route::get('/supplier-projects/{project}', [SupplierProjectController::class, 'show'])->name('supplier-projects.show')->whereNumber('project');
            });

            Route::middleware('module:projects,write')->group(function () {
                Route::get('/offers/create', [SupplierOfferController::class, 'create'])->name('offers.create');
                Route::post('/offers', [SupplierOfferController::class, 'store'])->name('offers.store');
                Route::get('/offers/edit/{offer}', [SupplierOfferController::class, 'edit'])->name('offers.edit');
                Route::put('/offers/{offer}', [SupplierOfferController::class, 'update'])->name('offers.update');
                Route::get('/supplier-projects/create', [SupplierProjectController::class, 'create'])->name('supplier-projects.create');
                Route::post('/supplier-projects', [SupplierProjectController::class, 'store'])->name('supplier-projects.store');
                Route::get('/supplier-projects/{project}/edit', [SupplierProjectController::class, 'edit'])->name('supplier-projects.edit');
                Route::put('/supplier-projects/{project}', [SupplierProjectController::class, 'update'])->name('supplier-projects.update');
            });

            Route::middleware('module:projects,delete')->group(function () {
                Route::delete('/offers/{offer}', [SupplierOfferController::class, 'destroy'])->name('offers.destroy');
                Route::delete('/supplier-projects/{project}', [SupplierProjectController::class, 'destroy'])->name('supplier-projects.destroy');
            });
        }

        // Project offers
        if (config('modules.project_offers')) {
            Route::middleware('module:project_offers,read')->prefix('project_offers')->name('project_offers.')->group(function () {
                Route::resource('', ProjectOfferController::class)->parameters(['' => 'project_offer']);
                // Accept Offer
                Route::get('/{offer}/accept', [ProjectOfferController::class, 'acceptOffer'])->name('accept');
                // Send emails
                Route::get('/{offer}/email-templates', [ProjectOfferController::class, 'emailTemplates'])->name('email-templates');
                Route::get('/{offer}/email-preview/{template?}', [ProjectOfferController::class, 'emailPreview'])->name('email_preview');
                Route::post('/{offer}/send-email', [ProjectOfferController::class, 'sendEmail'])->name('send_email');

                Route::post('/{offer}/add-calculation', [ProjectOfferController::class, 'addCalculation'])->name('add_calculation');
                Route::delete('/{offer}/file/{file}/destroy', [ProjectOfferController::class, 'destroyFile'])->name('files.destroy');
                Route::delete('/{offer}/email/{email}/destroy', [ProjectOfferController::class, 'destroyEmail'])->name('emails.destroy');
                Route::post('/{offer}/add-email', [ProjectOfferController::class, 'addEmail'])->name('add_email');
                Route::get('/email/{email}/edit', [ProjectOfferController::class, 'editEmail'])->name('edit_email');
                Route::put('/email/{email}', [ProjectOfferController::class, 'updateEmail'])->name('update_email');
                Route::post('/{offer}/add-file', [ProjectOfferController::class, 'addFile'])->name('add_file');
                Route::get('/{offer}/calculations', [ProjectOfferController::class, 'calculations'])->name('calculations');
                Route::get('/{offer}/calculation/complete', [ProjectOfferController::class, 'calculationComplete'])->name('calculation.complete');
                Route::get('/{offer}/calculation/pdf', [ProjectOfferController::class, 'calculationPdf'])->name('calculation.pdf');
                Route::get('/{offer}/calculation/show/{calculation}', [ProjectOfferController::class, 'showCalculation'])->name('calculation.show');
                Route::get('/{offer}/items/create', [ProjectOfferController::class, 'createItems'])->name('items.create');
                Route::post('/{offer}/items/store', [ProjectOfferController::class, 'storeItems'])->name('items.store');
                Route::get('/{offer}/items/edit/{calculation}', [ProjectOfferController::class, 'editItems'])->name('items.edit');
                Route::put('/{offer}/items/update{calculation}', [ProjectOfferController::class, 'updateItems'])->name('items.update');
                Route::post('/{offer}/calculations/{calculation}/duplicate', [ProjectOfferController::class, 'duplicateItems'])->name('calculation.duplicate');
                Route::delete('/{offer}/calculation/{calculation}', [ProjectOfferController::class, 'destroyItems'])->name('calculation.destroy');
                Route::get('/children/{parentId}', [ProjectOfferController::class, 'loadChildServices'])->name('children');
            });
        }

        // Users Routes
        if (config('modules.teams')) {
            Route::middleware('module:teams,read')->group(function () {
                Route::get('/users', [UserController::class, 'index'])->name('users');
                Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
                Route::post('/users', [UserController::class, 'store'])->name('users.store');
                Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
                Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
                Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.delete');
                Route::get('/profile', [UserController::class, 'profile'])->name('profile');
                Route::put('/profile', [UserController::class, 'updateProfile'])->name('profile.update');
                Route::get('/users/profile/{user}', [UserController::class, 'profile'])->name('users.profile');
                Route::get('/users/edit/{user}', [UserController::class, 'edit'])->name('users.edit');
                Route::put('/users/update/{user}', [UserController::class, 'update'])->name('users.update');
                Route::patch('/users/machine-user/toggle/{id}', [UserController::class, 'toggleMachineUser'])->name('machine-user.toggle');
                Route::delete('/users/profile/destroy/{user}', [UserController::class, 'profile'])->name('users.destroy');
            });
        }

        // Time Recording Routes
        if (config('modules.time')) {
            Route::middleware('module:time,read')->group(function () {
                Route::get('/time/logs', [TimeController::class, 'machineLogs'])->name('time.logs');
                Route::get('/time/logs_old', [TimeController::class, 'machineLogsOld'])->name('time.logs_old');
                Route::get('/parse-log', [TimeController::class, 'parseLog'])->name('parse.log');
                Route::get('/time/records', [TimeController::class, 'records'])->name('time.records');
                Route::get('/time/daily-records', [TimeController::class, 'dailyRecords'])->name('time.daily-records');
                Route::get('/time/daily-records/details', [TimeController::class, 'dayDetails']);
                Route::get('/time/records/show/{id}', [TimeController::class, 'show'])->name('time.show');
                Route::get('/time/records/edit/{id}', [TimeController::class, 'editrecord'])->name('time.edit');
                Route::put('/time/records/update/{id?}', [TimeController::class, 'updateRecord'])->name('time.update');
                Route::delete('/time/records/delete/{id}', [TimeController::class, 'deleteRecord'])->name('time.delete');
                Route::get('/time/records/change-logs/{id}', [TimeController::class, 'changeTimeLogs'])->name('time.change-logs');
                Route::post('/time/store-changed-logs/{id}', [TimeController::class, 'storeAndApproveLogs'])->name('time.store-changed-logs');
                Route::post('/time/end/{id}', [TimeController::class, 'end'])->name('time.end');
                Route::post('/time/switch/{log}', [TimeController::class, 'switch'])->name('time.switch');
                Route::get('/time/compare', [TimeController::class, 'compare'])->name('time.compare');
                Route::get('/time/overview', [TimeController::class, 'weeklyOverview'])->name('time.overview');
                Route::get('/time/change', [TimeController::class, 'change'])->name('time.change');
                Route::post('/time/change/accept/{id}', [TimeController::class, 'acceptChange'])->name('time.change.accept');
                Route::post('/time/change/reject/{id}', [TimeController::class, 'rejectChange'])->name('time.change.reject');
                Route::get('/time/project/positions', [TimeController::class, 'thisProjectPositions'])->name('time.project.positions');
                // Activity Timeline Routes
                Route::get('/time/activity-timeline', [ActivityTimelineController::class, 'index'])->name('time.activity-timeline');
                Route::get('/time/activity-timeline/data', [ActivityTimelineController::class, 'getActivityData'])->name('time.activity-timeline.data');
            });
        }

        // Supplier Routes
        if (config('modules.suppliers')) {
            Route::middleware('module:suppliers,read')->group(function () {
                Route::get('suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
                Route::get('suppliers/get', [SupplierController::class, 'getSuppliers'])->name('suppliers.get');
                Route::get('suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
                Route::post('suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
                Route::get('suppliers/edit/{supplier}', [SupplierController::class, 'edit'])->name('suppliers.edit');
                Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
                Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
                Route::get('suppliers/show/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
                Route::get('suppliers/projects', [SupplierController::class, 'projects'])->name('suppliers.projects');
                Route::get('/suppliers/search', [SupplierController::class, 'search'])->name('suppliers.search');
            });
        }

        // Projects Routes
        if (config('modules.tablar')) {
            Route::middleware('module:tablar,read')->group(function () {
                Route::get('/lager/materials/qr-codes', [AdminTablarController::class, 'qrCodes'])
                    ->name('lager.materials.qr-codes.index');
                Route::post('/lager/materials/qr-codes/print', [AdminTablarController::class, 'printQrCodes'])
                    ->name('lager.materials.qr-codes.print');
                Route::get('/lager/materials/{material}/qr', [AdminTablarController::class, 'downloadQr'])
                    ->name('lager.materials.qr.download');

                // Lager CRUD
                Route::get('/lager/dashboard', [AdminTablarController::class, 'dashboard'])->name('lager.dashboard');
                Route::get('/lager/types', [MaterialTypeController::class, 'index'])->name('lager.types.index');
                Route::get('/lager/types/{materialType}/edit', [MaterialTypeController::class, 'edit'])->name('lager.types.edit');
                Route::get('/lager', [AdminLagerController::class, 'lager'])->name('lager.index');
                Route::post('/lager', [AdminLagerController::class, 'storeLager'])->name('lager.store');
                Route::get('/lager/create', [AdminLagerController::class, 'createLager'])->name('lager.create');
                Route::get('/lager/{id}/edit', [AdminLagerController::class, 'editLager'])->name('lager.edit');
                Route::put('/lager/{id}', [AdminLagerController::class, 'updateLager'])->name('lager.update');
                Route::get('/lager/{id}', [AdminLagerController::class, 'showLager'])->name('lager.show');
                Route::delete('/lager/{id}', [AdminLagerController::class, 'destroyLager'])->name('lager.destroy');

                // Shelf CRUD
                Route::get('/lager/{lager_id}/shelf', [AdminShelfController::class, 'index'])->name('shelf.index');
                Route::get('/lager/{lager_id}/shelf/create', [AdminShelfController::class, 'create'])->name('shelf.create');
                Route::post('/lager/{lager_id}/shelf', [AdminShelfController::class, 'store'])->name('shelf.store');
                Route::get('/lager/{lager_id}/shelf/{id}/edit', [AdminShelfController::class, 'edit'])->name('shelf.edit');
                Route::put('/lager/{lager_id}/shelf/{id}', [AdminShelfController::class, 'update'])->name('shelf.update');
                Route::delete('/lager/{lager_id}/shelf/{id}', [AdminShelfController::class, 'destroy'])->name('shelf.destroy');

                // Tablar — all scoped under a lager
                Route::prefix('/lager/{lager_id}/tablar')->name('tablar.')->group(function () {
                    Route::get('/', [AdminTablarController::class, 'index'])->name('index');
                    Route::get('/overview', [AdminTablarController::class, 'overview'])->name('overview');
                    Route::get('/{id}', [AdminTablarController::class, 'show'])->name('show');
                    Route::post('/', [AdminTablarController::class, 'store'])->name('store');
                    Route::put('/{id}', [AdminTablarController::class, 'update'])->name('update');
                    Route::delete('/{id}', [AdminTablarController::class, 'destroy'])->name('destroy');
                    Route::get('/{id}/suppliers', [AdminTablarController::class, 'getSuppliers'])->name('suppliers');
                    Route::post('/{material}/suppliers', [AdminTablarController::class, 'attach'])->name('suppliers.attach');
                    Route::delete('/{material}/suppliers/{supplier}', [AdminTablarController::class, 'detach'])->name('suppliers.detach');
                    Route::get('/{id}/supplier-list', [AdminTablarController::class, 'supplierList'])->name('supplier-list');
                    Route::patch('/{id}/quantity', [AdminTablarController::class, 'updateQuantity'])->name('update-quantity');
                    Route::patch('/{id}/status', [AdminTablarController::class, 'updateStatus'])->name('update-status');
                });
            });

            Route::middleware('module:tablar,write')->group(function () {
                Route::post('/lager/types', [MaterialTypeController::class, 'store'])->name('lager.types.store');
                Route::put('/lager/types/{materialType}', [MaterialTypeController::class, 'update'])->name('lager.types.update');
                Route::delete('/lager/types/{materialType}', [MaterialTypeController::class, 'destroy'])->name('lager.types.destroy');
            });
        }

        if (config('modules.settings')) {
            Route::middleware('module:settings,read')->prefix('settings')->name('settings.')->group(function () {

                // Machine Status
                Route::get('/machine-status', [MachineSettingsController::class, 'machineStatus'])
                    ->name('machine-status');

                Route::get('/machine-status/show/{id?}', [MachineSettingsController::class, 'machineStatusShow'])
                    ->name('machine-status.show');

                Route::post('/machine-status/update/{id?}', [MachineSettingsController::class, 'machineStatusUpdate'])
                    ->name('machine-status.update');

                Route::patch('/machine-status/toggle/{id}', [MachineSettingsController::class, 'toggleMachineStatus'])
                    ->name('machine-status.toggle');

                Route::delete('/machine-status/{id}', [MachineSettingsController::class, 'deleteMachineStatus'])
                    ->name('machine-status.delete');

                // Machines
                Route::get('/machines', [MachineController::class, 'index'])
                    ->name('machines');

                Route::get('/machines/show/{id?}', [MachineController::class, 'show'])
                    ->name('machines.show');

                Route::post('/machines/update/{id?}', [MachineController::class, 'update'])
                    ->name('machines.update');

                Route::put('/machines/update/{id}', [MachineController::class, 'update']);

                Route::patch('/machines/toggle/{id}', [MachineController::class, 'toggle'])
                    ->name('machines.toggle');

                Route::delete('/machines/{id}', [MachineController::class, 'delete'])
                    ->name('machines.delete');

                // Project status
                Route::get('/project-status', [ProjectSettingsController::class, 'projectStatus'])->name('project-status');
                Route::get('/project-status/show/{id?}', [ProjectSettingsController::class, 'projectStatusShow'])->name('project-status.show');
                Route::post('/project-status/update/{id?}', [ProjectSettingsController::class, 'projectStatusUpdate'])->name('project-status.update');
                Route::patch('/project-status/toggle/{id}', [ProjectSettingsController::class, 'toggleProjectStatus'])->name('project-status.toggle');
                Route::delete('/project-status/{id}', [ProjectSettingsController::class, 'deleteProjectStatus'])->name('project-status.delete');

                // Project Leistungen
                Route::get('/project-service', [ProjectServicesController::class, 'projectService'])->name('project-service');
                Route::get('/project-service/show/{id?}', [ProjectServicesController::class, 'projectServiceShow'])->name('project-service.show');
                Route::post('/project-service/update/{id?}', [ProjectServicesController::class, 'projectServiceUpdate'])->name('project-service.update');
                Route::patch('/project-service/toggle/{id}', [ProjectServicesController::class, 'toggleProjectService'])->name('project-service.toggle');
                Route::delete('/project-service/{id}', [ProjectServicesController::class, 'deleteProjectService'])->name('project-service.delete');

                // Roles
                Route::resource('roles', RoleController::class)->except(['show']);

                // Email Templates
                Route::resource('email_templates', EmailTemplateController::class);

                // Material Thresholds
                Route::get('/material-thresholds', [MaterialThresholdController::class, 'index'])
                    ->name('material-thresholds');

                Route::get('/material-thresholds/show/{id}', [MaterialThresholdController::class, 'show'])
                    ->name('material-thresholds.show');

                Route::post('/material-thresholds/update/{id}', [MaterialThresholdController::class, 'update'])
                    ->name('material-thresholds.update');

                Route::delete('/material-thresholds/{id}', [MaterialThresholdController::class, 'destroy'])
                    ->name('material-thresholds.destroy');
            });
        }

        // Supplier Routes
        if (config('modules.feedback')) {
            Route::get('feedback', [FeedbackController::class, 'index'])->name('feedback.index');
        }

        // Project workflow admin settings
        if (config('modules.projects')) {
            Route::prefix('workflow')->name('workflow.')->group(function () {
                Route::get('/settings', [AdminWorkflowStageController::class, 'index'])->name('settings');

                Route::post('/stages', [AdminWorkflowStageController::class, 'storeStage'])->name('stages.store');
                Route::put('/stages/{stage}', [AdminWorkflowStageController::class, 'updateStage'])->name('stages.update');
                Route::delete('/stages/{stage}', [AdminWorkflowStageController::class, 'destroyStage'])->name('stages.destroy');

                Route::post('/stages/{stage}/steps', [AdminWorkflowStageController::class, 'storeStep'])->name('stages.steps.store');
                Route::put('/steps/{step}', [AdminWorkflowStageController::class, 'updateStep'])->name('steps.update');
                Route::delete('/steps/{step}', [AdminWorkflowStageController::class, 'destroyStep'])->name('steps.destroy');

                Route::post('/projects/attach', [AdminWorkflowAssignmentController::class, 'attachProjectSelection'])->name('projects.attach');
                Route::post('/projects/{project}/attach', [AdminWorkflowAssignmentController::class, 'attach'])->name('projects.attach.project');
                Route::post('/projects/{project}/assign', [AdminWorkflowAssignmentController::class, 'assign'])->name('projects.assign');
            });
        }
    });
