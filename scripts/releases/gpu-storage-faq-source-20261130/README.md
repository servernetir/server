# GPU ephemeral-storage disclosure: three public dictionaries

Review-only exact source manifest. Scope is three replacements, fa/en/tr,
of the existing GPU language group. It changes no route, Blade view, storage
resource, billing state, locale rollout, timer, feature flag, or scheduler.
The live view already references these keys. The before digests were obtained
from read-only inspection and matched the pinned repository preimages; prepare
must check them again under the approved exclusive release process.

The immutable source commit is `8d09982d5d4f18f41f2a97aba7e14821cf6672bf`. No overlay, additional path,
activation, or deployment authority is included. A separately reviewed fixed
operator registration and owner signature are required for production install.

## Registered owner-operated release

The fixed registration in `scripts/web-release-executor/gpu_storage_faq_scope.py`
matches only this manifest, the same three replacement rows and the exact
source/manifest Git commits and byte digests. The transaction module checks
the same complete rows at prepare, install and rollback; no arbitrary locale,
translation group or other operation is admitted. No signature window or
authorization/locking rule is changed.

After independent registration CI and owner review, use the approved local
release workflow described in the owner web-release executor documentation.
From a trusted development checkout with the pinned commits in develop:

```bash
python3 -B scripts/web-release-executor/assemble.py /abs/private/capsule --release gpu-storage-faq-source-20261130
```

Only the reviewed operator, installed separately by the authorized release
operator, can prepare this data-only capsule on the host. Prepare is not an
install; the owner reviews the exact plan and signs its time-bound apply
approval on the owner's device. Never send the private signing key to the
host or application. The signed apply publishes only these three dictionaries;
it does not activate the seven-day timer or any additional locale. Follow the
existing separate, signed rollback procedure if acceptance fails.

Verify the FAQ and visible pre-order note at /gpu, /en/gpu and /tr/gpu after
installation. If a cached response remains, use only the approved scoped
activation plan; do not flush shared caches or modify unrelated templates.
