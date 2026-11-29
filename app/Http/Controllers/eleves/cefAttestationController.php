<?php namespace gesecole\Http\Controllers\eleves;

use gesecole\classe;
use gesecole\cycle;
use gesecole\niveau;
use gesecole\NNiveau;
use gesecole\FormationSession;
use gesecole\Http\Controllers\Controller;
use Illuminate\Http\Request;

class cefAttestationController extends Controller
{
    public function index()
    {
        $this->renewSchoolYear();
        return view('eleves.attestation_cef', array('titre' => 'Attestations CEF Hintel',
            'classes' => classe::orderBy('nom')->get(), 'cycles' => cycle::all(),
            'niveaux' => niveau::all(), 'nniveaux' => NNiveau::all(),
            'formationSession' => $this->currentFormationSessionId() ? FormationSession::find($this->currentFormationSessionId()) : null));
    }

    public function printAttestation(Request $request)
    {
        $this->renewSchoolYear();
        $this->validate($request, array(
            'id' => 'required|integer', 'cycle' => 'required|integer',
            'nniveau' => 'required|integer', 'type' => 'required|in:fin,reussite',
            'debut' => 'required|date', 'fin' => 'required|date|after:debut', 'date_attestation' => 'required|date'
        ));
        $classe = classe::findOrFail($request->input('id'));
        cycle::findOrFail($request->input('cycle'));
        $nniveau = NNiveau::where('id', $request->input('nniveau'))->where('id_cycle', $request->input('cycle'))->first();
        if (!$nniveau) return redirect()->back()->withInput()->withErrors(array('nniveau' => 'Le niveau ne correspond pas au cycle choisi.'));
        $context = array('id_classe' => $classe->id, 'id_niveau' => $classe->id_niveau,
            'id_cycle' => (int) $request->input('cycle'), 'id_nniveau' => $nniveau->id, 'annee' => session('year'));
        $releves = (new bts_releveSessionController())->buildReleves($context);
        $attestations = array();
        foreach ($releves['PV'] as $releve) {
            if (!is_numeric($releve->mgp) || $releve->mgp < 10) continue;
            $m = $releve->mgp;
            $attestations[] = array('eleve' => $releve->eleve, 'mention' => $m >= 16 ? 'Très bien' : ($m >= 14 ? 'Bien' : ($m >= 12 ? 'Assez bien' : 'Passable')));
        }
        if (!count($attestations)) return redirect()->back()->withInput()->withErrors(array('resultats' => 'Aucun apprenant admis (moyenne au moins égale à 10/20) pour cette sélection.'));
        $data = $request->only('type', 'debut', 'fin', 'date_attestation');
        $data['formation'] = $releves['niveau']->nom;
        $data['specialite'] = $classe->nom;
        return view('eleves.print_attestation_cef', array('attestations' => $attestations, 'data' => $data));
    }
}
