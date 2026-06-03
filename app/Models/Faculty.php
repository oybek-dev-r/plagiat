<?php

namespace App\Models;

use App\Core\Model;

class Faculty extends Model
{
    protected string $table = 'faculties';
    protected array $fillable = ['name', 'code'];
}
