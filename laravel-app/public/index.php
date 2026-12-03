<?php

// Production entry point: only this public directory may be exposed by Plesk.
// Keep the imported bootstrap shared with the development router.
require dirname(__DIR__) . '/index.php';
