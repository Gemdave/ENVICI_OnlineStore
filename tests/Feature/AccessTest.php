<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsDemoData;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase, BuildsDemoData;

    // Logged-out visitors are sent to the login page.
    public function test_guests_cannot_open_protected_pages(): void
    {
        $this->get(route('customer.catalogue'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    // Each role is kept out of the other roles' areas.
    public function test_roles_are_kept_apart(): void
    {
        $customer = $this->makeCustomer();
        $employee = $this->makeEmployee();
        $admin = $this->makeAdmin();

        $this->actingAs($customer)->get(route('employee.requests'))->assertForbidden();
        $this->get(route('admin.items'))->assertForbidden();
        $this->get(route('staff.payments'))->assertForbidden();

        $this->actingAs($employee)->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('customer.catalogue'))->assertForbidden();
        $this->get(route('employee.requests'))->assertOk();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('employee.requests'))->assertForbidden();
        $this->get(route('staff.payments'))->assertOk();
    }

    // An employee sees unallocated requests and their own customers' requests, but not other employees' customers.
    public function test_allocated_requests_belong_to_their_employee(): void
    {
        $alice = $this->makeEmployee();
        $bob = $this->makeEmployee();
        $item = $this->makeItem();

        $aliceCustomer = $this->makeCustomer($alice);
        $freeCustomer = $this->makeCustomer();
        $aliceRequest = $this->makeRequest($aliceCustomer, $item);
        $freeRequest = $this->makeRequest($freeCustomer, $item);

        $this->actingAs($bob)->get(route('employee.requests.show', $aliceRequest))->assertForbidden();
        $this->get(route('employee.requests.show', $freeRequest))->assertOk();

        $this->actingAs($alice)->get(route('employee.requests.show', $aliceRequest))->assertOk();
    }

    // Deactivated accounts are logged out and cannot sign in.
    public function test_inactive_accounts_are_blocked(): void
    {
        $customer = $this->makeCustomer();
        $customer->update(['is_active' => false]);

        $this->actingAs($customer)->get(route('customer.catalogue'))->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $customer->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    // Registration creates a customer who must verify their email before using the site.
    public function test_new_customers_must_verify_their_email(): void
    {
        $this->post(route('register'), [
            'name' => 'New Person', 'email' => 'new@example.test', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $newUser = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertNull($newUser->email_verified_at);
        $this->actingAs($newUser)->get(route('customer.catalogue'))->assertRedirect(route('verification.notice'));
    }
}
