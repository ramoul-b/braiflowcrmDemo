<?php

namespace App\Exceptions;

class FeatureDisabledException extends \RuntimeException
{
    public function __construct(public readonly string $featureKey, string $message = 'Feature disabled')
    {
        parent::__construct($message);
    }
}
