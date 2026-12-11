<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    // List customers with their allocated employee.
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $customers = User::with('customerProfile.allocatedEmployee')
            ->where('role', 'customer')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            }))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'q'));
    }

    // Show allocation settings and the customer's recent requests.
    public function edit(User $customer)
    {
        abort_unless($customer->role === 'customer', 404);

        return view('admin.customers.edit', [
            'customer' => $customer->load('customerProfile'),
            'employees' => User::where('role', 'employee')->where('is_active', true)->orderBy('name')->get(),
            'requests' => QuoteRequest::where('customer_id', $customer->id)->latest('id')->limit(10)->get(),
        ]);
    }

    // Allocate (or unallocate) the customer and activate or deactivate the account.
    public function update(Request $request, User $customer)
    {
        abort_unless($customer->role === 'customer', 404);

        $data = $request->validate([
            'allocated_employee_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'employee')->where('is_active', true)],
        ]);

        $profile = CustomerProfile::firstOrCreate(['user_id' => $customer->id]);
        $previous = $profile->allocated_employee_id;
        $profile->update(['allocated_employee_id' => $data['allocated_employee_id'] ?? null]);

        $customer->update(['is_active' => $request->boolean('is_active')]);
        Audit::log('customer.updated', $customer, ['allocated_to' => $data['allocated_employee_id'] ?? null]);

        // Tell a newly allocated employee about their new customer.
        $new = $data['allocated_employee_id'] ?? null;
        if ($new && (int) $new !== (int) $previous) {
            Notifier::send(
                User::find($new),
                'A customer has been allocated to you',
                [$customer->name.' ('.$customer->email.') is now allocated to you. Their quote requests will appear under "Allocated to me".'],
                'Open requested quotes',
                route('employee.requests')
            );
        }

        return redirect()->route('admin.customers')->with('status', 'Customer updated.');
    }
}
