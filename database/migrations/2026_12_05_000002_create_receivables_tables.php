<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receivables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('debtor_name', 120);
            $table->string('debtor_phone', 30)->nullable();
            $table->string('title', 160);
            $table->string('type', 30)->default('split_bill'); // split_bill, personal_loan, reimbursement, other
            $table->bigInteger('total_amount');
            $table->bigInteger('paid_amount')->default(0);
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('open'); // open, partial, paid
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });

        Schema::create('receivable_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('receivable_id')->constrained('receivables')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('account_id')->nullable()->constrained('accounts')->nullOnDelete();

            $table->bigInteger('amount');
            $table->date('date');
            $table->string('notes', 255)->nullable();

            $table->timestamps();

            $table->index(['receivable_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receivable_payments');
        Schema::dropIfExists('receivables');
    }
};
