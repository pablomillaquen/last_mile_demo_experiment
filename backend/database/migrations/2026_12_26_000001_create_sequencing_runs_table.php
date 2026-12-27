<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sequencing_runs', function (Blueprint $table) {
            $table->id();
            $table->string('sequencer');
            $table->string('method');
            $table->json('params');
            $table->unsignedInteger('instance_seed');
            $table->unsignedInteger('n_packages');
            $table->string('distance_mode');
            $table->string('assignment_artifact_sha256', 64);
            $table->string('assignment_row_sha256', 64);
            $table->json('metrics');
            $table->json('search')->nullable();
            $table->string('tours_sha256', 64);
            $table->timestamps();

            $table->unique(['sequencer', 'instance_seed', 'distance_mode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sequencing_runs');
    }
};
