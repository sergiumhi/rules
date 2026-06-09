<?php

namespace Sergiumhi\Rules;

use Illuminate\Support\ServiceProvider;

class RulesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../resources/pint.json' => base_path('pint.json'),
        ], 'code-rules-pint');

        $this->publishes([
            __DIR__.'/../resources/phpstan.neon.stub' => base_path('phpstan.neon'),
        ], 'code-rules-phpstan');

        $this->publishes([
            __DIR__.'/../resources/code-rules.md' => base_path('context/code-rules.md'),
        ], 'code-rules-context');
    }
}
