"""Rule condition evaluation logic for Forward Chaining (AND semantics, strict unknown handling)."""

from __future__ import annotations

from app.schemas import AnswerValue, MatchedCondition, RuleCondition, RuleInput


def get_actual_answer(answers: dict[str, AnswerValue], symptom_code: str) -> AnswerValue:
    """Return recorded answer or 'unknown' when absent. Missing facts are NEVER treated as 'no'."""
    return answers.get(symptom_code.strip().upper(), "unknown")


def evaluate_condition(
    condition: RuleCondition,
    answers: dict[str, AnswerValue],
) -> tuple[bool, AnswerValue]:
    """Evaluate a single IF condition. 'unknown' never satisfies 'yes' or 'no'."""
    actual = get_actual_answer(answers, condition.symptom_code)
    if actual == "unknown":
        return False, actual
    return actual == condition.expected_answer, actual


def evaluate_rule(
    rule: RuleInput,
    answers: dict[str, AnswerValue],
) -> list[MatchedCondition] | None:
    """
    Evaluate all AND conditions for a rule.
    Returns matched conditions list when rule is eligible and ALL conditions hold, else None.
    """
    if not rule.is_active:
        return None
    if rule.approval_status.lower() != "approved":
        return None
    if not rule.conditions:
        return None

    matched_conditions: list[MatchedCondition] = []
    for condition in rule.conditions:
        is_satisfied, actual = evaluate_condition(condition, answers)
        if not is_satisfied:
            return None
        matched_conditions.append(
            MatchedCondition(
                symptom_code=condition.symptom_code,
                expected_answer=condition.expected_answer,
                actual_answer=actual,
            )
        )

    return matched_conditions
