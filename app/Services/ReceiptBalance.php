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
        $query = static::paymentsForRegistration($registration, $campusSql, $campusId);
        if ((int) $payment->type === 0) {
            $query->where(function($q) { $q->where('type', 0)->orWhereNull('type'); });
        } else { $query->where('type', (int) $payment->type); }
        $paid = (float) $query->sum('montant');
        $grantInfo = array('montant_bourse' => 0, 'bourse_a_verifier' => false);
        if ((int) $payment->type === 0) {
            $grantInfo = static::tuitionGrant($registration, $campusSql, $campusId);
        }
        $grant = $grantInfo['montant_bourse'];
        $net = $total === null ? null : (float) $total - $paid - $grant;
        return array('total' => $total, 'solde' => $paid, 'montant_bourse' => $grant,
            'bourse_a_verifier' => $grantInfo['bourse_a_verifier'], 'reste' => $net === null ? null : max(0, $net), 'avance' => $net === null ? 0 : max(0, -$net));
    }

    public static function paymentsForRegistration($registration, $campusSql, $campusId)
    {
        $query = DB::table('payement')->where('id_eleve', $registration->id_eleve)
            ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', $registration->annee_scolaire)))
            ->whereRaw($campusSql, array($campusId));
        $unique = static::hasSingleRegistration($registration);
        $query->where(function($q) use ($registration, $unique) {
            $q->where('id_inscription', $registration->id);
            if ($unique) { $q->orWhereNull('id_inscription')->orWhere('id_inscription', 0); }
        });
        if ($registration->id_formation_session) {
            $query->where('id_formation_session', $registration->id_formation_session);
        } else { $query->whereNull('id_formation_session'); }
        return $query;
    }

    public static function tuitionGrant($registration, $campusSql, $campusId)
    {
        $bourses = DB::table('bourses')->where('id_eleve', $registration->id_eleve)
            ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', $registration->annee_scolaire)));
        if (\Schema::hasColumn('bourses', 'id_campus')) { $bourses->whereRaw($campusSql, array($campusId)); }
        $grant = (float) $bourses->sum('montant');
        $review = !static::hasSingleRegistration($registration) && $grant > 0;
        return array('montant_bourse' => $review ? 0 : $grant, 'bourse_a_verifier' => $review);
    }

    private static function hasSingleRegistration($registration)
    {
        return DB::table('inscription')->where('id_eleve', $registration->id_eleve)
            ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(str_replace(' ', '', $registration->annee_scolaire)))->count() == 1;
    }
}
