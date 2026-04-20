<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Governorate extends Model
{
    protected $fillable = ['name', 'name_ar', 'code'];

    public function schools()
    {
        return $this->hasMany(School::class);
    }
}