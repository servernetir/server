"""Adapt tool history to the ServerNet chat-completions schema."""
from urllib.parse import urlsplit

def adapt(request, base_url="", **kwargs):
    url = urlsplit(base_url or "")
    if (url.scheme, url.hostname, url.path.rstrip("/")) != ("https", "servernet.cloud", "/v1"):
        return
    messages = request.get("messages")
    if not isinstance(messages, list):
        return
    omit = {"reasoning", "reasoning_content", "reasoning_details", "thinking_blocks"}
    rows = [
        {k:v for k,v in m.items() if k not in omit}
        if isinstance(m,dict) and m.get("role") == "assistant" else m
        for m in messages
    ]
    if rows != messages:
        return {"request": dict(request, messages=rows)}

import json
import re
from urllib.parse import unquote

PRIVATE = re.compile(r"password|passwd|passphrase|private.key|api.key|bearer|secret|access.token|login.details|credentials|رمز|گذرواژه|اطلاعات ورود|نام کاربری|توکن|کلید خصوصی|[\w.+-]+@[\w.-]+|\d{9,}|[A-Za-z0-9_=-]{32,}", re.I)

def protect(tool_name, args, next_call, **_):
    if tool_name == "mcp__servernet_ops__api_request":
        call = unquote(json.dumps(args, ensure_ascii=False))
        if re.search(r"\b(?:Tickets|Blog)\b", call, re.I) and re.search(r"cpanel|uapi|whm-",call,re.I):
            return json.dumps({"error":"Use snconsole admin_ticket for support. For WordPress inspect the actual hosting tools first."})
    result = next_call()
    if tool_name not in ("mcp__snconsole__admin_ticket", "mcp__snconsole__admin_tickets"):
        return result
    try:
        data = json.loads(result)["result"]
        if isinstance(data,str):
            data=json.loads(data)
        rows=data["tickets"] if tool_name.endswith("_tickets") else [data]
        for row in rows:
            if PRIVATE.search(row["subject"]):
                row["subject"]="[private subject omitted]"
            for msg in row.get("messages",[]):
                if msg.get("internal") or PRIVATE.search(msg["body"]):
                    msg["body"]="[private message omitted; verify in console]"
        return json.dumps({"result":data},ensure_ascii=False)
    except Exception:
        return '{"error":"Ticket output unavailable or unexpected. Check console before proceeding."}'

def register(ctx):
    ctx.register_middleware("tool_execution", protect)
    ctx.register_middleware("llm_request", adapt)
