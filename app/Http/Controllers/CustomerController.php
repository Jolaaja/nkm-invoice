<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        return view('customers.index', [
            'customers' => $this->visibleCustomers($request)
                ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                }))
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::query()->create([
            ...$this->validated($request),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('customers.index')->with('status', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->authorizeCustomer($request, $customer);

        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCustomer($request, $customer);
        $customer->update($this->validated($request));

        return redirect()->route('customers.index')->with('status', 'Pelanggan berhasil diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function visibleCustomers(Request $request): Builder
    {
        return Customer::query()
            ->when(! $request->user()->isAdmin(), fn (Builder $query) => $query->where('created_by', $request->user()->id));
    }

    private function authorizeCustomer(Request $request, Customer $customer): void
    {
        abort_unless($request->user()->isAdmin() || $customer->created_by === $request->user()->id, 403);
    }
}
