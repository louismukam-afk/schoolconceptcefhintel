<?php namespace gesecole;

use Illuminate\Database\Eloquent\Model;

class FormationSession extends Model {
    protected $table = 'formation_sessions';
    protected $fillable = array('annee_scolaire', 'annee_session', 'mois_session', 'nom', 'type_session');

    public static function months()
    {
        return array(1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
            7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre');
    }

    public function getLibelleAttribute()
    {
        if (!empty($this->attributes['nom'])) { return $this->attributes['nom']; }
        $months = static::months();
        return $months[(int) $this->mois_session].' '.$this->annee_session;
    }

    public static function normalizeYear($year)
    {
        $year = preg_replace('/\s+/', '', (string) $year);
        if (!preg_match('/^(\d{4})-(\d{4})$/', $year, $parts)
            || (int) $parts[1] < 2017 || (int) $parts[2] !== (int) $parts[1] + 1) {
            throw new \InvalidArgumentException('L’année académique doit commencer au plus tôt en 2017-2018 et comporter deux années consécutives.');
        }
        return $year;
    }

    public static function forYear($year)
    {
        return static::where('annee_scolaire', '=', static::normalizeYear($year));
    }

    public static function ensureDefaults($year)
    {
        $year = static::normalizeYear($year);
        foreach (array(4, 10) as $month) {
            static::firstOrCreate(array('annee_scolaire' => $year, 'annee_session' => (int) substr($year, 0, 4), 'mois_session' => $month));
        }
    }
}
