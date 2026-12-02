<?php

/**
 * @var yii\web\View    $this
 * @var app\models\User $user
 * @var string          $link
 * @var int             $hours
 */

use yii\helpers\Html;

$this->title = 'Confirm your email';
?>
<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#0f172a;max-width:560px;">
    <p>Hi
        <?= Html::encode(ucwords($user->username)) ?>,
    </p>
    <p>Thanks for signing up for
        <?= Html::encode(Yii::$app->name) ?>. Open the link below, then press
        <strong>Confirm my email</strong> on the page to activate your account.
    </p>

    <?= $this->render('_button', ['link' => $link, 'label' => 'Confirm my email']) ?>

    <p style="font-size:13px;color:#64748b;">The link works for
        <?= (int) $hours ?> hours. If you didn't create an account,
        ignore this email: nothing happens unless the button on the page is pressed.
    </p>
</div>