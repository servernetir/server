"""Verify actual bidirectional audio from an external host using the LiveKit Python SDK.

Supply an HTTPS URL for a temporary, source-restricted fixture on the pilot.
The fixture contains only short-lived grants for two distinct synthetic members
of one disposable room. Never point this client at a customer room.
"""
import argparse
import asyncio
import base64
import json
import logging
import math
import sys
import urllib.parse
import urllib.request
from array import array

from livekit import rtc

RATE = 48000
SAMPLES = RATE // 50
FREQUENCIES = (500, 950)  # Integral periods per 20 ms frame.


def load_grants(url):
    site = urllib.parse.urlsplit(url)
    if site.scheme != "https" or not site.hostname or site.username or site.password:
        raise ValueError("pilot HTTPS URL required")
    with urllib.request.urlopen(url, timeout=8) as response:
        if urllib.parse.urlsplit(response.geturl()).netloc != site.netloc:
            raise ValueError("unexpected fixture origin")
        data = json.loads(response.read(65536))
    grants = data.get("participants")
    if grants is None:
        grants = [{"endpoint": data["endpoint"], "token": value} for value in data["tokens"]]
    if len(grants) != 2 or grants[0]["token"] == grants[1]["token"]:
        raise ValueError("two unique participant grants required")
    for grant in grants:
        endpoint = urllib.parse.urlsplit(grant["endpoint"])
        if endpoint.scheme != "wss" or endpoint.netloc != site.netloc:
            raise ValueError("unexpected signalling origin")
    return grants


def tone(hz):
    return array("h", (round(7000 * math.sin(2 * math.pi * hz * k / RATE)) for k in range(SAMPLES)))


def amplitude(data, hz):
    # A single-bin DFT distinguishes the other participant's tone from silence or local echo.
    step = 2 * math.pi * hz / RATE
    cos = sum(v * math.cos(k * step) for k, v in enumerate(data))
    sin = sum(v * math.sin(k * step) for k, v in enumerate(data))
    return math.hypot(sin, cos) * 2 / len(data)


async def receive(track, index, detections):
    stream = rtc.AudioStream(track, sample_rate=RATE, num_channels=1, frame_size_ms=20)
    try:
        async for event in stream:
            samples = event.frame.data
            if len(samples) < SAMPLES:
                continue
            remote = amplitude(samples, FREQUENCIES[1 - index])
            if remote > 300 and remote > 3 * amplitude(samples, FREQUENCIES[index]):
                detections[index] += 1
                if detections[index] >= 12:
                    return
    finally:
        await stream.aclose()


def selected_transports(report):
    protocols = set()
    for stats in (report.publisher_stats, report.subscriber_stats):
        selected = {row.transport.transport.selected_candidate_pair_id for row in stats if row.HasField("transport")}
        remote = {row.candidate_pair.candidate_pair.remote_candidate_id for row in stats
                  if row.HasField("candidate_pair") and
                  (row.candidate_pair.rtc.id in selected or row.candidate_pair.candidate_pair.nominated)}
        protocols.update(str(row.remote_candidate.candidate.protocol) for row in stats
                         if row.HasField("remote_candidate") and row.remote_candidate.rtc.id in remote)
    return sorted(protocols)


async def probe(grants):
    rooms = [rtc.Room(), rtc.Room()]
    sources = [rtc.AudioSource(RATE, 1, queue_size_ms=100) for _ in rooms]
    tasks = []
    detected = [0, 0]
    def listen(index):
        def subscribed(track, publication, participant):
            if track.kind == rtc.TrackKind.KIND_AUDIO:
                tasks.append(asyncio.create_task(receive(track, index, detected)))
        return subscribed
    try:
        for index, (room, grant) in enumerate(zip(rooms, grants)):
            room.on("track_subscribed", listen(index))
            options = rtc.RoomOptions(connect_timeout=15)
            if grant.get("e2ee_key"):
                key = base64.b64decode(grant["e2ee_key"] + "===", altchars=b"-_")
                options.encryption = rtc.E2EEOptions(key_provider_options=rtc.KeyProviderOptions(shared_key=key))
            await room.connect(grant["endpoint"], grant["token"], options=options)
        identities = [room.local_participant.identity for room in rooms]
        if len(set(identities)) != 2:
            raise ValueError("expected two members")
        tracks = [rtc.LocalAudioTrack.create_audio_track("probe-mic", src) for src in sources]
        options = rtc.TrackPublishOptions(source=rtc.TrackSource.SOURCE_MICROPHONE)
        await asyncio.gather(*(room.local_participant.publish_track(track, options)
                               for room, track in zip(rooms, tracks)))
        frames = [rtc.AudioFrame(tone(freq).tobytes(), RATE, 1, SAMPLES) for freq in FREQUENCIES]
        for _ in range(600):
            await asyncio.gather(*(src.capture_frame(frame) for src, frame in zip(sources, frames)))
            if min(detected) >= 12:
                break
        if min(detected) < 12:
            raise RuntimeError("two-way audio missing")
        protocols = [selected_transports(await room.get_rtc_stats()) for room in rooms]
        print(json.dumps({"two_way_audio": True, "matched_frames": detected, "ice_protocols": protocols}))
    finally:
        for task in tasks:
            task.cancel()
        await asyncio.gather(*tasks, return_exceptions=True)
        await asyncio.gather(*(room.disconnect() for room in rooms), return_exceptions=True)
        await asyncio.gather(*(src.aclose() for src in sources), return_exceptions=True)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("fixture_url")
    args = parser.parse_args()
    logging.disable(logging.CRITICAL)
    try:
        asyncio.run(asyncio.wait_for(probe(load_grants(args.fixture_url)), timeout=70))
    except Exception as error:
        # SDK and HTTP exception messages can contain credentials. Emit only the class.
        print("audio_probe_failed=" + type(error).__name__, file=sys.stderr)
        sys.exit(1)
