<?php

namespace App\Http\Controllers;

use App\Models\AbuseReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ReportController extends Controller
{
    /**
     * Publiczny endpoint zgłaszania nadużyć (np. maila z konta demo).
     * Zapisuje zgłoszenie i powiadamia admina.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|max:200',
            'details' => 'nullable|string|max:5000',
            'reportedEmailId' => 'nullable|string|max:255',
            'reporterContact' => 'nullable|string|max:255',
        ]);

        $report = AbuseReport::create([
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'reported_email_id' => $data['reportedEmailId'] ?? null,
            'reporter_contact' => $data['reporterContact'] ?? null,
            'reporter_ip' => $request->ip(),
        ]);

        $adminEmail = config('inbox.admin.backup_email');
        if ($adminEmail) {
            Mail::raw(
                "Nowe zgłoszenie nadużycia (#{$report->id}).\n\n"
                ."Powód: {$report->reason}\n"
                .'Szczegóły: '.($report->details ?? '—')."\n"
                .'Dotyczy wiadomości: '.($report->reported_email_id ?? '—')."\n"
                .'Kontakt zgłaszającego: '.($report->reporter_contact ?? '—')."\n"
                ."IP: {$report->reporter_ip}",
                fn ($m) => $m->to($adminEmail)->subject('Zgłoszenie nadużycia'),
            );
        }

        return response()->json(['ok' => true, 'id' => $report->id]);
    }
}
