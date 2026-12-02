<?php

declare(strict_types=1);

namespace app\controllers;

use app\components\auth\SsoAuthAction;
use app\components\auth\SsoClient;
use app\models\LoginForm;
use app\models\PasswordResetRequestForm;
use app\models\ResendVerificationEmailForm;
use app\models\ResetPasswordForm;
use app\models\SignupForm;
use app\models\User;
use app\services\AccountMailer;
use app\services\auth\ExternalAuthException;
use app\services\auth\ExternalAuthService;
use LogicException;
use Yii;
use yii\authclient\ClientInterface;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\mail\MailerInterface;
use yii\web\Controller;
use yii\web\Response;

/**
 * Sign up, email confirmation, log in / out, password reset and single sign-on
 * (GET /auth/oauth/google and /auth/oauth/microsoft; see SsoAuthAction and ExternalAuthService).
 *
 * Emailed links (verify-email, reset-password) are safe against mail-scanner "clicks":
 *  - GET only looks the token up and renders a page with a button. It changes nothing and does
 *    not consume the token, so a scanner or link preview opening the URL has no effect.
 *  - The change happens on POST from that page (CSRF-protected), i.e. a real person's click.
 *  - The page is sent with no-referrer / no-store / noindex, so the token in the URL does not
 *    leak to third-party assets (fonts), proxies, caches or search engines.
 */
class AuthController extends Controller
{
    public $layout = 'guest';

    private const SESSION_PENDING_EMAIL = 'auth.pendingVerificationEmail';

    private readonly AccountMailer $accountMailer;

    public function __construct($id, $module, MailerInterface $mailer, $config = [])
    {
        $this->accountMailer = new AccountMailer($mailer);
        parent::__construct($id, $module, $config);
    }

    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['login', 'oauth', 'signup', 'check-email', 'resend-verification', 'forgot-password', 'reset-password'],
                        'allow' => true,
                        'roles' => ['?'],
                    ],
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                    [
                        // Anyone: a link opened in a browser where someone else is signed in must still work.
                        'actions' => ['verify-email'],
                        'allow' => true,
                    ],
                ],
                // Signed-in users who open a guest page go to the app instead of seeing a 403.
                'denyCallback' => function () {
                    return Yii::$app->user->isGuest
                        ? Yii::$app->user->loginRequired()
                        : $this->goHome();
                },
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['POST'],
                    'verify-email' => ['GET', 'HEAD', 'POST'],
                    'reset-password' => ['GET', 'HEAD', 'POST'],
                ],
            ],
        ];
    }

    public function actions(): array
    {
        return [
            'oauth' => [
                'class' => SsoAuthAction::class,
                'successCallback' => [$this, 'onSsoSuccess'],
                'cancelCallback' => [$this, 'onSsoCancel'],
            ],
        ];
    }

    // ------------------------------------------------------------------ Log in / out

    public function actionLogin(): Response|string
    {
        $model = new LoginForm();

        if ($model->load($this->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', ['model' => $model]);
    }

    /** The provider confirmed who this is: find or create the account and sign it in. */
    public function onSsoSuccess(ClientInterface $client): void
    {
        if (!$client instanceof SsoClient) {
            throw new LogicException('Auth client "' . $client->getId() . '" must extend ' . SsoClient::class . '.');
        }

        $user = ExternalAuthService::fromParams()->resolve($client->getExternalIdentity());
        if (!Yii::$app->user->login($user, LoginForm::REMEMBER_ME_DURATION)) {
            throw new ExternalAuthException('We could not sign you in. Please try again.');
        }
        $user->updateAttributes(['last_login_at' => User::now()]);
    }

    /** The person backed out on the provider's page. */
    public function onSsoCancel(ClientInterface $client): void
    {
        Yii::$app->session->setFlash('info', 'Sign-in with ' . $client->getTitle() . ' was cancelled.');
    }

    public function actionLogout(): Response
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    // ------------------------------------------------------------------ Sign up + confirm

    public function actionSignup(): Response|string
    {
        $model = new SignupForm();

        if ($model->load($this->request->post()) && ($user = $model->signup($this->accountMailer)) !== null) {
            Yii::$app->session->set(self::SESSION_PENDING_EMAIL, $user->email);
            if ($model->mailFailed) {
                Yii::$app->session->setFlash('warning', 'Your account was created, but we could not send the email. Use "Send the link again" below.');
            }

            return $this->redirect(['check-email']);
        }

        $model->password = $model->password_repeat = '';

        return $this->render('signup', ['model' => $model]);
    }

    /** "Check your inbox" page shown after sign-up and after asking for a new link. */
    public function actionCheckEmail(): Response|string
    {
        $email = (string) Yii::$app->session->get(self::SESSION_PENDING_EMAIL, '');
        if ($email === '') {
            return $this->redirect(['login']);
        }

        return $this->render('check-email', ['email' => $email]);
    }

    public function actionResendVerification(): Response|string
    {
        $model = new ResendVerificationEmailForm();

        if ($model->load($this->request->post()) && $model->send($this->accountMailer)) {
            Yii::$app->session->set(self::SESSION_PENDING_EMAIL, mb_strtolower($model->email));
            Yii::$app->session->setFlash('success', 'If that address has an unconfirmed account, a new link is on its way. Only the newest link works.');

            return $this->redirect(['check-email']);
        }

        if (!$this->request->isPost) {
            $model->email = (string) $this->request->get('email', Yii::$app->session->get(self::SESSION_PENDING_EMAIL, ''));
        }

        return $this->render('resend-verification', ['model' => $model]);
    }

    /**
     * GET  /verify-email?token=...  shows "Confirm my email" (no side effects; scanners stop here).
     * POST /verify-email            with the token in the body activates the account and signs in.
     */
    public function actionVerifyEmail(): Response|string
    {
        $this->protectTokenPage();

        if (!$this->request->isPost) {
            $token = (string) $this->request->get('token', '');
            $user = User::findByVerificationToken($token);

            return $this->render('verify-email', ['user' => $user, 'token' => $token]);
        }

        $user = User::findByVerificationToken((string) $this->request->post('token', ''));
        if ($user === null) {
            // Already used, replaced by a newer link, or expired.
            return $this->render('verify-email', ['user' => null, 'token' => '']);
        }

        $user->markEmailVerified();
        $user->save(false);
        Yii::$app->session->remove(self::SESSION_PENDING_EMAIL);

        if (Yii::$app->user->isGuest || (int) Yii::$app->user->id === (int) $user->id) {
            Yii::$app->user->login($user);
            $user->updateAttributes(['last_login_at' => User::now()]);
        }
        Yii::$app->session->setFlash('success', 'Your email is confirmed. Welcome to ' . Yii::$app->name . '!');

        return $this->goHome();
    }

    // ------------------------------------------------------------------ Password reset

    public function actionForgotPassword(): Response|string
    {
        $model = new PasswordResetRequestForm();

        if ($model->load($this->request->post()) && $model->send($this->accountMailer)) {
            Yii::$app->session->setFlash('success', 'If that address has an account, we have emailed a link to reset the password. It works once.');

            return $this->redirect(['login']);
        }

        return $this->render('forgot-password', ['model' => $model]);
    }

    /**
     * GET shows the new-password form (no side effects); POST with a valid token sets the password.
     */
    public function actionResetPassword(): Response|string
    {
        $this->protectTokenPage();

        $token = (string) ($this->request->isPost
            ? $this->request->post('token', '')
            : $this->request->get('token', ''));
        $user = User::findByPasswordResetToken($token);

        if ($user === null) {
            return $this->render('reset-password', ['model' => null, 'token' => '']);
        }

        $model = new frontend\models\ResetPasswordForm($user);
        if ($model->load($this->request->post()) && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'Your password was changed. Log in with the new password.');

            return $this->redirect(['login']);
        }

        $model->password = $model->password_repeat = '';

        return $this->render('reset-password', ['model' => $model, 'token' => $token]);
    }

    // ------------------------------------------------------------------ Helpers

    /** Pages whose URL carries a secret token must not leak it or be stored. */
    private function protectTokenPage(): void
    {
        $headers = $this->response->headers;
        $headers->set('Referrer-Policy', 'no-referrer');
        $headers->set('Cache-Control', 'no-store, max-age=0');
        $headers->set('X-Robots-Tag', 'noindex, nofollow');
        $this->view->registerMetaTag(['name' => 'referrer', 'content' => 'no-referrer']);
        $this->view->registerMetaTag(['name' => 'robots', 'content' => 'noindex, nofollow']);
    }
}
