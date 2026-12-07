<?php

namespace App\Models;

use Database\Factories\CodePaymentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name'])]
class CodePaymentType extends Model
{
    /** @use HasFactory<CodePaymentTypeFactory> */
    use HasFactory;

    public const string REGISTRATION = 'registration';

    public const string PROGRAM_FEE = 'program_fee';

    protected $table = 'code_payment_type';
}
