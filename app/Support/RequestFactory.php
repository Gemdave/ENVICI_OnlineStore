<?php

namespace App\Support;

use App\Models\Item;
use App\Models\QuoteRequest;
use App\Models\QuoteRequestLine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RequestFactory
{
    /**
     * Create a new quote request from rows of [item_id, quantity, design_file_id].
     * When a parent is given it is closed with $closeReason and its open quotes are superseded.
     */
    public static function create(User $customer, array $rows, ?QuoteRequest $parent = null, ?string $closeReason = null): QuoteRequest
    {
        $request = DB::transaction(function () use ($customer, $rows, $parent, $closeReason) {
            // The request itself, linked to the one it replaces (if any).
            $new = QuoteRequest::create([
                'customer_id' => $customer->id,
                'parent_request_id' => $parent?->id,
                'status' => 'requested',
                'submitted_at' => now(),
            ]);

            // One line per item, with the item name and description frozen as they are now.
            foreach ($rows as [$itemId, $quantity, $designId]) {
                $item = Item::findOrFail($itemId);
                QuoteRequestLine::create([
                    'quote_request_id' => $new->id,
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'item_description' => $item->description,
                    'quantity' => $quantity,
                    'design_file_id' => $designId,
                ]);
            }

            // Close the old request and mark its unaccepted quotes as superseded.
            if ($parent) {
                $parent->update(['status' => 'closed', 'close_reason' => $closeReason]);
                $parent->quotes()->whereIn('status', ['sent', 'expired'])->update(['status' => 'superseded']);
            }

            return $new;
        });

        // Tell the allocated employee (if any) that a request has arrived.
        $employeeId = $customer->customerProfile?->allocated_employee_id;
        if ($employeeId) {
            Notifier::send(
                User::find($employeeId),
                'New quote request #'.$request->id,
                ['A customer allocated to you has submitted a quote request.', 'Customer: '.$customer->name],
                'Open request',
                route('employee.requests.show', $request)
            );
        }

        return $request;
    }
}
