<?php namespace gesecole\Http\Controllers\admin;

use gesecole\FormationSession;
use gesecole\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class formationSessionController extends Controller
{
    public function __construct()
    {
        $this->renewSchoolYear();
    }

    public function index()
    {
        $firstYear = (int) substr(FormationSession::normalizeYear(session('year')), 0, 4);
        return view('admin.formation_sessions', array(
            'titre' => 'Sessions de formation',
            'sessions' => FormationSession::forYear(session('year'))->orderBy('annee_session')->orderBy('mois_session')->get(),
            'unassigned' => DB::table('inscription')->join('eleve', 'inscription.id_eleve', '=', 'eleve.id')
                ->join('n_niveaus', 'inscription.id_nniveau', '=', 'n_niveaus.id')
                ->whereRaw("REPLACE(inscription.annee_scolaire, ' ', '') = ?", array(FormationSession::normalizeYear(session('year'))))
                ->whereRaw($this->campusVisibilitySql('inscription.id_campus'), array($this->currentCampusId()))
                ->whereNull('inscription.id_formation_session')
                ->select('inscription.id', 'eleve.nom', 'eleve.prenom', 'n_niveaus.nom as niveau')
                ->orderBy('eleve.nom')->get(),
            'years' => array($firstYear, $firstYear + 1),
            'months' => array(1 => 'Janvier', 2 => 'Fevrier', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
                7 => 'Juillet', 8 => 'Aout', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Decembre')
        ));
    }

    public function store(Request $request)
    {
        $this->validate($request, array('mois_session' => 'required|integer|between:1,12', 'annee_session' => 'required|integer', 'nom' => 'string|max:150', 'type_session' => 'string|max:100'));
        $year = FormationSession::normalizeYear(session('year'));
        $firstYear = (int) substr($year, 0, 4);
        if (!preg_match('/^[0-9]{4}-[0-9]{4}$/', $year) || (int) substr($year, 5, 4) !== $firstYear + 1) {
            return redirect()->back()->withErrors(array('annee_scolaire' => 'Annee academique invalide.'));
        }
        $month = (int) $request->input('mois_session');
        $sessionYear = (int) $request->input('annee_session');
        if ($sessionYear !== $firstYear && $sessionYear !== $firstYear + 1) {
            return redirect()->back()->withErrors(array('annee_session' => 'Annee de session hors de l annee academique.'));
        }
        $name = trim($request->input('nom', ''));
        if ($name === '') { $name = FormationSession::months()[$month].' '.$sessionYear; }
        if (FormationSession::forYear($year)->whereRaw('LOWER(nom) = LOWER(?)', array($name))->exists()) {
            return redirect()->back()->withErrors(array('mois_session' => 'Cette session existe deja.'));
        }
        FormationSession::create(array('annee_scolaire' => $year, 'annee_session' => $sessionYear, 'mois_session' => $month, 'nom' => $name, 'type_session' => trim($request->input('type_session', ''))));
        return redirect()->back()->with('formation_session_success', 'Session creee.');
    }

    public function update(Request $request, $id)
    {
        $this->validate($request, array('mois_session' => 'required|integer|between:1,12', 'annee_session' => 'required|integer', 'nom' => 'string|max:150', 'type_session' => 'string|max:100'));
        $formationSession = FormationSession::forYear(session('year'))->where('id', '=', $id)->first();
        if (!$formationSession) {
            abort(404);
        }
        $month = (int) $request->input('mois_session');
        $sessionYear = (int) $request->input('annee_session');
        $firstYear = (int) substr(session('year'), 0, 4);
        if ($sessionYear !== $firstYear && $sessionYear !== $firstYear + 1) {
            return redirect()->back()->withErrors(array('annee_session' => 'Annee de session hors de l annee academique.'));
        }
        $name = trim($request->input('nom', ''));
        if ($name === '') { $name = FormationSession::months()[$month].' '.$sessionYear; }
        if (FormationSession::forYear(session('year'))->whereRaw('LOWER(nom) = LOWER(?)', array($name))->where('id', '<>', $formationSession->id)->exists()) {
            return redirect()->back()->withErrors(array('mois_session' => 'Cette session existe deja.'));
        }
        $formationSession->nom = $name;
        $formationSession->type_session = trim($request->input('type_session', ''));
        $formationSession->mois_session = $month;
        $formationSession->annee_session = $sessionYear;
        $formationSession->save();
        return redirect()->back()->with('formation_session_success', 'Session modifiee.');
    }

    public function assignInscription(Request $request, $id)
    {
        $this->validate($request, array('id_formation_session' => 'required|integer'));
        $formationSession = FormationSession::forYear(session('year'))
            ->where('id', '=', $request->input('id_formation_session'))->first();
        $registration = DB::table('inscription')->where('id', '=', $id)
            ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(FormationSession::normalizeYear(session('year'))))
            ->whereRaw($this->campusVisibilitySql('id_campus'), array($this->currentCampusId()))
            ->whereNull('id_formation_session')->first();
        if (!$formationSession || !$registration) {
            abort(404);
        }
        DB::transaction(function () use ($registration, $formationSession) {
            $lockedRegistration = DB::table('inscription')->where('id', '=', $registration->id)->lockForUpdate()->first();
            if (!$lockedRegistration || $lockedRegistration->id_formation_session) { abort(409); }
            DB::table('inscription')->where('id', '=', $registration->id)
                ->update(array('id_formation_session' => $formationSession->id));
            DB::table('payement')->where('id_inscription', '=', $registration->id)
                ->whereNull('id_formation_session')
                ->update(array('id_formation_session' => $formationSession->id));
            // Attach older, unlinked data only when the student's registration is unambiguous.
            $registrations = DB::table('inscription')->where('id_eleve', '=', $registration->id_eleve)
                ->where('annee_scolaire', '=', $registration->annee_scolaire)->count();
            if ($registrations == 1) {
                DB::table('note')->where('id_eleve', '=', $registration->id_eleve)
                    ->where('annee_scolaire', '=', $registration->annee_scolaire)
                    ->whereRaw($this->campusVisibilitySql('id_campus', $registration->annee_scolaire), array($registration->id_campus))
                    ->where(function($q) use ($registration) { $q->where('id_classe', '=', $registration->id_classe)->orWhereNull('id_classe'); })
                    ->whereNull('id_formation_session')->update(array('id_formation_session' => $formationSession->id));
                DB::table('payement')->where('id_eleve', '=', $registration->id_eleve)
                    ->where('annee_scolaire', '=', $registration->annee_scolaire)
                    ->whereRaw($this->campusVisibilitySql('id_campus', $registration->annee_scolaire), array($registration->id_campus))
                    ->where(function($q) { $q->whereNull('id_inscription')->orWhere('id_inscription', '=', 0); })
                    ->whereNull('id_formation_session')->update(array('id_formation_session' => $formationSession->id));
            }
        });
        return redirect()->back()->with('formation_session_success', 'Inscription et paiements lies rattaches a la session. Les notes historiques restent conservees.');
    }
}
