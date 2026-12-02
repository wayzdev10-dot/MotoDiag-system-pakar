"""API contract, authentication, and validation tests for FastAPI Expert System."""

import os

from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def _auth_headers(token: str | None = None) -> dict[str, str]:
    tok = token if token is not None else os.getenv("SERVICE_TOKEN", "")
    return {"Authorization": f"Bearer {tok}"}


def test_infer_requires_valid_internal_bearer_token():
    payload = {"request_id": "auth-1", "answers": {}, "rules": []}

    no_auth = client.post("/infer", json=payload)
    assert no_auth.status_code == 401

    wrong_auth = client.post("/infer", json=payload, headers=_auth_headers("wrong-token"))
    assert wrong_auth.status_code == 401


def test_infer_succeeds_with_valid_token_and_returns_structured_response():
    payload = {
        "request_id": "diag-001",
        "answers": {"G001": "yes", "G002": "yes", "G003": "unknown"},
        "rules": [
            {
                "rule_code": "R001",
                "damage_code": "K001",
                "priority": 10,
                "conditions": [
                    {"symptom_code": "G001", "expected_answer": "yes"},
                    {"symptom_code": "G002", "expected_answer": "yes"},
                ],
            }
        ],
    }

    response = client.post("/infer", json=payload, headers=_auth_headers())
    assert response.status_code == 200
    body = response.json()
    assert body["success"] is True
    assert body["request_id"] == "diag-001"
    assert body["matched"] is True
    assert body["damage_codes"] == ["K001"]
    assert body["matched_rules"][0]["rule_code"] == "R001"
    assert body["matched_rules"][0]["matched_symptoms"] == ["G001", "G002"]
    assert len(body["matched_conditions"]) == 2
    assert "explanation" in body and body["explanation"]


def test_infer_rejects_rule_without_conditions():
    payload = {
        "request_id": "bad-rule-1",
        "answers": {"G001": "yes"},
        "rules": [
            {
                "rule_code": "R001",
                "damage_code": "K001",
                "conditions": [],
            }
        ],
    }

    response = client.post("/infer", json=payload, headers=_auth_headers())
    assert response.status_code == 422
    assert response.json()["code"] == "VALIDATION_ERROR"


def test_infer_rejects_invalid_symptom_code_and_invalid_answer():
    bad_symptom = {
        "request_id": "bad-sym-1",
        "answers": {"INVALID CODE!!": "yes"},
        "rules": [],
    }
    res1 = client.post("/infer", json=bad_symptom, headers=_auth_headers())
    assert res1.status_code == 422

    bad_answer = {
        "request_id": "bad-ans-1",
        "answers": {"G001": "maybe"},
        "rules": [],
    }
    res2 = client.post("/infer", json=bad_answer, headers=_auth_headers())
    assert res2.status_code == 422


def test_infer_rejects_invalid_rule_structure():
    bad_rule = {
        "request_id": "bad-rule-2",
        "answers": {"G001": "yes"},
        "rules": [
            {
                "rule_code": "R001",
                "damage_code": "K001",
                "conditions": [{"symptom_code": "G001", "expected_answer": "unknown"}],
            }
        ],
    }
    response = client.post("/infer", json=bad_rule, headers=_auth_headers())
    assert response.status_code == 422
