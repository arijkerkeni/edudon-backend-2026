<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ecole extends Model
{
    use HasFactory;

    // Colonnes que l'on peut remplir via create() ou update()
    protected $fillable = ['nom', 'adresse', 'description'];

    // Une école a plusieurs publications
    public function publications()
    {
        return $this->hasMany(Publication::class);
    }
}