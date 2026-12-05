<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['mime_type', 'encoded_image'])]
class BusinessLogo extends Model
{
    public $timestamps = false;
}
