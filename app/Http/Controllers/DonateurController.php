<?php
 
namespace App\Http\Controllers;
 
use App\Models\Don;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str; // ← AJOUTER CETTE LIGNE

class DonateurController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || !$user->isDonateur()) {
                return response()->json(['message' => 'Accès réservé aux donateurs.'], 403);
            }
            return $next($request);
        });
    }
 
    // ─────────────────────────────────────────────
    // DASHBOARD DONATEUR
    // ─────────────────────────────────────────────
    public function dashboard(Request $request)
    {
        $user = $request->user();
 
        $stats = [
            'total_dons'       => Don::where('donor_id', $user->id)->where('status', 'confirmed')->sum('amount'),
            'nb_dons'          => Don::where('donor_id', $user->id)->where('status', 'confirmed')->count(),
            'nb_ecoles_aidees' => Don::where('donor_id', $user->id)
                                     ->where('status', 'confirmed')
                                     ->with('publication.school')
                                     ->get()
                                     ->pluck('publication.school_id')
                                     ->unique()
                                     ->count(),
            'en_attente'       => Don::where('donor_id', $user->id)->where('status', 'pending')->count(),
        ];
 
        $derniers_dons = Don::with(['publication:id,title,cover_image,school_id', 'publication.school:id,name'])
            ->where('donor_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
 
        return response()->json([
            'user'          => $user,
            'stats'         => $stats,
            'derniers_dons' => $derniers_dons,
        ]);
    }
 
    // ─────────────────────────────────────────────
    // FAIRE UN DON
    // ─────────────────────────────────────────────
    public function faireUnDon(Request $request)
    {
        $request->validate([
            'publication_id'   => 'required|exists:publications,id',
            'amount'           => 'required|numeric|min:1',
            'type'             => 'required|in:money,nature,both',
            'payment_method'   => 'required_if:type,money|in:konnect,flouci,virement,especes',
            'transaction_id'   => 'nullable|string|max:100',
            'message'          => 'nullable|string|max:500',
            'is_anonymous'     => 'boolean',
        ]);
 
        $publication = Publication::where('status', 'approved')->findOrFail($request->publication_id);
 
        $don = Don::create([
            'donor_id'       => $request->user()->id,
            'publication_id' => $publication->id,
            'amount'         => $request->amount,
            'type'           => $request->type,
            'status'         => 'pending',
            'payment_method' => $request->payment_method,
            'transaction_id' => $request->transaction_id,
            'message'        => $request->message,
            'is_anonymous'   => $request->boolean('is_anonymous'),
            'qr_token'       => Str::random(64), // ← LIGNE AJOUTÉE
        ]);
 
        // Mettre à jour le montant collecté
        $publication->increment('amount_raised', $request->amount);
 
        return response()->json([
            'message' => 'Don enregistré avec succès. Merci pour votre générosité !',
            'don'     => $don->load('publication:id,title'),
        ], 201);
    }
 
    // ─────────────────────────────────────────────
    // HISTORIQUE DONS
    // ─────────────────────────────────────────────
    public function mesDons(Request $request)
    {
        $dons = Don::with([
                'publication:id,title,cover_image,category',
                'publication.school:id,name,logo',
            ])
            ->where('donor_id', $request->user()->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('created_at', 'desc')
            ->paginate(10);
 
        return response()->json($dons);
    }
 
    // ─────────────────────────────────────────────
    // PROFIL — Voir
    // ─────────────────────────────────────────────
    public function profil(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }
 
    // ─────────────────────────────────────────────
    // PROFIL — Modifier
    // ─────────────────────────────────────────────
    public function updateProfil(Request $request)
    {
        $user = $request->user();
 
        $request->validate([
            'name'       => 'sometimes|string|max:100',
            'phone'      => 'nullable|string|max:20',
            'avatar'     => 'nullable|image|max:2048',
            'password'   => 'nullable|confirmed|min:8',
            'motivation' => 'nullable|string|max:500',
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
 
        return response()->json([
            'message' => 'Profil mis à jour.',
            'user'    => $user->fresh(),
        ]);
    }
}