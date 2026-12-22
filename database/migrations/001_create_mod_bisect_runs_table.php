<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mod_bisect_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('server_id')->index();
            $table->unsignedInteger('user_id');
            $table->string('status', 20)->index();
            $table->string('phase', 20)->nullable();
            $table->json('settings');
            $table->json('units');
            $table->json('results');
            $table->json('tests');
            $table->json('disabled');
            $table->json('current')->nullable();
            $table->json('culprits')->nullable();
            $table->json('log');
            $table->string('outcome', 30)->nullable();
            $table->text('error')->nullable();
            $table->string('tick_token', 40)->nullable();
            $table->timestamp('ticked_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mod_bisect_runs');
    }
};
