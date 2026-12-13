"""Exercise the exact framework mapping plus synthetic live application classes."""
import argparse
import os
import stat
import subprocess
import tempfile
from pathlib import Path
import unittest
import reconcile_autoload as r


class ReconcileTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.candidate = {n: (CANDIDATE / n).read_bytes() for n in r.NAMES}
        cls.expected_candidate = {n: r.sha(d) for n, d in cls.candidate.items()}
        cls.live = {}
        for name, source in cls.candidate.items():
            head, rows, tail = r.parse(source, name)
            if BASELINE:
                baseline = (BASELINE / name).read_bytes()
                head, rows, tail = r.parse(baseline, name)
            else:
                rows = {k: v for k, v in rows.items() if k not in r.ADDITIONS}
            # Synthetic application entry deliberately absent from the CI artifact.
            if name == r.NAMES[0]:
                extra = "    'App\\\\SyntheticFixture' => $baseDir . '/app/SyntheticFixture.php',\n"
            else:
                extra = "        'App\\\\SyntheticFixture' => __DIR__ . '/../..' . '/app/SyntheticFixture.php',\n"
            cls.live[name] = (head + extra + ''.join(v[1] for v in rows.values()) + tail).encode()
        cls.expected_live = {n: r.sha(d) for n, d in cls.live.items()}

    def reconcile(self, live=None, candidate=None, expected_live=None, expected_candidate=None):
        return r.reconcile(live or self.live, candidate or self.candidate, expected_live or self.expected_live, expected_candidate or self.expected_candidate)

    def test_exact_delta_preserves_original_application_and_static_metadata(self):
        result = self.reconcile()
        for name in r.NAMES:
            h1, a, t1 = r.parse(self.live[name], name)
            h2, b, t2 = r.parse(result[name], name)
            self.assertEqual((h1, t1), (h2, t2))
            self.assertEqual(r.semantic(a) | r.ADDITIONS, r.semantic(b))
            self.assertEqual('app/SyntheticFixture.php', b[r'App\SyntheticFixture'][0])
            self.assertEqual(r.NEW_FRAMEWORK_DIGEST, r.digest(r.framework(b)))
            self.assertEqual(self.live[name], result[name].replace(b[r'Illuminate\Foundation\Cloud\LineFormatter'][1].encode(), b'').replace(b[r'Illuminate\Foundation\Http\Concerns\InteractsWithModels'][1].encode(), b''))
        self.assertEqual(self.expected_live, {n: r.sha(v) for n,v in self.live.items()})

    def test_reconciled_php_maps_load_without_application_bootstrap(self):
        result = self.reconcile()
        with tempfile.TemporaryDirectory() as work:
            folder = Path(work) / 'vendor' / 'composer'
            folder.mkdir(parents=True)
            for name, data in result.items():
                path = folder / name
                path.write_bytes(data)
                subprocess.run(['php', '-l', str(path)], check=True, capture_output=True)
            check = r'''$root=$argv[1];$a=require $root.'/vendor/composer/autoload_classmap.php';require $root.'/vendor/composer/autoload_static.php';$cs=array_values(array_filter(get_declared_classes(),fn($c)=>str_starts_with($c,"Composer\\Autoload\\ComposerStaticInit")));$b=$cs[0]::$classMap;foreach(["App\\SyntheticFixture","Illuminate\\Foundation\\Cloud\\LineFormatter","Illuminate\\Foundation\\Http\\Concerns\\InteractsWithModels"] as $key){if(!isset($a[$key],$b[$key]))exit(1);} if($a["App\\SyntheticFixture"]!==$root.'/app/SyntheticFixture.php')exit(2);'''
            subprocess.run(['php', '-r', check, work], check=True, capture_output=True)

    def test_private_output_independent_of_umask(self):
        maps = self.reconcile()
        with tempfile.TemporaryDirectory() as work:
            for mask in (0, 0o022, 0o077):
                with self.subTest(mask=mask):
                    output = Path(work) / str(mask)
                    old = os.umask(mask)
                    try:
                        r.write_private_maps(output, maps)
                    finally:
                        os.umask(old)
                    self.assertEqual(stat.S_IMODE(output.stat().st_mode), 0o700)
                    for name in r.NAMES:
                        self.assertEqual(stat.S_IMODE((output / name).stat().st_mode), 0o600)
                        self.assertEqual((output / name).read_bytes(), maps[name])

    def test_private_output_does_not_overwrite_existing_or_symlink(self):
        maps = self.reconcile()
        with tempfile.TemporaryDirectory() as work:
            output = Path(work) / 'existing'
            output.mkdir()
            sentinel = output / r.NAMES[0]
            sentinel.write_bytes(b'preserve')
            with self.assertRaises(FileExistsError):
                r.write_private_maps(output, maps)
            alias = Path(work) / 'alias'
            alias.symlink_to(output, target_is_directory=True)
            with self.assertRaises(FileExistsError):
                r.write_private_maps(alias, maps)
            self.assertEqual(sentinel.read_bytes(), b'preserve')

    def test_private_output_rejects_nonexact_scope_before_creation(self):
        with tempfile.TemporaryDirectory() as work:
            output = Path(work) / 'output'
            with self.assertRaisesRegex(ValueError, 'exact two-map scope required'):
                r.write_private_maps(output, {'extra': b'x'})
            self.assertFalse(output.exists())

    def test_live_hash_conflict_stops(self):
        live = dict(self.live); live[r.NAMES[0]] += b'\n'
        with self.assertRaisesRegex(ValueError, 'live snapshot hash mismatch'):
            self.reconcile(live=live)

    def test_candidate_hash_conflict_stops(self):
        candidate = dict(self.candidate); candidate[r.NAMES[0]] += b'\n'
        with self.assertRaisesRegex(ValueError, 'candidate hash mismatch'):
            self.reconcile(candidate=candidate)

    def test_changed_framework_mapping_stops_even_with_updated_file_hash(self):
        live = dict(self.live)
        n = r.NAMES[0]; live[n] = live[n].replace(b'/laravel/framework/src/Illuminate/Auth/SessionGuard.php', b'/laravel/framework/src/Illuminate/Auth/Other.php')
        with self.assertRaisesRegex(ValueError, 'framework mapping digest mismatch'):
            self.reconcile(live=live, expected_live={n:r.sha(v) for n,v in live.items()})

    def test_nonframework_map_disagreement_stops(self):
        live = dict(self.live); n=r.NAMES[1]; live[n]=live[n].replace(b'/app/SyntheticFixture.php',b'/app/Other.php')
        with self.assertRaisesRegex(ValueError, 'live static and ordinary maps disagree'):
            self.reconcile(live=live, expected_live={n:r.sha(v) for n,v in live.items()})

    def test_duplicate_row_stops(self):
        live = dict(self.live); n=r.NAMES[0]; head,rows,tail=r.parse(live[n],n)
        live[n]=(head+''.join(v[1] for v in rows.values())+next(iter(rows.values()))[1]+tail).encode()
        with self.assertRaisesRegex(ValueError, 'duplicate'):
            self.reconcile(live=live, expected_live={n:r.sha(v) for n,v in live.items()})

    def test_missing_map_stops(self):
        with self.assertRaisesRegex(ValueError, 'exact two-map scope'):
            self.reconcile(live={r.NAMES[0]:self.live[r.NAMES[0]]})


if __name__ == '__main__':
    p=argparse.ArgumentParser();p.add_argument('--candidate',type=Path,required=True);p.add_argument('--baseline',type=Path)
    args=p.parse_args();CANDIDATE=args.candidate;BASELINE=args.baseline
    unittest.main(argv=[__file__],verbosity=2)
