"""Pydantic v2 schemas for MotorDiag Python Expert System Service."""

from __future__ import annotations

import re
from typing import Literal

from pydantic import BaseModel, ConfigDict, Field, field_validator

CODE_PATTERN = re.compile(r"^[A-Za-z0-9_-]{2,20}$")

AnswerValue = Literal["yes", "no", "unknown"]
ExpectedAnswer = Literal["yes", "no"]


class RuleCondition(BaseModel):
    model_config = ConfigDict(extra="forbid")

    symptom_code: str = Field(..., min_length=2, max_length=20)
    expected_answer: ExpectedAnswer

    @field_validator("symptom_code")
    @classmethod
    def validate_symptom_code(cls, value: str) -> str:
        code = value.strip().upper()
        if not CODE_PATTERN.match(code):
            raise ValueError(f"Invalid symptom_code format: {value!r}")
        return code


class RuleInput(BaseModel):
    model_config = ConfigDict(extra="forbid")

    rule_code: str = Field(..., min_length=2, max_length=20)
    damage_code: str = Field(..., min_length=2, max_length=20)
    priority: int = Field(default=100, ge=1, le=9999)
    is_active: bool = Field(default=True)
    approval_status: str = Field(default="approved")
    conditions: list[RuleCondition] = Field(..., min_length=1)

    @field_validator("rule_code", "damage_code")
    @classmethod
    def validate_code(cls, value: str) -> str:
        code = value.strip().upper()
        if not CODE_PATTERN.match(code):
            raise ValueError(f"Invalid code format: {value!r}")
        return code


class InferRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    request_id: str = Field(..., min_length=1, max_length=100)
    answers: dict[str, AnswerValue] = Field(default_factory=dict)
    rules: list[RuleInput] = Field(default_factory=list)

    @field_validator("answers")
    @classmethod
    def validate_answer_keys(cls, value: dict[str, AnswerValue]) -> dict[str, AnswerValue]:
        normalized: dict[str, AnswerValue] = {}
        for raw_code, answer in value.items():
            code = raw_code.strip().upper()
            if not CODE_PATTERN.match(code):
                raise ValueError(f"Invalid symptom code in answers: {raw_code!r}")
            normalized[code] = answer
        return normalized


class MatchedCondition(BaseModel):
    symptom_code: str
    expected_answer: ExpectedAnswer
    actual_answer: AnswerValue


class MatchedRuleResult(BaseModel):
    rule_code: str
    damage_code: str
    priority: int
    matched_symptoms: list[str]
    matched_conditions: list[MatchedCondition]
    explanation: str


class InferResponse(BaseModel):
    success: bool = True
    request_id: str
    matched: bool
    matched_rules: list[MatchedRuleResult]
    damage_codes: list[str]
    matched_conditions: list[MatchedCondition]
    explanation: str
