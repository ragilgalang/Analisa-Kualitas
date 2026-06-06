<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('metric_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_id')->constrained('analysis_histories')->onDelete('cascade');
            $table->integer('loc');
            $table->double('kloc', 15, 4);
            $table->integer('vocabulary');
            $table->integer('length_metric');
            $table->double('volume', 15, 4);
            $table->double('difficulty', 15, 4);
            $table->double('effort', 15, 4);
            $table->integer('complexity');
            $table->longText('source_code');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metric_results');
    }
};
