<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceActivity;
use App\Models\InvoiceChangeRequest;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $upcomingDueThrough = $today->copy()->addDays(7);
        $overdueInvoices = Invoice::query()
            ->issuedWithBalanceDue()
            ->whereNotNull('due_at')
            ->whereDate('due_at', '<', $today->toDateString());
        $upcomingInvoices = Invoice::query()
            ->issuedWithBalanceDue()
            ->whereDate('due_at', '>=', $today->toDateString())
            ->whereDate('due_at', '<=', $upcomingDueThrough->toDateString());

        return view('dashboard', [
            'draftCount' => Invoice::query()->where('status', 'draft')->count(),
            'issuedCount' => Invoice::query()->whereIn('status', ['issued', 'correction_pending', 'cancellation_pending'])->count(),
            'pendingRequestCount' => InvoiceChangeRequest::query()->where('status', 'pending')->count(),
            'overdueCount' => (clone $overdueInvoices)->count(),
            'upcomingDueCount' => (clone $upcomingInvoices)->count(),
            'overdueInvoices' => (clone $overdueInvoices)
                ->with(['customer'])
                ->withSum('payments', 'amount')
                ->orderBy('due_at')
                ->orderBy('id')
                ->limit(5)
                ->get(),
            'upcomingInvoices' => (clone $upcomingInvoices)
                ->with(['customer'])
                ->withSum('payments', 'amount')
                ->orderBy('due_at')
                ->orderBy('id')
                ->limit(5)
                ->get(),
            'recentActivities' => InvoiceActivity::query()
                ->with(['actor', 'invoice'])
                ->latest('created_at')
                ->limit(8)
                ->get(),
        ]);
    }
}
