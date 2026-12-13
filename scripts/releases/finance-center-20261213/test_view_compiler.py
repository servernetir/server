"""Run with the locked website dependencies in an isolated checkout."""
import os
from pathlib import Path
import stat
import subprocess
import tempfile
import unittest

BASE = Path(__file__).resolve().parents[3]
LINT = BASE / 'scripts/web-release-executor/lint-blade.php'
PHP = os.environ.get('PHP_BINARY', 'php')


class ViewCompiler(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name).resolve()
        (self.root / 'vendor').symlink_to(BASE / 'website/vendor', target_is_directory=True)
        self.field = self.root / 'resources/views/components/admin-jdate.blade.php'
        self.field.parent.mkdir(parents=True)
        self.field.write_text("<?php throw new Exception('do not render'); ?>")
        self.target = self.root / 'compiled.php'

    def lint(self, text):
        source = self.root / 'source.blade.php'
        source.write_text(text)
        return subprocess.run([PHP, '-d', 'log_errors=0', str(LINT), str(self.root),
                               str(source), str(self.target), str(source)],
                              capture_output=True, timeout=15)

    def test_jalali_and_ordinary_blade_compile_without_execution(self):
        result = self.lint("""<x-admin-jdate name="from" :value="$from" />
            @if ($amount) {{ $amount }} @endif
            <?php file_put_contents(__DIR__.'/rendered', 'no'); ?>""")
        self.assertEqual(result.returncode, 0, (result.stderr, result.stdout))
        compiled = self.target.read_text()
        self.assertIn('components.admin-jdate', compiled)
        self.assertIn('AnonymousComponent', compiled)
        self.assertIn('e($amount)', compiled)
        self.assertFalse((self.root / 'rendered').exists())
        self.assertEqual(stat.S_IMODE(self.target.stat().st_mode), 0o600)
        self.assertNotEqual(self.lint('other').returncode, 0)
        self.assertEqual(self.target.read_text(), compiled)

    def test_invalid_php_is_rejected(self):
        self.assertNotEqual(self.lint('<x-admin-jdate /> <?php if ( ?>').returncode, 0)
        self.assertFalse(self.target.exists())

    def test_unknown_missing_and_linked_components_are_rejected(self):
        self.assertNotEqual(self.lint('<x-unknown-field />').returncode, 0)
        self.field.unlink()
        self.assertNotEqual(self.lint('<x-admin-jdate />').returncode, 0)
        self.field.symlink_to(self.root / 'source.blade.php')
        self.assertNotEqual(self.lint('<x-admin-jdate />').returncode, 0)
        self.assertFalse(self.target.exists())


if __name__ == '__main__':
    unittest.main()
