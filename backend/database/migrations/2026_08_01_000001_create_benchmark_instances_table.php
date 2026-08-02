<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benchmark_instances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seed')->unique();
            $table->integer('n_packages');
            $table->string('distribution');      // concentrated | mixed | dispersed | very_dispersed
            $table->string('domain')->default('valparaiso');
            $table->boolean('is_calibration')->default(false);
            $table->json('deliveries');           // [{id, lat, lng}]
            $table->json('depot');                // {lat, lng}
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benchmark_instances');
    }
};
