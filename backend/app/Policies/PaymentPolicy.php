<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function create(User $user, Invoice $invoice): bool
    {
        return $user->account_id === $invoice->account_id
            && $user->can('invoices.update')
            && $user->can('payments.create');
    }

    public function delete(User $user, Payment $payment): bool
    {
        $invoice = $payment->invoice;
        return $invoice
            && $user->account_id === $invoice->account_id
            && $user->can('invoices.update')
            && $user->can('payments.delete');
    }
}
