<?php
use gesecole\Action;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IshDisciplineActionsTest extends TestCase {
    public function createApplication() {
        global $crypt;
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
        return $app;
    }
    public function setUp() {
        parent::setUp();
        DB::beginTransaction();
        session(array('year' => '2026-2027', 'campus_id' => 1));
        session()->forget('formation_session_id');
        foreach (array('actions', 'access_role_user', 'access_role_actions', 'discipline__new__etds') as $table) {
            DB::statement('CREATE TEMP TABLE '.$table.' ON COMMIT DROP AS SELECT * FROM public.'.$table.' WITH NO DATA');
        }
        DB::statement('CREATE TEMP SEQUENCE test_discipline_action_id');
        DB::statement("ALTER TABLE discipline__new__etds ALTER COLUMN id SET DEFAULT nextval('test_discipline_action_id')");
        $user = new gesecole\User(); $user->id = 999001; Auth::setUser($user);
    }
    public function tearDown() {
        DB::rollBack(); DB::disconnect(); parent::tearDown();
    }
    private function grant($permission) {
        DB::table('actions')->insert(array('id_user' => 999001, 'action_name' => $permission));
    }
    private function request($presence) {
        return Request::create('/eleves/appel/store', 'POST', array('presence' => $presence,
            'date_discipline' => '2026-11-20', 'id_jour' => 1, 'id_classe' => 20,
            'id_cycle' => 2, 'id_niveau' => 10, 'id_n_niveau' => 30));
    }
    public function testSpecificRightsAreIndependentAndLegacyRightsStillWork() {
        $this->grant(Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE);
        $user = Auth::user();
        $this->assertTrue($user->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE));
        $this->assertFalse($user->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_UPDATE));
        $this->assertFalse($user->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_REPORT));
        DB::table('actions')->delete();
        $this->grant(Action::ACTION_STUDENT_DISCIPLINE);
        $this->assertTrue($user->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_REPORT));
        $this->assertFalse($user->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE));
        $this->grant(Action::ACTION_STUDENT_DISCIPLINE_CU);
        $this->assertTrue($user->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE));
        $this->assertTrue($user->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_UPDATE));
    }
    public function testRolePermissionsAndLegacyRoleCompatibility() {
        DB::table('access_role_user')->insert(array('id_user' => 999001, 'id_access_role' => 50));
        DB::table('access_role_actions')->insert(array('id_access_role' => 50, 'action_name' => Action::ACTION_STUDENT_DISCIPLINE_ETD_REPORT));
        $this->assertTrue(Auth::user()->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_REPORT));
        $this->assertFalse(Auth::user()->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_UPDATE));
        DB::table('access_role_actions')->delete();
        DB::table('access_role_actions')->insert(array('id_access_role' => 50, 'action_name' => Action::ACTION_STUDENT_DISCIPLINE_CU));
        $this->assertTrue(Auth::user()->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE));
        $this->assertTrue(Auth::user()->canDoAction(Action::ACTION_STUDENT_DISCIPLINE_ETD_UPDATE));
    }
    public function testCreateRightCannotModifyAnExistingRollCall() {
        $this->grant(Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE);
        $controller = new gesecole\Http\Controllers\eleves\disciplineControlleretd();
        $this->assertEquals(302, $controller->storePresence($this->request(array(101 => array(1 => 1))))->getStatusCode());
        $this->assertEquals(1, DB::table('discipline__new__etds')->count());
        try { $controller->storePresence($this->request(array(101 => array(1 => 0)))); $this->fail('Create permission modified an existing roll call'); }
        catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertEquals(403, $e->getStatusCode()); }
        $this->assertEquals(1, DB::table('discipline__new__etds')->first()->statuts_discipline);
    }
    public function testUpdateRightDoesNotCreateRecordsAndDeniedMixedBatchLeavesExistingRecordsUnchanged() {
        $this->grant(Action::ACTION_STUDENT_DISCIPLINE_ETD_UPDATE);
        DB::table('discipline__new__etds')->insert(array('id' => 10, 'id_eleve' => 101, 'id_horaire' => 1,
            'date_discipline' => '2026-11-20', 'statuts_discipline' => 1));
        $controller = new gesecole\Http\Controllers\eleves\disciplineControlleretd();
        try { $controller->storePresence($this->request(array(101 => array(1 => 0), 102 => array(1 => 0)))); $this->fail('Update permission created a new record'); }
        catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertEquals(403, $e->getStatusCode()); }
        $this->assertEquals(1, DB::table('discipline__new__etds')->count());
        $this->assertEquals(1, DB::table('discipline__new__etds')->first()->statuts_discipline);
        $controller->storePresence($this->request(array(101 => array(1 => 0))));
        $this->assertEquals(0, DB::table('discipline__new__etds')->first()->statuts_discipline);
    }
    public function testReportOnlyPermissionCannotSaveRollCalls() {
        $this->grant(Action::ACTION_STUDENT_DISCIPLINE_ETD_REPORT);
        $controller = new gesecole\Http\Controllers\eleves\disciplineControlleretd();
        try { $controller->storePresence($this->request(array(101 => array(1 => 0)))); $this->fail('Report permission saved a roll call'); }
        catch (Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertEquals(403, $e->getStatusCode()); }
        $this->assertEquals(0, DB::table('discipline__new__etds')->count());
    }
    public function testRoutesProtectRollCallsAndEveryReportEndpointWithTheirOwnPermissions() {
        $routes = Route::getRoutes();
        $reportCount = 0; $writeCount = 0;
        foreach ($routes as $route) {
            $action = $route->getAction();
            if (empty($action['uses']) || !is_string($action['uses']) || strpos($action['uses'], 'disciplineControlleretd@') === false) { continue; }
            $uri = $route->getPath();
            if (strpos($uri, 'discipline_etat') !== false || strpos($uri, 'eleves/etat') !== false) {
                $this->assertEquals(Action::ACTION_STUDENT_DISCIPLINE_ETD_REPORT, $action['action']); $reportCount++;
            } elseif (strpos($uri, 'eleves/appel') !== false) {
                $this->assertEquals(array(Action::ACTION_STUDENT_DISCIPLINE_ETD_CREATE, Action::ACTION_STUDENT_DISCIPLINE_ETD_UPDATE), $action['action']); $writeCount++;
            }
        }
        $this->assertGreaterThanOrEqual(8, $reportCount);
        $this->assertGreaterThanOrEqual(8, $writeCount);
    }
}
