<?php

namespace App\Providers;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\Company;
use App\Policies\ContactPolicy;
use App\Policies\LeadPolicy;
use App\Policies\TeamPolicy;
use App\Models\Team;
use App\Policies\CompanyPolicy;
use App\Models\Deal;
use App\Policies\DealPolicy;
use App\Models\Activity;
use App\Policies\ActivityPolicy;
use App\Models\Product;
use App\Policies\ProductPolicy;
use App\Models\Tax;
use App\Policies\TaxPolicy;
use App\Models\Quote;
use App\Policies\QuotePolicy;
use App\Models\Invoice;
use App\Policies\InvoicePolicy;
use App\Models\Payment;
use App\Policies\PaymentPolicy;
use App\Models\Workflow;
use App\Policies\WorkflowPolicy;
use App\Models\Agent;
use App\Policies\AgentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    protected array $policies = [
        Contact::class => ContactPolicy::class,
        Lead::class => LeadPolicy::class,
        Company::class => CompanyPolicy::class,
        Team::class => TeamPolicy::class,
        Deal::class => DealPolicy::class,
        Activity::class => ActivityPolicy::class,
        Product::class => ProductPolicy::class,
        Tax::class => TaxPolicy::class,
        Quote::class => QuotePolicy::class,
        Invoice::class => InvoicePolicy::class,
        Payment::class => PaymentPolicy::class,
        Workflow::class => WorkflowPolicy::class,
        Agent::class => AgentPolicy::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policies($this->policies);
    }
}
