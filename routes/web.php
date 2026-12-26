<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LiveWorkController;
use App\Http\Controllers\ModelRegistryController;
use App\Http\Controllers\OfficePageController;
use App\Http\Controllers\OfficeStateController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QualitySecurityController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\WorkflowController;
use App\Http\Controllers\WorkspaceController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('office.index');
    }

    return User::query()->count() === 0
        ? redirect()->route('setup')
        : redirect()->route('login');
});

Route::post('/api/telegram/webhook', TelegramWebhookController::class)->middleware('throttle:60,1')->name('api.telegram.webhook');
Route::post('/api/workflow/tick', [WorkflowController::class, 'tick'])->middleware('throttle:30,1')->name('api.workflow.tick');

Route::middleware('guest')->group(function (): void {
    Route::get('/setup', [AuthController::class, 'showSetup'])->name('setup');
    Route::post('/setup', [AuthController::class, 'setup'])->middleware('throttle:10,1')->name('setup.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/office', [OfficePageController::class, 'index'])->name('office.index');
    Route::get('/api/office/state', OfficeStateController::class)->name('api.office.state');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/crm', [CrmController::class, 'index'])->name('crm.index');
    Route::post('/crm/new', [CrmController::class, 'newConversation'])->name('crm.new');
    Route::post('/crm/{conversation}/send', [CrmController::class, 'send'])->name('crm.send');
    Route::post('/crm/{conversation}/submit-brief', [CrmController::class, 'submitBrief'])->name('crm.submit-brief');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/{agent:slug}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/api/employees/{agent:slug}/live', [LiveWorkController::class, 'employeeLive'])->name('api.employees.live');
    Route::patch('/employees/{agent:slug}/status', [EmployeeController::class, 'updateStatus'])->name('employees.status');
    Route::patch('/employees/{agent:slug}/model', [EmployeeController::class, 'assignModel'])->name('employees.model');

    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/preview', [LiveWorkController::class, 'projectPreview'])->name('projects.preview');
    Route::get('/projects/{project}/download-zip', [LiveWorkController::class, 'downloadZip'])->name('projects.download-zip');
    Route::post('/projects/{project}/github-push', [LiveWorkController::class, 'pushToGitHub'])->name('projects.github-push');
    Route::get('/api/projects/{project}/files', [LiveWorkController::class, 'projectFiles'])->name('api.projects.files');
    Route::get('/api/projects/{project}/files/content', [LiveWorkController::class, 'projectFileContent'])->name('api.projects.files.content');
    Route::get('/api/artifacts/{artifact}/content', [LiveWorkController::class, 'artifactContent'])->name('api.artifacts.content');
    Route::post('/projects/{project}/evaluate-ceo', [ProjectController::class, 'evaluateCeo'])->name('projects.evaluate-ceo');
    Route::post('/projects/{project}/generate-plan', [ProjectController::class, 'generatePlan'])->name('projects.generate-plan');
    Route::post('/projects/{project}/design-system', [ProjectController::class, 'generateDesignSystem'])->name('projects.design-system');
    Route::post('/projects/{project}/pm-report', [ProjectController::class, 'generatePmReport'])->name('projects.pm-report');
    Route::post('/workflow/projects/{project}/advance', [WorkflowController::class, 'advance'])->name('workflow.advance');
    Route::patch('/workflow/projects/{project}/auto-mode', [WorkflowController::class, 'toggleAutoMode'])->name('workflow.auto-mode');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');

    Route::get('/communication', [CommunicationController::class, 'index'])->name('communication.index');
    Route::post('/communication', [CommunicationController::class, 'store'])->name('communication.store');
    Route::post('/communication/{message}/retry', [CommunicationController::class, 'retry'])->name('communication.retry');
    Route::post('/communication/meetings/start', [CommunicationController::class, 'startMeeting'])->name('meetings.start');
    Route::post('/communication/meetings/end', [CommunicationController::class, 'endMeeting'])->name('meetings.end');

    Route::get('/workspaces', [WorkspaceController::class, 'index'])->name('workspaces.index');
    Route::get('/api/workspaces/{workspace}/file', [LiveWorkController::class, 'workspaceFileContent'])->name('api.workspaces.file');

    Route::get('/design-board', [QualitySecurityController::class, 'designBoard'])->name('design-board.index');
    Route::post('/design-board/search', [QualitySecurityController::class, 'searchDesignSkill'])->name('design-board.search');
    Route::post('/design-board/sketches', [QualitySecurityController::class, 'createDesignSketch'])->name('design-board.sketches.store');
    Route::get('/design-board/sketches/{sketch}/png', [QualitySecurityController::class, 'sketchPng'])->name('design-board.sketches.png');
    Route::post('/design-board/sketches/{sketch}/feedback', [QualitySecurityController::class, 'submitDesignFeedback'])->name('design-board.sketches.feedback');
    Route::get('/knowledge', [QualitySecurityController::class, 'knowledge'])->name('knowledge.index');
    Route::get('/skills', [QualitySecurityController::class, 'skills'])->name('skills.index');
    Route::get('/testing', [QualitySecurityController::class, 'testing'])->name('testing.index');
    Route::post('/testing', [QualitySecurityController::class, 'storeTestReport'])->name('testing.store');
    Route::get('/security', [QualitySecurityController::class, 'security'])->name('security.index');
    Route::post('/security', [QualitySecurityController::class, 'storeSecurityReport'])->name('security.store');
    Route::get('/analytics', [QualitySecurityController::class, 'analytics'])->name('analytics.index');

    Route::get('/models', [ModelRegistryController::class, 'index'])->name('models.index');
    Route::patch('/models/providers/{provider}', [ModelRegistryController::class, 'updateProvider'])->name('models.providers.update');
    Route::post('/models', [ModelRegistryController::class, 'storeModel'])->name('models.store');

    Route::get('/approvals', [OperationsController::class, 'approvals'])->name('approvals.index');
    Route::post('/approvals/{approval}/decide', [OperationsController::class, 'decideApproval'])->name('approvals.decide');

    Route::get('/deployments', [OperationsController::class, 'deployments'])->name('deployments.index');
    Route::post('/projects/{project}/environments/{environment}/request-approval', [OperationsController::class, 'requestDeploymentApproval'])->name('deployments.request-approval');
    Route::post('/projects/{project}/environments/{environment}/deploy', [OperationsController::class, 'authorizeDeployment'])->name('deployments.deploy');

    Route::get('/audit-logs', [OperationsController::class, 'auditLogs'])->name('audit-logs.index');

    Route::get('/settings', [OperationsController::class, 'settings'])->name('settings.index');
    Route::put('/settings', [OperationsController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/telegram/webhook', [OperationsController::class, 'registerTelegramWebhook'])->name('settings.telegram.webhook');
});
