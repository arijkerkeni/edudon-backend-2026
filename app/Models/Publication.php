<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Publication extends Model
{
    protected $fillable = [
        'school_id','user_id','title','description','category',
        'type','amount_needed','amount_raised','quantity_needed',
        'quantity_raised','is_urgent','deadline','cover_image',
        'images','status','rejection_reason','published_at','views_count'
    ];

    protected $casts = [
        'images'    => 'array',
        'is_urgent' => 'boolean',
    ];

    public function school()  
    { 
        return $this->belongsTo(School::class); 
    }
    
    public function user()    
    { 
        return $this->belongsTo(User::class); 
    }
    
    public function dons()    
    { 
        return $this->hasMany(Don::class); 
    }
}