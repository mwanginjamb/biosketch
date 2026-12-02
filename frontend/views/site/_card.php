<?php

declare(strict_types=1);

/**
 * Narrow centred card used by the account pages (sign up, confirm, reset).
 *
 * @var yii\web\View $this
 * @var string       $icon     'mail' | 'check' | 'key' | 'alert'
 * @var string       $title
 * @var string|null  $lead     plain text under the title
 * @var string       $body     HTML
 */

use yii\helpers\Html;

$icons = [
    'mail' => 'M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75',
    'check' => 'm4.5 12.75 6 6 9-13.5',
    'key' => 'M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z',
    'alert' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
];
$tone = ($icon ?? 'mail') === 'alert' ? 'bg-amber-50 text-amber-600' : 'bg-brand-50 text-brand-600';
?>
<div class="mx-auto w-full max-w-md">
    <div class="card p-6 sm:p-8">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl <?= $tone ?>">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="<?= $icons[$icon ?? 'mail'] ?>" />
            </svg>
        </span>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">
            <?= Html::encode($title) ?>
        </h1>
        <?php if (!empty($lead)): ?>
            <p class="mt-1 text-sm text-slate-500">
                <?= Html::encode($lead) ?>
            </p>
        <?php endif; ?>
        <div class="mt-6">
            <?= $body ?>
        </div>
    </div>
</div>