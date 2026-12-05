<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_period_rules', function (Blueprint $table) {
            $table->id();
            $table->date('start_date')->index();
            $table->date('original_end_date');
            $table->date('end_date');
            $table->date('next_end_date')->index();
            $table->string('reason', 500);
            $table->unsignedInteger('revision')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('history');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_period_rules');
    }
};
