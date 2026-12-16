"""Validate complete coverage and reject changes to the ComfyUI release."""
from pathlib import Path
import unittest

from bundle import ReleaseError, profile, validate_metadata, validate_scope
from gpu_comfy_full_scope import RELEASE
from transaction import validate_transaction_scope


class GpuComfyFullTest(unittest.TestCase):
    def test_exact_workspace_files(self):
        root = Path(__file__).resolve().parents[1] / 'releases' / RELEASE
        config = profile(RELEASE)
        rows, overlays = validate_metadata((root / 'manifest.json').read_bytes(),
                                          (root / 'reconciliation-overlays.json').read_bytes(), config)
        self.assertEqual(set(overlays), {row['source'] for row in rows if row['operation'] == 'overlay'})
        self.assertEqual(len(overlays), 5)
        self.assertEqual({row['source'] for row in rows}, {
            'website/app/Services/Cloud/GpuCapacityOrders.php',
            'website/app/Services/Cloud/GpuWorkspace.php',
            'website/app/Services/Cloud/SaladOperations.php',
            'website/lang/ar/gpu.php',
            'website/lang/az/gpu.php',
            'website/lang/en/gpu.php',
            'website/lang/fa/gpu.php',
            'website/lang/fr/gpu.php',
            'website/lang/ru/gpu.php',
            'website/lang/tr/gpu.php',
            'website/resources/views/account/cloud-server.blade.php',
            'website/resources/views/account/cloud-store.blade.php',
            'website/resources/views/account/partials/card-server.blade.php',
            'website/resources/views/account/partials/gpu-workspace.blade.php',
            'website/resources/views/pages/gpu.blade.php',
        })
        changed = [dict(rows[0], after='0' * 64), *rows[1:]]
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(changed, release=RELEASE)
        validate_transaction_scope(rows, release=RELEASE)
        with self.assertRaises(ReleaseError):
            validate_scope(rows[:-1], config)
        with self.assertRaises(ReleaseError):
            validate_transaction_scope(rows[:-1], release=RELEASE)
