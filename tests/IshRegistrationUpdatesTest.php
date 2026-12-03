<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class IshRegistrationUpdatesTest extends TestCase {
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
        $actor = new gesecole\User();
        $actor->id = 123;
        Auth::setUser($actor);
        foreach(array('scolarite', 'classe', 'niveau', 'n_niveaus', 'inscription', 'payement', 'eleve', 'mouvements_financiers', 'caisses') as $table) {
            DB::statement('CREATE TEMP TABLE '.$table.' ON COMMIT PRESERVE ROWS AS SELECT * FROM public.'.$table.' WITH NO DATA');
        }
        // Local sequences prevent tests from advancing real financial identifiers.
        foreach(array('scolarite', 'payement', 'mouvements_financiers') as $table) {
            DB::statement('CREATE TEMP SEQUENCE test_'.$table.'_id');
            DB::statement("ALTER TABLE ".$table." ALTER COLUMN id SET DEFAULT nextval('test_".$table."_id')");
        }
        DB::table('niveau')->insert(array('id' => 10, 'nom' => 'Filiere test'));
        DB::table('classe')->insert(array(array('id' => 20, 'id_niveau' => 10, 'nom' => 'Specialite test'), array('id' => 21, 'id_niveau' => 99, 'nom' => 'Autre filiere')));
        DB::table('n_niveaus')->insert(array(array('id' => 30, 'id_cycle' => 2, 'nom' => 'Niveau test'), array('id' => 31, 'id_cycle' => 3, 'nom' => 'Autre cycle')));
        foreach(array(array(100, null, null, null, 'Ancien', 0), array(101, 20, 30, '2017-2018', 'Externe', 1), array(102, 20, 30, '2017 - 2018', 'Interne', 0), array(103, 21, 30, '2017-2018', 'Autre specialite', 1), array(104, 20, 30, '2018-2019', 'Autre annee', 1)) as $row) {
            DB::table('scolarite')->insert(array('id' => $row[0], 'id_cycle' => 2, 'id_niveau' => 10, 'id_classe' => $row[1], 'id_nniveau' => $row[2], 'annee_scolaire' => $row[3], 'libelle' => $row[4], 'type_scolarite' => $row[5], 'inscription' => 50, 'tranche1' => 300, 'tranche2' => 0, 'tranche3' => 0, 'tranche4' => 0, 'tranche5' => 0, 'total' => 300));
        }
    }

    public function tearDown()
    {
        if (DB::connection()->getPdo()->inTransaction()) { DB::rollBack(); }
        DB::disconnect();
        parent::tearDown();
    }

    public function testAjaxReturnsAllExactIndividualProfilesAndNoGenericFallback()
    {
        $controller = new gesecole\Http\Controllers\admin\scolariteController();
        $data = array('cycle' => 2, 'niveau' => 10, 'classe' => 20, 'nniveau' => 30, 'annee_scolaire' => '2017-2018', 'scolarite_style' => 1, 'type_scolarite' => 1);
        $response = json_decode($controller->getScolarite(new Request($data))->getContent(), true);
        $this->assertEquals(array(101, 102), array_column($response['options'], 'id'));
        $data['nniveau'] = 999;
        $empty = json_decode($controller->getScolarite(new Request($data))->getContent(), true);
        $this->assertEmpty($empty['options']);
        $data['scolarite_style'] = 0;
        $data['type_scolarite'] = 0;
        $legacy = json_decode($controller->getScolarite(new Request($data))->getContent(), true);
        $this->assertEquals(100, $legacy['id']);
    }

    public function testRegistrationResolverRejectsAnotherSpecialtyOrYear()
    {
        $controller = new gesecole\Http\Controllers\inscriptions\inscriptionController();
        $resolver = new ReflectionMethod($controller, 'resolveScolariteForRegistration');
        $resolver->setAccessible(true);
        $classe = gesecole\classe::find(20);
        $this->assertEquals(102, $resolver->invoke($controller, 102, 2, $classe, 1, 20, 30, '2017-2018', 1)->id);
        foreach(array(103, 104, 100, null) as $id) {
            $this->assertNull($resolver->invoke($controller, $id, 2, $classe, 1, 20, 30, '2017-2018', 1));
        }
    }

    public function testAdministrationRejectsInconsistentProfileAndPreservesTheCreator()
    {
        $controller = new gesecole\Http\Controllers\admin\scolariteController();
        $data = array('classe' => 10, 'cycle' => 2, 'specialite' => 21, 'nniveau' => 30, 'annee_scolaire' => '2017-2018', 'libelle' => 'Profil', 'scolarite_style' => 1, 'inscription' => 50, 'tranche1' => 300, 'tranche2' => 0, 'type_scolarite' => 0);
        $controller->store(Request::create('/', 'POST', $data));
        $this->assertEquals(5, gesecole\scolarite::count());
        $data['specialite'] = 20;
        $data['nniveau'] = 31;
        $controller->store(Request::create('/', 'POST', $data));
        $this->assertEquals(5, gesecole\scolarite::count());
        $data['nniveau'] = 30;
        $data['libelle'] = '';
        $controller->store(Request::create('/', 'POST', $data));
        $this->assertEquals(5, gesecole\scolarite::count());
        $data['libelle'] = 'Profil valide';
        $controller->store(Request::create('/', 'POST', $data));
        $this->assertEquals(6, gesecole\scolarite::count());
        DB::table('scolarite')->where('id', 100)->update(array('id_creator' => 77));
        $data['scolarite_style'] = 0;
        $controller->store(Request::create('/', 'POST', $data));
        $this->assertEquals(77, gesecole\scolarite::find(100)->id_creator);
        $this->assertEquals(123, gesecole\scolarite::find(100)->id_last_editor);
    }

    public function testFinancialFailureRollsBackThePaymentAndItsReceiptNumber()
    {
        DB::table('inscription')->insert(array('id' => 900, 'id_eleve' => 901, 'annee_scolaire' => '2017-2018', 'id_campus' => 1));
        // Force a bookkeeping failure after saving the payment.
        DB::statement('ALTER TABLE mouvements_financiers ADD CONSTRAINT test_reject_entry CHECK (montant < 0)');
        DB::commit(); // Exercise the real outer transaction against temporary tables.
        $controller = new gesecole\Http\Controllers\inscriptions\payementController();
        try {
            $controller->store(Request::create('/', 'POST', array('id_eleve' => 901, 'montant' => 300, 'motif' => 'Scolarite', 'operation_source' => 'caisse', 'type' => 0)));
            $this->fail('The forced financial error should prevent a partial payment');
        } catch(Illuminate\Database\QueryException $e) {
            $this->assertEquals(0, DB::table('payement')->count());
            $this->assertEquals(0, DB::table('mouvements_financiers')->count());
        }
    }

    public function testPaymentCorrectionUpdatesReceiptMovementAndCashBalanceTogether()
    {
        DB::table('eleve')->insert(array('id' => 901, 'nom' => 'Etudiant test'));
        DB::table('inscription')->insert(array('id' => 900, 'id_eleve' => 901, 'annee_scolaire' => '2017-2018', 'id_campus' => 1, 'id_scolarite' => 102));
        DB::table('caisses')->insert(array('id' => 5, 'nom' => 'Caisse test', 'solde' => 1000));
        $controller = new gesecole\Http\Controllers\inscriptions\payementController();
        $controller->store(Request::create('/', 'POST', array('id_eleve' => 901, 'montant' => 100, 'motif' => 'Scolarite', 'operation_source' => 'caisse', 'id_caisse' => 5, 'type' => 0)));
        $payment = DB::table('payement')->first();
        $controller->update(Request::create('/', 'POST', array('id' => $payment->id, 'montant' => 150, 'lettre' => 'Cent cinquante')));
        $this->assertEquals(150, DB::table('payement')->first()->montant);
        $this->assertEquals(150, DB::table('mouvements_financiers')->first()->montant);
        $this->assertEquals(1150, DB::table('caisses')->where('id', 5)->first()->solde);
        $controller->update(Request::create('/', 'POST', array('id' => $payment->id, 'montant' => 80)));
        $this->assertEquals(80, DB::table('mouvements_financiers')->first()->montant);
        $this->assertEquals(1080, DB::table('caisses')->where('id', 5)->first()->solde);
        $controller->update(Request::create('/', 'POST', array('id' => $payment->id, 'montant' => 0)));
        $this->assertEquals(0, DB::table('payement')->first()->montant);
        $this->assertEquals(0, DB::table('mouvements_financiers')->first()->montant);
        $this->assertEquals(1000, DB::table('caisses')->where('id', 5)->first()->solde);
    }

    public function testPaymentKeepsItsRegistrationLinkAndContributesToTheProfileBalance()
    {
        DB::table('eleve')->insert(array('id' => 901, 'nom' => 'Etudiant test'));
        DB::table('inscription')->insert(array('id' => 900, 'id_eleve' => 901, 'annee_scolaire' => '2017-2018', 'id_campus' => 1, 'id_scolarite' => 102));
        $controller = new gesecole\Http\Controllers\inscriptions\payementController();
        $response = $controller->store(Request::create('/', 'POST', array('id_eleve' => 901, 'montant' => 100, 'motif' => 'Scolarite', 'operation_source' => 'caisse', 'type' => 0)));
        $this->assertEquals(302, $response->getStatusCode());
        $payment = DB::table('payement')->first();
        $this->assertEquals(900, $payment->id_inscription);
        $this->assertEquals(0, $payment->type);
        $this->assertEquals(sprintf('%08d', $payment->id), $payment->numero);
        $this->assertEquals(1, DB::table('mouvements_financiers')->count());
        $view = $controller->create(901)->getData();
        $this->assertEquals(102, $view['registrationFeeProfile']->id);
        $this->assertEquals(100, $view['registrationPaid']);
    }
}
