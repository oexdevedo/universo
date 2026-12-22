<?php

use humhub\helpers\Html;

/** @var humhub\modules\mentoria\models\MentoriaStudent $student */
/** @var humhub\modules\mentoria\models\MentoriaEncounter $encounter */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Plano de Ação #<?= (int)$encounter->encounter_number ?> — <?= Html::encode($student->name) ?></title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 32px;
            background: #f8fafc;
        }
        .sheet {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 36px 40px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 18px;
            margin-bottom: 24px;
        }
        .eyebrow {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #2563eb;
            font-weight: 700;
        }
        h1 {
            margin: 6px 0 4px;
            font-size: 22px;
            color: #0f172a;
        }
        .meta {
            font-size: 13px;
            color: #475569;
        }
        .plan-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 22px;
            white-space: pre-wrap;
            line-height: 1.65;
            font-size: 14px;
            color: #0f172a;
        }
        .footer {
            margin-top: 24px;
            font-size: 12px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }
        .print-actions {
            max-width: 780px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn {
            padding: 9px 16px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            text-decoration: none;
        }
        .btn-primary {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .print-actions { display: none; }
            .sheet { border: none; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
<div class="print-actions">
    <button type="button" class="btn btn-primary" data-print-btn="1">Imprimir / Salvar PDF</button>
    <button type="button" class="btn" data-close-btn="1">Fechar</button>
</div>
<script nonce="<?= Html::nonce() ?>">
document.addEventListener('click',function(e){if(e.target&&e.target.closest('[data-print-btn]'))window.print();if(e.target&&e.target.closest('[data-close-btn]'))window.close();});
</script>
<div class="sheet">
    <div class="header">
        <div>
            <div class="eyebrow">Mentoria EX Devedor • Plano de Ação</div>
            <h1>Encontro <?= (int)$encounter->encounter_number ?> — <?= Html::encode($encounter->title) ?></h1>
            <div class="meta">
                <strong>Mentorado(a):</strong> <?= Html::encode($student->name) ?>
                &nbsp;•&nbsp;
                <strong>Mês <?= (int)$encounter->month_number ?></strong>
                <?php if (!empty($encounter->protocol_code)): ?>
                    &nbsp;•&nbsp; Protocolo <?= Html::encode($encounter->protocol_code) ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="meta" style="text-align:right;">
            <div>Emitido em <?= date('d/m/Y') ?></div>
        </div>
    </div>

    <div class="plan-box"><?= Html::encode($encounter->action_plan ?: 'Sem plano de ação definido.') ?></div>

    <div class="footer">
        <span>Mentoria EX Devedor — Acompanhamento Financeiro</span>
        <span>Envie os comprovantes e dúvidas pelo portal após concluir as tarefas.</span>
    </div>
</div>
</body>
</html>
