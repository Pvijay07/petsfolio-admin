#!/usr/bin/env python3
"""
Petsfolio BI Analyst — SQLGlot AST Validation Sidecar
Enforces strict MySQL AST validation, table/column whitelisting,
read-only execution guarantees, and safe LIMIT bounds before executing ad-hoc SQL.
"""

import sys
import json
import argparse
from typing import Dict, Any, List, Set
import sqlglot
from sqlglot import exp

# Whitelist of allowed read-only tables and views for BI analytical queries
ALLOWED_TABLES: Set[str] = {
    # Analytical Views
    "v_bookings_overview",
    "v_service_providers",
    "v_users",
    
    # Bookings & Operations
    "walking_service_bookings",
    "grooming_service_bookings",
    "training_service_bookings",
    "sitting_service_bookings",
    "boarding_service_bookings",
    "booking_addresses",
    "walking_tracking",
    "tracking_payment_releases",
    "support_tickets",
    "notification_logs",
    
    # Providers & Services
    "service_providers",
    "sp_services",
    "services",
    "packages",
    "service_states",
    "verification_questions",
    "tutorials",
    "sp_agreements",
    "sp_strikes",
    
    # Users & Customers
    "users",
    "user_addresses",
    "pets",
    "dog_breeds",
    "feedbacks",
    "memberships",
    "coupons",
    "referrals",
    
    # Finance & Wallets
    "transactions",
    "platform_wallet_histories",
    "sp_wallets",
    "client_wallets",
    "sp_service_wallet",
    "sp_withdrawal_wallet",
    "wallet_withdrawals",
    "refunds"
}

# Strictly forbidden schemas, tables, and sensitive columns
FORBIDDEN_SCHEMAS: Set[str] = {
    "mysql", "information_schema", "performance_schema", "sys"
}

FORBIDDEN_COLUMNS: Set[str] = {
    "password", "password_hash", "remember_token", "otp", "auth_token",
    "api_key", "secret", "device_token", "fcm_token"
}

def validate_and_sanitize_sql(sql: str, max_limit: int = 500, default_limit: int = 100) -> Dict[str, Any]:
    """
    Parses and asserts that the given SQL query conforms to strict analytical read-only safety rules.
    """
    if not sql or not sql.strip():
        return {
            "valid": False,
            "error": "Empty SQL query provided",
            "tables": [],
            "columns": []
        }

    try:
        parsed = sqlglot.parse_one(sql.strip(), read="mysql")
    except Exception as e:
        return {
            "valid": False,
            "error": f"SQL syntax parsing error: {str(e)}",
            "tables": [],
            "columns": []
        }

    # 1. Enforce SELECT statement only
    if not isinstance(parsed, exp.Select):
        return {
            "valid": False,
            "error": f"Security violation: Only SELECT queries are permitted (got {type(parsed).__name__})",
            "tables": [],
            "columns": []
        }

    # 2. Check for disallowed DDL/DML or schema modification expressions inside subqueries
    disallowed_types = (
        exp.Insert, exp.Update, exp.Delete, exp.Drop, exp.Alter,
        exp.Command, exp.Commit, exp.Rollback, exp.Create
    )
    for node in parsed.walk():
        if isinstance(node, disallowed_types):
            return {
                "valid": False,
                "error": f"Security violation: Forbidden operation detected: {type(node).__name__}",
                "tables": [],
                "columns": []
            }

    # 3. Extract and validate all referenced tables
    referenced_tables: List[str] = []
    for table_expr in parsed.find_all(exp.Table):
        t_name = (table_expr.name or "").lower()
        t_db = (table_expr.db or "").lower()

        if t_db in FORBIDDEN_SCHEMAS:
            return {
                "valid": False,
                "error": f"Security violation: Access to system schema '{t_db}' is forbidden",
                "tables": [],
                "columns": []
            }

        if t_name:
            referenced_tables.append(t_name)
            if t_name not in ALLOWED_TABLES:
                return {
                    "valid": False,
                    "error": f"Permission denied: Table '{t_name}' is not in the BI analytical whitelist",
                    "tables": referenced_tables,
                    "columns": []
                }

    # 4. Check for forbidden/sensitive columns
    referenced_columns: List[str] = []
    for col_expr in parsed.find_all(exp.Column):
        c_name = (col_expr.name or "").lower()
        if c_name:
            referenced_columns.append(c_name)
            if c_name in FORBIDDEN_COLUMNS:
                return {
                    "valid": False,
                    "error": f"Security violation: Access to sensitive column '{c_name}' is prohibited",
                    "tables": referenced_tables,
                    "columns": referenced_columns
                }

    # 5. Enforce safe LIMIT clause
    limit_expr = parsed.find(exp.Limit)
    if limit_expr is None:
        parsed = parsed.limit(default_limit)
    else:
        try:
            curr_limit = int(limit_expr.expression.this)
            if curr_limit > max_limit or curr_limit <= 0:
                parsed = parsed.limit(max_limit)
        except Exception:
            parsed = parsed.limit(default_limit)

    sanitized_sql = parsed.sql(dialect="mysql")

    return {
        "valid": True,
        "error": None,
        "sanitized_sql": sanitized_sql,
        "tables": sorted(list(set(referenced_tables))),
        "columns": sorted(list(set(referenced_columns))),
        "dialect": "mysql"
    }

# ── FastAPI Application Setup (For sidecar HTTP daemon) ──
try:
    from fastapi import FastAPI
    from pydantic import BaseModel

    app = FastAPI(title="Petsfolio BI SQLGlot AST Validator Sidecar", version="1.0.0")

    class SQLValidationRequest(BaseModel):
        sql: str
        max_limit: int = 500
        default_limit: int = 100

    class SQLValidationResponse(BaseModel):
        valid: bool
        error: str | None = None
        sanitized_sql: str | None = None
        tables: List[str] = []
        columns: List[str] = []
        dialect: str = "mysql"

    @app.post("/validate", response_model=SQLValidationResponse)
    def validate_sql_endpoint(req: SQLValidationRequest):
        res = validate_and_sanitize_sql(req.sql, req.max_limit, req.default_limit)
        return SQLValidationResponse(**res)

    @app.get("/health")
    def health_check():
        return {"status": "ok", "service": "bi_sqlglot_validator"}

except ImportError:
    app = None

# ── CLI Interface ──
if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Petsfolio BI SQLGlot AST Validator")
    parser.add_argument("--sql", type=str, help="SQL string to validate")
    parser.add_argument("--server", action="store_true", help="Run FastAPI server sidecar")
    parser.add_argument("--port", type=int, default=8085, help="Port for server")

    args = parser.parse_args()

    if args.server:
        if app is None:
            sys.stderr.write("FastAPI or uvicorn not installed\n")
            sys.exit(1)
        import uvicorn
        uvicorn.run(app, host="127.0.0.1", port=args.port)
    elif args.sql:
        result = validate_and_sanitize_sql(args.sql)
        print(json.dumps(result, indent=2))
    else:
        # Read from stdin
        input_data = sys.stdin.read().strip()
        if input_data:
            result = validate_and_sanitize_sql(input_data)
            print(json.dumps(result, indent=2))
        else:
            parser.print_help()

