<?php
use Illuminate\Support\Facades\DB;
use gesecole\Services\StudentAccessDecisions;
use gesecole\Vars;

class StudentAccessIntegrationTest extends TestCase
{
    public function createApplication() {
        global $crypt;
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
        return $app;
    }
    public function setUp() {
        parent::setUp();
        DB::beginTransaction();
        DB::statement('CREATE TEMP TABLE campus (id integer, nom varchar(255)) ON COMMIT DROP');
        DB::statement('CREATE TEMP TABLE acces_eleves (id integer, id_campus integer, id_eleve integer, annee_scolaire varchar(32), decision integer, date_debut date, date_fin date, id_last_editor integer) ON COMMIT DROP');
        DB::table('campus')->insert(array('id' => 1, 'nom' => 'Campus test'));
        DB::table('acces_eleves')->insert(array('id' => 1, 'id_campus' => 1, 'id_eleve' => 77, 'annee_scolaire' => '2026-2027', 'decision' => 2, 'id_last_editor' => 3));
        if (\Schema::hasTable('student_access_services')) {
            DB::statement('CREATE TEMP TABLE student_access_services ON COMMIT DROP AS SELECT * FROM public.student_access_services WITH NO DATA');
            DB::statement('CREATE TEMP TABLE student_access_decisions ON COMMIT DROP AS SELECT * FROM public.student_access_decisions WITH NO DATA');
            DB::statement('CREATE TEMP SEQUENCE test_access_service_seq');
            DB::statement('CREATE TEMP SEQUENCE test_access_decision_seq');
            DB::statement("ALTER TABLE student_access_services ALTER COLUMN id SET DEFAULT nextval('test_access_service_seq')");
            DB::statement("ALTER TABLE student_access_decisions ALTER COLUMN id SET DEFAULT nextval('test_access_decision_seq')");
            $service = DB::table('student_access_services')->insertGetId(array('id_campus' => 1, 'nom' => 'Historique', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
            DB::table('student_access_decisions')->insert(array('id_campus' => 1, 'id_eleve' => 77, 'id_service' => $service, 'annee_scolaire' => '2026-2027', 'decision' => 2, 'motif' => 'Historique', 'livrable' => 'Inconnu', 'id_creator' => 3, 'created_at' => date('Y-m-d H:i:s')));
        } else {
            require_once __DIR__.'/../database/migrations/2026_12_03_000001_create_student_access_services.php';
            (new CreateStudentAccessServices)->up();
        }
    }
    public function tearDown() { DB::rollBack(); DB::disconnect(); parent::tearDown(); }
    public function testMigrationPreservesRefusalAndIndependentDecisions() {
        $date = date('Y-m-d');
        $rows = StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', $date);
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate($rows));
        $service = DB::table('student_access_services')->insertGetId(array('id_campus' => 1, 'nom' => 'Discipline', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        DB::table('student_access_decisions')->insert(array('id_campus' => 1, 'id_eleve' => 77, 'id_service' => $service, 'annee_scolaire' => '2026-2027', 'decision' => 1, 'motif' => 'ok', 'livrable' => 'recu', 'id_creator' => 1, 'created_at' => date('Y-m-d H:i:s')));
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate(StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', $date)));
        $this->assertCount(0, StudentAccessDecisions::latestForStudent(77, 2, '2026-2027', $date));
        $this->assertCount(0, StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', date('Y-m-d', strtotime('-1 day'))));
    }
    public function testReportQueryRunsAgainstTheApplicationSchema() {
        session(array('year' => '2026-2027', 'campus_id' => 1));
        $user = $this->getMockBuilder('gesecole\\User')->setMethods(array('canDoAction'))->getMock();
        $user->expects($this->any())->method('canDoAction')->willReturn(true);
        \Auth::setUser($user);
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $request = \Illuminate\Http\Request::create('/inscriptions/acces/rapport', 'GET', array('debut' => date('Y-m-01'), 'fin' => date('Y-m-d')));
        $view = $controller->report($request);
        $this->assertEquals('inscriptions.access_report', $view->getName());
    }

    public function testControllerKeepsRemainingServiceRefusals()
    {
        session(array('year' => '2026-2027', 'campus_id' => 1));
        DB::statement('CREATE TEMP TABLE inscription ON COMMIT DROP AS SELECT * FROM public.inscription WITH NO DATA');
        DB::table('inscription')->insert(array('id' => 99001, 'id_eleve' => 77, 'id_campus' => 1, 'annee_scolaire' => '2026-2027'));
        \Auth::login(\gesecole\User::first());
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $ids = array();
        for ($i = 0; $i < 4; $i++) {
            $ids[] = DB::table('student_access_services')->insertGetId(array('id_campus' => 1, 'nom' => 'Service '.$i, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        }
        $base = array('id_eleve' => 77, 'services' => $ids, 'decision' => 2, 'motif' => 'A fournir', 'livrable' => 'Document');
        $controller->decide(\Illuminate\Http\Request::create('/inscriptions/acces/decision', 'POST', $base));
        $base['services'] = array_slice($ids, 0, 3);
        $base['decision'] = 1;
        $base['motif'] = 'Dossier regle';
        $base['livrable'] = 'Document recu';
        $controller->decide(\Illuminate\Http\Request::create('/inscriptions/acces/decision', 'POST', $base));
        $latest = StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', date('Y-m-d'));
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate($latest));
        $this->assertCount(5, $latest); // Four services and the historical refusal.
        $base['services'] = array($ids[3]);
        $controller->decide(\Illuminate\Http\Request::create('/inscriptions/acces/decision', 'POST', $base));
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate(StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', date('Y-m-d'))));
    }

    public function testReportFiltersTheLatestServiceDecisionAndKeepsOtherRefusals()
    {
        session(array('year' => '2026 - 2027', 'campus_id' => 1));
        DB::statement('CREATE TEMP TABLE inscription ON COMMIT DROP AS SELECT * FROM public.inscription WITH NO DATA');
        DB::statement('CREATE TEMP TABLE eleve ON COMMIT DROP AS SELECT * FROM public.eleve WITH NO DATA');
        DB::table('eleve')->insert(array('id' => 77, 'nom' => 'Test', 'prenom' => 'Etudiant'));
        DB::table('inscription')->insert(array('id' => 99002, 'id_eleve' => 77, 'id_campus' => 1, 'annee_scolaire' => '2026-2027'));
        $historical = DB::table('student_access_services')->where('id_campus', 1)->first();
        DB::table('student_access_decisions')->insert(array('id_campus' => 1, 'id_eleve' => 77, 'id_service' => $historical->id, 'annee_scolaire' => '2026-2027', 'decision' => 1, 'motif' => 'Regularise', 'livrable' => 'Recu', 'id_creator' => 1, 'created_at' => date('Y-m-d H:i:s')));
        $service = DB::table('student_access_services')->insertGetId(array('id_campus' => 1, 'nom' => 'Discipline', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        DB::table('student_access_decisions')->insert(array('id_campus' => 1, 'id_eleve' => 77, 'id_service' => $service, 'annee_scolaire' => '2026-2027', 'decision' => 2, 'motif' => 'Manquant', 'livrable' => 'Rapport', 'id_creator' => 1, 'created_at' => date('Y-m-d H:i:s')));
        $user = $this->getMockBuilder('gesecole\\User')->setMethods(array('canDoAction'))->getMock();
        $user->expects($this->any())->method('canDoAction')->willReturn(true);
        \Auth::setUser($user);
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $request = \Illuminate\Http\Request::create('/inscriptions/acces/rapport', 'GET', array('debut' => date('Y-m-01'), 'fin' => date('Y-m-d'), 'decision' => 1));
        $data = $controller->report($request)->getData();
        $this->assertCount(1, $data['snapshot']);
        $this->assertEquals(Vars::DECISION_ALLOW, $data['snapshot'][0]->decision);
        $this->assertEquals(Vars::DECISION_DENY, $data['snapshot'][0]->global_status);
    }

    public function testHistoricalReportIncludesInscriptionWithoutCampus()
    {
        session(array('year' => '2025-2026', 'campus_id' => 1));
        DB::statement('CREATE TEMP TABLE inscription ON COMMIT DROP AS SELECT * FROM public.inscription WITH NO DATA');
        DB::statement('CREATE TEMP TABLE eleve ON COMMIT DROP AS SELECT * FROM public.eleve WITH NO DATA');
        DB::table('eleve')->insert(array('id' => 80, 'nom' => 'Ancien', 'prenom' => 'Etudiant'));
        DB::table('inscription')->insert(array('id' => 99003, 'id_eleve' => 80, 'id_campus' => null, 'annee_scolaire' => '2025-2026'));
        $service = DB::table('student_access_services')->where('id_campus', 1)->first();
        DB::table('student_access_decisions')->insert(array('id_campus' => 1, 'id_eleve' => 80, 'id_service' => $service->id, 'annee_scolaire' => '2025-2026', 'decision' => 2, 'motif' => 'Ancien', 'livrable' => 'Inconnu', 'id_creator' => 1, 'created_at' => date('Y-m-d H:i:s')));
        $user = $this->getMockBuilder('gesecole\\User')->setMethods(array('canDoAction'))->getMock();
        $user->expects($this->any())->method('canDoAction')->willReturn(true);
        \Auth::setUser($user);
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $request = \Illuminate\Http\Request::create('/inscriptions/acces/rapport', 'GET', array('debut' => date('Y-m-01'), 'fin' => date('Y-m-d')));
        $data = $controller->report($request)->getData();
        $this->assertCount(1, $data['snapshot']);
        $this->assertEquals(Vars::DECISION_DENY, $data['snapshot'][0]->global_status);
    }

    public function testTuitionMoratoriumAndExpiryRemainIndependentOfOtherServices()
    {
        session(array('year' => '2026-2027', 'campus_id' => 1));
        DB::statement('CREATE TEMP TABLE inscription ON COMMIT DROP AS SELECT * FROM public.inscription WITH NO DATA');
        DB::table('inscription')->insert(array('id' => 99011, 'id_eleve' => 77, 'id_campus' => 1, 'annee_scolaire' => '2026-2027'));
        \Auth::login(\gesecole\User::first());
        $now = date('Y-m-d H:i:s');
        $service = DB::table('student_access_services')->insertGetId(array('id_campus' => 1, 'nom' => 'Scolarite', 'requires_period' => true, 'created_at' => $now, 'updated_at' => $now));
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $start = date('Y-m-d');
        $due = date('Y-m-d', strtotime('+2 days'));
        $end = date('Y-m-d', strtotime('+5 days'));
        $request = \Illuminate\Http\Request::create('/inscriptions/acces/decision', 'POST', array('id_eleve' => 77, 'services' => array($service), 'decision' => 1, 'motif' => 'Moratoire', 'livrable' => 'Engagement recu', 'valid_from' => $start, 'valid_until' => $end, 'moratorium' => 1, 'moratorium_amount' => '120000', 'moratorium_due' => $due));
        $controller->decide($request);
        $row = DB::table('student_access_decisions')->where('id_service', $service)->first();
        $this->assertEquals('120000.00', $row->moratorium_amount);
        $this->assertEquals($due, $row->moratorium_due);
        $today = StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', $start);
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate($today)); // Historic refusal remains.
        $after = StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', date('Y-m-d', strtotime('+3 days')));
        foreach ($after as $item) { if ((int) $item->id_service === (int) $service) { $this->assertEquals(Vars::DECISION_DENY, $item->decision); } }
        $onDue = StudentAccessDecisions::latestForStudent(77, 1, '2026-2027', $due);
        foreach ($onDue as $item) { if ((int) $item->id_service === (int) $service) { $this->assertEquals(Vars::DECISION_ALLOW, $item->decision); } }
    }

    public function testServiceEditingAndSafeDeletionAreScopedToCampus()
    {
        session(array('year' => '2026-2027', 'campus_id' => 1));
        $now = date('Y-m-d H:i:s');
        $id = DB::table('student_access_services')->insertGetId(array('id_campus' => 1, 'nom' => 'A modifier', 'created_at' => $now, 'updated_at' => $now));
        $other = DB::table('student_access_services')->insertGetId(array('id_campus' => 2, 'nom' => 'Autre campus', 'created_at' => $now, 'updated_at' => $now));
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $controller->updateService(\Illuminate\Http\Request::create('/modifier', 'POST', array('nom' => 'Nom modifie', 'description' => 'Description', 'requires_period' => 1)), $id);
        $row = DB::table('student_access_services')->where('id', $id)->first();
        $this->assertEquals('Nom modifie', $row->nom);
        $this->assertTrue((bool) $row->requires_period);
        $controller->deleteService($id);
        $this->assertFalse(DB::table('student_access_services')->where('id', $id)->exists());
        $historical = DB::table('student_access_decisions')->first()->id_service;
        $controller->deleteService($historical);
        $this->assertTrue(DB::table('student_access_services')->where('id', $historical)->exists());
        try { $controller->deleteService($other); $this->fail('Un service d un autre campus doit etre protege'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertEquals(404, $e->getStatusCode()); }
    }

    public function testStudentStatusSearchIsLimitedToCampusAndYear()
    {
        session(array('year' => '2026-2027', 'campus_id' => 1));
        DB::statement('CREATE TEMP TABLE inscription ON COMMIT DROP AS SELECT * FROM public.inscription WITH NO DATA');
        DB::statement('CREATE TEMP TABLE eleve ON COMMIT DROP AS SELECT * FROM public.eleve WITH NO DATA');
        DB::table('eleve')->insert(array('id' => 771, 'nom' => 'Test Recherche', 'prenom' => 'Alice', 'matricule' => 'ABC77'));
        DB::table('eleve')->insert(array('id' => 772, 'nom' => 'Test Recherche', 'prenom' => 'Bob', 'matricule' => 'ABC78'));
        DB::table('inscription')->insert(array('id' => 881, 'id_eleve' => 771, 'id_campus' => 1, 'annee_scolaire' => '2026-2027'));
        DB::table('inscription')->insert(array('id' => 882, 'id_eleve' => 772, 'id_campus' => 2, 'annee_scolaire' => '2026-2027'));
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $view = $controller->searchStudents(\Illuminate\Http\Request::create('/inscriptions/acces/recherche', 'GET', array('search' => 'ABC')));
        $data = $view->getData();
        $this->assertEquals(1, $data['students']->total());
        $this->assertEquals(771, $data['students']->items()[0]->id);
    }

    public function testTuitionAuthorizationRequiresDatesOnTheServer()
    {
        session(array('year' => '2026-2027', 'campus_id' => 1));
        DB::statement('CREATE TEMP TABLE inscription ON COMMIT DROP AS SELECT * FROM public.inscription WITH NO DATA');
        DB::table('inscription')->insert(array('id' => 99012, 'id_eleve' => 77, 'id_campus' => 1, 'annee_scolaire' => '2026-2027'));
        \Auth::login(\gesecole\User::first());
        $service = DB::table('student_access_services')->insertGetId(array('id_campus' => 1, 'nom' => 'Scolarite', 'requires_period' => true, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));
        $controller = new \gesecole\Http\Controllers\inscriptions\StudentAccessController();
        $request = \Illuminate\Http\Request::create('/inscriptions/acces/decision', 'POST', array('id_eleve' => 77, 'services' => array($service), 'decision' => 1, 'motif' => 'Tranche payee', 'livrable' => 'Recu'));
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        try { $controller->decide($request); $this->fail('Authorization without dates must be rejected'); }
        catch (\Illuminate\Http\Exception\HttpResponseException $e) { $this->assertEquals(422, $e->getResponse()->getStatusCode()); }
        $this->assertEquals(0, DB::table('student_access_decisions')->where('id_service', $service)->count());
    }

}
