"""MotorDiag Expert System FastAPI service."""

from __future__ import annotations

import hmac
import logging
import os
import time
from datetime import datetime, timezone

from dotenv import load_dotenv
from fastapi import Depends, FastAPI, Header, HTTPException, Request, status
from fastapi.encoders import jsonable_encoder
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse

from app.engine import ForwardChainingEngine
from app.schemas import InferRequest, InferResponse

load_dotenv()

LOG_LEVEL = os.getenv("LOG_LEVEL", "INFO").upper()
logging.basicConfig(
    level=getattr(logging, LOG_LEVEL, logging.INFO),
    format="%(asctime)s %(levelname)s [%(name)s] %(message)s",
)
logger = logging.getLogger("motordiag.expert_system")

engine = ForwardChainingEngine()

app = FastAPI(
    title="MotorDiag Expert System Service",
    description="Dedicated stateless Forward Chaining inference engine for MotorDiag.",
    version="1.0.0",
)


def get_expected_service_token() -> str:
    return os.getenv("SERVICE_TOKEN", "").strip()


def verify_internal_token(authorization: str | None = Header(default=None)) -> None:
    expected = get_expected_service_token()
    if not expected:
        logger.error("SERVICE_TOKEN is not configured on expert-system service.")
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail={
                "code": "SERVICE_MISCONFIGURED",
                "message": "Internal service token is not configured.",
            },
        )

    if not authorization or not authorization.startswith("Bearer "):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "code": "UNAUTHENTICATED",
                "message": "Missing or malformed internal authorization token.",
            },
        )

    provided = authorization[len("Bearer ") :].strip()
    if not hmac.compare_digest(provided, expected):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "code": "UNAUTHENTICATED",
                "message": "Invalid internal service token.",
            },
        )


@app.exception_handler(RequestValidationError)
async def validation_exception_handler(
    request: Request, exc: RequestValidationError
) -> JSONResponse:
    logger.warning("Validation error on %s: %d issue(s)", request.url.path, len(exc.errors()))
    sanitized_errors = [
        {
            "loc": err.get("loc"),
            "msg": err.get("msg"),
            "type": err.get("type"),
        }
        for err in exc.errors()
    ]
    return JSONResponse(
        status_code=422,
        content=jsonable_encoder(
            {
                "success": False,
                "code": "VALIDATION_ERROR",
                "message": "Payload inferensi tidak sesuai schema.",
                "errors": sanitized_errors,
            }
        ),
    )


@app.get("/health")
def health_check() -> dict:
    """Internal health check endpoint for Laravel & operations monitoring."""
    return {
        "status": "ok",
        "service": "motordiag-expert-system",
        "engine": "forward-chaining",
        "timestamp": datetime.now(timezone.utc).isoformat(),
    }


@app.post(
    "/infer",
    response_model=InferResponse,
    dependencies=[Depends(verify_internal_token)],
)
def infer(payload: InferRequest) -> InferResponse:
    """Run deterministic Forward Chaining over provided facts and active rules."""
    started = time.perf_counter()
    result = engine.infer(
        request_id=payload.request_id,
        answers=payload.answers,
        rules=payload.rules,
    )
    duration_ms = round((time.perf_counter() - started) * 1000, 2)

    logger.info(
        "Inference completed request_id=%s rules=%d matched_rules=%d damages=%d duration_ms=%.2f",
        payload.request_id,
        len(payload.rules),
        len(result.matched_rules),
        len(result.damage_codes),
        duration_ms,
    )
    return result
