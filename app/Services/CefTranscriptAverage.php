<?php namespace gesecole\Services;

class CefTranscriptAverage
{
    // Match the three course groups displayed on the CEF transcript, on a /100 scale.
    public static function calculate($matieres)
    {
        $sum = 0;
        $credits = 0;
        foreach ($matieres as $matiere) {
            if (!isset($matiere->type, $matiere->credit) || !in_array($matiere->type, array(0, 1, 2))) continue;
            $credit = (float) $matiere->credit;
            $sum += (isset($matiere->note) && is_numeric($matiere->note) ? (float) $matiere->note : 0) * $credit;
            $credits += $credit;
        }
        return $credits > 0 ? $sum / $credits : null;
    }
}
