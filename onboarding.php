<?php
// =============================================================
// Money Planner v2 — Onboarding completion endpoint
// Called via fetch() from the dashboard after the tour ends.
// =============================================================

require_once __DIR__ . '/bootstrap.php';
require_once ROOT_PATH . '/middleware/auth.php';
require_once ROOT_PATH . '/models/User.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new User())->markOnboardingCompleted(auth_id());
}

http_response_code(204); // No Content
