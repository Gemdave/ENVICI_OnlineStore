<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsDemoData;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase, BuildsDemoData;

    // Customers never see an item's base price in the catalogue.
    public function test_catalogue_pages_hide_prices(): void
    {
        $customer = $this->makeCustomer();
        $item = $this->makeItem(['name' => 'Hidden price mug', 'base_price_cents' => 123456]);

        $this->actingAs($customer)->get(route('customer.catalogue'))
            ->assertOk()->assertSee('Hidden price mug')->assertDontSee('1,234.56')->assertDontSee('1234.56');

        $this->get(route('customer.items.show', $item))
            ->assertOk()->assertDontSee('1,234.56')->assertDontSee('1234.56');
    }

    // The itemized quote shows final prices only: no base price and no commission rate.
    public function test_customer_quote_hides_base_price_and_commission(): void
    {
        $customer = $this->makeCustomer();
        $employee = $this->makeEmployee();
        $item = $this->makeItem(['base_price_cents' => 123456]);
        $quote = $this->makeQuote($customer, $employee, $item, 1, 1000); // final unit price R1,358.02

        $this->actingAs($customer)->get(route('customer.quotes.show', $quote->request))
            ->assertOk()
            ->assertSee('1,358.02')
            ->assertDontSee('1,234.56')
            ->assertDontSee('Commission');
    }

    // Employees do see the site price in their quote breakdown.
    public function test_employee_breakdown_shows_base_price(): void
    {
        $customer = $this->makeCustomer();
        $employee = $this->makeEmployee();
        $quote = $this->makeQuote($customer, $employee, $this->makeItem(['base_price_cents' => 123456]), 1, 1000);

        $this->actingAs($employee)->get(route('employee.quotes.show', $quote))->assertOk()->assertSee('1,234.56');
    }

    // Another customer cannot open someone else's quote.
    public function test_customers_cannot_see_each_others_quotes(): void
    {
        $owner = $this->makeCustomer();
        $other = $this->makeCustomer();
        $quote = $this->makeQuote($owner, $this->makeEmployee(), $this->makeItem());

        $this->actingAs($other)->get(route('customer.quotes.show', $quote->request))->assertNotFound();
    }
}
