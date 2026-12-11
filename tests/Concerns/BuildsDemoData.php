<?php

namespace Tests\Concerns;

use App\Models\CustomerProfile;
use App\Models\EmployeeProfile;
use App\Models\Item;
use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\QuoteRequest;
use App\Models\QuoteRequestLine;
use App\Models\User;
use App\Support\PricingCalculator;

trait BuildsDemoData
{
    // A tiny valid PNG used wherever a design or proof file is needed.
    protected function tinyPng(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
    }

    // Create a verified user with the given role.
    protected function makeUser(string $role, array $attributes = []): User
    {
        static $counter = 0;
        $counter++;

        $user = new User(array_merge([
            'name' => ucfirst($role).' '.$counter,
            'email' => $role.$counter.'@example.test',
            'password' => 'password',
            'role' => $role,
            'is_active' => true,
        ], $attributes));
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    // A verified customer, optionally allocated to an employee.
    protected function makeCustomer(?User $allocatedTo = null): User
    {
        $customer = $this->makeUser('customer');
        CustomerProfile::create(['user_id' => $customer->id, 'allocated_employee_id' => $allocatedTo?->id]);

        return $customer;
    }

    // A verified employee with the given pricing profile.
    protected function makeEmployee(string $type = 'commission', int $fixedBp = 0, int $adminFeeBp = 500): User
    {
        $employee = $this->makeUser('employee');
        EmployeeProfile::create(['user_id' => $employee->id, 'employee_type' => $type, 'fixed_commission_bp' => $fixedBp, 'admin_fee_bp' => $adminFeeBp]);

        return $employee;
    }

    // A verified admin.
    protected function makeAdmin(): User
    {
        return $this->makeUser('admin');
    }

    // A catalogue item (R1,000.00 unless told otherwise).
    protected function makeItem(array $attributes = []): Item
    {
        return Item::create(array_merge([
            'name' => 'Test item',
            'description' => 'A test item.',
            'base_price_cents' => 100000,
        ], $attributes));
    }

    // A submitted quote request with one line, waiting for a quote.
    protected function makeRequest(User $customer, Item $item, int $quantity = 1, string $status = 'requested'): QuoteRequest
    {
        $request = QuoteRequest::create(['customer_id' => $customer->id, 'status' => $status, 'submitted_at' => now()]);
        QuoteRequestLine::create([
            'quote_request_id' => $request->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'item_description' => $item->description,
            'quantity' => $quantity,
        ]);

        return $request;
    }

    // A request that already has a sent quote (priced with the given commission, 5% admin fee, 15% VAT).
    protected function makeQuote(User $customer, User $employee, Item $item, int $quantity = 1, int $commissionBp = 1000): Quote
    {
        $request = $this->makeRequest($customer, $item, $quantity, 'quoted');
        $line = $request->lines()->first();

        $calc = PricingCalculator::calculate(
            [$line->id => ['base' => (int) $item->base_price_cents, 'qty' => $quantity, 'override' => null]],
            $commissionBp, 500, 1500
        );
        $priced = $calc['lines'][$line->id];

        $quote = Quote::create([
            'quote_request_id' => $request->id,
            'employee_id' => $employee->id,
            'status' => 'sent',
            'commission_bp' => $commissionBp,
            'admin_fee_bp' => 500,
            'vat_bp' => 1500,
            'valid_until' => now()->addDays(7),
            'subtotal_cents' => $calc['subtotal'],
            'admin_fee_cents' => $calc['admin_fee'],
            'vat_cents' => $calc['vat'],
            'total_cents' => $calc['total'],
            'sent_at' => now(),
        ]);
        QuoteLine::create([
            'quote_id' => $quote->id,
            'item_id' => $item->id,
            'item_name' => $item->name,
            'quantity' => $quantity,
            'base_unit_cents' => $item->base_price_cents,
            'commission_bp_applied' => $commissionBp,
            'unit_price_cents' => $priced['unit'],
            'line_total_cents' => $priced['total'],
            'is_overridden' => false,
        ]);

        return $quote;
    }

    // Form data for the employee "send quote" request.
    protected function quotePayload(QuoteRequest $request, array $extra = [], array $lineExtra = []): array
    {
        $line = $request->lines()->first();

        return array_merge([
            'commission_pct' => '10',
            'valid_days' => 7,
            'lines' => [$line->id => array_merge(['override' => ''], $lineExtra)],
        ], $extra);
    }
}
