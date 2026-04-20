<?php
 
namespace App\Http\Controllers;
 
use App\Models\User;
use App\Models\Publication;
use App\Models\Don;
use App\Models\School;
use Illuminate\Http\Request;
 
class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || !$user->isSuperAdmin()) {
                return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
            }
            return $next($request);
        });
    }
 
    // ─────────────────────────────────────────────
    // DASHBOARD ADMIN
    // ─────────────────────────────────────────────
    public function dashboard()
    {
        return response()->json([
            'stats' => [
                'total_users'          => User::count(),
                'directeurs_pending'   => User::where('role', 'directeur')->where('status', 'pending')->count(),
                'directeurs_approuves' => User::where('role', 'directeur')->where('status', 'approved')->count(),
                'donateurs'            => User::where('role', 'donateur')->count(),
                'publications_pending' => Publication::where('status', 'pending')->count(),
                'publications_publiees'=> Publication::where('status', 'approved')->count(),
                'total_dons'           => Don::where('status', 'confirmed')->sum('amount'),
                'ecoles_verifiees'     => School::where('is_verified', true)->count(),
            ],
            'directeurs_en_attente' => User::with('school')
                ->where('role', 'directeur')
                ->where('status', 'pending')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
            'publications_en_attente' => Publication::with('school:id,name', 'user:id,name')
                ->where('status', 'pending')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
        ]);
    }
 
    // ─────────────────────────────────────────────
    // DIRECTEURS — Lister
    // ─────────────────────────────────────────────
    public function directeurs(Request $request)
    {
        $directeurs = User::with('school.governorate')
            ->where('role', 'directeur')
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
 
        return response()->json($directeurs);
    }
 
    // ─────────────────────────────────────────────
    // DIRECTEURS — Approuver
    // ─────────────────────────────────────────────
    public function approuverDirecteur($id)
    {
        $user = User::where('role', 'directeur')->findOrFail($id);
        $user->update(['status' => 'approved']);
 
        if ($user->school) {
            $user->school->update(['is_verified' => true]);
        }
 
        // TODO: envoyer email de confirmation
        return response()->json(['message' => "Le directeur {$user->name} a été approuvé."]);
    }
 
    // ─────────────────────────────────────────────
    // DIRECTEURS — Rejeter
    // ─────────────────────────────────────────────
    public function rejeterDirecteur(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);
 
        $user = User::where('role', 'directeur')->findOrFail($id);
        $user->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->reason,
        ]);
 
        return response()->json(['message' => "Le directeur {$user->name} a été rejeté."]);
    }
    // ─────────────────────────────────────────────
// UTILISATEURS — Lister tous
// ─────────────────────────────────────────────
public function utilisateurs()
{
    $users = User::whereIn('role', ['directeur', 'donateur'])
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json($users);
}
 
    // ─────────────────────────────────────────────
    // PUBLICATIONS — Lister (en attente)
    // ─────────────────────────────────────────────
    public function publications(Request $request)
    {
        $publications = Publication::with(['school:id,name,logo', 'user:id,name'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('created_at', 'desc')
            ->paginate(15);
 
        return response()->json($publications);
    }
 
    // ─────────────────────────────────────────────
    // PUBLICATIONS — Valider
    // ─────────────────────────────────────────────
    public function validerPublication($id)
    {
        $publication = Publication::findOrFail($id);
        $publication->update([
            'status'       => 'approved',
            'published_at' => now(),
        ]);
 
        return response()->json(['message' => 'Publication validée et publiée.']);
    }
 
    // ─────────────────────────────────────────────
    // PUBLICATIONS — Rejeter
    // ─────────────────────────────────────────────
    public function rejeterPublication(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);
 
        $publication = Publication::findOrFail($id);
        $publication->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->reason,
        ]);
 
        return response()->json(['message' => 'Publication rejetée.']);
    }
}
 