"""Test deployment safety in temporary directories, never against the real app."""

import fcntl
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest


ROOT = Path(__file__).resolve().parent.parent


class PleskDeploymentTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.app = self.root / "laravel-app"
        (self.root / "scripts").mkdir()
        (self.app / "storage/framework").mkdir(parents=True)
        self.bin = self.root / "bin"
        self.bin.mkdir()
        for script in ["build-plesk.sh", "deploy-plesk.sh"]:
            shutil.copyfile(ROOT / "scripts" / script, self.root / "scripts" / script)
        self.env_file = self.app / ".env"
        self.env_file.write_text("APP_ENV=production\n")
        self.log = self.root / "commands.jsonl"
        php = self.bin / "php"
        # Test doubles log only command arguments, never environment values.
        php.write_text(
            "#!/usr/bin/env python3\n"
            "import json, os, pathlib, sys\n"
            "args=sys.argv[1:]\n"
            "with open(os.environ['TEST_LOG'], 'a') as log: log.write(json.dumps(args)+'\\n')\n"
            "if '--schema' in args and os.environ.get('FAIL_SCHEMA')=='1': sys.exit(1)\n"
            "if args and args[0]=='artisan':\n"
            "    command=args[1]\n"
            "    down=pathlib.Path('storage/framework/down')\n"
            "    if command=='down': down.touch()\n"
            "    if command=='up': down.unlink(missing_ok=True)\n"
            "    if command==os.environ.get('FAIL_ARTISAN'): sys.exit(1)\n"
        )
        php.chmod(0o700)
        for name in ["node", "pnpm"]:
            executable = self.bin / name
            executable.write_text(
                "#!/usr/bin/env python3\n"
                "import json, os, sys\n"
                "if sys.argv[1:]==['--version']: print('10.26.1')\n"
                "with open(os.environ['TEST_LOG'], 'a') as log: log.write(json.dumps(sys.argv)+'\\n')\n"
            )
            executable.chmod(0o700)
        self.env = {
            **os.environ,
            "PHP_BIN": str(php),
            "COMPOSER_BIN": "/test/composer.phar",
            "NODE_BIN_DIR": str(self.bin),
            "TEST_LOG": str(self.log),
            "RUN_MIGRATIONS": "0",
        }
        self.env.pop("FAIL_ARTISAN", None)
        self.env.pop("FAIL_SCHEMA", None)

    def run_deploy(self, **overrides):
        return subprocess.run(
            ["bash", str(self.root / "scripts/deploy-plesk.sh")],
            cwd=self.root,
            env={**self.env, **overrides},
            text=True,
            capture_output=True,
            timeout=30,
        )

    def commands(self):
        if not self.log.exists():
            return []
        return [json.loads(line) for line in self.log.read_text().splitlines()]

    def artisan_commands(self):
        return [args[1] for args in self.commands() if args and args[0] == "artisan"]

    def test_missing_environment_stops_before_installing(self):
        self.env_file.unlink()
        result = self.run_deploy()
        self.assertNotEqual(result.returncode, 0)
        self.assertIn("create laravel-app/.env privately", result.stderr)
        self.assertEqual(self.commands(), [])

    def test_normal_update_builds_without_migrations_or_environment_changes(self):
        result = self.run_deploy()
        self.assertEqual(result.returncode, 0, result.stderr)
        commands = self.artisan_commands()
        self.assertIn("config:cache", commands)
        self.assertIn("route:cache", commands)
        self.assertIn("view:cache", commands)
        self.assertIn("queue:restart", commands)
        self.assertEqual(commands[-1], "up")
        self.assertNotIn("migrate", commands)
        self.assertNotIn("db:seed", commands)
        self.assertNotIn("key:generate", commands)
        self.assertFalse((self.app / "storage/framework/down").exists())
        self.assertEqual(self.env_file.read_text(), "APP_ENV=production\n")
        all_args = str(self.commands())
        self.assertIn("--no-dev", all_args)
        self.assertIn("--frozen-lockfile", all_args)
        self.assertIn("--prod=false", all_args)

    def test_failed_cache_rebuild_clears_partial_caches_and_reopens(self):
        result = self.run_deploy(FAIL_ARTISAN="route:cache")
        self.assertNotEqual(result.returncode, 0)
        commands = self.artisan_commands()
        self.assertEqual(commands[-4:], ["config:clear", "route:clear", "view:clear", "up"])
        self.assertFalse((self.app / "storage/framework/down").exists())

    def test_failed_migration_leaves_maintenance_for_manual_recovery(self):
        result = self.run_deploy(RUN_MIGRATIONS="1", FAIL_ARTISAN="migrate")
        self.assertNotEqual(result.returncode, 0)
        self.assertIn("migrate", self.artisan_commands())
        self.assertNotIn("up", self.artisan_commands())
        self.assertTrue((self.app / "storage/framework/down").exists())

    def test_existing_maintenance_is_not_overridden(self):
        (self.app / "storage/framework/down").touch()
        result = self.run_deploy()
        self.assertNotEqual(result.returncode, 0)
        self.assertIn("already in maintenance", result.stderr)
        self.assertNotIn("up", self.artisan_commands())

    def test_missing_database_schema_keeps_the_site_in_maintenance(self):
        result = self.run_deploy(FAIL_SCHEMA="1")
        self.assertNotEqual(result.returncode, 0)
        self.assertNotIn("up", self.artisan_commands())
        self.assertTrue((self.app / "storage/framework/down").exists())

    def test_parallel_deployments_are_rejected(self):
        with (self.app / "storage/deploy-plesk.lock").open("w") as lock:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
            result = self.run_deploy()
        self.assertNotEqual(result.returncode, 0)
        self.assertIn("Another deployment", result.stderr)
        self.assertNotIn("down", self.artisan_commands())


if __name__ == "__main__":
    unittest.main()
