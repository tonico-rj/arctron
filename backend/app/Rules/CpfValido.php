<?php

namespace App\Rules;

use App\Suporte\Cpf;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CpfValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Cpf::valido($value)) {
            $fail('O :attribute informado não é um CPF válido.');
        }
    }
}
