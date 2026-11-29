<?php namespace gesecole\Http\Controllers\eleves;

use gesecole\classe;
use gesecole\cycle;
use gesecole\niveau;
use gesecole\NNiveau;
use gesecole\FormationSession;
use gesecole\ReleveNoteGeneration;
use gesecole\Http\Controllers\Controller;
use Illuminate\Http\Request;

class cefAttestationController extends Controller
{
    public function index(Request $request)
    {
        $this->renewSchoolYear();
        $query = ReleveNoteGeneration::with('classe', 'cycle', 'nniveau', 'formationSession')
            ->where('type', 'bts')->where('annee_academique', session('year'));
        if ($request->input('classe')) $query->where('id_classe', (int) $request->input('classe'));
        return view('eleves.attestation_cef', array('titre' => 'Attestations CEF Hintel',
            'classes' => classe::orderBy('nom')->get(), 'cycles' => cycle::all(),
            'niveaux' => niveau::all(), 'nniveaux' => NNiveau::all(),
            'formationSession' => $this->currentFormationSessionId() ? FormationSession::find($this->currentFormationSessionId()) : null,
            'generations' => $query->orderBy('created_at', 'desc')->get(),
            'selectedGeneration' => $request->input('generation'), 'selectedClasse' => $request->input('classe')));
    }

    public function printAttestation(Request $request)
    {
        $this->renewSchoolYear();
        $this->validate($request, array(
            'generation_id' => 'required|integer', 'type' => 'required|in:fin,reussite',
            'debut' => 'required|date', 'fin' => 'required|date|after:debut', 'date_attestation' => 'required|date'
        ));
        $generation = ReleveNoteGeneration::where('type', 'bts')->where('annee_academique', session('year'))->findOrFail($request->input('generation_id'));
        $releves = json_decode($generation->contenu);
        if (!$releves || !isset($releves->PV) || !is_array($releves->PV) || !isset($releves->niveau->nom, $releves->classe->nom)) {
            return redirect()->back()->withInput()->withErrors(array('resultats' => 'Le relevé sauvegardé est incomplet ou illisible.'));
        }
        $attestations = array();
        foreach ($releves->PV as $releve) {
            if (!isset($releve->eleve, $releve->matieres) || !is_array($releve->matieres)) continue;
            $moyenne = \gesecole\Services\CefTranscriptAverage::calculate($releve->matieres);
            if ($moyenne === null || $moyenne < 50) continue;
            $attestations[] = array('eleve' => $releve->eleve, 'moyenne' => $moyenne);
        }
        if (!count($attestations)) return redirect()->back()->withInput()->withErrors(array('resultats' => 'Aucun apprenant admis (moyenne au moins égale à 10/20) pour cette sélection.'));
        $data = $request->only('type', 'debut', 'fin', 'date_attestation');
        $data['formation'] = $releves->niveau->nom;
        $data['specialite'] = $releves->classe->nom;
        return view('eleves.print_attestation_cef', array('attestations' => $attestations, 'data' => $data));
    }
}
