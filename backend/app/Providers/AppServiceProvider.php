<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\DistanceService::class);

        $this->app->bind(\App\Services\OsrmClient::class, function ($app) {
            return new \App\Services\OsrmClient(
                baseUrl: env('OSRM_BASE_URL', 'http://osrm:5000'),
            );
        });

        $this->app->bind(\App\Experimental\Distances\DistanceProvider::class, function ($app) {
            return new \App\Experimental\Distances\BatchRoadDistanceProvider(
                $app->make(\App\Services\OsrmClient::class),
            );
        });

        $this->app->bind(\App\Experimental\Sequencer\SequencerRegistry::class);

        $this->app->bind(\App\Experimental\Contracts\TourSequencer::class, function ($app) {
            $name = (string) config('experimental.sequencer', 'BL-S');

            return $app->make(\App\Experimental\Sequencer\SequencerRegistry::class)->make($name);
        });

        $this->app->bind(\App\Experimental\Runner\AssignmentRunner::class, function ($app) {
            return new \App\Experimental\Runner\AssignmentRunner(
                $app->make(\App\Experimental\Distances\DistanceProvider::class),
                $app->make(\App\Experimental\Contracts\TourSequencer::class),
                $app->make(\App\Experimental\Evaluator\AssignmentEvaluator::class),
            );
        });

        $this->app->bind(\App\Services\MeasurementService::class, function ($app) {
            return new \App\Services\MeasurementService(
                $app->make(\App\Services\MetricsCalculatorService::class),
                $app->make(\App\Services\DistanceService::class),
                $app->make(\App\Services\AnomalyDetector::class),
                $app->make(\App\Services\MapRendererService::class),
            );
        });
    }

    public function boot(): void
    {
        //
    }
}
