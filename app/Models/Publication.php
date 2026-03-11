<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Publication extends Model
{
    use HasFactory;

    protected $fillable = [
        'titre',
        'contenu',
        'type',
        'statut',
        'montant_cible',
        'montant_collecte',
        'articles',
        'ecole_id',
        'user_id',
    ];

    protected $casts = [
        'articles' => 'array', // convertit automatiquement le JSON en tableau
    ];

    // Un besoin appartient à une école
    public function ecole()
    {
        return $this->belongsTo(Ecole::class);
    }

    // Un besoin appartient à un directeur
    public function directeur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Un besoin a plusieurs dons
    public function dons()
    {
        return $this->hasMany(Don::class);
    }
}