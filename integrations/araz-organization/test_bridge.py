"""Offline-only protocol and Workbench tests. No real credentials, sockets, model calls or Brain writes."""
import base64
import json
from pathlib import Path
import tempfile
from types import SimpleNamespace
import unittest
from unittest.mock import Mock, patch
import uuid

import bridge


class BridgeTest(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.root = Path(tmp.name) / 'state'
        root = patch.object(bridge, 'ROOT', self.root)
        root.start()
        self.addCleanup(root.stop)
        self.ident = 'a' * 24
        self.note = dict(slug='org-seo-' + self.ident, title='SEO', summary='Summary',
                         evidence='Evidence', next_step='Next')
        self.path = 'Operations Journal/Agent Notes/araz/' + self.note['slug'] + '.md'
        self.saved = dict(status='created', revision='d'*32, index_job_id='e'*32, source=self.path)
        self.job = dict(operation='memory_note', status='done', result=self.saved)
        self.index = dict(operation='memory_sync', id='e'*32, status='done',
                          result=dict(indexed_notes=1, sources=[self.path]))

    def test_explicit_private_non_rotating_init(self):
        with self.assertRaises(FileNotFoundError):
            bridge.credential()
        key = bridge.credential(True)
        self.assertEqual(self.root.stat().st_mode & 0o777, 0o700)
        key.public_key().verify(bridge.credential(True).sign(b'x'), b'x')
        path = self.root / 'signing.key'
        self.assertEqual(path.stat().st_mode & 0o777, 0o600)
        path.chmod(0o644)
        with self.assertRaises(ValueError):
            bridge.credential()
        path.rename(self.root / 'other')
        path.symlink_to(self.root / 'other')
        with self.assertRaises(OSError):
            bridge.credential(True)

    @patch('bridge.http.client.HTTPSConnection')
    def test_signed_wire_body_and_refused_redirect(self, connect):
        pub = bridge.credential(True).public_key()
        connection = connect.return_value
        response = connection.getresponse.return_value
        response.getheader.return_value = 'application/json; charset=utf-8'
        response.read.return_value = json.dumps({'id':self.ident}).encode()
        response.status = 200
        rid = str(uuid.uuid4())
        nonces = set()
        for _ in range(2):
            bridge.dispatch('seo',rid,'خرید ارگانیک')
            method, path, body, headers = connection.request.call_args.args
            self.assertEqual((method, path), ('POST', '/api/araz-org/bridge'))
            self.assertIn('خرید'.encode(),body)
            pub.verify(base64.b64decode(headers['X-Araz-Org'], validate=True), b'SN-ARAZ-ORG/1\n' + body)
            payload = json.loads(body)
            self.assertEqual(payload['request_id'],rid)
            nonces.add(bridge.hexid(payload['nonce'],32))
        self.assertEqual(len(nonces),2)
        connect.assert_called_with('console.servernet.cloud',timeout=12)
        response.status = 302
        with self.assertRaises(ValueError):
            bridge.api('status')
        self.assertEqual(connection.request.call_count,3)

    @patch('bridge.api')
    def test_reject_unsafe_brief_or_role_without_transmission(self, api):
        for role, brief in [('shell','anything'),('auto','https://invalid.test'),('seo','a@b'),
                            ('finance','name 1234567'),('support','گذرواژه و رمز'),('seo','x'*801)]:
            with self.assertRaises(ValueError):
                bridge.dispatch(role,str(uuid.uuid4()),brief)
        api.assert_not_called()

    @patch('bridge.api')
    def test_status_omits_raw_data_and_caps_projection(self, api):
        api.return_value = dict(active=True,roles={r:dict(name=r,title=r,enabled=True) for r in bridge.ROLES},
            jobs=[dict(id=self.ident,role='infra',brief='private',answer='a@b',state='accepted',review='x'*1200)]*30)
        rows = bridge.status()['jobs']
        self.assertEqual(len(rows),12)
        self.assertNotIn('brief',rows[0])
        self.assertEqual(rows[0]['answer'],'[withheld]')
        self.assertLessEqual(len(rows[0]['review']),500)

    def simulate(self, content='SEO Summary Evidence Next', jobs=None):
        self.sender = Mock(side_effect=[{'id':self.ident,'note':self.note},{'ok':True}])
        self.request = Mock(side_effect=jobs or [self.job,self.index])
        reader = Mock(return_value=content)
        modules = {'client':SimpleNamespace(request=self.request),
                   'operations':SimpleNamespace(Operations=type('Operations',(),{'read_note':reader}))}
        with patch.object(bridge,'api',self.sender), patch.object(bridge,'installed',modules.__getitem__):
            return bridge.sync()

    def test_only_confirm_after_readback_and_index(self):
        self.assertEqual(self.simulate(),{'state':'verified'})
        self.sender.assert_called_with('ack',id=self.ident,revision='d'*32)
        before = self.request.call_args_list[0]
        self.assertEqual(before.args[2]['request_key'],'araz-org-'+self.ident)
        self.assertNotIn('revision',before.args[2]['payload'])
        self.index['status'] = 'running'
        self.assertEqual(self.simulate(),{'state':'index_pending'})
        self.assertEqual(before,self.request.call_args_list[0])
        self.sender.assert_called_once_with('sync')
        self.job['status'] = 'queued'
        self.assertEqual(self.simulate(),{'state':'write_pending'})
        self.sender.assert_called_once_with('sync')

    def test_uncertain_or_corrupt_workbench_never_acks(self):
        for obj,key,bad in [(self.saved,'source','another'),(self.saved,'revision','bad'),
                            (self.index,'status','failed'),(self.job,'status','interrupted'),
                            (self.index['result'],'sources',['other']), (self.note,'slug','../escape'),
                            (self.note,'summary','contact@example.com')]:
            with patch.dict(obj,{key:bad}), self.assertRaises(ValueError):
                self.simulate()
            self.sender.assert_called_once_with('sync')
        with self.assertRaises(ValueError):
            self.simulate(content='SEO Summary Next')
        self.sender.assert_called_once_with('sync')

    def test_incompatible_summary_is_replaced_before_submit_and_reconciled(self):
        self.note['summary'] = 'ناقص ۴۰% و [ممنوع]'
        self.assertTrue(bridge.writer_compatible(bridge.SAFE_SUMMARY))
        with self.assertRaises(TimeoutError):
            self.simulate(jobs=[TimeoutError()])
        self.sender.assert_called_once_with('sync')
        self.request.assert_called_once()
        initial = self.request.call_args
        submitted = initial.args[2]
        self.assertEqual(submitted['request_key'], 'araz-org-safe-' + self.ident)
        self.assertEqual(submitted['payload'], dict(self.note, summary=bridge.SAFE_SUMMARY))
        self.assertNotIn('revision', submitted['payload'])
        self.assertIn('%', self.note['summary'])
        with self.assertRaises(ValueError):
            self.simulate(content='SEO ' + self.note['summary'] + ' Evidence Next')
        self.sender.assert_called_once_with('sync')
        with patch.dict(self.saved, status='updated'), self.assertRaises(ValueError):
            self.simulate()
        self.sender.assert_called_once_with('sync')
        with patch.dict(self.index, status='running'):
            self.assertEqual(self.simulate(), {'state': 'index_pending'})
            self.sender.assert_called_once_with('sync')
        self.assertEqual(self.simulate(content='SEO ' + bridge.SAFE_SUMMARY + ' Evidence Next'), {'state': 'verified'})
        self.assertEqual(initial, self.request.call_args_list[0])
        self.sender.assert_called_with('ack', id=self.ident, revision='d'*32)

    def test_writer_rules_do_not_weaken_privacy_or_change_valid_receipts(self):
        for bad in '\\[]{}`|!#$%\t\n\u200d\ufeff\x85':
            with patch.dict(self.note, summary='A' + bad + 'B'):
                self.assertEqual(self.simulate(jobs=[dict(self.job, status='queued')]), {'state':'write_pending'})
                self.assertEqual(self.request.call_args.args[2]['payload']['summary'], bridge.SAFE_SUMMARY)
        for field, value in [('summary', 'contact@example.com%'), ('summary', 'bad\x00%'),
                             ('summary', '<tag>'), ('summary', 'A\rB'), ('title', ' title'), ('evidence', '20%'), ('next_step', 'x\n')]:
            with patch.dict(self.note, {field: value}), self.assertRaises(ValueError):
                self.simulate()
            self.request.assert_not_called()
        with patch.dict(self.note, summary='بازبینی می‌شود'):
            self.assertEqual(self.simulate(content='SEO بازبینی می‌شود Evidence Next'), {'state':'verified'})
            self.assertEqual(self.request.call_args_list[0].args[2], {
                'request_key':'araz-org-' + self.ident, 'operation':'memory_note', 'payload':self.note})


if __name__ == '__main__':
    unittest.main()
