<?php

namespace Database\Factories;

use App\Models\PaymentDocument;
use App\Models\WorkTravelApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentDocument> */
class PaymentDocumentFactory extends Factory
{
    public function definition(): array
    {
        return ['application_id' => WorkTravelApplication::factory()->draft(), 'amount_paid' => 250, 'currency_code' => 'USD', 'payment_reference' => fake()->uuid(), 'file_path' => 'work-travel/test/receipt.pdf', 'original_name' => 'receipt.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100];
    }
}
