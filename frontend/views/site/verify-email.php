<?php

declare(strict_types=1);

/**
 * Landing page of the emailed confirmation link.
 *
 * Opening the link (GET) only shows this page. Mail scanners and link previews open links too,
 * so the account is confirmed only when a person presses the button (POST). No JavaScript
 * auto-submits the form, because some scanners run scripts.
 *
 * @var yii\web\View          $this
 * @var app\models\User|null  $user   null = token unknown, used, replaced or expired
 * @var string                $token
 */

use common\library\FormUi;
use yii\helpers\Html;

$this->title = $user !== null ? 'Confirm your email' : 'This link no longer works';

ob_start();
if ($user !== null): ?>
    <p class="text-sm leading-6 text-slate-600">
        Hi
        <?= Html::encode($user->username) ?>, press the button to confirm
        <strong class="text-slate-900">
            <?= Html::encode($user->email) ?>
        </strong> and activate your account.
    </p>
    <?= Html::beginForm(['/site/verify-email'], 'post', ['id' => 'verify-email-form', 'class' => 'mt-6']) ?>
    <?= Html::hiddenInput('token', $token) ?>
    <?= Html::submitButton('Confirm my email', ['class' => FormUi::buttonClass(), 'name' => 'verify-button']) ?>
    <?= Html::endForm() ?>
    <p class="mt-4 text-xs text-slate-500">Didn't create a
        <?= Html::encode(Yii::$app->name) ?> account? Close this page and nothing will happen.
    </p>
<?php else: ?>
    <p class="text-sm leading-6 text-slate-600">
        The confirmation link was already used, has expired, or was replaced by a newer one.
        If you already confirmed your email, just log in.
    </p>
    <div class="mt-6 flex flex-col gap-2 sm:flex-row">
        <?= Html::a('Log in', ['/site/login'], ['class' => FormUi::buttonClass()]) ?>
        <?= Html::a('Send a new link', ['/site/resend-verification-email'], ['class' => FormUi::buttonClass()]) ?>
    </div>
<?php endif;

echo $this->render('_card', [
    'icon' => $user !== null ? 'mail' : 'alert',
    'title' => $this->title,
    'lead' => null,
    'body' => ob_get_clean(),
]);
