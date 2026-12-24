<?php

namespace Tests\Feature;

use App\Enums\IncomeCategory;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Exports\ReportExport;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\UserGuide\Index as UserGuideIndex;
use App\Models\Expense;
use App\Models\FundRequest;
use App\Models\Income;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsAndUserGuideTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user', string $position = 'wife'): User
    {
        return User::create([
            'name'              => ucfirst($position) . ' ' . uniqid(),
            'email'             => uniqid() . '@example.com',
            'password'          => 'password',
            'role'              => $role,
            'position'          => $position,
            'email_verified_at' => now(),
        ]);
    }

    public function test_reports_tab_panels_work_for_admin_and_user(): void
    {
        $admin = $this->makeUser(UserRole::Admin->value, 'husband');
        $wife  = $this->makeUser(UserRole::User->value, 'wife');

        // Admin sees all 4 tabs and can switch
        Livewire::actingAs($admin)
            ->test(ReportsIndex::class)
            ->assertSet('activeTab', 'summary')
            ->assertSee('Laporan Pemasukan')
            ->assertSee('Laporan Pengeluaran')
            ->assertSee('Laporan Pengajuan Dana')
            ->call('setTab', 'income')
            ->assertSet('activeTab', 'income')
            ->call('setTab', 'expense')
            ->assertSet('activeTab', 'expense')
            ->call('setTab', 'fund')
            ->assertSet('activeTab', 'fund');

        // Non-admin cannot switch to income tab
        Livewire::actingAs($wife)
            ->test(ReportsIndex::class)
            ->assertDontSee('Laporan Pemasukan')
            ->call('setTab', 'income')
            ->assertSet('activeTab', 'summary')
            ->call('setTab', 'expense')
            ->assertSet('activeTab', 'expense');
    }

    public function test_pivot_excel_export_builds_multiple_sheets_and_downloads(): void
    {
        $admin = $this->makeUser(UserRole::Admin->value, 'husband');
        $wife  = $this->makeUser(UserRole::User->value, 'wife');

        Income::create([
            'user_id'     => $admin->id,
            'amount'      => 8000000,
            'description' => 'Gaji Bulanan',
            'date'        => now()->toDateString(),
            'category'    => IncomeCategory::Salary->value,
        ]);

        Expense::create([
            'user_id'     => $wife->id,
            'amount'      => 1500000,
            'description' => 'Belanja Sembako',
            'date'        => now()->toDateString(),
            'status'      => TransactionStatus::Approved->value,
        ]);

        FundRequest::create([
            'user_id' => $wife->id,
            'amount'  => 2000000,
            'reason'  => 'Kebutuhan dapur',
            'date'    => now()->toDateString(),
            'month'   => now()->format('Y-m'),
            'status'  => TransactionStatus::Approved->value,
        ]);

        $ym = now()->format('Y-m');

        // Verify multi-sheet structure (Pivot + 3 detail sheets)
        $export = new ReportExport($ym, $ym, null, ['income', 'expense', 'fund'], $admin);
        $sheets = $export->sheets();

        $this->assertCount(4, $sheets);
        $this->assertSame('Ringkasan Pivot', $sheets[0]->title());
        $this->assertSame('Pemasukan', $sheets[1]->title());
        $this->assertSame('Pengeluaran', $sheets[2]->title());
        $this->assertSame('Pengajuan Dana', $sheets[3]->title());

        // Verify HTTP download response for Excel & PDF
        $this->actingAs($admin)
            ->get(route('reports.export', [
                'format'     => 'excel',
                'start'      => $ym,
                'end'        => $ym,
                'categories' => ['income', 'expense', 'fund'],
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get(route('reports.export', [
                'format'     => 'pdf',
                'start'      => $ym,
                'end'        => $ym,
                'categories' => ['income', 'expense'],
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_user_guide_defaults_to_logged_in_role_and_downloads_pdf(): void
    {
        $admin = $this->makeUser(UserRole::Admin->value, 'husband');
        $wife  = $this->makeUser(UserRole::User->value, 'wife');
        $child = $this->makeUser(UserRole::User->value, 'child');

        Livewire::actingAs($admin)
            ->test(UserGuideIndex::class)
            ->assertSet('activeRole', 'admin')
            ->assertSee('Role Admin (Suami / Kepala Keluarga)');

        Livewire::actingAs($wife)
            ->test(UserGuideIndex::class)
            ->assertSet('activeRole', 'wife')
            ->assertSee('Role User (Istri / Wife)');

        Livewire::actingAs($child)
            ->test(UserGuideIndex::class)
            ->assertSet('activeRole', 'child')
            ->assertSee('Role User (Anak / Child)')
            ->call('setRole', 'admin')
            ->assertSet('activeRole', 'admin');

        foreach (['all', 'admin', 'wife', 'child'] as $role) {
            $this->actingAs($wife)
                ->get(route('user-guide.pdf', ['role' => $role]))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        $this->actingAs($wife)
            ->get(route('user-guide.pdf', ['role' => 'invalid']))
            ->assertNotFound();
    }

    public function test_favicon_assets_exist_and_browser_tab_titles_are_dynamic(): void
    {
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(100, filesize(public_path('favicon.ico')));
        $this->assertFileExists(public_path('favicon.svg'));

        $admin = $this->makeUser(UserRole::Admin->value, 'husband');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('favicon.ico', false)
            ->assertSee('<title>Dashboard — ', false);

        $this->actingAs($admin)
            ->get(route('reports.index', ['activeTab' => 'expense']))
            ->assertOk()
            ->assertSee('<title>Laporan Pengeluaran — ', false);

        $this->actingAs($admin)
            ->get(route('user-guide.index', ['activeRole' => 'wife']))
            ->assertOk()
            ->assertSee('<title>User Guide — User (Istri) — ', false);

        $this->app['auth']->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('favicon.ico', false)
            ->assertSee('<title>Masuk — ', false);
    }
}
