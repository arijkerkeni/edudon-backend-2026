<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Need;

class School extends Model
{
    protected $table = 'ecoles'; // ← AJOUTÉ

    protected $fillable = [
        'user_id',
        'governorate_id',
        'name',
        'type',
        'address',
        'phone',
        'description',
        'logo',
        'document_path',
        'students_count',
        'is_verified',
    ];

    protected $casts = ['is_verified' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function governorate()
    {
        return $this->belongsTo(Governorate::class);
    }

    public function needs()
    {
        return $this->hasMany(Need::class);
    }

    public function publishedNeeds()
    {
        return $this->hasMany(Need::class)->where('status', 'published');
    }
}