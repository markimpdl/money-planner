<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/controllers/LegalController.php';

(new LegalController())->privacy();
