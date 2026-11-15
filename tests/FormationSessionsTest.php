<?php

use gesecole\FormationSession;
use gesecole\Services\FormationSessionContext;
use gesecole\Http\Controllers\WelcomeController;
use gesecole\Http\Controllers\admin\formationSessionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FormationSessionsTest extends TestCase {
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
        session()->forget('formation_session_id');
        session(array('year' => '2017-2018', 'campus_id' => 1));
        DB::statement('CREATE TEMP TABLE formation_sessions (id serial primary key, annee_scolaire varchar(9), annee_session integer, mois_session integer, nom varchar(150), type_session varchar(100), created_at timestamp, updated_at timestamp, unique(annee_scolaire, nom)) ON COMMIT DROP');
        DB::statement('CREATE TEMP TABLE parametres (id serial primary key, nom text, valeur text, created_at timestamp, updated_at timestamp) ON COMMIT DROP');
        foreach(array('inscription', 'payement', 'note', 'eleve') as $table) {
            DB::statement('CREATE TEMP TABLE '.$table.' ON COMMIT DROP AS SELECT * FROM public.'.$table.' WITH NO DATA');
            if ($table !== 'eleve' && !Schema::hasColumn($table, 'id_formation_session')) {
                DB::statement('ALTER TABLE '.$table.' ADD COLUMN id_formation_session integer');
            }
        }
        FormationSession::ensureDefaults('2017-2018');
        FormationSession::ensureDefaults('2018-2019');
        DB::table('parametres')->insert(array('nom' => 'annee_scolaire', 'valeur' => '2017-2018'));
        DB::table('eleve')->insert(array(array('id' => 101, 'nom' => 'Test A'), array('id' => 102, 'nom' => 'Test B')));
        DB::table('inscription')->insert(array(
            array('id' => 930001, 'id_eleve' => 101, 'id_classe' => 20, 'id_campus' => 1, 'annee_scolaire' => '2017-2018', 'id_formation_session' => null),
            array('id' => 930002, 'id_eleve' => 102, 'id_classe' => 20, 'id_campus' => 2, 'annee_scolaire' => '2017-2018', 'id_formation_session' => 2),
        ));
        DB::table('payement')->insert(array(
            array('id' => 940001, 'id_eleve' => 101, 'id_inscription' => 930001, 'annee_scolaire' => '2017-2018', 'montant' => 100, 'id_formation_session' => null),
            array('id' => 940002, 'id_eleve' => 101, 'id_inscription' => 0, 'annee_scolaire' => '2017-2018', 'montant' => 200, 'id_formation_session' => null),
            array('id' => 940003, 'id_eleve' => 102, 'id_inscription' => 930002, 'annee_scolaire' => '2017-2018', 'montant' => 900, 'id_formation_session' => 2),
        ));
        DB::table('note')->insert(array(
            array('id' => 950001, 'id_eleve' => 101, 'id_classe' => 20, 'annee_scolaire' => '2017-2018', 'note' => 15, 'id_formation_session' => null),
            array('id' => 950002, 'id_eleve' => 101, 'id_classe' => 21, 'annee_scolaire' => '2017-2018', 'note' => 18, 'id_formation_session' => null),
            array('id' => 950003, 'id_eleve' => 102, 'id_classe' => 20, 'annee_scolaire' => '2017-2018', 'note' => 12, 'id_formation_session' => 2),
        ));
    }

    public function tearDown()
    {
        session()->forget('formation_session_id');
        DB::rollBack();
        parent::tearDown();
    }

    public function testAcademicYearsStartIn2017AndDefaultsAreIdempotent()
    {
        $this->assertEquals('2017-2018', FormationSession::normalizeYear('2017 - 2018'));
        foreach(array('2016-2017', '2017-2019', 'invalid') as $year) {
            try { FormationSession::normalizeYear($year); $this->fail('Invalid academic year accepted'); }
            catch(InvalidArgumentException $e) { $this->assertNotEmpty($e->getMessage()); }
        }
        FormationSession::ensureDefaults('2017-2018');
        $this->assertEquals(2, FormationSession::forYear('2017-2018')->count());
        $this->assertEquals('Avril 2017', FormationSession::find(1)->libelle);
        $controller = new WelcomeController();
        try {
            $controller->editYear(Request::create('/update-school-year', 'POST', array('first_year' => 2016, 'second_year' => 2017)));
            $this->fail('A year before 2017 was accepted');
        } catch(Illuminate\Http\Exception\HttpResponseException $e) {
            $this->assertEquals('2017-2018', session('year'));
        }
    }

    public function testSelectingAnAcademicYearClearsThePreviousSession()
    {
        session(array('formation_session_id' => 1));
        $controller = new WelcomeController();
        $this->assertEquals(302, $controller->editYear(Request::create('/update-school-year', 'POST', array('first_year' => 2018, 'second_year' => 2019)))->getStatusCode());
        $this->assertEquals('2018-2019', session('year'));
        $this->assertNull(session('formation_session_id'));
        $this->assertEquals(2, FormationSession::forYear('2018-2019')->count());
        $controller->editYear(Request::create('/update-school-year', 'POST', array('first_year' => 2029, 'second_year' => 2030)));
        $this->assertEquals(0, FormationSession::forYear('2029-2030')->count());
    }

    public function testAssignmentKeepsNotesAndPaymentsAndChecksCampusAndYear()
    {
        $controller = new formationSessionController();
        $this->assertEquals(302, $controller->assignInscription(Request::create('/', 'POST', array('id_formation_session' => 1)), 930001)->getStatusCode());
        $this->assertEquals(1, DB::table('inscription')->where('id', 930001)->first()->id_formation_session);
        $this->assertEquals(2, DB::table('payement')->where('id_formation_session', 1)->count());
        $this->assertEquals(300, DB::table('payement')->where('id_formation_session', 1)->sum('montant'));
        $this->assertEquals(1, DB::table('note')->where('id', 950001)->first()->id_formation_session);
        $this->assertEquals(15, DB::table('note')->where('id', 950001)->first()->note);
        $this->assertNull(DB::table('note')->where('id', 950002)->first()->id_formation_session);
        try { $controller->assignInscription(Request::create('/', 'POST', array('id_formation_session' => 1)), 930002); $this->fail('Other campus accepted'); }
        catch(Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertEquals(404, $e->getStatusCode()); }
    }

    public function testSelectionScopesModelsAndRawReportsAndTagsNewNotes()
    {
        $manager = new formationSessionController();
        $manager->assignInscription(Request::create('/', 'POST', array('id_formation_session' => 1)), 930001);
        $welcome = new WelcomeController();
        $welcome->selectFormationSession(Request::create('/', 'POST', array('id_formation_session' => 1)));
        $this->assertEquals(1, FormationSessionContext::selectedId());
        $this->assertEquals(1, gesecole\inscription::count());
        $this->assertEquals(300, gesecole\payement::sum('montant'));
        $this->assertEquals(1, gesecole\note::count());
        $newNote = new gesecole\note();
        $newNote->id = 950004;
        $newNote->annee_scolaire = '2017-2018';
        $newNote->note = 17;
        $newNote->save();
        $this->assertEquals(1, DB::table('note')->where('id', 950004)->first()->id_formation_session);
        foreach(array(
            'SELECT id_eleve, note FROM note WHERE id_eleve IS NOT NULL',
            'SELECT inscription.id FROM eleve e,inscription WHERE e.id=inscription.id_eleve ORDER BY inscription.id',
            'SELECT i.id FROM inscription AS i JOIN payement AS p ON p.id_inscription=i.id',
            'SELECT i.id, (SELECT SUM(p.montant) FROM payement p WHERE p.id_eleve=i.id_eleve) AS montant FROM inscription i',
        ) as $sql) {
            $rows = DB::select(FormationSessionContext::filterSelectSql($sql));
            $this->assertCount(1, $rows);
        }
        try { $welcome->selectFormationSession(Request::create('/', 'POST', array('id_formation_session' => 3))); $this->fail('Other academic year accepted'); }
        catch(Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertEquals(404, $e->getStatusCode()); }
        $welcome->selectFormationSession(Request::create('/', 'POST'));
        $this->assertNull(FormationSessionContext::selectedId());
        $this->assertEquals(2, gesecole\inscription::count());
        $this->assertEquals(4, gesecole\note::count());
    }

    public function testCreationEditingAndDuplicateProtection()
    {
        $controller = new formationSessionController();
        $controller->store(Request::create('/', 'POST', array('mois_session' => 6, 'annee_session' => 2018)));
        $created = FormationSession::forYear('2017-2018')->where('mois_session', 6)->first();
        $this->assertEquals('Juin 2018', $created->libelle);
        $controller->store(Request::create('/', 'POST', array('mois_session' => 6, 'annee_session' => 2018)));
        $this->assertEquals(3, FormationSession::forYear('2017-2018')->count());
        $controller->update(Request::create('/', 'POST', array('mois_session' => 7, 'annee_session' => 2018)), $created->id);
        $this->assertEquals('Juillet 2018', FormationSession::find($created->id)->libelle);
        $controller->store(Request::create('/', 'POST', array('mois_session' => 5, 'annee_session' => 2019)));
        $this->assertEquals(3, FormationSession::forYear('2017-2018')->count());
    }

    public function testNamedSessionsCanShareOneMonth()
    {
        $controller = new formationSessionController();
        foreach (array('Formation continue', 'Formation initiale') as $name) {
            $controller->store(Request::create('/', 'POST', array('nom' => $name, 'type_session' => $name, 'mois_session' => 10, 'annee_session' => 2017)));
        }
        $this->assertEquals(4, FormationSession::forYear('2017-2018')->count());
        $created = FormationSession::where('nom', 'Formation continue')->first();
        $controller->update(Request::create('/', 'POST', array('nom' => 'Formation soir', 'type_session' => 'Continue', 'mois_session' => 10, 'annee_session' => 2017)), $created->id);
        $this->assertEquals('Formation soir', FormationSession::find($created->id)->libelle);
        $controller->store(Request::create('/', 'POST', array('nom' => 'FORMATION SOIR', 'mois_session' => 10, 'annee_session' => 2017)));
        $this->assertEquals(4, FormationSession::forYear('2017-2018')->count());
    }

    public function testMigrationSeedsFrom2017WithoutAssigningHistoricalData()
    {
        require_once __DIR__.'/../database/migrations/formation_sessions/2026_11_12_000001_create_cef_formation_sessions.php';
        $migration = new CreateCefFormationSessions();
        $migration->up();
        $firstCount = FormationSession::count();
        $this->assertGreaterThanOrEqual(20, $firstCount);
        $this->assertEquals('2017-2018', FormationSession::min('annee_scolaire'));
        $this->assertNull(DB::table('inscription')->where('id', 930001)->first()->id_formation_session);
        $migration->up();
        $this->assertEquals($firstCount, FormationSession::count());
    }
}
