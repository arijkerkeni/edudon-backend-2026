<?php

namespace App\Http\Controllers;

use App\Models\Don;
use App\Models\User;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeController extends Controller
{
    // ─────────────────────────────────────────────
    // QR CODE DONATEUR — Générer après un don
    // ─────────────────────────────────────────────
    public function getQrCodeDonateur(Request $request, $id)
    {
        $don = Don::where('donor_id', $request->user()->id)
            ->findOrFail($id);

        $data = json_encode([
            'don_id'   => $don->id,
            'donor_id' => $don->donor_id,
            'montant'  => $don->amount,
            'type'     => $don->type,
            'token'    => $don->qr_token,
        ]);

        $qrCode = QrCode::format('png')->size(300)->generate($data);

        return response($qrCode)->header('Content-Type', 'image/png');
    }

    // ─────────────────────────────────────────────
    // QR CODE AGENT — Générer pour l'agent connecté
    // ─────────────────────────────────────────────
    public function getQrCodeAgent(Request $request)
    {
        $agent = $request->user();

        $data = json_encode([
            'agent_id' => $agent->id,
            'nom'      => $agent->name,
            'token'    => $agent->qr_token,
        ]);

        $qrCode = QrCode::format('png')->size(300)->generate($data);

        return response($qrCode)->header('Content-Type', 'image/png');
    }

    // ─────────────────────────────────────────────
    // SCANNER QR CODE AGENT — Par le directeur
    // ─────────────────────────────────────────────
    public function scannerAgentQr(Request $request)
    {
        $request->validate([
            'qr_data' => 'required|string',
        ]);

        $data = json_decode($request->qr_data, true);

        if (!$data || !isset($data['agent_id']) || !isset($data['token'])) {
            return response()->json(['message' => 'QR Code invalide ou mal formaté.'], 400);
        }

        // Vérifier l'agent
        $agent = User::where('id', $data['agent_id'])
            ->where('role', 'agent')
            ->where('qr_token', $data['token'])
            ->first();

        if (!$agent) {
            return response()->json([
                'message' => 'Agent non reconnu.',
                'debug'   => $data,
            ], 404);
        }

        // Chercher le don en transit de cet agent
        $don = Don::with(['donor:id,name,phone', 'publication:id,title,category'])
            ->where('agent_id', $agent->id)
            ->where('status', 'en_transit')
            ->first();

        if (!$don) {
            return response()->json([
                'message' => 'Aucun don en transit trouvé.',
                'debug'   => [
                    'agent_id'   => $agent->id,
                    'dons_agent' => Don::where('agent_id', $agent->id)->get(['id', 'status']),
                ],
            ], 404);
        }

        // Vérifier l'école du directeur
        $school = $request->user()->school;
        if (!$school) {
            return response()->json(['message' => 'Aucune école associée au directeur.'], 404);
        }

        return response()->json([
            'message' => 'Agent vérifié avec succès.',
            'agent'   => [
                'id'    => $agent->id,
                'nom'   => $agent->name,
                'phone' => $agent->phone,
            ],
            'don' => $don,
        ]);
    }

    // ─────────────────────────────────────────────
    // SCANNER QR CODE DONATEUR — Par l'agent
    // ─────────────────────────────────────────────
    public function scannerDonateurQr(Request $request)
    {
        $request->validate([
            'qr_data' => 'required|string',
        ]);

        $data = json_decode($request->qr_data, true);

        if (!$data || !isset($data['don_id']) || !isset($data['token'])) {
            return response()->json(['message' => 'QR Code invalide.'], 400);
        }

        $don = Don::with(['donor:id,name,phone', 'publication:id,title'])
            ->where('id', $data['don_id'])
            ->where('qr_token', $data['token'])
            ->where('agent_id', $request->user()->id)
            ->first();

        if (!$don) {
            return response()->json(['message' => 'Don non trouvé ou QR Code invalide.'], 404);
        }

        return response()->json([
            'message' => 'Donateur vérifié avec succès.',
            'don'     => $don,
        ]);
    }
}