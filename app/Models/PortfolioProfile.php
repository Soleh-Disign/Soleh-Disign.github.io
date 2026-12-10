<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioProfile extends Model
{
    protected $fillable = [
        'name',
        'headline',
        'bio',
        'location',
        'availability',
        'email',
        'github_url',
        'linkedin_url',
        'website_url',
        'skills',
        'highlights',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'highlights' => 'array',
        ];
    }
}
