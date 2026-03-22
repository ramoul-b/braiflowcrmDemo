<?php

namespace App\Policies;

use App\Models\Quote;
use App\Models\User;

class QuotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('quotes.view') || $user->can('quotes.view_all');
    }
    public function view(User $user, Quote $quote): bool
    {
        if ($user->account_id !== $quote->account_id) return false;
        return $user->can('quotes.view');
    }
    public function create(User $user): bool
    {
        return $user->can('quotes.create');
    }
    public function update(User $user, Quote $quote): bool
    {
        if ($user->account_id !== $quote->account_id) return false;
        return $user->can('quotes.update');
    }
    public function delete(User $user, Quote $quote): bool
    {
        if ($user->account_id !== $quote->account_id) return false;
        return $user->can('quotes.delete');
    }

    public function export(User $user, Quote $quote): bool
    {
        if ($user->account_id !== $quote->account_id) return false;
        return $user->can('quotes.export');
    }
    public function send(User $user, Quote $quote): bool
    {
        if ($user->account_id !== $quote->account_id) return false;
        return $user->can('quotes.send');
    }
    public function approveDiscount(User $user, Quote $quote): bool
    {
        if ($user->account_id !== $quote->account_id) return false;
        return $user->can('approve_discount');
    }
    public function convertToInvoice(User $user, Quote $quote): bool
    {
        if ($user->account_id !== $quote->account_id) return false;
        return $user->can('invoices.create');
    }
}
