<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseEvidenceController extends Controller
{
    /**
     * Menyajikan file bukti pengeluaran secara aman setelah verifikasi Policy.
     * Mendukung private disk (local) dan fallback legacy public disk.
     */
    public function show(Expense $expense): StreamedResponse
    {
        Gate::authorize('view', $expense);

        $path = $expense->evidence_path;
        abort_unless($path, 404);

        if (Storage::disk(ExpenseService::EVIDENCE_DISK)->exists($path)) {
            return Storage::disk(ExpenseService::EVIDENCE_DISK)->response($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        abort(404);
    }
}
