<?php
// =============================================================
// OrtoFin — Login social: início, retorno, conclusão do cadastro
// e desconexão no Perfil.
//
// Quem é a pessoa, na ordem:
//   1. identidade já conectada → entra nessa conta;
//   2. está logada e pediu para conectar → vincula à conta atual;
//   3. e-mail verificado (Google/Apple) de uma conta existente → vincula
//      (conta com senha: só depois de entrar com a senha — linkExisting());
//   4. senão → passo 2 do cadastro (nome, moeda, idioma, aceite).
// =============================================================

require_once ROOT_PATH . '/services/Auth/OAuthService.php';
require_once ROOT_PATH . '/models/User.php';
require_once ROOT_PATH . '/models/UserIdentity.php';

class SocialAuthController
{
    private const PENDING_KEY = 'oauth_pending';
    private const LINK_KEY    = 'oauth_link_after_login';
    private const PENDING_TTL = 900;
    private const CURRENCIES  = ['BRL', 'AED', 'USD', 'EUR', 'GBP', 'INR'];

    private User         $users;
    private UserIdentity $identities;

    public function __construct()
    {
        $this->users      = new User();
        $this->identities = new UserIdentity();
    }

    /** GET /oauth.php?provider=google&intent=login|register|link */
    public function start(): never
    {
        $provider = (string)($_GET['provider'] ?? '');
        $intent   = in_array($_GET['intent'] ?? '', ['login', 'register', 'link'], true) ? $_GET['intent'] : 'login';

        if ($intent === 'link' && !auth_id()) {
            redirect('/login.php');
        }
        if (!OAuthService::isEnabled($provider)) {
            flash('danger', __t('sso.err.disabled'));
            redirect($intent === 'link' ? '/profile.php#contas' : '/login.php');
        }

        redirect((new OAuthService())->authorizationUrl($provider, $intent));
    }

    /** GET (Google, Microsoft) ou POST form_post (Apple) em /oauth_callback.php */
    public function callback(): never
    {
        // Apple chega por POST de outro site: sem o cookie de sessão (SameSite=Lax).
        // Reenvia como GET de nível superior, que leva o cookie.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $q = array_intersect_key($_POST, array_flip(['code', 'state', 'user', 'error']));
            header('Location: ' . OAuthService::redirectUri() . '?' . http_build_query($q), true, 303);
            exit;
        }

        $back = auth_id() ? '/profile.php#contas' : '/login.php';
        if (!empty($_GET['error'])) {
            // Cancelou na tela do provedor.
            flash('warning', __t('sso.err.canceled'));
            redirect($back);
        }

        try {
            $id = (new OAuthService())->complete(
                (string)($_GET['state'] ?? ''),
                (string)($_GET['code'] ?? ''),
                isset($_GET['user']) ? (string)$_GET['user'] : null
            );
        } catch (Throwable $e) {
            error_log('[oauth] ' . $e->getMessage());
            flash('danger', __t('sso.err.failed'));
            redirect($back);
        }

        $this->resolve($id);
    }

    private function resolve(array $id): never
    {
        $known = $this->identities->find($id['provider'], $id['sub']);
        $me    = auth_id();

        // Conectar no Perfil.
        if ($id['intent'] === 'link' && $me) {
            if ($known && (int)$known['user_id'] !== $me) {
                flash('danger', __t('sso.err.linked_elsewhere'));
            } elseif (!$known) {
                $this->identities->link($me, $id['provider'], $id['sub'], $id['email']);
                flash('success', __t('sso.linked', ['provider' => $this->label($id['provider'])]));
            }
            redirect('/profile.php#contas');
        }

        if ($known) {
            $this->loginUser((int)$known['user_id']);
        }

        if ($id['email'] && $id['email_verified']) {
            $existing = $this->users->findByEmail($id['email']);
            if ($existing) {
                $this->linkExisting($existing, $id);
            }
        } elseif ($id['email'] && $this->users->findByEmail($id['email'])) {
            // E-mail não verificado pelo provedor (Microsoft): não vincula sozinho.
            flash('warning', __t('sso.err.link_from_profile', ['provider' => $this->label($id['provider'])]));
            redirect('/login.php');
        }

        if (!$id['email']) {
            flash('danger', __t('sso.err.no_email'));
            redirect('/register.php');
        }

        $_SESSION[self::PENDING_KEY] = $id + ['at' => time()];
        redirect('/oauth_complete.php');
    }

    /**
     * E-mail verificado pelo provedor bate com uma conta existente. O cadastro por
     * e-mail não confirma o endereço, então vincular direto deixaria quem criou a
     * conta antes (talvez outra pessoa) com acesso. Regras:
     *   - conta com senha → só vincula depois que a pessoa entra com a senha;
     *   - conta sem senha criada pela Microsoft (e-mail não verificado) → não vincula;
     *   - conta sem senha criada por Google/Apple → vincula e entra.
     */
    private function linkExisting(array $existing, array $id): never
    {
        $userId = (int)$existing['id'];
        if ($this->users->hasPassword($userId)) {
            $_SESSION[self::LINK_KEY] = $id + ['user_id' => $userId, 'at' => time()];
            flash_old(['email' => $existing['email']]);
            flash('info', __t('sso.confirm_with_password', ['provider' => $this->label($id['provider'])]));
            redirect('/login.php');
        }
        if (isset($this->identities->forUser($userId)['microsoft'])) {
            flash('warning', __t('sso.err.link_other_provider', ['provider' => $this->label($id['provider'])]));
            redirect('/login.php');
        }
        $this->identities->link($userId, $id['provider'], $id['sub'], $id['email']);
        $this->loginUser($userId);
    }

    /**
     * Chamado pelo login com senha: conclui o vínculo pedido pelo login social,
     * se for a mesma conta e dentro do prazo.
     */
    public static function finishPendingLink(int $userId): void
    {
        $pending = $_SESSION[self::LINK_KEY] ?? null;
        unset($_SESSION[self::LINK_KEY]);
        if (!$pending || (int)$pending['user_id'] !== $userId || time() - $pending['at'] > self::PENDING_TTL) {
            return;
        }
        $identities = new UserIdentity();
        if ($identities->find($pending['provider'], $pending['sub'])) {
            return;
        }
        $identities->link($userId, $pending['provider'], $pending['sub'], $pending['email']);
        flash('success', __t('sso.linked', ['provider' => self::providerLabel($pending['provider'])]));
    }

    private function loginUser(int $userId): never
    {
        $user = $this->users->findById($userId);
        if (!$user || !$user['active']) {
            flash('warning', __t('validation.account_inactive'));
            redirect('/login.php');
        }
        start_user_session($user);
        redirect('/dashboard.php');
    }

    /** Passo 2 do cadastro pelo login social: GET mostra, POST cria a conta. */
    public function complete(): void
    {
        $pending = $_SESSION[self::PENDING_KEY] ?? null;
        if (!$pending || time() - $pending['at'] > self::PENDING_TTL) {
            unset($_SESSION[self::PENDING_KEY]);
            flash('warning', __t('sso.err.expired'));
            redirect('/register.php');
        }

        $errors = [];
        $form   = [
            'name'     => $pending['name'],
            'currency' => 'BRL',
            'lang'     => $_SESSION['lang'] ?? DEFAULT_LANGUAGE,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $form = [
                'name'     => trim(mb_substr((string)($_POST['name'] ?? ''), 0, 100)),
                'currency' => in_array($_POST['currency'] ?? '', self::CURRENCIES, true) ? $_POST['currency'] : 'BRL',
                'lang'     => in_array($_POST['lang'] ?? '', ['pt', 'en'], true) ? $_POST['lang'] : DEFAULT_LANGUAGE,
            ];
            if ($form['name'] === '') {
                $errors[] = __t('validation.required', ['field' => __t('auth.name')]);
            }
            if (($_POST['consent'] ?? '') !== '1') {
                $errors[] = __t('validation.consent_required');
            }
            // Corrida: alguém criou a conta com esse e-mail no meio do caminho.
            if ($this->users->isEmailTaken($pending['email'])) {
                unset($_SESSION[self::PENDING_KEY]);
                flash('warning', __t('sso.err.email_taken'));
                redirect('/login.php');
            }

            if (!$errors) {
                $now    = date('Y-m-d H:i:s');
                $userId = $this->users->createSocial([
                    'name'                       => $form['name'],
                    'email'                      => $pending['email'],
                    'preferred_language'         => $form['lang'],
                    'preferred_display_currency' => $form['currency'],
                    'signup_provider'            => $pending['provider'],
                    'consent_accepted_at'        => $now,
                    'analytics_consent_at'       => $now,
                ]);
                $this->identities->link($userId, $pending['provider'], $pending['sub'], $pending['email']);
                unset($_SESSION[self::PENDING_KEY]);
                flash('success', __t('sso.welcome'));
                $this->loginUser($userId);
            }
        }

        $provider   = $this->label($pending['provider']);
        $email      = $pending['email'];
        $currencies = self::CURRENCIES;
        $pageTitle  = __t('sso.complete_title');
        $pageCss    = ['auth'];
        require ROOT_PATH . '/views/auth/oauth_complete.php';
    }

    /** POST profile.php action=disconnect_identity */
    public function disconnect(): never
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/profile.php#contas');
        }
        csrf_verify();
        $me       = auth_id();
        $provider = (string)($_POST['provider'] ?? '');
        $linked   = $this->identities->forUser($me);

        // Nunca deixa a conta sem nenhum jeito de entrar.
        if (!$this->users->hasPassword($me) && count($linked) <= 1) {
            flash('warning', __t('sso.err.last_method'));
            redirect('/profile.php#senha');
        }
        if ($this->identities->unlink($me, $provider)) {
            flash('success', __t('sso.unlinked', ['provider' => $this->label($provider)]));
        }
        redirect('/profile.php#contas');
    }

    /** Linhas da seção "Contas conectadas" do Perfil. */
    public static function profileRows(int $userId): array
    {
        $linked = (new UserIdentity())->forUser($userId);
        $rows   = [];
        foreach (array_keys(OAuthService::PROVIDERS) as $p) {
            if (!isset($linked[$p]) && !OAuthService::isEnabled($p)) {
                continue;
            }
            $rows[] = [
                'provider'    => $p,
                'label'       => self::providerLabel($p),
                'email'       => $linked[$p]['email'] ?? null,
                'connected'   => isset($linked[$p]),
                'connect_url' => APP_URL . '/oauth.php?provider=' . $p . '&intent=link',
            ];
        }
        return $rows;
    }

    private function label(string $p): string
    {
        return self::providerLabel($p);
    }

    public static function providerLabel(string $p): string
    {
        return ['google' => 'Google', 'apple' => 'Apple', 'microsoft' => 'Microsoft'][$p] ?? $p;
    }
}
