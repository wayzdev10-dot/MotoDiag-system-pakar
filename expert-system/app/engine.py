"""Deterministic Forward Chaining Inference Engine for MotorDiag."""

from __future__ import annotations

from app.evaluator import evaluate_rule
from app.schemas import (
    AnswerValue,
    InferResponse,
    MatchedCondition,
    MatchedRuleResult,
    RuleInput,
)


class ForwardChainingEngine:
    """Stateless Forward Chaining engine operating purely on supplied facts and rules."""

    def infer(
        self,
        request_id: str,
        answers: dict[str, AnswerValue],
        rules: list[RuleInput],
    ) -> InferResponse:
        normalized_answers: dict[str, AnswerValue] = {
            k.strip().upper(): v for k, v in answers.items()
        }

        ordered_rules = sorted(rules, key=lambda r: (r.priority, r.rule_code))

        matched_rules: list[MatchedRuleResult] = []
        damage_codes: list[str] = []
        all_matched_conditions: list[MatchedCondition] = []
        seen_conditions: set[tuple[str, str]] = set()

        for rule in ordered_rules:
            rule_matches = evaluate_rule(rule, normalized_answers)
            if rule_matches is None:
                continue

            matched_symptoms = [cond.symptom_code for cond in rule_matches]
            cond_summary = " AND ".join(
                f"{cond.symptom_code}={cond.actual_answer}" for cond in rule_matches
            )
            rule_explanation = (
                f"Rule {rule.rule_code} terpenuhi karena semua kondisi cocok "
                f"({cond_summary}) -> indikasi {rule.damage_code}."
            )

            matched_rules.append(
                MatchedRuleResult(
                    rule_code=rule.rule_code,
                    damage_code=rule.damage_code,
                    priority=rule.priority,
                    matched_symptoms=matched_symptoms,
                    matched_conditions=rule_matches,
                    explanation=rule_explanation,
                )
            )

            if rule.damage_code not in damage_codes:
                damage_codes.append(rule.damage_code)

            for cond in rule_matches:
                key = (cond.symptom_code, cond.expected_answer)
                if key not in seen_conditions:
                    seen_conditions.add(key)
                    all_matched_conditions.append(cond)

        is_matched = len(matched_rules) > 0
        if is_matched:
            summary_explanation = (
                f"Ditemukan {len(matched_rules)} aturan yang cocok mengarah pada "
                f"{len(damage_codes)} kemungkinan kerusakan ({', '.join(damage_codes)})."
            )
        else:
            summary_explanation = (
                "Tidak ada aturan aktif dalam knowledge base yang seluruh kondisinya terpenuhi "
                "berdasarkan jawaban gejala yang diberikan."
            )

        return InferResponse(
            success=True,
            request_id=request_id,
            matched=is_matched,
            matched_rules=matched_rules,
            damage_codes=damage_codes,
            matched_conditions=all_matched_conditions,
            explanation=summary_explanation,
        )
