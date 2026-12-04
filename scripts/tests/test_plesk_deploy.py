"""Deployment checks using temporary files only; no database or payment calls."""

import base64
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[2]


class PleskDeploymentTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory(prefix="plesk-test-")
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        self.app = self.root / "laravel-app"
        for directory in ["deploy", "public/build/assets", "bootstrap/cache", "storage"]:
            (self.app / directory).mkdir(parents=True, exist_ok=True)
        (self.root / "scripts").mkdir()
        shutil.copy(ROOT / "scripts/deploy-plesk.sh", self.root / "scripts")
        shutil.copy(ROOT / "scripts/build-plesk.sh", self.root / "scripts")
        shutil.copy(ROOT / "laravel-app/deploy/verify-build.php", self.app / "deploy")
        self.env = dict(os.environ)
        self.env.update({
            "APP_CONFIG_CACHE": str(self.root / "config.php"),
            "APP_ENV": "production", "APP_DEBUG": "false",
            "APP_KEY": "base64:" + base64.b64encode(b"x" * 32).decode(),
            "SESSION_SECRET": "", "APP_URL": "https://example.test",
            "DB_CONNECTION": "pgsql",
            "SUPABASE_DATABASE_URL": "postgresql://test:test@127.0.0.1:1/unused",
            "CACHE_DRIVER": "file", "QUEUE_CONNECTION": "sync",
            "SESSION_DRIVER": "file", "SESSION_SECURE_COOKIE": "true",
            "SESSION_SAME_SITE": "lax", "ADMIN_LOGIN_EMAIL": "test@example.test",
            "ADMIN_ROUTE": "plesk-test-admin",
            "ADMIN_LOGIN_PHONE": "test-only", "ADMIN_LOGIN_PIN": "test-only",
            "ADMIN_LOGIN_PASSWORD": "test-only",
        })
        for country in ["BJ", "CI", "CM", "TG"]:
            for field in ["MCH_NO", "APP_ID", "PRIVATE_KEY"]:
                self.env[f"PPAYPROS_{country}_{field}"] = "test-only"
                self.env[f"PPAYPROS_{field}_{country}"] = "test-only"

    def run_process(self, *args, **kwargs):
        return subprocess.run(args, env=self.env, text=True, capture_output=True,
                              timeout=60, **kwargs)

    def write_manifest(self):
        entries = {}
        for extension in ["css", "js"]:
            asset = f"assets/app-test.{extension}"
            (self.app / "public/build" / asset).write_text("/* test */")
            entries[f"resources/{extension}/app.{extension}"] = {"file": asset}
        (self.app / "public/build/manifest.json").write_text(json.dumps(entries))

    def test_asset_check_accepts_complete_build_and_rejects_missing_files(self):
        self.write_manifest()
        command = ("php", str(self.app / "deploy/verify-build.php"))
        self.assertEqual(self.run_process(*command).returncode, 0)
        (self.app / "public/build/assets/app-test.js").unlink()
        self.assertNotEqual(self.run_process(*command).returncode, 0)

    def test_asset_check_rejects_hot_file_and_path_traversal(self):
        self.write_manifest()
        command = ("php", str(self.app / "deploy/verify-build.php"))
        (self.app / "public/hot").write_text("http://localhost:5173")
        self.assertNotEqual(self.run_process(*command).returncode, 0)
        (self.app / "public/hot").unlink()
        manifest = self.app / "public/build/manifest.json"
        data = json.loads(manifest.read_text())
        data["resources/js/app.js"]["file"] = "../../deploy/verify-build.php"
        manifest.write_text(json.dumps(data))
        self.assertNotEqual(self.run_process(*command).returncode, 0)

    def test_asset_check_rejects_absent_or_corrupt_manifest(self):
        command = ("php", str(self.app / "deploy/verify-build.php"))
        self.assertNotEqual(self.run_process(*command).returncode, 0)
        (self.app / "public/build/manifest.json").write_text("invalid JSON")
        self.assertNotEqual(self.run_process(*command).returncode, 0)

    def test_production_preflight_needs_no_live_database_or_provider(self):
        result = self.run_process("php", str(ROOT / "laravel-app/deploy/check-plesk.php"), "--config-only")
        self.assertEqual(result.returncode, 0, result.stderr + result.stdout)
        self.assertIn("without a database connection", result.stdout)
        for key, value in [
            ("APP_DEBUG", "true"), ("DB_CONNECTION", "mysql"),
            ("APP_KEY", ""), ("SESSION_SECURE_COOKIE", "false"),
        ]:
            with self.subTest(key=key):
                original = self.env[key]
                self.env[key] = value
                result = self.run_process("php", str(ROOT / "laravel-app/deploy/check-plesk.php"), "--config-only")
                self.assertNotEqual(result.returncode, 0)
                self.env[key] = original

    def test_production_caches_and_public_entry_work_without_a_database(self):
        self.env["APP_ROUTES_CACHE"] = str(self.root / "routes.php")
        views = self.root / "views"
        views.mkdir()
        self.env["VIEW_COMPILED_PATH"] = str(views)
        for command in ["config:cache", "route:cache", "view:cache"]:
            result = self.run_process("php", "artisan", command, cwd=ROOT / "laravel-app")
            self.assertEqual(result.returncode, 0, result.stderr + result.stdout)
        result = self.run_process("php", "-r", """
$_SERVER = array_merge($_SERVER, [
    "REQUEST_METHOD" => "GET", "REQUEST_URI" => "/register",
    "SCRIPT_NAME" => "/index.php", "SCRIPT_FILENAME" => getcwd()."/public/index.php",
    "HTTP_HOST" => "example.test", "SERVER_NAME" => "example.test",
    "SERVER_PORT" => "443", "HTTPS" => "on", "REMOTE_ADDR" => "127.0.0.1",
]);
require "public/index.php";
echo "\\nPLESK_HTTP_STATUS=".http_response_code();
""", cwd=ROOT / "laravel-app")
        self.assertEqual(result.returncode, 0, result.stderr)
        self.assertTrue('class="register-form"' in result.stdout, "Registration form was not rendered.")
        self.assertTrue("PLESK_HTTP_STATUS=200" in result.stdout, "Public entry did not return HTTP 200.")

    def prepare_mock_tools(self):
        tools = self.root / "tools"
        tools.mkdir()
        log = self.root / "commands.log"
        (self.app / ".env").write_text("# test fixture, no credentials\n")
        composer = tools / "composer.phar"
        composer.touch()
        scripts = {
            "php": """#!/usr/bin/env bash
set -e
printf 'php %s\\n' "$*" >> "$DEPLOY_TEST_LOG"
if [[ "$*" == "artisan storage:link --no-interaction" ]]; then
  ln -s ../storage/app/public public/storage
elif [[ "$*" == "artisan config:cache --no-interaction" ]]; then
  touch bootstrap/cache/config.php
fi
""",
            "pnpm": """#!/usr/bin/env bash
set -e
printf 'pnpm %s\\n' "$*" >> "$DEPLOY_TEST_LOG"
if [[ "$*" == "--version" ]]; then echo 10.26.1; fi
if [[ "${FAIL_BUILD:-0}" == 1 && "$*" == *"run build"* ]]; then exit 42; fi
""",
            "node": "#!/usr/bin/env bash\nexit 0\n",
        }
        for name, content in scripts.items():
            tool = tools / name
            tool.write_text(content)
            tool.chmod(0o755)
        self.env.update({
            "PATH": str(tools) + os.pathsep + os.environ["PATH"],
            "PHP_BIN": str(tools / "php"), "PNPM_BIN": str(tools / "pnpm"),
            "COMPOSER_BIN": str(composer), "DEPLOY_TEST_LOG": str(log),
        })
        return log

    def test_deploy_is_repeatable_and_never_runs_data_changing_commands(self):
        log = self.prepare_mock_tools()
        command = ("bash", str(self.root / "scripts/deploy-plesk.sh"))
        for _ in range(2):
            result = self.run_process(*command)
            self.assertEqual(result.returncode, 0, result.stderr)
        calls = log.read_text()
        for forbidden in [" migrate", "db:seed", "key:generate", "cache:clear", "schedule:run"]:
            self.assertNotIn(forbidden, calls)
        for required in ["--frozen-lockfile", "--no-dev", "--no-scripts",
                         "artisan config:cache", "artisan route:cache", "artisan view:cache"]:
            self.assertIn(required, calls)
        self.assertTrue((self.app / "public/storage").is_symlink())
        self.assertEqual((self.app / ".env").stat().st_mode & 0o777, 0o600)

    def test_deploy_stops_before_composer_when_build_fails(self):
        log = self.prepare_mock_tools()
        self.env["FAIL_BUILD"] = "1"
        result = self.run_process("bash", str(self.root / "scripts/deploy-plesk.sh"))
        self.assertEqual(result.returncode, 42)
        self.assertNotIn("composer.phar install", log.read_text())
        self.assertNotIn("artisan config:cache", log.read_text())

    def test_deploy_requires_private_configuration_before_installing(self):
        log = self.prepare_mock_tools()
        (self.app / ".env").unlink()
        result = self.run_process("bash", str(self.root / "scripts/deploy-plesk.sh"))
        self.assertNotEqual(result.returncode, 0)
        self.assertFalse(log.exists())


if __name__ == "__main__":
    unittest.main(verbosity=2)
