<?php

namespace humhub\modules\mentoria\components;

use humhub\modules\mentoria\Module;

/**
 * Catálogo oficial dos Protocolos da Mentoria EX Devedor (10 meses / 16 encontros).
 *
 * - Meses 1 a 3: 3 encontros mensais (9 encontros) — Organização, Mentalidade, Dívidas e Negociação.
 * - Meses 4 a 10: 1 encontro mensal (7 encontros) — Investimentos, Patrimônio e Educação Contínua.
 */
class ProtocolCatalog
{
    /**
     * @return array<int, array{
     *   encounter_number: int,
     *   month_number: int,
     *   phase: string,
     *   protocol_code: string,
     *   title: string,
     *   mentor_protocol: string,
     *   attention_points: string,
     *   default_action_plan: string
     * }>
     */
    public static function getDefaultEncounters(): array
    {
        return [
            // ======================== MÊS 1 (3 Encontros) ========================
            [
                'encounter_number' => 1,
                'month_number' => 1,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '1.0.1 / 1.1.1',
                'title' => 'Raio X Financeiro & Organização Financeira',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Acolhimento (10 min): Receber sem julgamentos, validar o passo corajoso de buscar ajuda e alinhar expectativas dos 10 meses.\n"
                    . "2. Diagnóstico Raio X (20 min): Mapear todas as fontes de receita, despesas fixas, variáveis e eventuais. Identificar ralos financeiros.\n"
                    . "3. Introdução ao Orçamento (20 min): Apresentar a estrutura 50/30/20 (ou 50/30/10/10 adaptada à realidade de endividamento) e definir cortes imediatos.\n"
                    . "4. Fechamento e Tarefa (10 min): Combinar preenchimento da planilha Raio X e levantamento completo de contratos/dívidas para o próximo encontro.",
                'attention_points' => "• Sensibilidade: ouvir atentamente sem julgamentos, criando ambiente seguro.\n"
                    . "• Clareza didática: simplificar conceitos e evitar jargões técnicos.\n"
                    . "• Engajamento: confirmar se o aluno entendeu como preencher a planilha.\n"
                    . "• Adaptabilidade: ajustar percentuais do orçamento à realidade atual do aluno.\n"
                    . "• Motivação: celebrar o simples fato de o aluno estar olhando para os números.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 1: RAIO X E ORGANIZAÇÃO FINANCEIRA\n\n"
                    . "1. Preencher a Planilha Raio X:\n"
                    . "   [ ] Registrar todas as fontes de receita (salário, renda extra, etc.).\n"
                    . "   [ ] Registrar todas as despesas divididas em fixas, variáveis e eventuais.\n\n"
                    . "2. Registrar Gastos Diários (7 dias):\n"
                    . "   [ ] Anotar todos os gastos do dia a dia (do café ao transporte) para tirar o consumo do piloto automático.\n\n"
                    . "3. Refletir sobre Prioridades:\n"
                    . "   [ ] Listar 3 despesas não essenciais que podem ser reduzidas imediatamente.\n\n"
                    . "4. Levantar Contratos e Dívidas:\n"
                    . "   [ ] Reunir faturas de cartão, empréstimos e financiamentos (valor, juros, vencimento e parcelas restantes) e enviar na plataforma.",
            ],
            [
                'encounter_number' => 2,
                'month_number' => 1,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '1.2.2',
                'title' => 'Mentalidade Financeira & Quebra de Crenças',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Acolhimento e Revisão do Raio X (10 min): Revisar o que o aluno percebeu ao mapear receitas e gastos diários.\n"
                    . "2. Diagnóstico de Crenças Financeiras (15 min): Explorar a primeira lembrança sobre dinheiro, como a família lidava com finanças e crenças limitantes.\n"
                    . "3. Ressignificação & Gatilhos (20 min): Identificar gatilhos emocionais de compra por impulso, culpa ou escapismo. Substituir por metas visuais claras.\n"
                    . "4. Compromisso Prático (15 min): Definir uma regra de espera de 48h antes de compras não essenciais e alinhar rotina semanal de 30 min para finanças.",
                'attention_points' => "• Atenção a sinais de vergonha, culpa ou autossabotagem.\n"
                    . "• Nunca comparar o aluno com outros mentorados.\n"
                    . "• Validar pequenas vitórias da primeira semana (anotação de gastos, cortes iniciais).\n"
                    . "• Observar se há terceiros (cônjuge/família) influenciando o comportamento de gastos.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 2: MENTALIDADE FINANCEIRA\n\n"
                    . "1. Diário de Gatilhos Emocionais:\n"
                    . "   [ ] Sempre que sentir vontade de comprar por impulso, anotar qual emoção estava sentindo (ansiedade, cansaço, estresse).\n\n"
                    . "2. Regra das 48 Horas:\n"
                    . "   [ ] Adiar qualquer compra não planejada por 48 horas antes de decidir.\n\n"
                    . "3. Ritual Semanal das Finanças:\n"
                    . "   [ ] Reservar 30 minutos fixos na semana (ex.: domingo à noite) para atualizar o orçamento.\n\n"
                    . "4. Preparar Mapa Completo de Dívidas:\n"
                    . "   [ ] Finalizar a lista de todos os credores para iniciarmos a estratégia de quitação no Encontro 3.",
            ],
            [
                'encounter_number' => 3,
                'month_number' => 1,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '2.1.4',
                'title' => 'Estratégia de Dívidas — Parte 1 (Mapeamento & Métodos)',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Revisão do Mês 1 (10 min): Conferir fluxo de caixa atual e quanto sobra (ou falta) por mês.\n"
                    . "2. Raio X das Dívidas (20 min): Classificar todas as dívidas (valor original, saldo devedor atual, CET/juros, risco jurídico/garantia).\n"
                    . "3. Escolha do Método (20 min): Explicar e escolher junto ao aluno entre Bola de Neve (menor saldo primeiro), Avalanche (maior juros primeiro) ou Tudo ou Nada (acordos pontuais).\n"
                    . "4. Tarefa (10 min): Definir a lista priorizada e iniciar levantamento de propostas de quitação.",
                'attention_points' => "• Não prometer milagres nem sugerir novos empréstimos sem análise rigorosa do CET.\n"
                    . "• Verificar dívidas com garantia (imóvel/veículo) ou serviços essenciais que têm prioridade absoluta.\n"
                    . "• Garantir que o valor destinado às dívidas caiba no orçamento real sem gerar novas dívidas no mês.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 3: ESTRATÉGIA DE DÍVIDAS (PARTE 1)\n\n"
                    . "1. Tabela Oficial de Priorização:\n"
                    . "   [ ] Ordenar todas as dívidas conforme o método definido (Bola de Neve / Avalanche).\n\n"
                    . "2. Estancar Sangramento:\n"
                    . "   [ ] Bloquear ou reduzir limite de cartões que geram rotativo e cancelar assinaturas ociosas.\n\n"
                    . "3. Definir Capacidade Mensal de Pagamento:\n"
                    . "   [ ] Separar o valor exato (R$) que será direcionado exclusivamente para acordos e quitações neste mês.\n\n"
                    . "4. Enviar Planilha Atualizada:\n"
                    . "   [ ] Subir a planilha de dívidas atualizada no portal antes do Encontro 4.",
            ],

            // ======================== MÊS 2 (3 Encontros) ========================
            [
                'encounter_number' => 4,
                'month_number' => 2,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '2.2.5',
                'title' => 'Estratégia de Dívidas — Parte 2 (Plano de Quitação & Caixa)',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Revisão da Tabela de Dívidas (15 min): Conferir se todas as dívidas e juros foram mapeados corretamente.\n"
                    . "2. Plano de Ataque & Renda Extra (20 min): Montar cronograma de quitação com metas mensais e avaliar oportunidades de renda extra ou venda de itens parados.\n"
                    . "3. Estratégia de Caixa para Acordos (15 min): Estruturar reserva de negociação (dinheiro na mão dá poder de desconto).\n"
                    . "4. Encerramento (10 min): Definir as primeiras 1 a 2 dívidas alvo para negociação.",
                'attention_points' => "• Evitar que o aluno feche acordos apressados com parcelas que não cabem no bolso (risco de quebra de acordo).\n"
                    . "• Reforçar que juntar caixa para quitar à vista pode gerar descontos de 50% a 90% em dívidas antigas.\n"
                    . "• Acompanhar disciplina de orçamento para não usar o limite do cheque especial.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 4: ESTRATÉGIA DE DÍVIDAS (PARTE 2)\n\n"
                    . "1. Definir Alvos do Mês 2:\n"
                    . "   [ ] Selecionar as 2 dívidas prioritárias que serão atacadas primeiro.\n\n"
                    . "2. Caixa de Negociação:\n"
                    . "   [ ] Direcionar a sobra mensal + eventual renda extra para conta separada de negociação.\n\n"
                    . "3. Levantar Contatos dos Credores:\n"
                    . "   [ ] Anotar canais oficiais de cobrança/negociação (Serasa, Consumidor.gov, ouvidoria, banco) sem fechar nada ainda.",
            ],
            [
                'encounter_number' => 5,
                'month_number' => 2,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '2.3.6',
                'title' => 'Planejamento Financeiro Mês 2 & Reserva Inicial',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Auditoria do Mês 1 (15 min): Comparar o planejado vs. realizado no primeiro mês.\n"
                    . "2. Ajustes Finos de Orçamento (20 min): Corrigir desvios, revisar metas de economia e otimizar custos fixos.\n"
                    . "3. Mini Reserva de Emergência (15 min): Estruturar o colchão inicial de segurança para evitar voltar ao crédito em imprevistos.\n"
                    . "4. Preparação para Negociação (10 min): Alinhar números finais antes de entrar em contato com credores.",
                'attention_points' => "• Verificar se o aluno realmente anotou os gastos durante o Mês 1.\n"
                    . "• Se houve furo no orçamento, tratar como dado para ajuste, nunca como fracasso.\n"
                    . "• Garantir que a mini reserva esteja separada da conta corrente do dia a dia.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 5: PLANEJAMENTO MÊS 2\n\n"
                    . "1. Fechamento do Mês 1:\n"
                    . "   [ ] Enviar extrato consolidado / planilha com o realizado do Mês 1.\n\n"
                    . "2. Ajuste de Metas:\n"
                    . "   [ ] Aplicar os ajustes de teto de gastos nas categorias que estouraram.\n\n"
                    . "3. Aporte na Mini Reserva:\n"
                    . "   [ ] Transferir o valor combinado para a reserva de emergência inicial (conta separada com liquidez diária).",
            ],
            [
                'encounter_number' => 6,
                'month_number' => 2,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '3.1.7',
                'title' => 'Técnicas de Negociação & Gestão das Emoções',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Gestão Emocional na Negociação (15 min): Trabalhar medo, vergonha e ansiedade diante de cobradores.\n"
                    . "2. Fundamentos de Negociação (20 min): Ensinar âncora de preço, limite máximo de pagamento, silêncio estratégico e registro de protocolo.\n"
                    . "3. Roteiro de Abordagem (15 min): Construir script personalizado para a primeira negociação (apresentação, proposta inicial, resposta a objeções).\n"
                    . "4. Tarefa Prática (10 min): Simular por escrito e realizar o primeiro contato real ou cotação.",
                'attention_points' => "• Verificar se o aluno sabe dizer 'não' quando a parcela oferecida pelo banco for abusiva.\n"
                    . "• Reforçar que nunca se aceita acordo na pressão da ligação sem ler o termo por escrito.\n"
                    . "• Mapear objeções prováveis do credor específico do aluno.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 6: NEGOCIAÇÃO E EMOÇÕES\n\n"
                    . "1. Script de Negociação:\n"
                    . "   [ ] Escrever o roteiro completo para a dívida alvo (proposta inicial, teto máximo e respostas a objeções).\n\n"
                    . "2. Controle Emocional:\n"
                    . "   [ ] Listar os 3 principais gatilhos emocionais ao falar com credores e a estratégia para manter a calma.\n\n"
                    . "3. Primeiro Contato / Cotação:\n"
                    . "   [ ] Consultar proposta atual do credor e registrar protocolo/print para analisarmos juntos na prática.",
            ],

            // ======================== MÊS 3 (3 Encontros) ========================
            [
                'encounter_number' => 7,
                'month_number' => 3,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '3.2.8',
                'title' => 'Técnicas de Negociação Prática & Simulação',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Feedback das Primeiras Tentativas (15 min): Analisar propostas recebidas e postura do aluno nas conversas.\n"
                    . "2. Técnicas Avançadas de Persuasão (15 min): Contraproposta firme, uso do tempo a favor do devedor, escalonamento para ouvidoria/Bacen/Procon.\n"
                    . "3. Simulação (Roleplay) ao Vivo (20 min): Mentor faz o papel do cobrador com objeções difíceis e dá feedback imediato.\n"
                    . "4. Checklist de Avaliação (10 min): Validar preparação pré-negociação e fechar plano de ação da semana.",
                'attention_points' => "• Avaliar clareza, tom de voz firme e respeito aos limites financeiros definidos.\n"
                    . "• Reforçar que cada 'não' recebido do cobrador faz parte do processo até chegar ao desconto real.\n"
                    . "• Exigir sempre boleto/termo oficial com quitação total da dívida antes de pagar.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 7: NEGOCIAÇÃO NA PRÁTICA\n\n"
                    . "1. Executar Negociação Real:\n"
                    . "   [ ] Realizar a abordagem aplicando o script e as técnicas treinadas no roleplay.\n\n"
                    . "2. Validar Termos Antes do Pagamento:\n"
                    . "   [ ] Enviar o termo do acordo para conferência (valor total, CET, baixa de restrição) antes de pagar.\n\n"
                    . "3. Arquivar Comprovantes:\n"
                    . "   [ ] Subir acordo assinado e comprovante de quitação no módulo para atualizar seu Medidor de Evolução.",
            ],
            [
                'encounter_number' => 8,
                'month_number' => 3,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '3.3.9',
                'title' => 'Planejamento Financeiro Mês 3 & Consolidação',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Revisão de Resultados de Negociação (20 min): Contabilizar dívidas quitadas, parcelas renegociadas e economia total gerada.\n"
                    . "2. Consolidação do Orçamento (20 min): Reorganizar o fluxo mensal agora com as parcelas antigas eliminadas ou reduzidas.\n"
                    . "3. Meta de Reserva de Emergência (15 min): Definir meta de 3 a 6 meses de custo de vida.\n"
                    . "4. Preparação para Fase 2 (5 min): Introduzir a transição do foco em dívidas para multiplicação e investimentos.",
                'attention_points' => "• Cuidado com o 'efeito alívio': quando sobra dinheiro após quitar dívida, o aluno pode voltar a gastar sem perceber.\n"
                    . "• Redirecionar imediatamente o valor que ia para a dívida para a reserva/próxima meta.\n"
                    . "• Verificar se todas as baixas de restrição (Serasa/SPC) foram solicitadas após quitação.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 8: PLANEJAMENTO MÊS 3\n\n"
                    . "1. Atualizar Mapa de Dívidas:\n"
                    . "   [ ] Marcar dívidas quitadas e calcular a economia obtida até aqui.\n\n"
                    . "2. Redirecionar Fluxo Liberado:\n"
                    . "   [ ] Transferir o valor das parcelas quitadas para a Reserva de Emergência ou próxima dívida da fila.\n\n"
                    . "3. Conferir Nome Limpo / Restrições:\n"
                    . "   [ ] Consultar CPF (Serasa/Registrato) para validar baixas dos acordos pagos.",
            ],
            [
                'encounter_number' => 9,
                'month_number' => 3,
                'phase' => Module::PHASE_DEBTS,
                'protocol_code' => '3.4.9',
                'title' => 'Fechamento Fase 1 & Transição para Investimentos',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Balanço dos 3 Primeiros Meses (20 min): Comparar foto do Dia 1 vs. Hoje (dívidas, organização, hábitos).\n"
                    . "2. Auditoria de Prontidão para Investir (20 min): Avaliar se o aluno tem superávit mensal consistente e plano claro para dívidas remanescentes.\n"
                    . "3. Alinhamento da Fase 2 (15 min): Explicar a dinâmica mensal (1 encontro/mês nos próximos 7 meses) focada em investimentos e patrimônio.\n"
                    . "4. Celebração & Próximo Passo (5 min): Reconhecer a evolução e preparar o terreno para Investimentos Parte 1.",
                'attention_points' => "• Avaliar honestamente se o aluno atingiu o nível esperado da Fase 1 antes de acelerar investimentos.\n"
                    . "• Se ainda restam dívidas parceladas de longo prazo com juros baixos, definir como conviver com elas enquanto constrói reserva.\n"
                    . "• Celebrar a mudança de identidade: de devedor para investidor.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 9: TRANSIÇÃO PARA INVESTIMENTOS\n\n"
                    . "1. Consolidado Trimestral:\n"
                    . "   [ ] Enviar resumo dos 3 primeiros meses (total quitado, economia total e saldo atual da reserva).\n\n"
                    . "2. Definir Meta de Aporte Mensal:\n"
                    . "   [ ] Estabelecer o valor fixo mensal que será investido a partir do Mês 4.\n\n"
                    . "3. Estudo Preparatório:\n"
                    . "   [ ] Listar 3 dúvidas sobre Renda Fixa e corretoras para o Encontro 10.",
            ],

            // ======================== MESES 4 A 10 (1 Encontro/Mês = 7 Encontros) ========================
            [
                'encounter_number' => 10,
                'month_number' => 4,
                'phase' => Module::PHASE_INVESTMENTS,
                'protocol_code' => '4.1.10',
                'title' => 'Investimentos Parte 1 — Fundamentos, Perfil & Renda Fixa',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Acolhimento e Revisão Mensal (10 min): Conferir fechamento financeiro do mês e evolução da reserva.\n"
                    . "2. Conceitos Fundamentais (15 min): Segurança, liquidez, rentabilidade, juros compostos e inflação.\n"
                    . "3. Perfil de Investidor (15 min): Identificar perfil (conservador, moderado, arrojado) e objetivos de curto/médio/longo prazo.\n"
                    . "4. Planejamento do Primeiro Investimento (20 min): Renda Fixa (Tesouro Selic, CDB liquidez diária, LCI/LCA) e abertura de conta em corretora.",
                'attention_points' => "• Não recomendar ativos arriscados antes da Reserva de Emergência estar sólida.\n"
                    . "• Desmistificar que precisa de muito dinheiro para começar a investir.\n"
                    . "• Alertar contra promessas de retorno rápido, pirâmides e 'dicas quentes'.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 10: INTRODUÇÃO AOS INVESTIMENTOS\n\n"
                    . "1. Teste de Perfil de Investidor:\n"
                    . "   [ ] Realizar o questionário de perfil (Suitability) e registrar seu resultado.\n\n"
                    . "2. Abertura de Conta em Corretora:\n"
                    . "   [ ] Abrir conta em corretora sólida (taxa zero para Renda Fixa/Tesouro).\n\n"
                    . "3. Planejar Primeiro Aporte:\n"
                    . "   [ ] Realizar o primeiro aporte em Renda Fixa com liquidez diária (Tesouro Selic ou CDB 100%+ CDI) e enviar comprovante.",
            ],
            [
                'encounter_number' => 11,
                'month_number' => 5,
                'phase' => Module::PHASE_INVESTMENTS,
                'protocol_code' => '4.2.10 / 4.2.11',
                'title' => 'Investimentos Parte 2 — Corretoras, Liquidez & Estratégia',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Revisão do Primeiro Aporte (10 min): Conferir como foi a experiência prática na corretora.\n"
                    . "2. Aprofundamento em Produtos (20 min): Tesouro IPCA+, Prefixados, CDBs com prazo, LCI/LCA, FGC e imposto de renda (tabela regressiva).\n"
                    . "3. Conceito de Liquidez & Casamento de Prazos (20 min): Alinhar cada investimento à data do objetivo.\n"
                    . "4. Comportamentos Sustentáveis (10 min): Constância nos aportes mensais acima de tentar adivinhar taxas.",
                'attention_points' => "• Verificar se o aluno não travou dinheiro que pode precisar no curto prazo em ativos sem liquidez.\n"
                    . "• Garantir compreensão sobre marcação a mercado em Tesouro IPCA+ e Prefixado.\n"
                    . "• Reforçar o hábito de investir logo que recebe ('pague-se primeiro').",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 11: ESTRATÉGIA DE INVESTIMENTOS\n\n"
                    . "1. Divisão por Objetivos:\n"
                    . "   [ ] Separar os aportes em caixinhas: Curto Prazo (Reserva), Médio Prazo (1-3 anos) e Longo Prazo.\n\n"
                    . "2. Automatizar Aporte Mensal:\n"
                    . "   [ ] Agendar transferência automática no dia do pagamento para a corretora.\n\n"
                    . "3. Enviar Extrato:\n"
                    . "   [ ] Subir print/extrato da carteira no portal para acompanhamento de evolução.",
            ],
            [
                'encounter_number' => 12,
                'month_number' => 6,
                'phase' => Module::PHASE_INVESTMENTS,
                'protocol_code' => '4.3.12',
                'title' => 'Acompanhamento de Carteira & Constância de Aportes',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Auditoria de Meio de Jornada (15 min): Revisar evolução patrimonial do Mês 1 ao Mês 6.\n"
                    . "2. Análise da Carteira Atual (20 min): Avaliar rentabilidade, liquidez e aderência ao plano.\n"
                    . "3. Superando Platôs Financeiros (15 min): Estratégias para aumentar margem de aporte (otimização de gastos ou aumento de renda).\n"
                    . "4. Metas do 2º Semestre (10 min): Definir marco patrimonial para o final do 10º mês.",
                'attention_points' => "• Atenção à queda de motivação comum no meio da jornada.\n"
                    . "• Checar se houve algum resgate indevido da reserva e entender o motivo.\n"
                    . "• Validar se o orçamento continua saudável sem novas dívidas de consumo.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 12: CONSTÂNCIA E APORTES\n\n"
                    . "1. Balanço de 6 Meses:\n"
                    . "   [ ] Registrar patrimônio total acumulado e comparar com a meta.\n\n"
                    . "2. Desafio +10% no Aporte:\n"
                    . "   [ ] Buscar uma otimização ou renda extra para elevar o aporte mensal em pelo menos 10%.\n\n"
                    . "3. Manter Zero Dívidas Novas:\n"
                    . "   [ ] Manter cartão de crédito 100% dentro do orçamento planejado.",
            ],
            [
                'encounter_number' => 13,
                'month_number' => 7,
                'phase' => Module::PHASE_INVESTMENTS,
                'protocol_code' => '4.4.13',
                'title' => 'Diversificação, Renda Variável & Grandes Objetivos',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Revisão de Carteira e Reserva (15 min): Confirmar que a reserva de emergência está protegida.\n"
                    . "2. Introdução à Diversificação / Renda Variável (25 min): FIIs, ETFs, Ações — quando faz sentido, riscos e visão de longo prazo.\n"
                    . "3. Grandes Objetivos (Casa Própria / Troca de Bem / Liberdade) (15 min): Aplicar checklist de compra consciente (entrada, juros, parcela <= 25-30% da renda).\n"
                    . "4. Próximo Passo (5 min): Definir alocação percentual alvo da carteira.",
                'attention_points' => "• Só avançar para Renda Variável se o aluno tiver reserva formada e emocional estável para volatilidade.\n"
                    . "• Se o aluno sonha com casa própria ou carro, usar o checklist EX Devedor para evitar novo endividamento destrutivo.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 13: DIVERSIFICAÇÃO E OBJETIVOS\n\n"
                    . "1. Definir Alocação Alvo:\n"
                    . "   [ ] Escrever a divisão ideal da carteira (ex.: 80% Renda Fixa / 20% FIIs ou ETFs).\n\n"
                    . "2. Planejamento de Grande Objetivo:\n"
                    . "   [ ] Caso tenha meta de imóvel/bem, preencher o checklist de viabilidade e cronograma de entrada.\n\n"
                    . "3. Aporte do Mês 7:\n"
                    . "   [ ] Executar aporte seguindo a nova estratégia e anexar extrato.",
            ],
            [
                'encounter_number' => 14,
                'month_number' => 8,
                'phase' => Module::PHASE_INVESTMENTS,
                'protocol_code' => '4.5.14',
                'title' => 'Proteção Patrimonial, Seguros & Eficiência Fiscal',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Revisão de Carteira (15 min): Analisar aportes e rendimentos do mês.\n"
                    . "2. Proteção Patrimonial (20 min): Avaliar necessidade de seguros (vida/saúde/patrimonial) para proteger a família sem voltar às dívidas em emergências graves.\n"
                    . "3. Rebalanceamento & Eficiência (15 min): Como rebalancear carteira com novos aportes sem girar patrimônio à toa.\n"
                    . "4. Encerramento (10 min): Planejar últimos 2 meses da mentoria.",
                'attention_points' => "• Verificar se o aluno não está pagando seguros/títulos de capitalização ruins no banco.\n"
                    . "• Reforçar que seguro é proteção, não investimento (títulos de capitalização devem ser evitados).\n"
                    . "• Avaliar evolução de autonomia: o aluno já consegue tomar decisões sozinho?",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 14: PROTEÇÃO E EFICIÊNCIA\n\n"
                    . "1. Auditoria Bancária:\n"
                    . "   [ ] Revisar tarifas bancárias, pacotes e produtos ineficientes (títulos de capitalização, previdência cara).\n\n"
                    . "2. Rebalanceamento via Aporte:\n"
                    . "   [ ] Direcionar o aporte do Mês 8 para a classe de ativo mais distante da meta.\n\n"
                    . "3. Atualizar Evolução:\n"
                    . "   [ ] Subir extrato atualizado no módulo.",
            ],
            [
                'encounter_number' => 15,
                'month_number' => 9,
                'phase' => Module::PHASE_INVESTMENTS,
                'protocol_code' => '4.6.15',
                'title' => 'Aceleração Patrimonial & Planejamento de Longo Prazo',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Revisão dos 9 Meses (15 min): Avaliar consistência nos aportes e ausência de novas dívidas ruins.\n"
                    . "2. Projeção de Independência Financeira (25 min): Simular juros compostos para 5, 10 e 20 anos com o aporte atual.\n"
                    . "3. Preparação para Autonomia (15 min): Identificar pontos que o aluno ainda sente insegurança para sanar antes da formatura no Mês 10.\n"
                    . "4. Tarefa Final de Preparação (5 min): Consolidar dossiê completo da jornada.",
                'attention_points' => "• Começar a preparar o aluno emocionalmente para o fim do acompanhamento (Mês 10).\n"
                    . "• Verificar contrato: alertar sobre encerramento no próximo mês e eventual renovação/comunidade.\n"
                    . "• Reforçar confiança e protagonismo do aluno.",
                'default_action_plan' => "PLANO DE AÇÃO — ENCONTRO 15: PROJEÇÃO DE LONGO PRAZO\n\n"
                    . "1. Mapa de Liberdade Financeira:\n"
                    . "   [ ] Registrar metas financeiras para 1, 3 e 5 anos pós-mentoria.\n\n"
                    . "2. Dúvidas Finais:\n"
                    . "   [ ] Listar todos os temas que deseja revisar no encontro de encerramento.\n\n"
                    . "3. Consolidar Documentos:\n"
                    . "   [ ] Garantir que todos os comprovantes e extratos estejam atualizados na plataforma.",
            ],
            [
                'encounter_number' => 16,
                'month_number' => 10,
                'phase' => Module::PHASE_INVESTMENTS,
                'protocol_code' => '5.1.12',
                'title' => 'Conclusão, Educação Financeira Contínua & Sustentação',
                'mentor_protocol' => "ROTEIRO DO MENTOR (60 min):\n"
                    . "1. Acolhimento e Reflexão (10 min): 'O que mais te surpreendeu sobre sua relação com o dinheiro desde o início?'\n"
                    . "2. Recapitulação dos Pilares (15 min): Organização, Quitação/Negociação de Dívidas, Reserva e Investimentos.\n"
                    . "3. Estratégias de Sustentação (15 min): Revisão semanal de 30 min, revisão mensal de carteira, regra anti-impulso e aumento gradual de aportes.\n"
                    . "4. Encerramento Inspirador & Checklist Final (20 min): Celebrar conquistas, entregar checklist de sustentação e alinhar próximos passos pós-mentoria.",
                'attention_points' => "• Reconhecimento: celebrar genuinamente cada dívida quitada e cada real investido.\n"
                    . "• Clareza: garantir que o aluno saia com rotina clara para manter os hábitos sozinho.\n"
                    . "• Verificar se o contrato está sendo encerrado formalmente ou se haverá continuidade.",
                'default_action_plan' => "PLANO DE AÇÃO FINAL — SUSTENTAÇÃO DA EDUCAÇÃO FINANCEIRA\n\n"
                    . "1. Rotina Permanente:\n"
                    . "   [ ] Manter revisão semanal de 30 minutos do orçamento.\n"
                    . "   [ ] Manter revisão mensal da carteira de investimentos e aportes.\n\n"
                    . "2. Blindagem contra Retrocessos:\n"
                    . "   [ ] Perguntar sempre antes de comprar: 'Eu realmente preciso disso agora?'.\n"
                    . "   [ ] Nunca retornar ao rotativo do cartão ou cheque especial.\n\n"
                    . "3. Educação Contínua:\n"
                    . "   [ ] Ler ao menos 1 livro ou conteúdo sério de finanças por trimestre e aumentar aportes conforme a renda crescer.",
            ],
        ];
    }

    /**
     * Guia rápido de referência do Mentor (extraído de 1.0.0 Mentor).
     *
     * @return array<string, array{title: string, items: string[]}>
     */
    public static function getMentorGuide(): array
    {
        return [
            'nao_falar' => [
                'title' => 'O que NÃO falar na mentoria',
                'items' => [
                    'Comentários julgadores: "Como você conseguiu se colocar nessa situação?"',
                    'Minimizar o problema: "Isso não é tão difícil de resolver" ou "Você está exagerando".',
                    'Comparações: "Outros mentorados resolveram em menos tempo".',
                    'Prescrições sem contexto: "Você deve investir imediatamente" ou "Venda tudo".',
                    'Focar no negativo ou demonstrar impaciência: "Já expliquei isso várias vezes".',
                    'Desresponsabilização: "Se não funcionar, a culpa não é minha".',
                ],
            ],
            'fazer' => [
                'title' => 'O que FAZER e fortalecer',
                'items' => [
                    'Ambiente seguro e empático: acolher sem culpa ou julgamento.',
                    'Valorizar pequenos avanços e celebrar vitórias parciais.',
                    'Foco em soluções práticas e objetivos claros, passo a passo.',
                    'Estímulo à autonomia: ajudar o aluno a pensar e decidir.',
                    'Clareza e realismo: usar linguagem simples e planos possíveis de cumprir.',
                ],
            ],
            'pontos_atencao_sessao' => [
                'title' => 'Checklist de Condução da Sessão',
                'items' => [
                    'Antes: revisar histórico, documentos enviados e anotações do último encontro.',
                    'Início: acolher, checar estado emocional e revisar tarefas do plano anterior.',
                    'Durante: manter escuta ativa, verificar compreensão e adaptar ao momento atual.',
                    'Encerramento: resumir combinados, personalizar e enviar o Plano de Ação.',
                    'Após: registrar notas do encontro e atualizar métricas do Medidor de Evolução.',
                ],
            ],
        ];
    }
}
