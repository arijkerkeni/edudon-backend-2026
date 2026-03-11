<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Blockchain extends Model
{
    use HasFactory;

    // Colonnes que l'on peut remplir via create() ou update()
    protected $fillable = ['don_id', 'hash', 'timestamp'];

    // Relation : une blockchain appartient à un don
    public function don()
    {
        return $this->belongsTo(Don::class);
    }
}