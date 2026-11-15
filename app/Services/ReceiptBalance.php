<?php namespace gesecole\Services;

use Illuminate\Support\Facades\DB;
use gesecole\scolarite;
use gesecole\Frais;

class ReceiptBalance {
    public static function calculate($payment, $registration, $campusSql, $campusId)
    {
        $profile = scolarite::forInscription($registration);
        $fee = $payment->type > 0 ? Frais::find($payment->type) : null;
        $total = $payment->type > 0 ? ($fee ? $fee->montant : null)
            : ($profile ? ($payment->type == -1 ? $profile->inscription : $profile->total) : null);
        $query = DB::table('payement')->where('id_eleve', $registration->id_eleve)
            ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', $registration->annee_scolaire)))
            ->whereRaw($campusSql, array($campusId));
        if ((int) $payment->type === 0) {
            $query->where(function($q) { $q->where('type', 0)->orWhereNull('type'); });
        } else { $query->where('type', (int) $payment->type); }
        $unique = DB::table('inscription')->where('id_eleve', $registration->id_eleve)
            ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', $registration->annee_scolaire)))->count() == 1;
        $query->where(function($q) use ($registration, $unique) {
            $q->where('id_inscription', $registration->id);
            if ($unique) { $q->orWhereNull('id_inscription')->orWhere('id_inscription', 0); }
        });
        // Match the receipt's session even when the history selector is active.
        if ($registration->id_formation_session) {
            $query->where('id_formation_session', $registration->id_formation_session);
        } else { $query->whereNull('id_formation_session'); }
        $paid = (float) $query->sum('montant');
        $grant = 0;
        $grantReview = false;
        $grantReview = false;
        if ((int) $payment->type === 0) {
            $bourses = DB::table('bourses')->where('id_eleve', $registration->id_eleve)
                ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', $registration->annee_scolaire)));
            if (\Schema::hasColumn('bourses', 'id_campus')) { $bourses->whereRaw($campusSql, array($campusId)); }
            $grant = (float) $bourses->sum('montant');
            if (!$unique && $grant > 0) { $grant = 0; $grantReview = true; }
            if (!$unique && $grant > 0) { $grant = 0; $grantReview = true; }
        }
        $net = $total === null ? null : (float) $total - $paid - $grant;
        return array('total' => $total, 'solde' => $paid, 'montant_bourse' => $grant,
            'bourse_a_verifier' => $grantReview, 'reste' => $net === null ? null : max(0, $net), 'avance' => $net === null ? 0 : max(0, -$net),
            'bourse_a_verifier' => $grantReview);
    }
}
