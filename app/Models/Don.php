<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Don extends Model
{
    use HasFactory;

    protected $fillable = [
        'publication_id',
        'donor_id',        // était user_id → renommé en donor_id
        'agent_id',        // nouveau → l'agent assigné au don
        'amount',          // était montant → renommé en amount
        'type',            // nouveau → money, nature, both
        'status',          // pending, en_attente, en_cours, livre, recu, probleme, confirmed
        'payment_method',  // nouveau → konnect, flouci, virement, especes
        'transaction_id',  // était transaction_hash → renommé
        'message',         // nouveau → message du donateur
        'is_anonymous',    // nouveau → don anonyme ou non
        'qr_token',        // nouveau → token unique pour le QR Code
        'collected_at',    // nouveau → date de collecte par l'agent
        'delivered_at',    // nouveau → date de livraison au directeur
        'received_at',     // nouveau → date de confirmation par le directeur
        'probleme_details',// nouveau → description du problème signalé
    ];

    protected $casts = [
        'is_anonymous'  => 'boolean',
        'collected_at'  => 'datetime',
        'delivered_at'  => 'datetime',
        'received_at'   => 'datetime',
    ];

    // ─────────────────────────────────────────────
    // RELATIONS
    // ─────────────────────────────────────────────

    // Un don appartient à une publication (besoin)
    public function publication()
    {
        return $this->belongsTo(Publication::class);
    }

    // Un don appartient à un donateur
    public function donor()
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    // Un don est géré par un agent
    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    // Un don peut avoir un enregistrement blockchain
    public function blockchain()
    {
        return $this->hasOne(Blockchain::class);
    }
}