"""Unit tests for ForwardChainingEngine covering all mandatory Phase 6 scenarios."""

from app.engine import ForwardChainingEngine
from app.schemas import RuleCondition, RuleInput


def _make_rule(
    rule_code: str,
    damage_code: str,
    conditions: list[tuple[str, str]],
    priority: int = 100,
    is_active: bool = True,
    approval_status: str = "approved",
) -> RuleInput:
    return RuleInput(
        rule_code=rule_code,
        damage_code=damage_code,
        priority=priority,
        is_active=is_active,
        approval_status=approval_status,
        conditions=[
            RuleCondition(symptom_code=code, expected_answer=expected)
            for code, expected in conditions
        ],
    )


def test_all_conditions_satisfied_matches_rule():
    engine = ForwardChainingEngine()
    rules = [_make_rule("R001", "K001", [("G001", "yes"), ("G002", "yes"), ("G003", "no")])]
    res = engine.infer("req-1", {"G001": "yes", "G002": "yes", "G003": "no"}, rules)

    assert res.success is True
    assert res.matched is True
    assert res.damage_codes == ["K001"]
    assert len(res.matched_rules) == 1
    assert res.matched_rules[0].rule_code == "R001"
    assert res.matched_rules[0].matched_symptoms == ["G001", "G002", "G003"]


def test_one_condition_not_satisfied_no_match():
    engine = ForwardChainingEngine()
    rules = [_make_rule("R001", "K001", [("G001", "yes"), ("G002", "yes")])]
    res = engine.infer("req-2", {"G001": "yes", "G002": "no"}, rules)

    assert res.matched is False
    assert res.matched_rules == []
    assert res.damage_codes == []


def test_unknown_answer_prevents_match():
    engine = ForwardChainingEngine()
    rules = [_make_rule("R001", "K001", [("G001", "yes"), ("G002", "no")])]
    res = engine.infer("req-3", {"G001": "yes", "G002": "unknown"}, rules)

    assert res.matched is False
    assert res.matched_rules == []


def test_empty_answers_returns_no_match():
    engine = ForwardChainingEngine()
    rules = [_make_rule("R001", "K001", [("G001", "no")])]
    res = engine.infer("req-4", {}, rules)

    assert res.matched is False
    assert res.matched_rules == []


def test_multiple_rules_matched_sorted_by_priority():
    engine = ForwardChainingEngine()
    rules = [
        _make_rule("R002", "K002", [("G004", "yes")], priority=50),
        _make_rule("R001", "K001", [("G001", "yes")], priority=10),
    ]
    res = engine.infer("req-5", {"G001": "yes", "G004": "yes"}, rules)

    assert res.matched is True
    assert [r.rule_code for r in res.matched_rules] == ["R001", "R002"]
    assert res.damage_codes == ["K001", "K002"]


def test_multiple_rules_same_damage_deduplicates_damage_codes_and_keeps_rules():
    engine = ForwardChainingEngine()
    rules = [
        _make_rule("R003A", "K003", [("G006", "yes")], priority=5),
        _make_rule("R003B", "K003", [("G007", "yes")], priority=6),
    ]
    res = engine.infer("req-6", {"G006": "yes", "G007": "yes"}, rules)

    assert res.matched is True
    assert len(res.matched_rules) == 2
    assert res.damage_codes == ["K003"]


def test_inactive_and_unapproved_rules_ignored():
    engine = ForwardChainingEngine()
    rules = [
        _make_rule("R001", "K001", [("G001", "yes")], is_active=False),
        _make_rule("R002", "K002", [("G001", "yes")], approval_status="draft"),
    ]
    res = engine.infer("req-7", {"G001": "yes"}, rules)

    assert res.matched is False
    assert res.matched_rules == []
