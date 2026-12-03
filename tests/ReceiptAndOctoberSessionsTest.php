<?php
use Illuminate\Support\Facades\DB;
use gesecole\Services\ReceiptBalance;
use gesecole\Services\StudentFinancialStatus;
use gesecole\Services\October2026Assignments;

class ReceiptAndOctoberSessionsTest extends TestCase {
    public function createApplication() {
        global $crypt;
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
        return $app;
    }
    public function setUp() {
        parent::setUp();
        putenv('CEF_OCTOBER2026_CUTOFF=2026-11-15');
        DB::beginTransaction();
        session()->forget('formation_session_id');
        session(array('year' => '2026-2027', 'campus_id' => 1));
        foreach (array('inscription', 'payement', 'note', 'scolarite', 'classe', 'bourses', 'frais', 'formation_sessions') as $table) {
            DB::statement('CREATE TEMP TABLE '.$table.' ON COMMIT DROP AS SELECT * FROM public.'.$table.' WITH NO DATA');
        }
        DB::statement('CREATE TEMP SEQUENCE test_october_session_id START 50');
        DB::statement("ALTER TABLE formation_sessions ALTER COLUMN id SET DEFAULT nextval('test_october_session_id')");
        DB::statement('CREATE TEMP TABLE cef_october_2026_assignment_backup (table_name varchar(30), record_id integer, previous_session integer, assigned_session integer NOT NULL, PRIMARY KEY (table_name, record_id)) ON COMMIT DROP');
        DB::table('classe')->insert(array('id' => 20, 'id_niveau' => 10, 'nom' => 'Specialite'));
        DB::table('scolarite')->insert(array('id' => 100, 'total' => 1000, 'inscription' => 100));
        DB::table('frais')->insert(array('id' => 7, 'nom' => 'Examen', 'montant' => 200));
        DB::table('inscription')->insert(array('id' => 1, 'id_eleve' => 101, 'id_classe' => 20, 'id_scolarite' => 100,
            'annee_scolaire' => '2026-2027', 'id_campus' => 1, 'date_inscription' => '2026-07-01', 'id_formation_session' => 4));
    }
    public function tearDown() {
        session()->forget('formation_session_id');
        DB::rollBack();
        DB::disconnect();
        putenv('CEF_OCTOBER2026_CUTOFF');
        parent::tearDown();
    }
    private function payment($id, $amount, $type = 0, $overrides = array()) {
        DB::table('payement')->insert(array_merge(array('id' => $id, 'id_eleve' => 101, 'id_inscription' => 1,
            'annee_scolaire' => '2026-2027', 'id_campus' => 1, 'id_formation_session' => 4,
            'montant' => $amount, 'type' => $type), $overrides));
    }
    private function balance($id) {
        return ReceiptBalance::calculate(DB::table('payement')->where('id', $id)->first(),
            gesecole\inscription::find(1), 'id_campus = ?', 1);
    }
    public function testTuitionIncludesLinkedAndUnlinkedPaymentsButSeparatesFeesCampusYearAndSession() {
        $this->payment(1, 300);
        $this->payment(2, 100, 0, array('id_inscription' => 0, 'annee_scolaire' => '2026 - 2027'));
        $this->payment(3, 100, -1);
        $this->payment(4, 100, 7);
        $this->payment(5, 9000, 0, array('id_campus' => 2));
        $this->payment(6, 9000, 0, array('annee_scolaire' => '2025-2026'));
        $this->payment(7, 9000, 0, array('id_formation_session' => 5));
        $this->payment(8, 9000, 0, array('id_inscription' => 999));
        DB::table('bourses')->insert(array('id' => 1, 'id_eleve' => 101, 'id_campus' => 1, 'annee_scolaire' => '2026-2027', 'montant' => 200));
        $balance = $this->balance(1);
        $this->assertEquals(1000, $balance['total']);
        $this->assertEquals(400, $balance['solde']);
        $this->assertEquals(200, $balance['montant_bourse']);
        $this->assertEquals(400, $balance['reste']);
        $this->assertEquals(0, $balance['avance']);
        $registration = $this->balance(3);
        $this->assertEquals(100, $registration['total']);
        $this->assertEquals(0, $registration['reste']);
        $this->assertEquals(0, $registration['montant_bourse']);
        $otherFee = $this->balance(4);
        $this->assertEquals(200, $otherFee['total']);
        $this->assertEquals(100, $otherFee['reste']);
    }
    public function testPartialPaymentsOverpaymentsAndMissingOrZeroTariffs() {
        $this->payment(1, 50, 7);
        $this->assertEquals(150, $this->balance(1)['reste']);
        $this->payment(2, 175, 7);
        $balance = $this->balance(2);
        $this->assertEquals(0, $balance['reste']);
        $this->assertEquals(25, $balance['avance']);
        DB::table('frais')->where('id', 7)->update(array('montant' => 0));
        $this->assertEquals(0, $this->balance(2)['reste']);
        DB::table('frais')->delete();
        $this->assertNull($this->balance(2)['total']);
        $this->assertNull($this->balance(2)['reste']);
    }
    public function testMultipleRegistrationsDoNotDuplicateLegacyPaymentsOrAnnualScholarships() {
        DB::table('inscription')->insert(array('id' => 2, 'id_eleve' => 101, 'annee_scolaire' => '2026-2027', 'id_campus' => 1, 'id_formation_session' => 5));
        $this->payment(1, 100);
        $this->payment(2, 500, 0, array('id_inscription' => 0));
        DB::table('bourses')->insert(array('id' => 1, 'id_eleve' => 101, 'id_campus' => 1, 'annee_scolaire' => '2026-2027', 'montant' => 200));
        $balance = $this->balance(1);
        $this->assertEquals(100, $balance['solde']);
        $this->assertEquals(900, $balance['reste']);
        $this->assertEquals(0, $balance['montant_bourse']);
        $this->assertTrue($balance['bourse_a_verifier']);
    }
    public function testStudentStatusShowsTuitionRegistrationFeesAndGrantForOneRegistration() {
        DB::table('scolarite')->where('id', 100)->update(array('tranche1' => 400, 'tranche2' => 600));
        $this->payment(1, 300);
        $this->payment(2, 100, 0, array('id_inscription' => 0, 'annee_scolaire' => '2026 - 2027'));
        $this->payment(3, 100, -1);
        $this->payment(4, 50, 7);
        $this->payment(5, 9000, 0, array('id_campus' => 2));
        $this->payment(6, 9000, 0, array('id_formation_session' => 5));
        $this->payment(7, 9000, 0, array('id_inscription' => 999));
        DB::table('bourses')->insert(array('id' => 1, 'id_eleve' => 101, 'id_campus' => 1,
            'annee_scolaire' => '2026-2027', 'montant' => 200));
        $status = StudentFinancialStatus::calculate(gesecole\inscription::find(1), 'id_campus = ?', 1);
        $this->assertEquals(1300, $status['total_prevu']);
        $this->assertEquals(550, $status['total_paye']);
        $this->assertEquals(200, $status['total_bourse']);
        $this->assertEquals(550, $status['total_reste']);
        $this->assertEquals(400, $status['rows'][1]['paye']);
        $this->assertEquals(150, $status['rows'][2]['reste']);
        $this->assertEquals(400, $status['tranches'][0]['couvert']);
        $this->assertEquals(200, $status['tranches'][1]['couvert']);
    }
    public function testStudentStatusDoesNotAssignLegacyPaymentsOrGrantToTwoRegistrations() {
        DB::table('inscription')->insert(array('id' => 2, 'id_eleve' => 101, 'annee_scolaire' => '2026-2027',
            'id_campus' => 1, 'id_formation_session' => 5, 'id_scolarite' => 100));
        $this->payment(1, 100);
        $this->payment(2, 500, 0, array('id_inscription' => 0));
        DB::table('bourses')->insert(array('id' => 1, 'id_eleve' => 101, 'id_campus' => 1,
            'annee_scolaire' => '2026-2027', 'montant' => 200));
        $status = StudentFinancialStatus::calculate(gesecole\inscription::find(1), 'id_campus = ?', 1);
        $this->assertEquals(100, $status['rows'][1]['paye']);
        $this->assertEquals(0, $status['total_bourse']);
        $this->assertTrue($status['bourse_a_verifier']);
    }
    public function testHistoricalMigrationHasInclusiveDatesPreservesOtherYearsAndCanBeRolledBack() {
        foreach (array(array(2, '2026-11-15', '2026-2027'), array(3, '2026-06-30', '2026-2027'),
            array(4, '2026-11-16', '2026-2027'), array(5, '2026-08-01', '2025-2026')) as $row) {
            DB::table('inscription')->insert(array('id' => $row[0], 'id_eleve' => 100 + $row[0],
                'date_inscription' => $row[1], 'annee_scolaire' => $row[2], 'id_campus' => 2, 'id_classe' => 20));
        }
        $this->payment(1, 300);
        $this->payment(2, 100, 7, array('id_inscription' => 0));
        DB::table('note')->insert(array('id' => 1, 'id_eleve' => 101, 'annee_scolaire' => '2026-2027', 'id_campus' => 1,
            'id_classe' => 20, 'note' => 17, 'id_formation_session' => 4));
        $preview = October2026Assignments::preview();
        $this->assertEquals(3, $preview['inscriptions']);
        $this->assertEquals(1, $preview['autre_annee']);
        October2026Assignments::apply();
        $session = gesecole\FormationSession::where('nom', 'Octobre 2026')->first();
        $this->assertNotNull($session);
        $this->assertEquals($session->id, DB::table('inscription')->where('id', 1)->first()->id_formation_session);
        $this->assertEquals($session->id, DB::table('inscription')->where('id', 2)->first()->id_formation_session);
        foreach (array(3, 4, 5) as $id) { $this->assertNull(DB::table('inscription')->where('id', $id)->first()->id_formation_session); }
        $this->assertEquals('2025-2026', DB::table('inscription')->where('id', 5)->first()->annee_scolaire);
        $this->assertEquals(2, DB::table('payement')->where('id_formation_session', $session->id)->count());
        $this->assertEquals(400, DB::table('payement')->sum('montant'));
        $this->assertEquals(17, DB::table('note')->first()->note);
        $this->assertEquals($session->id, DB::table('note')->first()->id_formation_session);
        $backupCount = DB::table('cef_october_2026_assignment_backup')->count();
        October2026Assignments::apply();
        $this->assertEquals($backupCount, DB::table('cef_october_2026_assignment_backup')->count());
        $this->assertEquals(1, gesecole\FormationSession::count());
        October2026Assignments::rollback();
        $this->assertEquals(4, DB::table('inscription')->where('id', 1)->first()->id_formation_session);
        $this->assertNull(DB::table('inscription')->where('id', 2)->first()->id_formation_session);
        $this->assertEquals(4, DB::table('payement')->where('id', 1)->first()->id_formation_session);
    }
}
