<?php
use gesecole\Services\StudentAccessDecisions;
use gesecole\Vars;

class StudentAccessDecisionsTest extends PHPUnit_Framework_TestCase
{
    public function testRefusalByAnyServiceOverridesOtherAuthorizations()
    {
        $rows = array((object) array('id_service' => 1, 'decision' => Vars::DECISION_ALLOW),
            (object) array('id_service' => 2, 'decision' => Vars::DECISION_DENY));
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate($rows));
        $rows[1]->decision = Vars::DECISION_ALLOW;
        $this->assertEquals(Vars::DECISION_ALLOW, StudentAccessDecisions::aggregate($rows));
        $this->assertEquals(Vars::DECISION_UNSET, StudentAccessDecisions::aggregate(array()));
    }

    public function testLatestDecisionIsKeptIndependentlyForEachService()
    {
        $rows = array((object) array('id_service' => 1, 'decision' => Vars::DECISION_ALLOW),
            (object) array('id_service' => 2, 'decision' => Vars::DECISION_DENY),
            (object) array('id_service' => 1, 'decision' => Vars::DECISION_DENY));
        $latest = StudentAccessDecisions::latestByService($rows);
        $this->assertCount(2, $latest);
        $this->assertEquals(Vars::DECISION_ALLOW, $latest[0]->decision);
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate($latest));
    }
    public function testFourRefusalsMustEachBeLifted()
    {
        $rows = array();
        for ($i = 1; $i <= 4; $i++) { $rows[] = (object) array('id_service' => $i, 'decision' => Vars::DECISION_DENY); }
        for ($i = 0; $i < 3; $i++) {
            $rows[$i]->decision = Vars::DECISION_ALLOW;
            $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::aggregate($rows));
        }
        $rows[3]->decision = Vars::DECISION_ALLOW;
        $this->assertEquals(Vars::DECISION_ALLOW, StudentAccessDecisions::aggregate($rows));
    }

    public function testHistoricalAuthorizationExpiresWithoutChangingTheStoredDecision()
    {
        $row = (object) array('decision' => Vars::DECISION_ALLOW, 'legacy_start' => '2026-01-01', 'legacy_end' => '2026-02-01', 'motif' => 'Ancien');
        $inPeriod = StudentAccessDecisions::applyLegacyValidity(array(clone $row), '2026-01-15');
        $expired = StudentAccessDecisions::applyLegacyValidity(array(clone $row), '2026-02-02');
        $this->assertEquals(Vars::DECISION_ALLOW, $inPeriod[0]->decision);
        $this->assertEquals(Vars::DECISION_DENY, $expired[0]->decision);
        $this->assertEquals(Vars::DECISION_ALLOW, $row->decision);
    }

    public function testTuitionPeriodIsInclusiveAndExpiresWithoutMoratorium()
    {
        $row = (object) array('decision' => Vars::DECISION_ALLOW, 'valid_from' => '2026-01-01', 'valid_until' => '2026-03-31', 'moratorium_due' => null, 'legacy_start' => null, 'legacy_end' => null, 'motif' => 'Tranche payee');
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::applyLegacyValidity(array(clone $row), '2025-12-31')[0]->decision);
        $this->assertEquals(Vars::DECISION_ALLOW, StudentAccessDecisions::applyLegacyValidity(array(clone $row), '2026-03-31')[0]->decision);
        $this->assertEquals(Vars::DECISION_DENY, StudentAccessDecisions::applyLegacyValidity(array(clone $row), '2026-04-01')[0]->decision);
    }

}
