<?php
 
namespace App\Http\Controllers;
 
use App\Models\User;
use App\Models\School;
use App\Models\Publication;
use App\Models\Don;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
 
class DirecteurController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || !$user->isDirecteur()) {
                return response()->json(['message' => 'Accès réservé aux directeurs.'], 403);
            }
            if (!$user->isApproved()) {
                return response()->json(['message' => 'Votre compte est en attente de validation.'], 403);
            }
            return $next($request);
        });
    }
 
    // ─────────────────────────────────────────────
    // DASHBOARD
    // ─────────────────────────────────────────────
    public function dashboard(Request $request)
    {
        $user   = $request->user();
        $school = $user->school;
 
        if (!$school) {
            return response()->json(['message' => 'Aucune école associée à ce compte.'], 404);
        }
 
        $publications = Publication::where('school_id', $school->id);
 
        $stats = [
            'total_publications' => (clone $publications)->count(),
            'publiees'           => (clone $publications)->where('status', 'approved')->count(),
            'en_attente'         => (clone $publications)->where('status', 'pending')->count(),
            'brouillons'         => (clone $publications)->where('status', 'draft')->count(),
            // ✅ CORRIGÉ : confirmed → recu
            'total_dons'         => Don::whereHas('publication', fn($q) => $q->where('school_id', $school->id))
                                       ->where('status', 'recu')
                                       ->sum('amount'),
            'nb_donateurs'       => Don::whereHas('publication', fn($q) => $q->where('school_id', $school->id))
                                       ->where('status', 'recu')
                                       ->distinct('donor_id')
                                       ->count('donor_id'),
            // ✅ AJOUTÉ : dons en livraison
            'en_transit'         => Don::whereHas('publication', fn($q) => $q->where('school_id', $school->id))
                                       ->where('status', 'en_transit')
                                       ->count(),
        ];
 
        $dernieres_publications = Publication::where('school_id', $school->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
 
        $derniers_dons = Don::with('donor:id,name,avatar')
            ->whereHas('publication', fn($q) => $q->where('school_id', $school->id))
            ->where('status', 'recu')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
 
        return response()->json([
            'school'                 => $school->load('governorate'),
            'stats'                  => $stats,
            'dernieres_publications' => $dernieres_publications,
            'derniers_dons'          => $derniers_dons,
        ]);
    }
 
    // ─────────────────────────────────────────────
    // PROFIL — Voir
    // ─────────────────────────────────────────────
    public function profil(Request $request)
    {
        $user = $request->user()->load('school.governorate');
        return response()->json(['user' => $user]);
    }
 
    // ─────────────────────────────────────────────
    // PROFIL — Modifier
    // ─────────────────────────────────────────────
    public function updateProfil(Request $request)
    {
        $user = $request->user();
 
        $request->validate([
            'name'           => 'sometimes|string|max:100',
            'phone'          => 'sometimes|string|max:20',
            'avatar'         => 'nullable|image|max:2048',
            'password'       => 'nullable|confirmed|min:8',
            'school_name'    => 'sometimes|string|max:200',
            'school_address' => 'sometimes|string',
            'school_phone'   => 'nullable|string|max:20',
            'description'    => 'nullable|string|max:1000',
            'students_count' => 'sometimes|integer|min:1',
            'logo'           => 'nullable|image|max:2048',
        ]);
 
        if ($request->has('name'))  $user->name  = $request->name;
        if ($request->has('phone')) $user->phone = $request->phone;
 
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
 
        if ($request->hasFile('avatar')) {
            if ($user->avatar) Storage::disk('public')->delete($user->avatar);
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }
 
        $user->save();
 
        $school = $user->school;
        if ($school) {
            if ($request->has('school_name'))    $school->name           = $request->school_name;
            if ($request->has('school_address')) $school->address        = $request->school_address;
            if ($request->has('school_phone'))   $school->phone          = $request->school_phone;
            if ($request->has('description'))    $school->description    = $request->description;
            if ($request->has('students_count')) $school->students_count = $request->students_count;
 
            if ($request->hasFile('logo')) {
                if ($school->logo) Storage::disk('public')->delete($school->logo);
                $school->logo = $request->file('logo')->store('logos/schools', 'public');
            }
 
            $school->save();
        }
 
        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user'    => $user->fresh()->load('school.governorate'),
        ]);
    }
 
    // ─────────────────────────────────────────────
    // PUBLICATIONS — Lister
    // ─────────────────────────────────────────────
    public function mesPublications(Request $request)
    {
        $school = $request->user()->school;
 
        if (!$school) {
            return response()->json(['message' => 'Aucune école trouvée.'], 404);
        }
 
        $publications = Publication::where('school_id', $school->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('created_at', 'desc')
            ->paginate(10);
 
        return response()->json($publications);
    }
 
    // ─────────────────────────────────────────────
    // PUBLICATIONS — Créer
    // ─────────────────────────────────────────────
    public function creerPublication(Request $request)
    {
        $user   = $request->user();
        $school = $user->school;
 
        if (!$school || !$school->is_verified) {
            return response()->json([
                'message' => 'Votre école doit être vérifiée avant de publier.',
            ], 403);
        }
 
        $request->validate([
            'title'           => 'required|string|max:200',
            'description'     => 'required|string',
            'category'        => 'required|in:fournitures,bourses,cantine,materiel,mobilier,transport,autre',
            'type'            => 'required|in:money,nature,both',
            'amount_needed'   => 'nullable|numeric|min:1',
            'quantity_needed' => 'nullable|integer|min:1',
            'is_urgent'       => 'boolean',
            'deadline'        => 'nullable|date|after:today',
            'cover_image'     => 'nullable|image|max:3072',
            'images.*'        => 'nullable|image|max:3072',
            'submit'          => 'boolean',
        ]);
 
        $coverPath  = null;
        $imagePaths = [];
 
        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('publications/covers', 'public');
        }
 
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $img) {
                $imagePaths[] = $img->store('publications/images', 'public');
            }
        }
 
        $status = $request->boolean('submit') ? 'pending' : 'draft';
 
        $publication = Publication::create([
            'school_id'       => $school->id,
            'user_id'         => $user->id,
            'title'           => $request->title,
            'description'     => $request->description,
            'category'        => $request->category,
            'type'            => $request->type,
            'amount_needed'   => $request->amount_needed,
            'quantity_needed' => $request->quantity_needed,
            'is_urgent'       => $request->boolean('is_urgent'),
            'deadline'        => $request->deadline,
            'cover_image'     => $coverPath,
            'images'          => $imagePaths ?: null,
            'status'          => $status,
            'published_at'    => $status === 'pending' ? now() : null,
        ]);
 
        return response()->json([
            'message'     => $status === 'pending'
                ? 'Publication soumise pour validation.'
                : 'Brouillon enregistré.',
            'publication' => $publication,
        ], 201);
    }
 
    // ─────────────────────────────────────────────
    // PUBLICATIONS — Modifier
    // ─────────────────────────────────────────────
    public function modifierPublication(Request $request, $id)
    {
        $school      = $request->user()->school;
        $publication = Publication::where('school_id', $school->id)->findOrFail($id);
 
        if (!in_array($publication->status, ['draft', 'rejected'])) {
            return response()->json([
                'message' => 'Seuls les brouillons ou publications rejetées peuvent être modifiés.',
            ], 403);
        }
 
        $request->validate([
            'title'           => 'sometimes|string|max:200',
            'description'     => 'sometimes|string',
            'category'        => 'sometimes|in:fournitures,bourses,cantine,materiel,mobilier,transport,autre',
            'type'            => 'sometimes|in:money,nature,both',
            'amount_needed'   => 'nullable|numeric|min:1',
            'quantity_needed' => 'nullable|integer|min:1',
            'is_urgent'       => 'boolean',
            'deadline'        => 'nullable|date|after:today',
            'cover_image'     => 'nullable|image|max:3072',
            'submit'          => 'boolean',
        ]);
 
        if ($request->hasFile('cover_image')) {
            if ($publication->cover_image) Storage::disk('public')->delete($publication->cover_image);
            $publication->cover_image = $request->file('cover_image')
                ->store('publications/covers', 'public');
        }
 
        $publication->fill($request->only([
            'title', 'description', 'category', 'type',
            'amount_needed', 'quantity_needed', 'is_urgent', 'deadline',
        ]));
 
        if ($request->boolean('submit')) {
            $publication->status           = 'pending';
            $publication->published_at     = now();
            $publication->rejection_reason = null;
        }
 
        $publication->save();
 
        return response()->json([
            'message'     => 'Publication mise à jour.',
            'publication' => $publication,
        ]);
    }
 
    // ─────────────────────────────────────────────
    // PUBLICATIONS — Supprimer
    // ─────────────────────────────────────────────
    public function supprimerPublication(Request $request, $id)
    {
        $school      = $request->user()->school;
        $publication = Publication::where('school_id', $school->id)->findOrFail($id);
 
        if ($publication->status !== 'draft') {
            return response()->json([
                'message' => 'Seuls les brouillons peuvent être supprimés.',
            ], 403);
        }
 
        if ($publication->cover_image) Storage::disk('public')->delete($publication->cover_image);
        $publication->delete();
 
        return response()->json(['message' => 'Publication supprimée.']);
    }
 
    // ─────────────────────────────────────────────
    // DONS — Lister tous les dons de l'école
    // ─────────────────────────────────────────────
    public function donsRecus(Request $request)
    {
        $school = $request->user()->school;
 
        $dons = Don::with(['donor:id,name,avatar', 'publication:id,title', 'agent:id,name'])
            ->whereHas('publication', fn($q) => $q->where('school_id', $school->id))
            // ✅ CORRIGÉ : tous les statuts du flux
            ->whereIn('status', ['assigned', 'en_transit', 'livre', 'recu', 'probleme'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
 
        return response()->json($dons);
    }

    // ─────────────────────────────────────────────
    // DONS — Détail
    // ─────────────────────────────────────────────
    public function detailDon(Request $request, $id)
    {
        $school = $request->user()->school;

        $don = Don::with([
                'donor:id,name,avatar,email',
                'publication:id,title,category',
                'agent:id,name,phone',
            ])
            ->whereHas('publication', fn($q) => $q->where('school_id', $school->id))
            ->findOrFail($id);

        return response()->json(['don' => $don]);
    }

    // ─────────────────────────────────────────────
    // DONS — Confirmer réception après scan QR
    // ─────────────────────────────────────────────
    public function confirmerReception(Request $request, $id)
    {
        $school = $request->user()->school;

        $don = Don::whereHas('publication', fn($q) => $q->where('school_id', $school->id))
            ->where('status', 'en_transit')
            ->findOrFail($id);

        $don->status       = 'recu';
        $don->received_at  = now();
        $don->confirmed_by = $request->user()->id;
        $don->save(); // ✅ CORRIGÉ : save() manquant

        return response()->json([
            'message' => 'Don confirmé avec succès. Le donateur sera notifié.',
            'don'     => $don,
        ]);
    }

    // ─────────────────────────────────────────────
    // DONS — Signaler un problème
    // ─────────────────────────────────────────────
    public function signalerProbleme(Request $request, $id)
    {
        $school = $request->user()->school;

        $request->validate([
            'description' => 'required|string|max:500',
        ]);

        $don = Don::whereHas('publication', fn($q) => $q->where('school_id', $school->id))
            ->findOrFail($id);

        $don->status           = 'probleme';
        $don->probleme_details = $request->description;
        $don->save();

        return response()->json([
            'message' => 'Problème signalé avec succès.',
            'don'     => $don,
        ]);
    }

    // ─────────────────────────────────────────────
    // AGENTS — Liste
    // ─────────────────────────────────────────────
    public function mesAgents(Request $request)
    {
        $school = $request->user()->school;

        $agents = User::where('role', 'agent')
            ->whereHas('dons', function($q) use ($school) {
                $q->whereHas('publication', fn($q2) => $q2->where('school_id', $school->id))
                  // ✅ CORRIGÉ : statuts corrects
                  ->whereIn('status', ['assigned', 'en_transit', 'livre']);
            })
            ->withCount(['dons as dons_en_cours' => function($q) use ($school) {
                $q->whereHas('publication', fn($q2) => $q2->where('school_id', $school->id))
                  // ✅ CORRIGÉ : en_cours → en_transit
                  ->where('status', 'en_transit');
            }])
            ->get();

        return response()->json(['agents' => $agents]);
    }

    // ─────────────────────────────────────────────
    // AGENTS — Détail
    // ─────────────────────────────────────────────
    public function detailAgent(Request $request, $id)
    {
        $school = $request->user()->school;

        $agent = User::where('role', 'agent')
            ->with([
                'dons' => function($q) use ($school) {
                    $q->whereHas('publication', fn($q2) => $q2->where('school_id', $school->id))
                      ->with('publication:id,title')
                      ->latest();
                }
            ])
            ->findOrFail($id);

        return response()->json(['agent' => $agent]);
    }
}