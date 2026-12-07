<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('work_travel_applications')->cascadeOnDelete();
            $table->longText('amount_paid')->nullable();
            $table->longText('currency_code')->nullable();
            $table->longText('payment_reference')->nullable();
            $table->string('file_path');
            $table->longText('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });
        DB::transaction(function (): void {
            DB::table('work_travel_payments')->whereNotNull('receipt_path')->where('receipt_path', '!=', '')->orderBy('id')->chunkById(100, function ($payments): void {
                foreach ($payments as $payment) {
                    DB::table('payment_documents')->insert([
                        'application_id' => $payment->application_id,
                        'amount_paid' => $payment->amount_paid, 'currency_code' => $payment->currency_code, 'payment_reference' => $payment->payment_reference,
                        'file_path' => $payment->receipt_path, 'created_at' => $payment->created_at, 'updated_at' => $payment->updated_at,
                    ]);
                    DB::table('work_travel_payments')->where('id', $payment->id)->update(['amount_paid' => null, 'currency_code' => null, 'payment_reference' => null, 'receipt_path' => null]);
                }
            });
        });
    }

    public function down(): void
    {
        if (DB::table('payment_documents')->exists()) {
            throw new RuntimeException('Payment documents contain saved receipts. Restore a backup or migrate forward instead of dropping payment records.');
        }
        Schema::dropIfExists('payment_documents');
    }
};
