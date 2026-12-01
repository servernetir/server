"""Pure source tests; no application, crawler, API, or live database."""

import copy
import importlib.util
import json
from pathlib import Path
import unittest


spec = importlib.util.spec_from_file_location('legacy_cpu', Path(__file__).resolve().parents[1] / 'scripts/localize-legacy-cpu-catalog.py')
cpu = importlib.util.module_from_spec(spec)
spec.loader.exec_module(cpu)


class LegacyCpuCatalogTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.committed = cpu.MANIFEST.read_bytes()
        cls.records = json.loads(cls.committed)
        cls.source = cpu.reference_records(cls.records)
        cls.target = [row for row in cls.records if cpu.is_cpu_record(row)]

    def test_exact_regeneration_and_no_other_record_changes(self):
        result, counts, base_counts = cpu.localize(self.source)
        self.assertEqual(self.committed, cpu.serialize(result))
        self.assertEqual(self.source, cpu.reference_records(result))
        self.assertEqual(156, len(self.target))
        self.assertEqual(len(self.source), len(result))
        self.assertEqual({locale: {'translated': 2080, 'fixed': 1184} for locale in cpu.NEW_LOCALES}, counts)
        self.assertEqual({'fa': 159, 'tr': 159}, base_counts)
        repeat, _, _ = cpu.localize(result)
        self.assertEqual(self.committed, cpu.serialize(repeat))
        for original, localized in zip(self.source, result):
            if not cpu.is_cpu_record(original):
                self.assertEqual(original, localized)

    def test_every_leaf_has_exact_shape_and_preserves_numbers_and_technical_tokens(self):
        for record in self.target:
            data = record['data']
            for path, mapping in cpu.maps(record):
                with self.subTest(slug=record['slug'], path=path):
                    self.assertEqual(set(cpu.BASE_LOCALES + cpu.NEW_LOCALES), mapping.keys())
                    self.assertTrue(all(isinstance(value, str) and value.strip() for value in mapping.values()))
                    for locale in cpu.NEW_LOCALES:
                        cpu.validate_tokens(mapping['en'], mapping[locale], path)
            for locale in cpu.NEW_LOCALES:
                self.assertTrue(data['summary'][locale].startswith(data['name'][locale]))
                self.assertLessEqual(len(data['summary'][locale]), 160)
                self.assertEqual(3, len(data['body'][locale].split('\n\n')))
                self.assertNotEqual(data['body']['en'], data['body'][locale])
                model = data['name']['en']
                self.assertIn(cpu.GENERIC_MODEL_WORDS.get(model, model), data['name'][locale])
                self.assertEqual(model, data['specs'][0]['value'][locale])
                # Human-readable values (including manufacturer lifecycle) are
                # not silently credited as fixed product identifiers.
                for row in data['specs']:
                    label, source = row['label']['en'], row['value']['en']
                    self.assertNotEqual(label, row['label'][locale])
                    if label == 'Manufacturer marketing status' or (label == 'Memory type' and source in cpu.MEMORY_TEXT):
                        self.assertNotEqual(source, row['value'][locale])
                    else:
                        self.assertEqual(source, row['value'][locale])

    def test_reviewed_base_language_gaps_are_corrected(self):
        counts = dict.fromkeys(('fa', 'tr'), 0)
        for record in self.target:
            data = record['data']
            for row in data['specs']:
                label, source = row['label']['en'], row['value']['en']
                for locale in counts:
                    if label == 'Manufacturer marketing status' or (label == 'Memory type' and source in cpu.MEMORY_TEXT):
                        self.assertEqual(cpu.BASE_VALUE_COPY[locale][source], row['value'][locale])
                        counts[locale] += 1
                    if label == 'Memory type' and source in cpu.MEMORY_TEXT:
                        self.assertIn(row['value'][locale], data['body'][locale])
                        self.assertNotIn(source, data['body'][locale])
                        counts[locale] += 1
        self.assertEqual({'fa': 159, 'tr': 159}, counts)

    def test_source_drift_and_conflicting_translation_fail_closed(self):
        for change in (
            lambda record: record['data']['summary'].__setitem__('en', 'Changed source'),
            lambda record: record['data']['name'].__setitem__('fa', 'Changed source'),
            lambda record: record['data'].__setitem__('price_contact', False),
            lambda record: record['data']['name'].__setitem__('ru', 'Conflicting translation'),
            lambda record: record['data']['name'].__setitem__('de', 'Unexpected locale'),
        ):
            records = copy.deepcopy(self.records)
            change(next(row for row in records if cpu.is_cpu_record(row)))
            with self.assertRaises(ValueError):
                cpu.localize(records)


if __name__ == '__main__':
    unittest.main()
