"""Routes inherit the dashboard's owner authentication and request-origin gates."""
import asyncio
import importlib.util
from pathlib import Path
import re

from fastapi import APIRouter, HTTPException, Request

source = Path(__file__).resolve().parents[2] / 'client.py'
spec = importlib.util.spec_from_file_location('_servernet_araz_socket_client', source)
client = importlib.util.module_from_spec(spec)
spec.loader.exec_module(client)
router = APIRouter()


async def forward(method, path, body=None):
    try:
        return await asyncio.to_thread(client.request, method, path, body)
    except ValueError as error:
        raise HTTPException(400, detail=str(error)[:160]) from None
    except Exception:
        raise HTTPException(503, detail='Araz operations service is unavailable.') from None


@router.get('/summary')
async def summary():
    return await forward('GET', '/summary')


@router.get('/jobs/{job_id}')
async def job(job_id: str):
    if not re.fullmatch(r'[a-f0-9]{32}', job_id):
        raise HTTPException(400, detail='Invalid job identifier.')
    return await forward('GET', '/jobs/' + job_id)


async def read_bounded(request, maximum):
    size = 0
    chunks = []
    async for chunk in request.stream():
        size += len(chunk)
        if size > maximum:
            raise HTTPException(413, detail='File or request is too large.')
        chunks.append(chunk)
    import json
    try:
        value = json.loads(b''.join(chunks))
        if not isinstance(value, dict):
            raise ValueError()
        return value
    except (ValueError, UnicodeError):
        raise HTTPException(400, detail='Invalid JSON request.') from None


@router.post('/jobs')
async def run_job(request: Request):
    return await forward('POST', '/jobs', await read_bounded(request, 32000))


@router.post('/uploads')
async def upload(request: Request):
    return await forward('POST', '/uploads', await read_bounded(request, 15 * 1024 * 1024))
