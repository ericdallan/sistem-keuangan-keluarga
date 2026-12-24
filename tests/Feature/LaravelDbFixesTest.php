<?php

namespace Tests\Feature;

use App\Enums\IncomeCategory;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Expense;
use App\Models\FundRequest;
use App\Models\Income;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\ExpenseService;
use App\Services\FundRequestService;
use App\Services\IncomeService;
use App\Services\ReportService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaravelDbFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'user', string $position = 'wife'): User
    {
        return User::create([
            'name'              => ucfirst($role) . ' ' . uniqid(),
            'email'             => uniqid() . '@example.com',
            'password'          => 'password',
            'role'              => $role,
            'position'          => $position,
            'email_verified_at' => now(),
        ]);
    }

    public function test_fund_request_cannot_be_approved_twice_and_creates_single_income(): void
    {
        $user = $this->createUser(UserRole::User->value);

        $fundRequest = FundRequest::create([
            'user_id' => $user->id,
            'amount'  => 500000,
            'reason'  => 'Belanja bulanan',
            'date'    => now()->toDateString(),
            'month'   => now()->format('Y-m'),
            'status'  => TransactionStatus::Pending->value,
        ]);

        $service = app(FundRequestService::class);
        $service->approve($fundRequest);

        $this->assertDatabaseCount('incomes', 1);
        $this->assertSame(TransactionStatus::Approved->value, $fundRequest->fresh()->status);

        $this->expectException(DomainException::class);

        try {
            $service->approve($fundRequest->fresh());
        } finally {
            $this->assertDatabaseCount('incomes', 1);
        }
    }

    public function test_expense_cannot_be_approved_or_rejected_twice(): void
    {
        $user = $this->createUser(UserRole::User->value);

        $expense = Expense::create([
            'user_id'     => $user->id,
            'amount'      => 150000,
            'description' => 'Listrik',
            'date'        => now()->toDateString(),
            'status'      => TransactionStatus::Pending->value,
        ]);

        $service = app(ExpenseService::class);
        $service->approve($expense);

        $this->expectException(DomainException::class);
        $service->reject($expense->fresh());
    }

    public function test_dashboard_monthly_chart_uses_two_queries_and_caches_result(): void
    {
        $admin = $this->createUser(UserRole::Admin->value, 'husband');

        Income::create([
            'user_id'     => $admin->id,
            'amount'      => 5000000,
            'description' => 'Gaji',
            'date'        => now()->toDateString(),
            'category'    => IncomeCategory::Salary->value,
        ]);

        Expense::create([
            'user_id'     => $admin->id,
            'amount'      => 1200000,
            'description' => 'Belanja',
            'date'        => now()->toDateString(),
            'status'      => TransactionStatus::Approved->value,
        ]);

        $service = app(DashboardService::class);
        DashboardService::clearCache($admin->id);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $chart = $service->getMonthlyChart($admin);
        $firstCallQueries = count(DB::getQueryLog());

        $this->assertSame(2, $firstCallQueries);
        $this->assertCount(12, $chart['months']);
        $this->assertSame(5000000.0, $chart['incomes'][11]);
        $this->assertSame(1200000.0, $chart['expenses'][11]);

        // Second call should hit cache (0 queries)
        DB::flushQueryLog();
        $service->getMonthlyChart($admin);
        $this->assertCount(0, DB::getQueryLog());

        // Adding income clears cache and updates total
        app(IncomeService::class)->store([
            'amount'      => 500000,
            'description' => 'Bonus',
            'date'        => now()->toDateString(),
            'category'    => IncomeCategory::Bonus->value,
        ], $admin);

        $refreshedChart = $service->getMonthlyChart($admin);
        $this->assertSame(5500000.0, $refreshedChart['incomes'][11]);
    }

    public function test_report_top_users_avoids_n_plus_one_and_returns_accurate_totals(): void
    {
        $admin = $this->createUser(UserRole::Admin->value, 'husband');
        $wife  = $this->createUser(UserRole::User->value, 'wife');
        $child = $this->createUser(UserRole::User->value, 'child');

        Expense::create([
            'user_id'     => $wife->id,
            'amount'      => 300000,
            'description' => 'Sembako',
            'date'        => now()->toDateString(),
            'status'      => TransactionStatus::Approved->value,
        ]);

        FundRequest::create([
            'user_id' => $child->id,
            'amount'  => 100000,
            'reason'  => 'Buku sekolah',
            'date'    => now()->toDateString(),
            'month'   => now()->format('Y-m'),
            'status'  => TransactionStatus::Approved->value,
        ]);

        $report = app(ReportService::class)->getReport(
            startMonth: now()->format('Y-m'),
            endMonth: now()->format('Y-m'),
            userId: null,
            user: $admin,
        );

        $this->assertTrue($report['show_top_users']);
        $this->assertCount(2, $report['top_users']);
        $this->assertSame($wife->id, $report['top_users'][0]['user_id']);
        $this->assertSame(300000.0, $report['top_users'][0]['expense_amount']);
        $this->assertSame($child->id, $report['top_users'][1]['user_id']);
        $this->assertSame(100000.0, $report['top_users'][1]['fund_amount']);
    }

    public function test_expense_evidence_is_stored_privately_and_enforces_authorization(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin  = $this->createUser(UserRole::Admin->value, 'husband');
        $owner  = $this->createUser(UserRole::User->value, 'wife');
        $other  = $this->createUser(UserRole::User->value, 'child');

        $file = UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf');

        $expense = app(ExpenseService::class)->store([
            'amount'      => 75000,
            'description' => 'Struk apotek',
            'date'        => now()->toDateString(),
        ], $file, $owner);

        Storage::disk('local')->assertExists($expense->evidence_path);
        Storage::disk('public')->assertMissing($expense->evidence_path);

        // Owner can access
        $this->actingAs($owner)
            ->get(route('expenses.evidence', $expense))
            ->assertOk();

        // Admin can access
        $this->actingAs($admin)
            ->get(route('expenses.evidence', $expense))
            ->assertOk();

        // Other family member is forbidden
        $this->actingAs($other)
            ->get(route('expenses.evidence', $expense))
            ->assertForbidden();
    }
}
