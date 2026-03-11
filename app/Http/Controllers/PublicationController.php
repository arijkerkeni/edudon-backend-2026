<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Models\Ecole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicationController extends Controller
{
    // ✅ Lister toutes les publications validées (pour les donneurs)
    public function index()
    {
        $publications = Publication::with(['ecole', 'directeur'])
            ->where('statut', 'valide')
            ->latest()
            ->get();

        return response()->json($publications);
    }

    // ✅ Lister les publications du directeur connecté
    public function mesPublications()
    {
        $publications = Publication::with(['ecole'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return response()->json($publications);
    }

    // ✅ Créer une publication (directeur)
    public function store(Request $request)
    {
        $request->validate([
            'titre'         => 'required|string|max:255',
            'contenu'       => 'required|string',
            'type'          => 'required|in:financier,materiel',
            'ecole_id'      => 'required|exists:ecoles,id',
            'montant_cible' => 'required_if:type,financier|nullable|numeric|min:1',
            'articles'      => 'required_if:type,materiel|nullable|array',
            'articles.*.nom'      => 'required_if:type,materiel|string',
            'articles.*.quantite' => 'required_if:type,materiel|integer|min:1',
        ]);

        $publication = Publication::create([
            'titre'           => $request->titre,
            'contenu'         => $request->contenu,
            'type'            => $request->type,
            'statut'          => 'en_attente', // toujours en attente au départ
            'ecole_id'        => $request->ecole_id,
            'user_id'         => Auth::id(),
            'montant_cible'   => $request->type === 'financier' ? $request->montant_cible : null,
            'montant_collecte'=> 0,
            'articles'        => $request->type === 'materiel' ? $request->articles : null,
        ]);

        return response()->json([
            'message'     => 'Publication créée avec succès, en attente de validation.',
            'publication' => $publication
        ], 201);
    }

    // ✅ Voir le détail d'une publication
    public function show($id)
    {
        $publication = Publication::with(['ecole', 'directeur', 'dons'])->findOrFail($id);
        return response()->json($publication);
    }

    // ✅ Modifier une publication (seulement si en_attente)
    public function update(Request $request, $id)
    {
        $publication = Publication::where('user_id', Auth::id())->findOrFail($id);

        if ($publication->statut !== 'en_attente') {
            return response()->json(['message' => 'Impossible de modifier une publication déjà traitée.'], 403);
        }

        $request->validate([
            'titre'         => 'sometimes|string|max:255',
            'contenu'       => 'sometimes|string',
            'montant_cible' => 'sometimes|nullable|numeric|min:1',
            'articles'      => 'sometimes|nullable|array',
        ]);

        $publication->update($request->only(['titre', 'contenu', 'montant_cible', 'articles']));

        return response()->json([
            'message'     => 'Publication mise à jour.',
            'publication' => $publication
        ]);
    }

    // ✅ Supprimer une publication
    public function destroy($id)
    {
        $publication = Publication::where('user_id', Auth::id())->findOrFail($id);
        $publication->delete();

        return response()->json(['message' => 'Publication supprimée avec succès.']);
    }

    // ✅ Valider ou refuser une publication (admin seulement)
    public function valider(Request $request, $id)
    {
        $request->validate([
            'statut' => 'required|in:valide,refuse'
        ]);

        $publication = Publication::findOrFail($id);
        $publication->update(['statut' => $request->statut]);

        return response()->json([
            'message'     => 'Statut mis à jour.',
            'publication' => $publication
        ]);
    }

    // ✅ Dashboard directeur
    public function dashboard()
    {
        $userId = Auth::id();

        $publications = Publication::where('user_id', $userId)->get();

        return response()->json([
            'total_publications'   => $publications->count(),
            'total_collecte'       => $publications->sum('montant_collecte'),
            'publications_validees'=> $publications->where('statut', 'valide')->count(),
            'publications_attente' => $publications->where('statut', 'en_attente')->count(),
            'publications'         => $publications
        ]);
    }

    // ✅ Dashboard admin
    public function dashboardAdmin()
    {
        return response()->json([
            'total_publications'   => Publication::count(),
            'total_collecte'       => Publication::sum('montant_collecte'),
            'publications_validees'=> Publication::where('statut', 'valide')->count(),
            'publications_attente' => Publication::where('statut', 'en_attente')->count(),
            'total_dons'           => \App\Models\Don::count(),
            'total_donneurs'       => \App\Models\User::where('role', 'donateur')->count(),
            'total_directeurs'     => \App\Models\User::where('role', 'directeur')->count(),
        ]);
    }
}