<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Need extends Model
{
    protected $table = 'needs';

    protected $fillable = [
        'school_id',
        'title',
        'description',
        'status',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}