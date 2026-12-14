<?php

/**
 * Mentoria EX Devedor — Acompanhamento de alunos, protocolos de 10 meses,
 * planos de ação, cofre de contratos/documentos e medidor de evolução.
 */

namespace humhub\modules\mentoria;

use humhub\modules\mentoria\models\MentoriaStudent;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use Yii;
use yii\helpers\Url;

class Module extends \humhub\components\Module
{
    public $icon = 'compass';

    public const STATUS_ACTIVE = 'ativo';
    public const STATUS_PAUSED = 'pausado';
    public const STATUS_COMPLETED = 'concluido';
    public const STATUS_CANCELED = 'cancelado';

    public const PHASE_DEBTS = 'fase1_dividas';
    public const PHASE_INVESTMENTS = 'fase2_investimentos';
    public const MENTOR_GROUP_NAME = 'Mentores EX Devedor';

    public static function ensureMentorGroup(): ?Group
    {
        $group = Group::find()->where(['name' => self::MENTOR_GROUP_NAME])->one();
        if ($group !== null) {
            return $group;
        }
        $group = new Group();
        $group->name = self::MENTOR_GROUP_NAME;
        $group->description = 'Equipe de mentores da Mentoria EX Devedor com acesso ao acompanhamento de alunos, protocolos e planos de ação.';
        $group->show_at_registration = 0;
        $group->show_at_directory = 1;
        if ($group->save(false)) {
            return $group;
        }
        return null;
    }

    public static function isAdmin(?User $user = null): bool
    {
        $user = $user ?? Yii::$app->user->identity;
        return $user instanceof User && $user->isSystemAdmin();
    }

    public static function isMentor(?User $user = null): bool
    {
        $user = $user ?? Yii::$app->user->identity;
        if (!$user instanceof User) {
            return false;
        }
        if ($user->isSystemAdmin()) {
            return true;
        }
        $group = Group::find()->where(['name' => self::MENTOR_GROUP_NAME])->one();
        if ($group !== null && GroupUser::find()->where(['group_id' => $group->id, 'user_id' => $user->id])->exists()) {
            return true;
        }
        if (Yii::$app->db->getTableSchema('mentoria_student', true) !== null) {
            return MentoriaStudent::find()->where(['mentor_id' => $user->id])->exists();
        }
        return false;
    }

    /**
     * @return User[]
     */
    public static function getMentorUsers(): array
    {
        $group = self::ensureMentorGroup();
        $ids = [];
        if ($group !== null) {
            $ids = GroupUser::find()->select('user_id')->where(['group_id' => $group->id])->column();
        }
        $adminGroupIds = Group::find()->select('id')->where(['is_admin_group' => 1])->column();
        if (!empty($adminGroupIds)) {
            $adminIds = GroupUser::find()->select('user_id')->where(['in', 'group_id', $adminGroupIds])->column();
            $ids = array_unique(array_merge($ids, $adminIds));
        }
        if (empty($ids)) {
            return User::find()->where(['status' => User::STATUS_ENABLED])->orderBy(['username' => SORT_ASC])->all();
        }
        return User::find()
            ->where(['status' => User::STATUS_ENABLED])
            ->andWhere(['in', 'id', $ids])
            ->orderBy(['username' => SORT_ASC])
            ->all();
    }

    public function getName()
    {
        return 'Mentoria EX Devedor';
    }

    public function getDescription()
    {
        return 'Gestão de mentorados (10 meses), protocolos de encontros, planos de ação, contratos e medidor de evolução.';
    }

    public function getConfigUrl()
    {
        return Url::to(['/mentoria/default/index']);
    }

    /**
     * @return array<string, array{label: string, color: string, icon: string}>
     */
    public static function getStudentStatuses(): array
    {
        return [
            self::STATUS_ACTIVE => ['label' => 'Em Mentoria', 'color' => '#2563eb', 'icon' => 'fa-play-circle'],
            self::STATUS_PAUSED => ['label' => 'Pausado', 'color' => '#d97706', 'icon' => 'fa-pause-circle'],
            self::STATUS_COMPLETED => ['label' => 'Concluído', 'color' => '#16a34a', 'icon' => 'fa-check-circle'],
            self::STATUS_CANCELED => ['label' => 'Cancelado', 'color' => '#dc2626', 'icon' => 'fa-times-circle'],
        ];
    }

    /**
     * @return array<string, array{label: string, short: string, color: string}>
     */
    public static function getPhases(): array
    {
        return [
            self::PHASE_DEBTS => [
                'label' => 'Fase 1 — Meses 1 a 3 (Organização, Dívidas & Negociação)',
                'short' => 'Fase 1: Dívidas & Organização',
                'color' => '#2563eb',
            ],
            self::PHASE_INVESTMENTS => [
                'label' => 'Fase 2 — Meses 4 a 10 (Investimentos & Sustentação)',
                'short' => 'Fase 2: Investimentos',
                'color' => '#0ea5e9',
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, badge: string, icon: string}>
     */
    public static function getEncounterStatuses(): array
    {
        return [
            'pendente' => ['label' => 'Pendente', 'badge' => 'slate', 'icon' => 'fa-clock-o'],
            'agendado' => ['label' => 'Agendado', 'badge' => 'blue', 'icon' => 'fa-calendar'],
            'concluido' => ['label' => 'Concluído', 'badge' => 'green', 'icon' => 'fa-check'],
            'remarcado' => ['label' => 'Remarcado', 'badge' => 'amber', 'icon' => 'fa-refresh'],
        ];
    }

    /**
     * @return array<string, array{label: string, icon: string}>
     */
    public static function getDocumentCategories(): array
    {
        return [
            'contrato' => ['label' => 'Contrato Assinado', 'icon' => 'fa-file-text-o'],
            'raio_x' => ['label' => 'Raio X Financeiro', 'icon' => 'fa-stethoscope'],
            'planilha_orcamento' => ['label' => 'Planilha / Orçamento', 'icon' => 'fa-table'],
            'acordo_divida' => ['label' => 'Acordo de Negociação', 'icon' => 'fa-handshake-o'],
            'comprovante_quitacao' => ['label' => 'Comprovante de Quitação', 'icon' => 'fa-check-square-o'],
            'extrato_investimento' => ['label' => 'Extrato / Aporte Investimentos', 'icon' => 'fa-line-chart'],
            'outros' => ['label' => 'Outro Documento', 'icon' => 'fa-paperclip'],
        ];
    }
}
