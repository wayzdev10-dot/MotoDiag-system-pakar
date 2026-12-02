"""Phase 1 foundation health endpoint tests."""

from fastapi.testclient import TestClient

from app.main import app

client = TestClient(app)


def test_health_endpoint_returns_ok():
    response = client.get("/health")
    assert response.status_code == 200
    body = response.json()
    assert body["status"] == "ok"
    assert body["service"] == "motordiag-expert-system"
    assert body["engine"] == "forward-chaining"
    assert "timestamp" in body
