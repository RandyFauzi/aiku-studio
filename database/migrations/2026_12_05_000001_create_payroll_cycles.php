<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_cycles', function (Blueprint $table) {
            $table->id();
            $table->date('start_date')->unique();
            $table->date('end_date')->unique();
            $table->date('planned_end_date');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->json('payroll_snapshot')->nullable();
            $table->json('investor_snapshot')->nullable();
        });

        foreach (['payslips', 'payroll_statuses'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('payroll_cycle_id')->nullable()->constrained()->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['payroll_statuses', 'payslips'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('payroll_cycle_id'));
        }
        Schema::dropIfExists('payroll_cycles');
    }
};
