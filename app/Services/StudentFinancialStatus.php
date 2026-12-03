<?php namespace gesecole\Services;

use gesecole\Frais;
use gesecole\scolarite;

class StudentFinancialStatus {
    public static function calculate($registration, $campusSql, $campusId)
    {
        $profile = scolarite::forInscription($registration);
        $payments = ReceiptBalance::paymentsForRegistration($registration, $campusSql, $campusId)->get();
        $paidByType = array();
        foreach ($payments as $payment) {
            $type = $payment->type === null ? 0 : (int) $payment->type;
            if (!isset($paidByType[$type])) { $paidByType[$type] = 0; }
            $paidByType[$type] += (float) $payment->montant;
        }

        $grantInfo = ReceiptBalance::tuitionGrant($registration, $campusSql, $campusId);
        $grant = $grantInfo['montant_bourse'];
        $tuitionPaid = isset($paidByType[0]) ? $paidByType[0] : 0;
        $registrationPaid = isset($paidByType[-1]) ? $paidByType[-1] : 0;
        $rows = array(
            static::row('Inscription', $profile ? (float) $profile->inscription : null, $registrationPaid),
            static::row('Scolarité', $profile ? (float) $profile->total : null, $tuitionPaid, $grant),
        );

        $feeIds = array();
        foreach (array_keys($paidByType) as $type) {
            if ($type > 0) { $feeIds[] = $type; }
        }
        $fees = count($feeIds) ? Frais::whereIn('id', $feeIds)->get()->keyBy('id') : array();
        sort($feeIds);
        foreach ($feeIds as $feeId) {
            $fee = isset($fees[$feeId]) ? $fees[$feeId] : null;
            $rows[] = static::row($fee ? $fee->nom : 'Frais non configuré #'.$feeId,
                $fee ? (float) $fee->montant : null, $paidByType[$feeId]);
        }

        $tranches = array();
        $cumulative = 0;
        if ($profile) {
            for ($index = 1; $index <= 5; $index++) {
                $amount = (float) $profile->{'tranche'.$index};
                if ($amount <= 0) { continue; }
                $covered = min($amount, max(0, $tuitionPaid + $grant - $cumulative));
                $tranches[] = array('numero' => $index, 'montant' => $amount,
                    'couvert' => $covered, 'reste' => $amount - $covered);
                $cumulative += $amount;
            }
        }

        $totalExpected = 0;
        $totalPaid = 0;
        $totalRemaining = 0;
        $totalAdvance = 0;
        foreach ($rows as $row) {
            $totalPaid += $row['paye'];
            if ($row['prevu'] === null) { $totalExpected = null; $totalRemaining = null; continue; }
            if ($totalExpected !== null) { $totalExpected += $row['prevu']; }
            if ($totalRemaining !== null) { $totalRemaining += $row['reste']; }
            $totalAdvance += $row['avance'];
        }

        return array('profile' => $profile, 'tranches' => $tranches, 'rows' => $rows,
            'total_prevu' => $totalExpected, 'total_paye' => $totalPaid,
            'total_bourse' => $grant, 'total_reste' => $totalRemaining,
            'total_avance' => $totalAdvance, 'bourse_a_verifier' => $grantInfo['bourse_a_verifier']);
    }

    private static function row($label, $expected, $paid, $grant = 0)
    {
        $net = $expected === null ? null : $expected - $paid - $grant;
        return array('libelle' => $label, 'prevu' => $expected, 'paye' => $paid,
            'bourse' => $grant, 'reste' => $net === null ? null : max(0, $net),
            'avance' => $net === null ? 0 : max(0, -$net));
    }
}
