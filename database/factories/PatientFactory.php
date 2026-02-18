<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Patient>
 */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        $random_document_digits = array_rand([0, 1]) == 0 ? 11 : 14;
        $random_document = random_int(100, 99999999999999);
        $formated_document = str_pad(
            $random_document, 
            $random_document_digits, 
            '0', 
            STR_PAD_LEFT
        );

        $random_phone_country = random_int(10, 99);
        $random_phone_ddd = random_int(10, 99);
        $random_phone_number = random_int(980000000, 999999999);
        $random_phone = $random_phone_country.$random_phone_ddd.$random_phone_number;

        return [
            'first_name'    => fake()->firstName(),
            'last_name'     => fake()->lastName(),
            'birth_date'    => fake()->date(),
            'document'      => $formated_document,
            'phone'         => $random_phone
        ];
    }
}
