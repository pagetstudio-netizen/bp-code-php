<?php

// Apache/Plesk must serve this directory, never the application/repository root.
// Keep the imported entry point shared with the Replit development router.
require dirname(__DIR__).'/index.php';
