<?php

use App\Http\Controllers\AccountingReportController;
use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\AccountTwoFactorController;
use App\Http\Controllers\AdvanceController;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtActionController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DuesController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\LateFeeController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MeterBillController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PaymentPromiseController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\RecurringExpenseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ResidentPortalController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SiteSearchController;
use App\Http\Controllers\StructureController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TwoFactorChallengeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/two-factor/challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:login')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:login')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Web sakin paneli: yalnızca kullanıcının bağlı olduğu dairelerin kayıtları görünür
Route::middleware('guest')->group(function () {
    Route::get('/portal/join', [ResidentPortalController::class, 'showJoin'])->name('portal.join');
    Route::post('/portal/join', [ResidentPortalController::class, 'join'])->middleware('throttle:register')->name('portal.join.store');
});
Route::middleware('auth')->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [ResidentPortalController::class, 'home'])->name('home');
    Route::post('/redeem', [ResidentPortalController::class, 'redeem'])->middleware('throttle:invite')->name('redeem');
    Route::get('/account', [ResidentPortalController::class, 'account'])->name('account');
    Route::put('/account/password', [AccountPasswordController::class, 'update'])->middleware('throttle:login')->name('password');

    Route::prefix('{apartment}')->whereNumber('apartment')->middleware('resident')->group(function () {
        Route::get('/', [ResidentPortalController::class, 'overview'])->name('overview');
        Route::get('/debts', [ResidentPortalController::class, 'debts'])->name('debts');
        Route::get('/notifications', [ResidentPortalController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/{notification}/read', [ResidentPortalController::class, 'markRead'])->whereNumber('notification')->name('notifications.read');
        Route::get('/polls', [ResidentPortalController::class, 'polls'])->name('polls');
        Route::post('/polls/{poll}/vote', [ResidentPortalController::class, 'vote'])->whereNumber('poll')->name('polls.vote');
        Route::get('/tickets', [ResidentPortalController::class, 'tickets'])->name('tickets');
        Route::post('/tickets', [ResidentPortalController::class, 'storeTicket'])->name('tickets.store');
        Route::post('/tickets/{ticket}/messages', [ResidentPortalController::class, 'storeTicketMessage'])->whereNumber('ticket')->name('tickets.messages');
        Route::get('/tickets/{ticket}/messages/{message}/attachment', [ResidentPortalController::class, 'ticketAttachment'])->whereNumber(['ticket', 'message'])->name('tickets.attachment');
        Route::get('/reservations', [ResidentPortalController::class, 'reservations'])->name('reservations');
        Route::post('/reservations', [ResidentPortalController::class, 'storeReservation'])->name('reservations.store');
        Route::delete('/reservations/{reservation}', [ResidentPortalController::class, 'cancelReservation'])->whereNumber('reservation')->name('reservations.cancel');
        Route::get('/meetings', [ResidentPortalController::class, 'meetings'])->name('meetings');
    });
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/account/password', [AccountPasswordController::class, 'edit'])->name('account.password');
    Route::put('/account/password', [AccountPasswordController::class, 'update'])->middleware('throttle:login')->name('account.password.update');

    Route::get('/account/two-factor', [AccountTwoFactorController::class, 'show'])->name('account.two-factor');
    Route::middleware('throttle:login')->group(function () {
        Route::post('/account/two-factor', [AccountTwoFactorController::class, 'store'])->name('account.two-factor.store');
        Route::post('/account/two-factor/confirm', [AccountTwoFactorController::class, 'confirm'])->name('account.two-factor.confirm');
        Route::post('/account/two-factor/recovery-codes', [AccountTwoFactorController::class, 'regenerateCodes'])->name('account.two-factor.codes');
        Route::delete('/account/two-factor', [AccountTwoFactorController::class, 'destroy'])->name('account.two-factor.destroy');
    });

    // Süper admin: tüm sistemin denetim kaydı ve veritabanı yedekleri
    Route::middleware('can:super-admin')->prefix('system')->name('system.')->group(function () {
        Route::get('/audit', [SystemController::class, 'audit'])->name('audit');
        Route::get('/backups', [SystemController::class, 'backups'])->name('backups');
        Route::post('/backups', [SystemController::class, 'createBackup'])->name('backups.store');
        Route::post('/backups/restore', [SystemController::class, 'restoreBackup'])->middleware('throttle:login')->name('backups.restore');
    });

    // Siteler (apartman / rezidans)
    Route::get('/sites', [ApartmentController::class, 'index'])->name('sites.index');
    Route::post('/sites', [ApartmentController::class, 'store'])->name('sites.store');

    // Kayıtlı kullanıcılar: admin yalnızca kendi sitelerinin sakinlerini görür, rolleri süper admin yönetir
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->can('super-admin');
    Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role')->can('super-admin');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update')->can('super-admin');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->can('super-admin');

    // Emlak portföyü
    Route::resource('properties', PropertyController::class)->except('show');

    // --- Siteye ait her şey: yetki kontrolü + kayıtların o siteye ait olduğu (scopeBindings) ---
    Route::prefix('sites/{apartment}')->name('site.')->middleware(['can:manage,apartment', 'site.role'])->scopeBindings()->group(function () {
        Route::get('/', [DashboardController::class, 'site'])->name('dashboard');

        // Ayarlar
        Route::get('/settings', [ApartmentController::class, 'edit'])->name('settings');
        Route::put('/settings', [ApartmentController::class, 'update'])->name('settings.update');
        Route::put('/settings/period', [ApartmentController::class, 'closePeriod'])->name('settings.period');
        Route::post('/settings/year-close', [ApartmentController::class, 'closeYear'])->name('settings.year-close');
        Route::put('/settings/permissions', [ApartmentController::class, 'updatePermissions'])->name('settings.permissions');
        Route::post('/managers', [ApartmentController::class, 'addManager'])->name('managers.store');
        Route::patch('/managers/{user}/role', [ApartmentController::class, 'updateManagerRole'])->name('managers.role')->withoutScopedBindings();
        Route::delete('/managers/{user}', [ApartmentController::class, 'removeManager'])->name('managers.destroy')->withoutScopedBindings();
        Route::post('/reset', [ApartmentController::class, 'reset'])->name('reset');
        Route::delete('/', [ApartmentController::class, 'destroy'])->name('destroy');
        Route::get('/audit', [ApartmentController::class, 'audit'])->name('audit');

        // Yapı: blok, daire, grup
        Route::get('/units', [StructureController::class, 'index'])->name('units.index');
        Route::post('/blocks', [StructureController::class, 'storeBlock'])->name('blocks.store');
        Route::put('/blocks/{block}', [StructureController::class, 'updateBlock'])->name('blocks.update');
        Route::delete('/blocks/{block}', [StructureController::class, 'destroyBlock'])->name('blocks.destroy');
        Route::post('/units', [StructureController::class, 'storeUnit'])->name('units.store');
        Route::post('/units/bulk', [StructureController::class, 'bulkUnits'])->name('units.bulk');
        Route::post('/units/import', [StructureController::class, 'importUnits'])->name('units.import');
        Route::get('/units/import-template', [StructureController::class, 'importTemplate'])->name('units.import-template');
        Route::get('/units/{unit}', [StructureController::class, 'showUnit'])->name('units.show');
        Route::put('/units/{unit}', [StructureController::class, 'updateUnit'])->name('units.update');
        Route::delete('/units/{unit}', [StructureController::class, 'destroyUnit'])->name('units.destroy');
        Route::post('/groups', [StructureController::class, 'storeGroup'])->name('groups.store');
        Route::put('/groups/{unitGroup}', [StructureController::class, 'updateGroup'])->name('groups.update');
        Route::delete('/groups/{unitGroup}', [StructureController::class, 'destroyGroup'])->name('groups.destroy');

        // Üyeler (sakinler)
        Route::get('/members', [MemberController::class, 'index'])->name('members.index');
        Route::get('/member-history', [MemberController::class, 'history'])->name('members.history');
        Route::post('/members', [MemberController::class, 'store'])->name('members.store');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::post('/members/{member}/invite', [MemberController::class, 'regenerateInvite'])->name('members.invite');
        Route::post('/members/{member}/unlink', [MemberController::class, 'unlink'])->name('members.unlink');
        Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
        Route::post('/members/{member}/restore', [MemberController::class, 'restore'])->withTrashed()->name('members.restore');
        Route::delete('/members/{member}/purge', [MemberController::class, 'purge'])->withTrashed()->name('members.purge');

        // Finans
        Route::get('/finance', [FinanceController::class, 'overview'])->name('finance');
        Route::get('/debts', [FinanceController::class, 'debts'])->name('debts.index');
        Route::post('/debts', [FinanceController::class, 'storeDebt'])->name('debts.store');
        Route::put('/debts/{debt}', [FinanceController::class, 'updateDebt'])->name('debts.update');
        Route::delete('/debts/{debt}', [FinanceController::class, 'destroyDebt'])->name('debts.destroy');
        Route::post('/debts/{debt}/installments', [DebtActionController::class, 'installments'])->name('debts.installments');
        Route::post('/debts/{debt}/legal', [DebtActionController::class, 'legal'])->name('debts.legal');
        // Banka ekstresi, bütçe, mali raporlar
        Route::get('/bank', [BankController::class, 'index'])->name('bank.index');
        Route::post('/bank/import', [BankController::class, 'import'])->name('bank.import');
        Route::post('/bank/post-matched', [BankController::class, 'postMatched'])->name('bank.post-matched');
        Route::delete('/bank/batch', [BankController::class, 'destroyBatch'])->name('bank.batch');
        Route::patch('/bank/{bankLine}/assign', [BankController::class, 'assign'])->name('bank.assign');
        Route::post('/bank/{bankLine}/post', [BankController::class, 'post'])->name('bank.post');
        Route::patch('/bank/{bankLine}/ignore', [BankController::class, 'ignore'])->name('bank.ignore');
        Route::get('/budget', [BudgetController::class, 'index'])->name('budget.index');
        Route::post('/budget', [BudgetController::class, 'save'])->name('budget.save');
        Route::post('/budget/copy', [BudgetController::class, 'copy'])->name('budget.copy');
        Route::get('/accounting/trial-balance', [AccountingReportController::class, 'trialBalance'])->name('accounting.trial-balance');
        Route::get('/accounting/cash-book', [AccountingReportController::class, 'cashBook'])->name('accounting.cash-book');
        Route::get('/accounting/balance-sheet', [AccountingReportController::class, 'balanceSheet'])->name('accounting.balance-sheet');
        Route::get('/accounting/aging', [AccountingReportController::class, 'aging'])->name('accounting.aging');
        Route::get('/accounting/reconciliation', [AccountingReportController::class, 'reconciliation'])->name('accounting.reconciliation');

        // Bordro, demirbaş, sayaç faturası
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');
        Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
        Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
        Route::post('/assets/{asset}/dispose', [AssetController::class, 'dispose'])->name('assets.dispose');
        Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');
        Route::get('/meter-bills', [MeterBillController::class, 'index'])->name('meter-bills.index');
        Route::post('/meter-bills', [MeterBillController::class, 'store'])->name('meter-bills.store');
        Route::delete('/meter-bills/{meterBill}', [MeterBillController::class, 'destroy'])->name('meter-bills.destroy');

        // Rezervasyon, toplantı, belge arşivi
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::post('/reservations/{reservation}/approve', [ReservationController::class, 'approve'])->name('reservations.approve');
        Route::post('/reservations/{reservation}/reject', [ReservationController::class, 'reject'])->name('reservations.reject');
        Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
        Route::post('/areas', [ReservationController::class, 'storeArea'])->name('areas.store');
        Route::put('/areas/{commonArea}', [ReservationController::class, 'updateArea'])->name('areas.update');
        Route::delete('/areas/{commonArea}', [ReservationController::class, 'destroyArea'])->name('areas.destroy');
        Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings.index');
        Route::post('/meetings', [MeetingController::class, 'store'])->name('meetings.store');
        Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
        Route::put('/meetings/{meeting}', [MeetingController::class, 'update'])->name('meetings.update');
        Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy');
        Route::post('/meetings/{meeting}/attendance', [MeetingController::class, 'saveAttendance'])->name('meetings.attendance');
        Route::post('/meetings/{meeting}/decisions', [MeetingController::class, 'storeDecision'])->name('meetings.decisions');
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::get('/documents/{document}/view', [DocumentController::class, 'view'])->name('documents.view');
        Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('/late-fees', [LateFeeController::class, 'index'])->name('late-fees.index');
        Route::put('/late-fees/settings', [LateFeeController::class, 'settings'])->name('late-fees.settings');
        Route::post('/late-fees', [LateFeeController::class, 'run'])->name('late-fees.run');
        Route::get('/advances', [AdvanceController::class, 'index'])->name('advances.index');
        Route::post('/advances/{unit}/apply', [AdvanceController::class, 'apply'])->name('advances.apply');
        Route::post('/advances/{unit}/refund', [AdvanceController::class, 'refund'])->name('advances.refund');
        Route::post('/transactions/{cashTransaction}/reverse', [DebtActionController::class, 'reverse'])->name('transactions.reverse');
        Route::get('/transactions/{cashTransaction}/receipt', [DebtActionController::class, 'receipt'])->name('transactions.receipt');
        Route::get('/collections', [FinanceController::class, 'collections'])->name('collections.index');
        Route::post('/collections/promises', [PaymentPromiseController::class, 'store'])->name('collections.promises.store');
        Route::patch('/collections/promises/{paymentPromise}/cancel', [PaymentPromiseController::class, 'cancel'])->name('collections.promises.cancel');
        Route::post('/collections', [FinanceController::class, 'collect'])->name('collections.store');
        Route::get('/cashboxes', [FinanceController::class, 'cashboxes'])->name('cashboxes.index');
        Route::post('/cashboxes', [FinanceController::class, 'storeCashbox'])->name('cashboxes.store');
        Route::put('/cashboxes/{cashbox}', [FinanceController::class, 'updateCashbox'])->name('cashboxes.update');
        Route::patch('/cashboxes/{cashbox}', [FinanceController::class, 'toggleCashbox'])->name('cashboxes.toggle');
        Route::delete('/cashboxes/{cashbox}', [FinanceController::class, 'destroyCashbox'])->name('cashboxes.destroy');
        Route::post('/transactions', [FinanceController::class, 'storeTransaction'])->name('transactions.store');
        Route::post('/transfers', [FinanceController::class, 'transfer'])->name('transfers.store');
        Route::get('/ledger', [FinanceController::class, 'ledger'])->name('ledger');
        Route::post('/ledger/manual', [FinanceController::class, 'storeManualJournal'])->name('ledger.manual.store');
        Route::put('/ledger/manual/reverse', [FinanceController::class, 'reverseManualJournal'])->name('ledger.manual.reverse');
        Route::get('/search', SiteSearchController::class)->name('search');
        Route::get('/income-expense', [FinanceController::class, 'incomeExpense'])->name('income-expense');
        Route::post('/categories', [FinanceController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [FinanceController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [FinanceController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/statements', [FinanceController::class, 'statement'])->name('statements');

        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/recurring', [RecurringExpenseController::class, 'store'])->name('expenses.recurring.store');
        Route::post('/expenses/recurring/run', [RecurringExpenseController::class, 'run'])->name('expenses.recurring.run');
        Route::put('/expenses/recurring/{recurringExpense}', [RecurringExpenseController::class, 'update'])->name('expenses.recurring.update');
        Route::patch('/expenses/recurring/{recurringExpense}', [RecurringExpenseController::class, 'toggle'])->name('expenses.recurring.toggle');
        Route::delete('/expenses/recurring/{recurringExpense}', [RecurringExpenseController::class, 'destroy'])->name('expenses.recurring.destroy');
        Route::post('/expenses/{expense}/authorize', [ExpenseController::class, 'authorizePayment'])->name('expenses.authorize');
        Route::post('/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::get('/vendors', [ExpenseController::class, 'vendors'])->name('vendors.index');
        Route::post('/vendors', [ExpenseController::class, 'storeVendor'])->name('vendors.store');
        Route::get('/vendors/{vendor}', [ExpenseController::class, 'showVendor'])->name('vendors.show');
        Route::put('/vendors/{vendor}', [ExpenseController::class, 'updateVendor'])->name('vendors.update');
        Route::delete('/vendors/{vendor}', [ExpenseController::class, 'destroyVendor'])->name('vendors.destroy');

        Route::get('/dues', [DuesController::class, 'index'])->name('dues.index');
        Route::post('/dues', [DuesController::class, 'store'])->name('dues.store');
        Route::put('/dues/settings', [DuesController::class, 'settings'])->name('dues.settings');
        Route::post('/dues/increase', [DuesController::class, 'increase'])->name('dues.increase');
        Route::put('/dues/{duesDefinition}', [DuesController::class, 'update'])->name('dues.update');
        Route::patch('/dues/{duesDefinition}', [DuesController::class, 'toggle'])->name('dues.toggle');
        Route::delete('/dues/{duesDefinition}', [DuesController::class, 'destroy'])->name('dues.destroy');
        Route::post('/dues/run', [DuesController::class, 'run'])->name('dues.run');

        // Operasyon
        Route::get('/tasks', [OperationsController::class, 'tasks'])->name('tasks.index');
        Route::post('/tasks', [OperationsController::class, 'storeTask'])->name('tasks.store');
        Route::patch('/tasks/{task}', [OperationsController::class, 'updateTask'])->name('tasks.update');
        Route::delete('/tasks/{task}', [OperationsController::class, 'destroyTask'])->name('tasks.destroy');
        Route::get('/staff', [OperationsController::class, 'staff'])->name('staff.index');
        Route::post('/staff', [OperationsController::class, 'storeStaff'])->name('staff.store');
        Route::put('/staff/{staff}', [OperationsController::class, 'updateStaff'])->name('staff.update');
        Route::delete('/staff/{staff}', [OperationsController::class, 'destroyStaff'])->name('staff.destroy');
        Route::get('/inventory', [OperationsController::class, 'inventory'])->name('inventory.index');
        Route::post('/inventory', [OperationsController::class, 'storeItem'])->name('inventory.store');
        Route::put('/inventory/{inventoryItem}', [OperationsController::class, 'updateItem'])->name('inventory.update');
        Route::patch('/inventory/{inventoryItem}', [OperationsController::class, 'adjustItem'])->name('inventory.adjust');
        Route::delete('/inventory/{inventoryItem}', [OperationsController::class, 'destroyItem'])->name('inventory.destroy');
        Route::get('/meters', [OperationsController::class, 'meters'])->name('meters.index');
        Route::post('/meters', [OperationsController::class, 'storeMeter'])->name('meters.store');
        Route::post('/meters/{meter}/readings', [OperationsController::class, 'storeReading'])->name('meters.readings');
        Route::put('/meters/{meter}', [OperationsController::class, 'updateMeter'])->name('meters.update');
        Route::put('/meters/{meter}/readings/{reading}', [OperationsController::class, 'updateReading'])->name('meters.readings.update');
        Route::delete('/meters/{meter}/readings/{reading}', [OperationsController::class, 'destroyReading'])->name('meters.readings.destroy');
        Route::delete('/meters/{meter}', [OperationsController::class, 'destroyMeter'])->name('meters.destroy');

        Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
        Route::post('/security', [SecurityController::class, 'store'])->name('security.store');
        Route::patch('/security/{securityEntry}', [SecurityController::class, 'update'])->name('security.update');
        Route::delete('/security/{securityEntry}', [SecurityController::class, 'destroy'])->name('security.destroy');

        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
        Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');
        Route::post('/tickets/{ticket}/messages', [TicketController::class, 'storeMessage'])->name('tickets.messages');
        Route::get('/tickets/{ticket}/messages/{message}/attachment', [TicketController::class, 'attachment'])->name('tickets.attachment');

        // İletişim: duyuru, anket, karar defteri, bildirim, hatırlatıcı
        Route::get('/announcements', [CommunicationController::class, 'announcements'])->name('announcements.index');
        Route::post('/announcements', [CommunicationController::class, 'storeAnnouncement'])->name('announcements.store');
        Route::put('/announcements/{announcement}', [CommunicationController::class, 'updateAnnouncement'])->name('announcements.update');
        Route::patch('/announcements/{announcement}', [CommunicationController::class, 'toggleAnnouncement'])->name('announcements.toggle');
        Route::delete('/announcements/{announcement}', [CommunicationController::class, 'destroyAnnouncement'])->name('announcements.destroy');
        Route::get('/polls', [CommunicationController::class, 'polls'])->name('polls.index');
        Route::post('/polls', [CommunicationController::class, 'storePoll'])->name('polls.store');
        Route::put('/polls/{poll}', [CommunicationController::class, 'updatePoll'])->name('polls.update');
        Route::patch('/polls/{poll}', [CommunicationController::class, 'togglePoll'])->name('polls.toggle');
        Route::delete('/polls/{poll}', [CommunicationController::class, 'destroyPoll'])->name('polls.destroy');
        Route::get('/decisions', [CommunicationController::class, 'decisions'])->name('decisions.index');
        Route::post('/decisions', [CommunicationController::class, 'storeDecision'])->name('decisions.store');
        Route::put('/decisions/{decision}', [CommunicationController::class, 'updateDecision'])->name('decisions.update');
        Route::delete('/decisions/{decision}', [CommunicationController::class, 'destroyDecision'])->name('decisions.destroy');
        Route::get('/notifications', [CommunicationController::class, 'notifications'])->name('notifications.index');
        Route::post('/notifications', [CommunicationController::class, 'sendNotification'])->name('notifications.store');
        Route::get('/reminders', [CommunicationController::class, 'reminders'])->name('reminders.index');
        Route::post('/reminders', [CommunicationController::class, 'sendReminders'])->name('reminders.send');
        Route::put('/reminders/settings', [CommunicationController::class, 'reminderSettings'])->name('reminders.settings');

        // Raporlar (yazdır / PDF ve Excel uyumlu CSV)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{type}', [ReportController::class, 'show'])->name('reports.show')
            ->whereIn('type', array_keys(ReportController::TYPES));
    });
});
