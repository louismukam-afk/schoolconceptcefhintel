<?php
use Illuminate\Database\Migrations\Migration;

class AssignJulyNovemberRegistrations extends Migration {
    public function up() { \gesecole\Services\October2026Assignments::apply(); }
    public function down() { \gesecole\Services\October2026Assignments::rollback(); }
}
