<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemPrompt extends Model
{
    /** @use HasFactory<\Database\Factories\SystemPromptFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'operation',
        'label',
        'prompt',
    ];
}
