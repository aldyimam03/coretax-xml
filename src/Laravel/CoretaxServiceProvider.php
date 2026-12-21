<?php

declare(strict_types=1);

namespace CoretaxXml\Laravel;

use CoretaxXml\Coretax;
use Illuminate\Support\ServiceProvider;

final class CoretaxServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Coretax::class);
    }
}
