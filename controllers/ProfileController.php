<?php
// =============================================================
// Money Planner v2 — ProfileController
// =============================================================

require_once ROOT_PATH . '/models/User.php';
require_once ROOT_PATH . '/services/AuditService.php';

class ProfileController
{
    private User         $model;
    private AuditService $audit;

    public function __construct()
    {
        $this->model = new User();
        $this->audit = new AuditService();
    }

    // ----------------------------------------------------------
    // Show profile page
    // ----------------------------------------------------------

    public function index(): void
    {
        $userId = auth_id();
        $user   = $this->model->findById($userId);

        $errors    = $_SESSION['profile_errors'] ?? [];
        $activeTab = $_GET['tab'] ?? 'info';
        unset($_SESSION['profile_errors']);

        $activePage = 'profile';
        $pageTitle  = __t('profile.title');
        require ROOT_PATH . '/views/profile/index.php';
    }

    // ----------------------------------------------------------
    // Update name + phone
    // ----------------------------------------------------------

    public function updateProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId = auth_id();
        $name   = trim($_POST['name']  ?? '');
        $phone  = trim($_POST['phone'] ?? '');

        $errors = [];
        if (empty($name)) {
            $errors[] = __t('err.profile.name_required');
        } elseif (mb_strlen($name) > 100) {
            $errors[] = __t('err.profile.name_max');
        }

        if (!empty($errors)) {
            $_SESSION['profile_errors'] = $errors;
            redirect('/profile.php?tab=info');
        }

        $userBefore = $this->model->findById($userId);
        $before = [
            'name'  => $userBefore['name']  ?? null,
            'phone' => $userBefore['phone'] ?? null,
        ];

        $this->model->updateProfile($userId, ['name' => $name, 'phone' => $phone]);

        // Keep session name in sync
        $_SESSION['user']['name'] = $name;

        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Profile (name, phone)',
            $before, ['name' => $name, 'phone' => $phone],
        );
        flash('success', __t('flash.profile.updated'), $auditId ?: null);
        redirect('/profile.php?tab=info');
    }

    // ----------------------------------------------------------
    // Change password
    // ----------------------------------------------------------

    public function changePassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId  = auth_id();
        $user    = $this->model->findByEmail($_SESSION['user']['email']);
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $errors = [];

        if (!$user || !password_verify($current, $user['password_hash'])) {
            $errors[] = __t('err.profile.password_wrong');
        }
        if (strlen($new) < 8) {
            $errors[] = __t('validation.password_min');
        }
        if ($new !== $confirm) {
            $errors[] = __t('validation.password_confirm');
        }

        if (!empty($errors)) {
            $_SESSION['profile_errors'] = $errors;
            redirect('/profile.php?tab=password');
        }

        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->model->updatePassword($userId, $hash);

        // Log only the action — never the hash. Scrubbing in AuditService
        // is a safety net; not relying on it for password changes.
        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Password change',
            ['password_hash' => '***'],
            ['password_hash' => '***'],
        );
        flash('success', __t('flash.profile.password_changed'), $auditId ?: null);
        redirect('/profile.php?tab=password');
    }

    // ----------------------------------------------------------
    // Update privacy preferences (analytics opt-in)
    // ----------------------------------------------------------

    public function updatePrivacy(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId  = auth_id();
        $consent = ($_POST['analytics_consent'] ?? '') === '1';

        $userBefore = $this->model->findById($userId);
        $before = ['analytics_consent_at' => $userBefore['analytics_consent_at'] ?? null];

        $this->model->setAnalyticsConsent($userId, $consent);

        $newConsentAt = $consent ? date('Y-m-d H:i:s') : null;
        $_SESSION['user']['analytics_consent_at'] = $newConsentAt;

        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Privacy settings',
            $before, ['analytics_consent_at' => $newConsentAt],
        );
        flash('success', __t('flash.profile.privacy_updated'), $auditId ?: null);
        redirect('/profile.php?tab=privacy');
    }

    // ----------------------------------------------------------
    // Upload profile photo
    // ----------------------------------------------------------

    public function updatePhoto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php');
        }
        csrf_verify();

        $userId = auth_id();

        if (empty($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
            flash('danger', __t('flash.profile.photo_error'));
            redirect('/profile.php?tab=info');
        }

        $file = $_FILES['profile_photo'];

        // Max 2 MB
        if ($file['size'] > 2 * 1024 * 1024) {
            flash('danger', __t('err.profile.photo_size'));
            redirect('/profile.php?tab=info');
        }

        // Validate actual MIME type (not trusting extension)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!array_key_exists($mime, $allowed)) {
            flash('danger', __t('err.profile.photo_type'));
            redirect('/profile.php?tab=info');
        }

        $ext     = $allowed[$mime];
        $destDir = ROOT_PATH . '/uploads/profile/';

        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $filename = 'profile/' . $userId . '_' . time() . '.' . $ext;
        $destPath = ROOT_PATH . '/uploads/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            flash('danger', __t('flash.profile.photo_error'));
            redirect('/profile.php?tab=info');
        }

        // Delete previous photo
        $current = $this->model->findById($userId);
        if (!empty($current['profile_photo'])) {
            $old = ROOT_PATH . '/uploads/' . $current['profile_photo'];
            if (file_exists($old)) {
                unlink($old);
            }
        }

        $this->model->updatePhoto($userId, $filename);

        // Keep session in sync — sidebar reflects new photo immediately
        $_SESSION['user']['profile_photo'] = $filename;

        $auditId = $this->audit->record(
            $userId, 'profile', AuditService::ACTION_UPDATE,
            $userId, 'Profile photo',
            ['profile_photo' => $current['profile_photo'] ?? null],
            ['profile_photo' => $filename],
        );
        flash('success', __t('flash.profile.photo_updated'), $auditId ?: null);
        redirect('/profile.php?tab=info');
    }
}
