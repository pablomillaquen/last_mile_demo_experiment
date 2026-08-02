<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignment_runs', function (Blueprint $table) {
            $table->id();
            $table->string('strategy');
            $table->string('family');          // partitioning | route_building | baseline
            $table->json('params');
            $table->unsignedBigInteger('instance_seed');
            $table->integer('n_packages');
            $table->string('distance_mode');   // vial | geodesic_penalized
            $table->string('app_version');
            $table->json('metrics');           // M1..M11
            $table->json('assignment');        // {route_id => [delivery_id]}
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_runs');
    }
};
