<?php

/**
 * Email-safe call-to-action button (table + inline styles, works in Outlook).
 *
 * @var string $link
 * @var string $label
 */

use yii\helpers\Html;

?>
<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0;">
    <tr>
        <td style="border-radius:8px;background:#1f47e0;">
            <a href="<?= Html::encode($link) ?>"
                style="display:inline-block;padding:12px 22px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;">
                <?= Html::encode($label) ?>
            </a>
        </td>
    </tr>
</table>
<p style="font-size:12px;color:#64748b;">If the button doesn't work, copy this address into your browser:<br>
    <a href="<?= Html::encode($link) ?>" style="color:#1f47e0;word-break:break-all;">
        <?= Html::encode($link) ?>
    </a>
</p>