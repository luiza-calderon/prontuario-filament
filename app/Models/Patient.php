<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $appends  = [ 'full_name' ];
    protected $fillable = [ 
        'first_name', 
        'last_name',
        'birth_date', 
        'document', 
        'phone',
        'observations'
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** Set the first name trim and transform to lower case. */
    protected function firstName(): Attribute
    {
        return Attribute::set(
            fn (string $value): string => strtolower( trim($value) )
        );
    }
    
    /** Set the last name trim and transform to lower case. */
    protected function lastName(): Attribute
    {
        return Attribute::set(
            fn (string $value): string => strtolower( trim($value) )
        );
    }

    /** Set only numbers for document. */
    protected function document(): Attribute
    {
        return Attribute::set(
            fn (string $value): string => preg_replace('/[^0-9]/', '', $value)
        );
    }

    /** Set only numbers for phone. */
    protected function phone(): Attribute
    {
        return Attribute::set(
            fn (string $value): string => preg_replace('/[^0-9]/', '', $value)
        );
    }

    /** Concats the first name and last name. */
    protected function getFullNameAttribute(): string
    {
        return implode(' ', [ $this->first_name, $this->last_name ]);
    }
}
