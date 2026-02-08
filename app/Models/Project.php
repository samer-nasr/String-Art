<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'name',
        'original_image_path',
        'preview_image_path',
        'data_file_path',
        'status',
        'nail_count',
    ];

    protected $casts = [
        'nail_count' => 'integer',
    ];

}
