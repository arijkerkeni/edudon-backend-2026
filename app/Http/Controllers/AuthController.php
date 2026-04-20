<?php
 
namespace App\Http\Controllers;
 
use App\Models\User;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
 
class AuthController extends Controller
{
    // ─────────────────────────────────────────────
    // INSCRIPTION DIRECTEUR
    // ─────────────────────────────────────────────
    public function registerDirecteur(Request $request)
    {
        $request->validate([
            // Infos personnelles
            'name'              => 'required|string|max:100',
            'email'             => 'required|email|unique:users,email',
            'password'          => ['required', 'confirmed', Password::min(8)],
            'phone'             => 'required|string|max:20',
            'cin'               => 'required|string|max:20',
            'date_naissance'    => 'required|date',
 
            // Infos école
            'school_name'       => 'required|string|max:200',
            'school_type'       => 'required|in:primaire,college,lycee,autre',
            'governorate_id'    => 'required|exists:governorates,id',
            'school_address'    => 'required|string',
            'school_phone'      => 'nullable|string|max:20',
            'school_email'      => 'nullable|email',
            'students_count'    => 'required|integer|min:1',
            'description'       => 'nullable|string|max:1000',
 
            // Documents
            'document_path'     => 'required|file|mimes:pdf,jpg,png|max:5120',
            'logo'              => 'nullable|image|max:2048',
        ], [
            'name.required'          => 'Le nom est obligatoire.',
            'email.unique'           => 'Cet email est déjà utilisé.',
            'password.confirmed'     => 'Les mots de passe ne correspondent pas.',
            'school_name.required'   => 'Le nom de l\'école est obligatoire.',
            'governorate_id.exists'  => 'Gouvernorat invalide.',
            'document_path.required' => 'Le document officiel est obligatoire.',
        ]);
 
        // Upload document officiel
        $documentPath = $request->file('document_path')
            ->store('documents/directeurs', 'public');
 
        // Upload logo école (optionnel)
        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('logos/schools', 'public');
        }
 
        // Créer l'utilisateur
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'phone'    => $request->phone,
            'role'     => 'directeur',
            'status'   => 'pending', // En attente de validation admin
        ]);
 
        // Créer l'école liée
        School::create([
            'user_id'        => $user->id,
            'governorate_id' => $request->governorate_id,
            'name'           => $request->school_name,
            'type'           => $request->school_type,
            'address'        => $request->school_address,
            'phone'          => $request->school_phone,
            'description'    => $request->description,
            'students_count' => $request->students_count,
            'logo'           => $logoPath,
            'document_path'  => $documentPath,
            'is_verified'    => false,
        ]);
 
        return response()->json([
            'message' => 'Inscription réussie ! Votre compte est en attente de validation par un administrateur.',
            'user'    => [
                'id'     => $user->id,
                'name'   => $user->name,
                'email'  => $user->email,
                'role'   => $user->role,
                'status' => $user->status,
            ],
        ], 201);
    }
 
    // ─────────────────────────────────────────────
    // INSCRIPTION DONATEUR
    // ─────────────────────────────────────────────
    public function registerDonateur(Request $request)
    {
        $request->validate([
            'name'              => 'required|string|max:100',
            'email'             => 'required|email|unique:users,email',
            'password'          => ['required', 'confirmed', Password::min(8)],
            'phone'             => 'nullable|string|max:20',
            'date_naissance'    => 'nullable|date',
            'governorate_id'    => 'nullable|exists:governorates,id',
            'profession'        => 'nullable|string|max:100',
            'motivation'        => 'nullable|string|max:500',
            'avatar'            => 'nullable|image|max:2048',
            'newsletter'        => 'boolean',
        ]);
 
        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }
 
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'phone'    => $request->phone,
            'role'     => 'donateur',
            'status'   => 'approved', // Donateur approuvé directement
            'avatar'   => $avatarPath,
        ]);
 
        $token = $user->createToken('auth_token')->plainTextToken;
 
        return response()->json([
            'message' => 'Inscription réussie ! Bienvenue sur EcoleDon.',
            'user'    => [
                'id'     => $user->id,
                'name'   => $user->name,
                'email'  => $user->email,
                'role'   => $user->role,
                'status' => $user->status,
                'avatar' => $avatarPath ? asset('storage/' . $avatarPath) : null,
            ],
            'token'   => $token,
        ], 201);
    }
 
    // ─────────────────────────────────────────────
    // LOGIN (directeur + donateur + admin)
    // ─────────────────────────────────────────────
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);
 
        $user = User::where('email', $request->email)->first();
 
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Email ou mot de passe incorrect.',
            ], 401);
        }
 
        // Vérifier le statut du compte
        if ($user->status === 'pending') {
            return response()->json([
                'message' => 'Votre compte est en attente de validation par un administrateur.',
                'status'  => 'pending',
            ], 403);
        }
 
        if ($user->status === 'rejected') {
            return response()->json([
                'message'          => 'Votre compte a été refusé.',
                'rejection_reason' => $user->rejection_reason,
                'status'           => 'rejected',
            ], 403);
        }
 
        // Révoquer les anciens tokens
        $user->tokens()->delete();
 
        $token = $user->createToken('auth_token')->plainTextToken;
 
        // Charger l'école si directeur
        $userData = [
            'id'     => $user->id,
            'name'   => $user->name,
            'email'  => $user->email,
            'phone'  => $user->phone,
            'role'   => $user->role,
            'status' => $user->status,
            'avatar' => $user->avatar ? asset('storage/' . $user->avatar) : null,
        ];
 
        if ($user->isDirecteur()) {
            $userData['school'] = $user->school;
        }
 
        return response()->json([
            'message' => 'Connexion réussie.',
            'user'    => $userData,
            'token'   => $token,
        ]);
    }
 
    // ─────────────────────────────────────────────
    // LOGOUT
    // ─────────────────────────────────────────────
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
 
        return response()->json(['message' => 'Déconnexion réussie.']);
    }
 
    // ─────────────────────────────────────────────
    // PROFIL CONNECTÉ
    // ─────────────────────────────────────────────
    public function me(Request $request)
    {
        $user = $request->user()->load('school');
 
        return response()->json([
            'user' => $user,
        ]);
    }
}
 