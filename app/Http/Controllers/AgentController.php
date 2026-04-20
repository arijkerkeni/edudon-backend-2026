<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Don;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Notifications\AgentApprouve;
use App\Notifications\NouvelleCandidatureAgent;

class AgentController extends Controller
{
    // ─────────────────────────────────────────────
    // LOGIN
    // ─────────────────────────────────────────────
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)
                    ->where('role', 'agent')
                    ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Email ou mot de passe incorrect.'
            ], 401);
        }

        if ($user->status !== 'approved') {
            return response()->json([
                'message' => 'Votre compte est en attente de validation.'
            ], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('agent-token')->plainTextToken;

        return response()->json([
            'message'             => 'Connexion réussie.',
            'token'               => $token,
            'must_change_password' => $user->must_change_password,
            'agent'               => [
                'id'     => $user->id,
                'name'   => $user->name,
                'email'  => $user->email,
                'phone'  => $user->phone,
                'avatar' => $user->avatar
                    ? asset('storage/' . $user->avatar)
                    : null,
            ],
        ]);
    }

    // ─────────────────────────────────────────────
    // LOGOUT
    // ─────────────────────────────────────────────
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté avec succès.']);
    }

    // ─────────────────────────────────────────────
    // MON PROFIL
    // ─────────────────────────────────────────────
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'agent' => [
                'id'                  => $user->id,
                'name'                => $user->name,
                'email'               => $user->email,
                'phone'               => $user->phone,
                'must_change_password' => $user->must_change_password,
                'avatar'              => $user->avatar
                    ? asset('storage/' . $user->avatar)
                    : null,
            ],
        ]);
    }

    // ─────────────────────────────────────────────
    // DASHBOARD
    // ─────────────────────────────────────────────
    public function dashboard(Request $request)
    {
        $agent = $request->user();

        $stats = [
            'assigned'   => Don::where('agent_id', $agent->id)->where('status', 'assigned')->count(),
            'en_transit' => Don::where('agent_id', $agent->id)->where('status', 'en_transit')->count(),
            'recu'       => Don::where('agent_id', $agent->id)->where('status', 'recu')->count(),
        ];

        return response()->json([
            'agent' => [
                'id'     => $agent->id,
                'name'   => $agent->name,
                'email'  => $agent->email,
                'phone'  => $agent->phone,
                'avatar' => $agent->avatar
                    ? asset('storage/' . $agent->avatar)
                    : null,
            ],
            'stats' => $stats,
        ]);
    }

    // ─────────────────────────────────────────────
    // DONS ASSIGNÉS À L'AGENT
    // ─────────────────────────────────────────────
    public function donsAssignes(Request $request)
    {
        $agent = $request->user();

        $dons = Don::with(['donor:id,name,adresse,phone', 'publication:id,title'])
            ->where('agent_id', $agent->id)
            ->whereIn('status', ['assigned', 'en_transit'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($dons);
    }

    // ─────────────────────────────────────────────
    // CONFIRMER LA COLLECTE CHEZ LE DONATEUR
    // ─────────────────────────────────────────────
    public function confirmerCollecte(Request $request, $id)
    {
        $agent = $request->user();

        $don = Don::where('agent_id', $agent->id)
                  ->where('status', 'assigned')
                  ->findOrFail($id);

        $don->status       = 'en_transit';
        $don->collected_at = now();
        $don->save();

        return response()->json([
            'message' => 'Collecte confirmée. Don en transit vers l\'école.',
            'don'     => $don,
        ]);
    }

    // ─────────────────────────────────────────────
    // CONFIRMER LA LIVRAISON À L'ÉCOLE
    // ─────────────────────────────────────────────
    public function confirmerLivraison(Request $request, $id)
    {
        $agent = $request->user();

        $don = Don::where('agent_id', $agent->id)
                  ->where('status', 'en_transit')
                  ->findOrFail($id);

        $don->status   = 'livre';
        $don->livré_at = now();
        $don->save();

        return response()->json([
            'message' => 'Livraison confirmée avec succès.',
            'don'     => $don,
        ]);
    }

    // ─────────────────────────────────────────────
    // CANDIDATURE AGENT (public)
    // ─────────────────────────────────────────────
    public function candidature(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:100',
            'email'      => 'required|email|unique:users,email',
            'phone'      => 'required|string|max:20',
            'cin'        => 'required|string|max:20',
            'wilaya'     => 'required|string|max:100',
            'motivation' => 'required|string|max:1000',
        ]);

        $user = User::create([
            'name'       => $request->name,
            'email'      => $request->email,
            'phone'      => $request->phone,
            'cin'        => $request->cin,
            'wilaya'     => $request->wilaya,
            'motivation' => $request->motivation,
            'role'       => 'agent',
            'status'     => 'pending',
            'password'   => bcrypt(Str::random(16)),
        ]);

        $admin = User::where('role', 'super_admin')->first();
        if ($admin) {
            $admin->notify(new NouvelleCandidatureAgent($user));
        }

        return response()->json([
            'message' => 'Candidature envoyée avec succès. Vous recevrez un email si elle est approuvée.'
        ], 201);
    }

    // ─────────────────────────────────────────────
    // ✅ ADMIN — Liste des candidatures en attente
    // ─────────────────────────────────────────────
    public function candidatures()
    {
        $candidatures = User::where('role', 'agent')
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get(['id', 'name', 'email', 'phone', 'cin', 'wilaya', 'motivation', 'created_at']);

        return response()->json($candidatures);
    }

    // ─────────────────────────────────────────────
    // ADMIN — Approuver un agent
    // ─────────────────────────────────────────────
    public function approuver(Request $request, $id)
    {
        $agent = User::where('role', 'agent')
                     ->where('status', 'pending')
                     ->findOrFail($id);

        $motDePasse = Str::random(10);

        $agent->update([
            'status'               => 'approved',
            'password'             => bcrypt($motDePasse),
            'must_change_password' => true,
        ]);

        $agent->notify(new AgentApprouve($motDePasse));

        return response()->json([
            'message' => 'Agent approuvé. Un email avec ses identifiants a été envoyé.',
        ]);
    }

    // ─────────────────────────────────────────────
    // ADMIN — Rejeter un agent
    // ─────────────────────────────────────────────
    public function rejeter(Request $request, $id)
    {
        $agent = User::where('role', 'agent')
                     ->where('status', 'pending')
                     ->findOrFail($id);

        $agent->update(['status' => 'rejected']);

        return response()->json([
            'message' => 'Candidature rejetée.',
        ]);
    }

    // ─────────────────────────────────────────────
    // ✅ AGENT — Changer le mot de passe (1ère connexion)
    // ─────────────────────────────────────────────
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Le mot de passe actuel est incorrect.'
            ], 422);
        }

        $user->update([
            'password'             => bcrypt($request->new_password),
            'must_change_password' => false,
        ]);

        return response()->json([
            'message' => 'Mot de passe mis à jour avec succès.'
        ]);
    }
}