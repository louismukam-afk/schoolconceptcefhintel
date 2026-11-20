<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class FormationSessionFormsAndReportsTest extends TestCase {
    public function createApplication() {
        global $crypt;
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
        return $app;
    }
    public function setUp() {
        parent::setUp();
        // Each test boots a new application and event dispatcher in Laravel 5.0.
        $booted = new ReflectionProperty('Illuminate\Database\Eloquent\Model', 'booted');
        $booted->setAccessible(true);
        $booted->setValue(null, array());
        DB::beginTransaction();
        session(array('year' => '2026-2027', 'campus_id' => 1, 'formation_session_id' => 1));
        $actor = new gesecole\User(); $actor->id = 123; Auth::setUser($actor);
        foreach (array('formation_sessions', 'inscription', 'payement', 'note', 'classe', 'scolarite', 'eleve', 'mouvements_financiers', 'releve_note_generations', 'pv_generations') as $table) {
            DB::statement('CREATE TEMP TABLE '.$table.' ON COMMIT DROP AS SELECT * FROM public.'.$table.' WITH NO DATA');
            DB::statement('CREATE TEMP SEQUENCE form_test_'.$table.'_id START 1000');
            DB::statement("ALTER TABLE ".$table." ALTER COLUMN id SET DEFAULT nextval('form_test_".$table."_id')");
        }
        foreach(array('releve_note_generations', 'pv_generations', 'mouvements_financiers') as $table) {
            if (!Schema::hasColumn($table, 'id_formation_session')) { DB::statement('ALTER TABLE '.$table.' ADD COLUMN id_formation_session integer'); }
        }
        foreach (array(1 => 'Octobre 2026', 2 => 'Formation continue') as $id => $name) {
            DB::table('formation_sessions')->insert(array('id' => $id, 'annee_scolaire' => '2026-2027', 'annee_session' => 2026, 'mois_session' => 10, 'nom' => $name));
        }
        DB::table('classe')->insert(array('id' => 20, 'id_niveau' => 10, 'capacite' => 100, 'nom' => 'Specialite'));
        DB::table('scolarite')->insert(array('id' => 100, 'id_cycle' => 2, 'id_niveau' => 10, 'id_classe' => 20,
            'id_nniveau' => 30, 'annee_scolaire' => '2026-2027', 'type_scolarite' => 0, 'inscription' => 50, 'total' => 500));
        DB::table('inscription')->insert(array('id' => 900, 'id_eleve' => 101, 'id_classe' => 20, 'id_cycle' => 2,
            'id_nniveau' => 30, 'id_scolarite' => 100, 'type_scolarite' => 0, 'annee_scolaire' => '2026-2027', 'id_campus' => 1, 'id_formation_session' => 1));
    }
    public function tearDown() {
        session()->forget('formation_session_id');
        DB::rollBack(); DB::disconnect(); parent::tearDown();
    }
    public function testRegistrationFormChoiceOverridesHeaderAndPreventsDuplicatesInTargetSession() {
        $controller = new gesecole\Http\Controllers\inscriptions\inscriptionController();
        $data = array('id_eleve' => 101, 'classe' => 20, 'cycle' => 2, 'nniveau' => 30, 'type_scolarite' => 0,
            'id_scolarite' => 100, 'scolarite_style' => 1, 'operation_source' => 'caisse', 'id_formation_session' => 2);
        $this->assertEquals(302, $controller->store(Request::create('/', 'POST', $data))->getStatusCode());
        $row = DB::table('inscription')->where('id', '<>', 900)->first();
        $this->assertEquals(2, $row->id_formation_session);
        $payment = DB::table('payement')->first();
        $this->assertEquals($row->id, $payment->id_inscription);
        $this->assertEquals(2, $payment->id_formation_session);
        $this->assertEquals(1, session('formation_session_id'));
        $controller->store(Request::create('/', 'POST', $data));
        $this->assertEquals(2, DB::table('inscription')->count());
        $this->assertEquals(1, DB::table('payement')->count());
    }
    public function testEditingRegistrationMovesLinkedPaymentsAndNotesWithoutChangingAmounts() {
        DB::table('payement')->insert(array('id' => 1, 'id_inscription' => 900, 'id_eleve' => 101, 'id_campus' => 1,
            'annee_scolaire' => '2026-2027', 'id_formation_session' => 1, 'montant' => 50));
        DB::table('note')->insert(array('id' => 1, 'id_eleve' => 101, 'id_classe' => 20, 'id_campus' => 1,
            'annee_scolaire' => '2026-2027', 'id_formation_session' => 1, 'note' => 16));
        $controller = new gesecole\Http\Controllers\inscriptions\inscriptionController();
        $controller->update(Request::create('/', 'POST', array('id_inscription' => 900, 'id_eleve' => 101,
            'classe' => 20, 'cycle' => 2, 'nniveau' => 30, 'type_scolarite' => 0,
            'id_scolarite' => 100, 'scolarite_style' => 1, 'id_formation_session' => 2)));
        $this->assertEquals(2, DB::table('inscription')->where('id', 900)->first()->id_formation_session);
        $this->assertEquals(2, DB::table('payement')->first()->id_formation_session);
        $this->assertEquals(50, DB::table('payement')->first()->montant);
        $this->assertEquals(2, DB::table('note')->first()->id_formation_session);
        $this->assertEquals(16, DB::table('note')->first()->note);
    }
    public function testFinancialMovementListAndTotalsRespectTheSameSelectedSession() {
        foreach (array(1 => 1, 2 => 2) as $id => $session) {
            DB::table('payement')->insert(array('id' => $id, 'id_inscription' => 900, 'id_formation_session' => $session));
            DB::table('mouvements_financiers')->insert(array('id' => $id, 'id_payement' => $id, 'id_campus' => 1,
                'source' => 'caisse', 'id_caisse' => 5, 'type_operation' => 'entree', 'montant' => $id * 100, 'date_operation' => '2026-10-01'));
        }
        DB::table('mouvements_financiers')->insert(array('id' => 3, 'id_inscription' => 900, 'id_campus' => 1,
            'source' => 'caisse', 'id_caisse' => 5, 'type_operation' => 'entree', 'montant' => 30, 'date_operation' => '2026-10-01'));
        DB::table('mouvements_financiers')->insert(array('id' => 4, 'id_campus' => 1, 'source' => 'caisse',
            'id_caisse' => 5, 'type_operation' => 'entree', 'montant' => 9000, 'date_operation' => '2026-10-01'));
        $controller = new gesecole\Http\Controllers\admin\financeController();
        $sum = new ReflectionMethod($controller, 'resourceSum'); $sum->setAccessible(true);
        $this->assertEquals(130, $sum->invoke($controller, 'caisse', 5, 'entree', '2026-10-01', '2026-10-31', 1));
        $scope = new ReflectionMethod($controller, 'applyFormationSession'); $scope->setAccessible(true);
        $query = DB::table('mouvements_financiers'); $scope->invoke($controller, $query);
        $this->assertEquals(2, $query->count());
        session(array('formation_session_id' => 2));
        $this->assertEquals(200, $sum->invoke($controller, 'caisse', 5, 'entree', '2026-10-01', '2026-10-31', 1));
        session()->forget('formation_session_id');
        $this->assertEquals(9330, $sum->invoke($controller, 'caisse', 5, 'entree', '2026-10-01', '2026-10-31', 1));
    }
    public function testStandaloneFinancialOperationsAreTaggedWithTheSelectedSession()
    {
        $movement = new gesecole\MouvementFinancier();
        $movement->type_operation = 'sortie'; $movement->montant = 25;
        $movement->source = 'caisse'; $movement->id_caisse = 5; $movement->id_campus = 1;
        $movement->date_operation = '2026-10-01'; $movement->save();
        $this->assertEquals(1, $movement->id_formation_session);
        $controller = new gesecole\Http\Controllers\admin\financeController();
        $sum = new ReflectionMethod($controller, 'resourceSum'); $sum->setAccessible(true);
        $this->assertEquals(25, $sum->invoke($controller, 'caisse', 5, 'sortie', '2026-10-01', '2026-10-31', 1));
        session(array('formation_session_id' => 2));
        $this->assertEquals(0, $sum->invoke($controller, 'caisse', 5, 'sortie', '2026-10-01', '2026-10-31', 1));
    }

    public function testTranscriptGenerationSeparatesStudentsAndMarksAcrossTrainingSessions()
    {
        foreach (array('matiere', 'classe_matiere', 'session_exams', 'groupe_matieres') as $table) {
            DB::statement('CREATE TEMP TABLE '.$table.' ON COMMIT DROP AS SELECT * FROM public.'.$table.' WITH NO DATA');
        }
        DB::table('eleve')->insert(array(array('id' => 101, 'nom' => 'Etudiant octobre'), array('id' => 102, 'nom' => 'Etudiant continue')));
        DB::table('inscription')->insert(array('id' => 901, 'id_eleve' => 102, 'id_classe' => 20, 'id_cycle' => 2,
            'id_nniveau' => 30, 'annee_scolaire' => '2026-2027', 'id_campus' => 1, 'id_formation_session' => 2));
        DB::table('matiere')->insert(array('id' => 10, 'nom' => 'Matiere test'));
        DB::table('classe_matiere')->insert(array('id' => 50, 'id_matiere' => 10, 'id_classe' => 20,
            'id_cycle' => 2, 'id_nniveau' => 30, 'semestre' => 1, 'coef' => 2, 'type' => 0));
        DB::table('session_exams')->insert(array('id' => 5, 'id_classe_matiere' => 50, 'annee_academique' => '2026-2027',
            'cc1' => 0, 'tpe1' => 0, 'sn1' => 100));
        foreach (array(array(1, 101, 1, 60), array(2, 101, 2, 99), array(3, 102, 2, 90)) as $row) {
            DB::table('note')->insert(array('id' => $row[0], 'id_eleve' => $row[1], 'id_formation_session' => $row[2],
                'note' => $row[3], 'id_matiere' => 10, 'sequence' => 3, 'annee_scolaire' => '2026-2027'));
        }
        $controller = new gesecole\Http\Controllers\eleves\bts_releveSessionController();
        $build = new ReflectionMethod($controller, 'buildReleves'); $build->setAccessible(true);
        $context = array('id_classe' => 20, 'id_cycle' => 2, 'id_nniveau' => 30, 'annee' => '2026-2027');
        $first = $build->invoke($controller, $context);
        $this->assertCount(1, $first['PV']);
        $this->assertEquals(101, $first['PV'][0]->eleve->id);
        $this->assertEquals(60, $first['PV'][0]->matieres[0]->note);
        session(array('formation_session_id' => 2));
        $second = $build->invoke($controller, $context);
        $this->assertCount(1, $second['PV']);
        $this->assertEquals(102, $second['PV'][0]->eleve->id);
        $this->assertEquals(90, $second['PV'][0]->matieres[0]->note);
    }

    public function testArchivedTranscriptsAndPvsAreTaggedAndIsolatedBySession() {
        foreach (array('gesecole\ReleveNoteGeneration', 'gesecole\PvGeneration') as $class) {
            $a = new $class(); $a->annee_academique = '2026-2027'; $a->save();
            $this->assertEquals(1, $a->id_formation_session);
            session(array('formation_session_id' => 2));
            $b = new $class(); $b->annee_academique = '2026-2027'; $b->save();
            $this->assertEquals(2, $b->id_formation_session);
            $this->assertEquals(1, call_user_func(array($class, 'count')));
            session()->forget('formation_session_id');
            $this->assertEquals(2, call_user_func(array($class, 'count')));
            session(array('formation_session_id' => 1));
        }
    }
}
