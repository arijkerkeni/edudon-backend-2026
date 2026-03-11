<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Don extends Model
{
    use HasFactory;

    // Colonnes que l'on peut remplir via create() ou update()
    protected $fillable = ['publication_id', 'user_id', 'montant', 'status', 'transaction_hash'];

    // Un don appartient à une publication
    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    // Un don appartient à un utilisateur (donateur)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Un don peut avoir un enregistrement blockchain
    public function blockchain()
    {
        return $this->hasOne(Blockchain::class);
    }
}