<?php

use Illuminate\Support\Facades\DB;

class ClasseMatiereIdCodeMigrationTest extends TestCase
{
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
        DB::statement('CREATE TEMP TABLE classe_matiere (id integer PRIMARY KEY) ON COMMIT DROP');
        DB::table('classe_matiere')->insert(array('id' => 1));
        require_once __DIR__.'/../database/migrations/2026_12_08_000001_add_id_code_to_classe_matiere.php';
    }

    public function tearDown()
    {
        DB::rollBack();
        DB::disconnect();
        parent::tearDown();
    }

    public function testAddsNullableColumnWithoutLosingExistingRows()
    {
        $migration = new AddIdCodeToClasseMatiere();
        $migration->up();
        $row = DB::table('classe_matiere')->where('id', 1)->first();
        $this->assertNull($row->id_code);
        DB::table('classe_matiere')->where('id', 1)->update(array('id_code' => 17));
        $migration->up();
        $migration->down();
        $this->assertEquals(17, DB::table('classe_matiere')->where('id', 1)->first()->id_code);
    }

    public function testExistingColumnAndValuesArePreserved()
    {
        DB::statement('ALTER TABLE classe_matiere ADD COLUMN id_code integer');
        DB::table('classe_matiere')->where('id', 1)->update(array('id_code' => 42));
        $migration = new AddIdCodeToClasseMatiere();
        $migration->up();
        $migration->down();
        $this->assertEquals(42, DB::table('classe_matiere')->where('id', 1)->first()->id_code);
    }
}
