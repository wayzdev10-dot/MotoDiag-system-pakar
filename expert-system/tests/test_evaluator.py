"""Unit tests for rule evaluator (AND conditions, unknown handling, inactive/unapproved rules)."""

from app.evaluator import evaluate_condition, evaluate_rule, get_actual_answer
from app.schemas import RuleCondition, RuleInput


def test_missing_symptom_defaults_to_unknown_not_no():
    assert get_actual_answer({}, "G001") == "unknown"
    cond = RuleCondition(symptom_code="G001", expected_answer="no")
    matched, actual = evaluate_condition(cond, {})
    assert matched is False
    assert actual == "unknown"


def test_unknown_answer_never_satisfies_yes_or_no():
    answers = {"G001": "unknown"}
    for expected in ("yes", "no"):
        cond = RuleCondition(symptom_code="G001", expected_answer=expected)
        matched, actual = evaluate_condition(cond, answers)
        assert matched is False
        assert actual == "unknown"


def test_evaluate_rule_all_conditions_satisfied():
    rule = RuleInput(
        rule_code="R001",
        damage_code="K001",
        conditions=[
            RuleCondition(symptom_code="G001", expected_answer="yes"),
            RuleCondition(symptom_code="G002", expected_answer="no"),
        ],
    )
    result = evaluate_rule(rule, {"G001": "yes", "G002": "no"})
    assert result is not None
    assert len(result) == 2
    assert result[0].symptom_code == "G001"


def test_evaluate_rule_one_condition_mismatch_returns_none():
    rule = RuleInput(
        rule_code="R001",
        damage_code="K001",
        conditions=[
            RuleCondition(symptom_code="G001", expected_answer="yes"),
            RuleCondition(symptom_code="G002", expected_answer="yes"),
        ],
    )
    assert evaluate_rule(rule, {"G001": "yes", "G002": "no"}) is None


def test_evaluate_rule_inactive_or_unapproved_returns_none():
    conds = [RuleCondition(symptom_code="G001", expected_answer="yes")]
    inactive = RuleInput(rule_code="R002", damage_code="K002", is_active=False, conditions=conds)
    draft = RuleInput(rule_code="R003", damage_code="K002", approval_status="draft", conditions=conds)

    assert evaluate_rule(inactive, {"G001": "yes"}) is None
    assert evaluate_rule(draft, {"G001": "yes"}) is None
