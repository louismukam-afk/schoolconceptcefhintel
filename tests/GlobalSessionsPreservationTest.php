<?php

use gesecole\Http\Controllers\admin\sessionsController;
use gesecole\Session_exam;
use gesecole\note;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GlobalSessionsPreservationTest extends TestCase {
    public function createApplication()
    {
        global $crypt;
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
        return $app;
    }

    public function setUp()
    {
        parent::setUp();
        DB::beginTransaction();
        // Temporary PostgreSQL tables shadow live tables on this connection only.
        $tables = array(
            'classe' => 'id integer, nom text, id_niveau integer',
            'matiere' => 'id integer, nom text, nom_anglais text',
            'classe_matiere' => 'id integer, id_classe integer, id_matiere integer, id_cycle integer, id_nniveau integer, semestre integer',
            'session_exams' => 'id serial primary key, id_classe_matiere integer, id_matiere integer, id_tutelle integer, annee_academique text, cc1 numeric, tpe1 numeric, sn1 numeric, ratrappage1 numeric, cc2 numeric, tpe2 numeric, sn2 numeric, ratrappage2 numeric, created_at timestamp, updated_at timestamp',
            'note' => 'id serial primary key, id_session integer references session_exams(id), id_eleve integer, id_matiere integer, sequence integer, note numeric, annee_scolaire text, id_creator integer, id_last_editor integer, id_classe integer, id_classe_matiere integer, edition_details text, created_at timestamp, updated_at timestamp',
            'campus_specialite' => 'id_campus integer, id_classe integer',
            'specialite_tutelle' => 'id_tutelle integer, id_classe integer',
            'tutelles_academiques' => 'id integer, nom text',
            'inscription' => 'annee_scolaire text',
        );
        foreach($tables as $name => $columns) {
            DB::statement('CREATE TEMP TABLE '.$name.' ('.$columns.') ON COMMIT DROP');
        }
        DB::table('classe')->insert(array(array('id' => 20, 'nom' => 'Specialite test', 'id_niveau' => 1), array('id' => 21, 'nom' => 'Hors filtre', 'id_niveau' => 1)));
        DB::table('matiere')->insert(array('id' => 10, 'nom' => 'Matiere test', 'nom_anglais' => 'Test course'));
        DB::table('campus_specialite')->insert(array(array('id_campus' => 1, 'id_classe' => 20), array('id_campus' => 1, 'id_classe' => 21)));
        DB::table('specialite_tutelle')->insert(array(array('id_tutelle' => 1, 'id_classe' => 20), array('id_tutelle' => 1, 'id_classe' => 21)));
        DB::table('tutelles_academiques')->insert(array('id' => 1, 'nom' => 'Tutelle test'));
        DB::table('inscription')->insert(array('annee_scolaire' => '2026-2027'));
        foreach(range(5, 11) as $id) {
            DB::table('classe_matiere')->insert(array('id' => $id, 'id_classe' => $id == 10 ? 21 : 20, 'id_matiere' => 10, 'id_cycle' => 1, 'id_nniveau' => 1, 'semestre' => 1));
        }
        // Legacy, same tutelle, other tutelle, other year, other specialty, duplicates.
        foreach(array(array(101, 5, null, '2026-2027'), array(102, 6, 1, '2026-2027'), array(103, 8, 2, '2026-2027'), array(104, 9, 1, '2025-2026'), array(105, 10, 1, '2026-2027'), array(106, 11, null, '2026-2027'), array(107, 11, 1, '2026-2027')) as $row) {
            DB::table('session_exams')->insert(array(
                'id' => $row[0], 'id_classe_matiere' => $row[1], 'id_matiere' => 10, 'id_tutelle' => $row[2], 'annee_academique' => $row[3],
                'cc1' => 20, 'tpe1' => 10, 'sn1' => 70, 'ratrappage1' => 70, 'cc2' => 20, 'tpe2' => 10, 'sn2' => 70, 'ratrappage2' => 70,
                'created_at' => '2026-01-01 12:00:00', 'updated_at' => '2026-01-01 12:00:00',
            ));
        }
        DB::table('note')->insert(array('id' => 101, 'id_session' => 101, 'id_eleve' => 1, 'id_matiere' => 10, 'sequence' => 1, 'note' => 15, 'annee_scolaire' => '2026-2027'));
        session(array('year' => '2026-2027', 'campus_id' => 1));
    }

    public function tearDown()
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function applyGlobalSessions()
    {
        $controller = new sessionsController();
        return $controller->globalStore(Request::create('/admin/sessions/global/store', 'POST', array(
            'annee_academique' => '2026-2027', 'id_tutelle' => 1, 'id_classe' => 20,
            'cc1' => 30, 'tpe1' => 0, 'sn1' => 70, 'ratrappage1' => 70, 'cc2' => 30, 'tpe2' => 0, 'sn2' => 70, 'ratrappage2' => 70,
        )));
    }

    public function testGlobalCreationPreservesSessionsAndNotesAndOnlyCreatesMissingOnes()
    {
        $before = DB::table('session_exams')->orderBy('id')->get();
        $notesBefore = DB::table('note')->get();
        $this->assertEquals(302, $this->applyGlobalSessions()->getStatusCode());
        $this->assertEquals($before, DB::table('session_exams')->where('id', '>=', 101)->orderBy('id')->get());
        $this->assertEquals($notesBefore, DB::table('note')->get());
        $this->assertEquals(10, Session_exam::count());
        foreach(array(7, 8, 9) as $programme) {
            $created = Session_exam::where('id_classe_matiere', $programme)->where('annee_academique', '2026-2027')->where('id_tutelle', 1)->first();
            $this->assertNotNull($created);
            $this->assertEquals(30, $created->cc1);
            $this->assertEquals(0, $created->tpe1);
        }
        $this->assertEquals(1, Session_exam::where('id_classe_matiere', 5)->count());
        $this->assertContains('3 session(s) creee(s)', session('global_session_success'));
        $this->assertContains('3 matiere(s)', session('global_session_success'));
        $afterFirstRun = DB::table('session_exams')->orderBy('id')->get();
        $this->applyGlobalSessions();
        $this->assertEquals($afterFirstRun, DB::table('session_exams')->orderBy('id')->get());
        $this->assertContains('0 session(s) creee(s)', session('global_session_success'));
        // Exercise the normal notes controller after global creation.
        $actor = new gesecole\User();
        $actor->id = 1;
        Auth::setUser($actor);
        $notesController = new gesecole\Http\Controllers\eleves\noteController();
        $response = $notesController->store(Request::create('/eleves/notes/store', 'POST', array(
            'id_matiere' => 10, 'sequence' => 1, 'id_classe' => 20, 'nniveau' => 1,
            'cycle' => 1, 'eleve' => array(2), 'note' => array(17), 'annee_scolaire' => '2026-2027',
        )));
        $this->assertEquals(302, $response->getStatusCode());
        $saved = note::where('id_eleve', 2)->first();
        $this->assertEquals(101, $saved->id_session);
        $this->assertEquals(17, $saved->note); // Uses the preserved 20% CC, not global 30%.
        $this->assertEquals(2, Session_exam::find(101)->note()->count());
        $this->assertEquals(15, note::find(101)->note);
    }

    public function testTutelleFilterKeepsLegacySessionsVisibleWithoutLeakingOtherScopes()
    {
        $controller = new sessionsController();
        $view = $controller->index(Request::create('/admin/sessions/5', 'GET', array('id_classe' => 20, 'id_matiere' => 10, 'id_tutelle' => 1)), 5);
        $data = $view->getData();
        $this->assertEquals(array(101), $data['sessions']->lists('id'));
        $this->assertEquals(array(104, 106, 107), Session_exam::whereIn('id_classe_matiere', array(9, 11))->forTutelleOrLegacy(1)->orderBy('id')->lists('id'));
        $this->assertEquals(0, Session_exam::where('id_classe_matiere', 8)->forTutelleOrLegacy(1)->count());
    }
}
