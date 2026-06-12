<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Livewire\Features\SupportTesting\Testable;

abstract class TestCase extends BaseTestCase
{
    /**
     * Fill a Filament form by setting the underlying Livewire state directly.
     *
     * Filament's `fillForm()` test helper relies on `fillFormDataForTesting`,
     * which behaves inconsistently across environments. Setting the `data.*`
     * state path through Livewire's core `set()` is reliable everywhere.
     *
     * @param  array<string, mixed>  $data
     */
    protected function fillFormData(Testable $component, array $data): Testable
    {
        foreach ($data as $key => $value) {
            $component->set("data.{$key}", $value);
        }

        return $component;
    }
}
