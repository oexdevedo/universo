<?php

use humhub\components\Migration;

/**
 * Adds multi-project Kanban boards (`task_board`, `task.board_id`)
 * and standalone checklists (`task_checklist`, `task_checklist_item`).
 */
class m261130_060000_boards_and_checklists extends Migration
{
    public function safeUp()
    {
        $now = time();

        // 1. Project Kanban Boards table
        if ($this->db->schema->getTableSchema('task_board', true) === null) {
            $this->createTable('task_board', [
                'id' => $this->primaryKey(),
                'name' => $this->string(120)->notNull(),
                'description' => $this->string(500),
                'color' => $this->string(24)->notNull()->defaultValue('blue'),
                'icon' => $this->string(40)->notNull()->defaultValue('fa-columns'),
                'creator_id' => $this->integer()->notNull(),
                'position' => $this->integer()->notNull()->defaultValue(0),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_task_board_position', 'task_board', ['position', 'id']);
            $this->createIndex('idx_task_board_creator', 'task_board', ['creator_id']);
        }

        // 2. Link tasks to a project board
        $taskSchema = $this->db->schema->getTableSchema('task', true);
        if ($taskSchema !== null && $taskSchema->getColumn('board_id') === null) {
            $this->addColumn('task', 'board_id', $this->integer()->null()->after('id'));
            $this->createIndex('idx_task_board_id', 'task', ['board_id']);
        }

        // 3. Standalone Checklists tables
        if ($this->db->schema->getTableSchema('task_checklist', true) === null) {
            $this->createTable('task_checklist', [
                'id' => $this->primaryKey(),
                'title' => $this->string(160)->notNull(),
                'description' => $this->string(500),
                'board_id' => $this->integer()->null(),
                'color' => $this->string(24)->notNull()->defaultValue('blue'),
                'due_date' => $this->string(10)->null(),
                'creator_id' => $this->integer()->notNull(),
                'created_at' => $this->integer()->notNull(),
                'updated_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_task_checklist_creator', 'task_checklist', ['creator_id']);
            $this->createIndex('idx_task_checklist_board', 'task_checklist', ['board_id']);
        }

        if ($this->db->schema->getTableSchema('task_checklist_item', true) === null) {
            $this->createTable('task_checklist_item', [
                'id' => $this->primaryKey(),
                'checklist_id' => $this->integer()->notNull(),
                'title' => $this->string(255)->notNull(),
                'is_done' => $this->tinyInteger(1)->notNull()->defaultValue(0),
                'position' => $this->integer()->notNull()->defaultValue(0),
                'completed_at' => $this->integer()->null(),
                'created_at' => $this->integer()->notNull(),
            ]);

            $this->createIndex('idx_task_checklist_item_list', 'task_checklist_item', ['checklist_id', 'position']);
        }

        // 4. Seed starter project boards if table is empty
        $boardCount = (int)(new \yii\db\Query())->from('task_board')->count('*', $this->db);
        $ownerId = (int)((new \yii\db\Query())->select('id')->from('user')->orderBy(['id' => SORT_ASC])->scalar($this->db) ?: 1);

        if ($boardCount === 0) {
            $this->insert('task_board', [
                'name' => 'Operação & Gestão',
                'description' => 'Rotinas administrativas, contratos, financeiro e metas da equipe.',
                'color' => 'blue',
                'icon' => 'fa-columns',
                'creator_id' => $ownerId,
                'position' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $opsId = (int)$this->db->getLastInsertID();

            $this->insert('task_board', [
                'name' => 'Marketing & Lançamento',
                'description' => 'Campanhas, conteúdo, blog, webinar, eventos e redes sociais.',
                'color' => 'coral',
                'icon' => 'fa-rocket',
                'creator_id' => $ownerId,
                'position' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $mktId = (int)$this->db->getLastInsertID();

            $this->insert('task_board', [
                'name' => 'Comercial & Produto',
                'description' => 'Propostas comerciais, leads prioritários, CRM, preços e cadastros.',
                'color' => 'emerald',
                'icon' => 'fa-briefcase',
                'creator_id' => $ownerId,
                'position' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $comId = (int)$this->db->getLastInsertID();

            // Distribute existing tasks sensibly across starter project boards
            if ($taskSchema !== null) {
                $tasks = (new \yii\db\Query())->select(['id', 'title'])->from('task')->where(['board_id' => null])->all($this->db);
                foreach ($tasks as $t) {
                    $titleLower = mb_strtolower((string)$t['title'], 'UTF-8');
                    if (preg_match('/campanha|webinar|blog|instagram|identidade|evento|imprensa|release/u', $titleLower)) {
                        $targetBoard = $mktId;
                    } elseif (preg_match('/comercial|preço|lead|catálogo|crm|formulário|cliente|suporte/u', $titleLower)) {
                        $targetBoard = $comId;
                    } else {
                        $targetBoard = $opsId;
                    }
                    $this->update('task', ['board_id' => $targetBoard], ['id' => (int)$t['id']]);
                }
            }

            // Seed 2 starter checklists linked to projects
            $checklistCount = (int)(new \yii\db\Query())->from('task_checklist')->count('*', $this->db);
            if ($checklistCount === 0) {
                $this->insert('task_checklist', [
                    'title' => 'Rotina Diária de Operação',
                    'description' => 'Verificações essenciais do início do dia para manter tudo em ordem.',
                    'board_id' => $opsId,
                    'color' => 'blue',
                    'due_date' => date('Y-m-d'),
                    'creator_id' => $ownerId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $cl1 = (int)$this->db->getLastInsertID();

                $items1 = [
                    ['Revisar alertas de tarefas atrasadas e solicitações', 1],
                    ['Conferir atendimentos pendentes no WhatsApp', 0],
                    ['Validar contratos e documentos fiscais do dia', 0],
                    ['Atualizar status dos cards no quadro da equipe', 0],
                ];
                foreach ($items1 as $idx => [$text, $done]) {
                    $this->insert('task_checklist_item', [
                        'checklist_id' => $cl1,
                        'title' => $text,
                        'is_done' => $done,
                        'position' => $idx + 1,
                        'completed_at' => $done ? $now : null,
                        'created_at' => $now,
                    ]);
                }

                $this->insert('task_checklist', [
                    'title' => 'Checklist de Lançamento',
                    'description' => 'Etapas obrigatórias antes de publicar uma nova campanha.',
                    'board_id' => $mktId,
                    'color' => 'coral',
                    'due_date' => date('Y-m-d', strtotime('+2 days')),
                    'creator_id' => $ownerId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $cl2 = (int)$this->db->getLastInsertID();

                $items2 = [
                    ['Revisar copy da Landing Page e links de pagamento', 1],
                    ['Testar QR Code e página de links no celular', 1],
                    ['Aprovar criativos para Instagram e anúncios', 0],
                    ['Configurar mensagem de boas-vindas no WhatsApp', 0],
                ];
                foreach ($items2 as $idx => [$text, $done]) {
                    $this->insert('task_checklist_item', [
                        'checklist_id' => $cl2,
                        'title' => $text,
                        'is_done' => $done,
                        'position' => $idx + 1,
                        'completed_at' => $done ? $now : null,
                        'created_at' => $now,
                    ]);
                }
            }
        }
    }

    public function safeDown()
    {
        if ($this->db->schema->getTableSchema('task_checklist_item', true) !== null) {
            $this->dropTable('task_checklist_item');
        }
        if ($this->db->schema->getTableSchema('task_checklist', true) !== null) {
            $this->dropTable('task_checklist');
        }
        $taskSchema = $this->db->schema->getTableSchema('task', true);
        if ($taskSchema !== null && $taskSchema->getColumn('board_id') !== null) {
            $this->dropIndex('idx_task_board_id', 'task');
            $this->dropColumn('task', 'board_id');
        }
        if ($this->db->schema->getTableSchema('task_board', true) !== null) {
            $this->dropTable('task_board');
        }
    }
}
