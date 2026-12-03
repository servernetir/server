#!/usr/bin/env python3
"""One bounded, on-demand CPU task. Each invocation exits after its result."""
from __future__ import annotations

import argparse
import json
import os
from pathlib import Path
import sys
import subprocess
import tempfile


def load_manifest(runtime: Path) -> dict:
    return json.loads((runtime / 'models.lock.json').read_text())


def model_path(runtime: Path, label: str) -> Path:
    item = load_manifest(runtime)[label]
    path = runtime / 'models' / label
    marker = json.loads((path / 'source.json').read_text())
    if marker != item or path.is_symlink():
        raise ValueError('model_revision_mismatch')
    return path


def embed(runtime: Path, request: dict) -> dict:
    import torch
    from transformers import AutoModel, AutoTokenizer
    texts = request['texts']
    if not isinstance(texts, list) or not 1 <= len(texts) <= 8:
        raise ValueError('invalid_embedding_batch')
    if not all(isinstance(t, str) and 0 < len(t) <= 40000 for t in texts):
        raise ValueError('invalid_embedding_text')
    torch.set_num_threads(2)
    path = model_path(runtime, 'embedding')
    tokenizer = AutoTokenizer.from_pretrained(path, local_files_only=True, trust_remote_code=False)
    model = AutoModel.from_pretrained(path, local_files_only=True, trust_remote_code=False,
                                      torch_dtype=torch.float32, device_map='cpu').eval()
    vectors = []
    for text in texts:
        batch = tokenizer([text], padding=True, truncation=True, max_length=1024, return_tensors='pt')
        with torch.inference_mode():
            hidden = model(**batch).last_hidden_state
            indices = batch['attention_mask'].sum(dim=1) - 1
            vector = hidden[torch.arange(hidden.shape[0]), indices]
            vector = torch.nn.functional.normalize(vector, p=2, dim=1)
        vectors.append(vector[0].tolist())
    return {'vectors': vectors, 'model': load_manifest(runtime)['embedding'], 'max_tokens': 1024}


def transcribe(runtime: Path, request: dict) -> dict:
    import soundfile as sf
    import torch
    from transformers import AutoModelForMultimodalLM, AutoProcessor
    source = Path(request['path'])
    info = sf.info(source)
    if info.duration <= 0 or info.duration > 120 or info.channels > 2:
        raise ValueError('audio_duration_or_channels')
    language = request.get('language', 'fa')
    if language not in {'fa', 'tr', 'en', 'auto'}:
        raise ValueError('unsupported_audio_language')
    torch.set_num_threads(2)
    path = model_path(runtime, 'asr')
    processor = AutoProcessor.from_pretrained(path, local_files_only=True, trust_remote_code=False)
    model = AutoModelForMultimodalLM.from_pretrained(path, local_files_only=True, trust_remote_code=False,
                                                    torch_dtype=torch.float32, device_map='cpu').eval()
    hint = {} if language == 'auto' else {'language': language}
    inputs = processor.apply_transcription_request(audio=str(source), **hint).to(model.device, model.dtype)
    limit = min(768, max(64, int(info.duration * 16)))
    with torch.inference_mode():
        output = model.generate(**inputs, max_new_tokens=limit)
    generated = output[:, inputs['input_ids'].shape[1]:]
    parsed = processor.decode(generated[0], return_format='parsed')
    return {'text': parsed['transcription'], 'language': parsed.get('language'), 'language_hint': language,
            'duration_seconds': round(info.duration, 2), 'model': load_manifest(runtime)['asr'],
            'truncated': generated.shape[1] >= limit}


def full_page_ocr(source: Path) -> list[tuple[int, str]]:
    def extract(path):
        result = subprocess.run(['/usr/bin/tesseract', str(path), 'stdout', '-l', 'fas+eng+tur'],
                                capture_output=True, text=True, check=True, timeout=90)
        return result.stdout.strip()[:100000]
    if source.suffix.lower() in {'.png', '.jpg', '.jpeg'}:
        return [(1, extract(source))]
    if source.suffix.lower() != '.pdf':
        return []
    import pypdfium2 as pdfium
    pdf = pdfium.PdfDocument(str(source))
    if len(pdf) > 30:
        raise ValueError('document_page_limit')
    pages = []
    with tempfile.TemporaryDirectory(prefix='araz-ocr-') as directory:
        for i in range(len(pdf)):
            page = pdf[i]
            text_page = page.get_textpage()
            native = text_page.get_text_range().strip()
            text_page.close()
            if not native:
                if page.get_width() * page.get_height() * 4 > 40_000_000:
                    raise ValueError('page_pixel_limit')
                image = Path(directory) / f'page-{i + 1}.png'
                bitmap = page.render(scale=2)
                bitmap.to_pil().save(image)
                bitmap.close()
                pages.append((i + 1, extract(image)))
            page.close()
    pdf.close()
    return pages


def document(runtime: Path, request: dict) -> dict:
    from docling.document_converter import DocumentConverter, PdfFormatOption, ImageFormatOption
    from docling.datamodel.base_models import InputFormat
    from docling.datamodel.pipeline_options import PdfPipelineOptions, TesseractCliOcrOptions
    source = Path(request['path'])
    if source.stat().st_size > 10 * 1024 * 1024:
        raise ValueError('document_too_large')
    if source.suffix.lower() in {'.png', '.jpg', '.jpeg'}:
        from PIL import Image
        with Image.open(source) as image:
            if image.width * image.height > 40_000_000:
                raise ValueError('image_pixel_limit')
    options = PdfPipelineOptions(artifacts_path=str(runtime / 'docling-models'),
                                 enable_remote_services=False, do_ocr=True)
    options.ocr_options = TesseractCliOcrOptions(lang=['fas', 'eng', 'tur'],
                                               force_full_page_ocr=source.suffix.lower() in {'.png', '.jpg', '.jpeg'})
    options.document_timeout = 180
    options.layout_options.model_spec.revision = load_manifest(runtime)['layout']['revision']
    converter = DocumentConverter(allowed_formats=[InputFormat.PDF, InputFormat.DOCX, InputFormat.IMAGE,
                                                    InputFormat.MD, InputFormat.ASCIIDOC, InputFormat.CSV],
                                  format_options={InputFormat.PDF: PdfFormatOption(pipeline_options=options),
                                                  InputFormat.IMAGE: ImageFormatOption(pipeline_options=options)})
    result = converter.convert(source, max_num_pages=30, max_file_size=10 * 1024 * 1024)
    structured = result.document.export_to_markdown()
    ocr_pages = full_page_ocr(source)
    ocr_text = '\n\n'.join(f'Page {page}\n{text}' for page, text in ocr_pages if text)
    markdown = structured + ('\n\n## Full-page OCR\n\n' + ocr_text if ocr_text else '')
    return {'markdown': markdown[:100000], 'truncated': len(markdown) > 100000,
            'structured_markdown': structured[:100000], 'full_page_text': ocr_text[:100000],
            'pages': len(result.document.pages), 'tables': len(result.document.tables),
            'engine': 'Docling + Tesseract' if ocr_pages else 'Docling', 'ocr_languages': options.ocr_options.lang,
            'full_page_ocr': bool(ocr_pages), 'ocr_pages': [page for page, _ in ocr_pages]}


def transcribe_whisper(runtime: Path, request: dict) -> dict:
    import soundfile as sf
    from faster_whisper import WhisperModel
    source = Path(request['path'])
    info = sf.info(source)
    if not 0 < info.duration <= 120 or info.channels > 2:
        raise ValueError('audio_duration_or_channels')
    language = request.get('language', 'fa')
    if language not in {'fa', 'tr', 'en', 'auto'}:
        raise ValueError('unsupported_audio_language')
    model = WhisperModel(str(model_path(runtime, 'asr_whisper')), device='cpu', compute_type='int8',
                         cpu_threads=2, num_workers=1, local_files_only=True)
    segments, details = model.transcribe(str(source), language=None if language == 'auto' else language,
                                         beam_size=3, best_of=1, vad_filter=True,
                                         condition_on_previous_text=False)
    segments = [{'start': round(segment.start, 2), 'end': round(segment.end, 2), 'text': segment.text.strip()}
                for segment in segments]
    return {'text': ' '.join(s['text'] for s in segments), 'segments': segments,
            'language': details.language, 'language_hint': language, 'duration_seconds': round(info.duration, 2),
            'model': load_manifest(runtime)['asr_whisper'], 'engine': 'faster-whisper',
            'compute_type': 'int8', 'truncated': False, 'review_required': True}


def graph(runtime: Path, request: dict) -> dict:
    """Use Cognee's pinned graph engine for explicit source links, without an LLM."""
    import asyncio
    import hashlib
    import uuid
    os.environ['TELEMETRY_DISABLED'] = 'true'
    os.environ['ENABLE_BACKEND_ACCESS_CONTROL'] = 'false'
    generation = hashlib.sha256(json.dumps(request['graph'], sort_keys=True).encode()).hexdigest()[:16]
    directory = Path(request['directory']) / generation
    os.environ['SYSTEM_ROOT_DIRECTORY'] = str(directory)
    os.environ['DATA_ROOT_DIRECTORY'] = str(directory / 'data')
    os.environ['GRAPH_DATABASE_PROVIDER'] = 'ladybug'
    os.environ['GRAPH_DATABASE_SUBPROCESS_ENABLED'] = 'false'
    os.environ['KUZU_BUFFER_POOL_SIZE'] = str(128 * 1024 * 1024)
    os.environ['KUZU_MAX_DB_SIZE'] = str(1024 * 1024 * 1024)
    os.environ['KUZU_NUM_THREADS'] = '2'
    from cognee.infrastructure.databases.graph.get_graph_engine import get_graph_engine
    from cognee.infrastructure.engine import DataPoint

    class BrainSource(DataPoint):
        name: str
        source: str

    def node_id(source):
        return uuid.uuid5(uuid.NAMESPACE_URL, 'brain-source:' + source)

    async def build():
        engine = await get_graph_engine()
        nodes = request['graph']['nodes']
        edges = request['graph']['edges']
        known = {n['id'] for n in nodes}
        for edge in edges:
            if edge['target'] not in known:
                nodes.append({'id': edge['target'], 'label': edge['target']})
                known.add(edge['target'])
        await engine.add_nodes([BrainSource(id=node_id(n['id']), name=n['label'], source=n['id']) for n in nodes])
        await engine.add_edges([(str(node_id(e['source'])), str(node_id(e['target'])), 'references', {}) for e in edges])
        stored_nodes, stored_edges = await engine.get_graph_data()
        return {'engine': 'Cognee', 'nodes': len(stored_nodes), 'edges': len(stored_edges),
                'extraction': 'explicit_source_links', 'llm_calls': 0}

    return asyncio.run(build())


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('operation', choices=['embed', 'transcribe', 'transcribe_whisper', 'document', 'graph'])
    parser.add_argument('--runtime', type=Path, required=True)
    parser.add_argument('--request', type=Path, required=True)
    parser.add_argument('--result', type=Path, required=True)
    args = parser.parse_args()
    os.umask(0o077)
    os.environ.update({'DO_NOT_TRACK': '1', 'HF_HUB_OFFLINE': '1', 'HF_HUB_DISABLE_TELEMETRY': '1',
                       'TELEMETRY_DISABLED': 'true', 'OMP_NUM_THREADS': '2', 'MKL_NUM_THREADS': '2',
                       'TOKENIZERS_PARALLELISM': 'false'})
    request = json.loads(args.request.read_text())
    try:
        result = {'ok': True, 'result': globals()[args.operation](args.runtime, request)}
    except Exception as error:
        result = {'ok': False, 'error_type': type(error).__name__}
        args.result.write_text(json.dumps(result, ensure_ascii=False))
        raise
    args.result.write_text(json.dumps(result, ensure_ascii=False))


if __name__ == '__main__':
    main()
