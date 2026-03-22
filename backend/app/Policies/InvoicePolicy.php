<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view') || $user->can('invoices.view_all');
    }
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->account_id !== $invoice->account_id) return false;
        return $user->can('invoices.view');
    }
    public function create(User $user): bool
    {
        return $user->can('invoices.create');
    }
    public function update(User $user, Invoice $invoice): bool
    {
        if ($user->account_id !== $invoice->account_id) return false;
        return $user->can('invoices.update');
    }
    public function delete(User $user, Invoice $invoice): bool
    {
        if ($user->account_id !== $invoice->account_id) return false;
        return $user->can('invoices.delete');
    }
    public function send(User $user, Invoice $invoice): bool
    {
        if ($user->account_id !== $invoice->account_id) return false;
        return $user->can('invoices.send');
    }
    public function export(User $user, Invoice $invoice): bool
    {
        if ($user->account_id !== $invoice->account_id) return false;
        return $user->can('invoices.export');
    }
}
