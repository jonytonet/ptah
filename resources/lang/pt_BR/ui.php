<?php

/**
 * ptah UI translations — Português do Brasil
 *
 * Ative via: PTAH_LOCALE=pt_BR no .env do projeto
 * Override per-project: php artisan vendor:publish --tag=ptah-lang
 * então edite lang/vendor/ptah/pt_BR/ui.php
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Toolbar
    |--------------------------------------------------------------------------
    */
    'btn_new' => 'Novo',
    'search_placeholder' => 'Buscar...',
    'btn_filters' => 'Filtros',
    'btn_view_active' => 'Ver ativos',
    'btn_view_trash' => 'Ver excluídos',
    'btn_back' => 'Voltar',
    'btn_trash' => 'Lixeira',
    'btn_export' => 'Exportar',
    'btn_import' => 'Importar',
    'btn_history' => 'Histórico',
    'btn_attachments' => 'Anexos',
    'settings_title' => 'Configurações',
    'settings_subtitle' => 'Valores que o sistema lê — alterados aqui, sem deploy.',
    'settings_not_installed' => 'As configurações não estão instaladas. Rode php artisan ptah:settings:install e php artisan migrate.',
    'settings_none' => 'Nenhuma configuração declarada ainda',
    'settings_none_hint' => 'Declare em config/ptah-settings.php (definitions).',
    'settings_group_general' => 'Geral',
    'settings_scope' => 'Quais valores editar',
    'settings_scope_company' => 'Esta empresa',
    'settings_scope_global' => 'Todas as empresas (global)',
    'settings_source_company' => 'Definido para esta empresa.',
    'settings_source_global' => 'Usando o valor global.',
    'settings_source_default' => 'Usando o padrão.',
    'settings_use_global' => 'Usar o valor global',
    'settings_saved' => 'Configurações salvas.',
    'settings_scope_invalid' => 'O escopo deve ser company ou global.',
    'cfg_features' => 'Recursos',
    'cfg_feature_import' => 'Importação de planilha',
    'cfg_feature_history' => 'Histórico de alterações',
    'form_loading' => 'Carregando…',
    'form_draft_restored' => 'Seu rascunho não salvo foi restaurado.',
    'form_draft_discarded' => 'Este registro mudou desde o seu rascunho, e o rascunho foi descartado.',
    'btn_form_draft_clear' => 'Descartar rascunho',
    'btn_form_draft_revert' => 'Voltar ao original',
    'cfg_feature_form_draft' => 'Guardar rascunho do formulário no navegador',
    'cfg_feature_attachments' => 'Anexos',
    'cfg_feature_model_hint' => 'Histórico e anexos também exigem o model com RecordsHistory / HasAttachments e a tabela instalada (ptah:history:install, ptah:attachments:install).',
    'cfg_feature_import_mode' => 'Modo da importação',
    'cfg_feature_import_create' => 'Criar todas as linhas',
    'cfg_feature_import_upsert' => 'Atualizar pela chave, criar o resto',
    'cfg_feature_import_key' => 'Campo chave',
    'cfg_feature_kanban' => 'Quadro pelo campo',
    'cfg_feature_calendar_start' => 'Calendário pela data',
    'cfg_feature_calendar_end' => 'Data final do calendário (opcional)',
    'cfg_feature_off' => 'Desligado',
    'attachments_title' => 'Anexos',
    'attachments_pick' => 'Escolher arquivos',
    'attachments_send' => '{1} Enviar 1 arquivo|[2,*] Enviar :count arquivos',
    'attachments_attribute' => 'anexo',
    'attachments_uploaded' => 'Arquivos anexados.',
    'attachments_empty' => 'Nenhum arquivo anexado ainda.',
    'attachments_missing' => 'Este arquivo não está mais no armazenamento.',
    'attachments_delete_confirm' => 'Remover o anexo :name?',
    'history_title' => 'Histórico de alterações',
    'history_empty' => 'Nenhuma alteração registrada para este registro ainda.',
    'history_system' => 'sistema',
    'history_event_created' => 'Criado',
    'history_event_updated' => 'Alterado',
    'history_event_deleted' => 'Excluído',
    'history_event_restored' => 'Restaurado',
    'history_became' => 'passou a',
    'history_hidden_fields' => '{1} e 1 campo que esta tela não mostra|[2,*] e :count campos que esta tela não mostra',
    'import_title' => 'Importar planilha',
    'import_step_upload' => 'Arquivo',
    'import_step_map' => 'Colunas',
    'import_step_preview' => 'Revisão',
    'import_step_done' => 'Concluído',
    'import_upload_hint' => 'CSV ou Excel (.xlsx). A primeira linha deve ter os nomes das colunas. Até :max linhas.',
    'import_unreadable' => 'Não foi possível ler o arquivo: :message',
    'import_unreadable_generic' => 'Não foi possível ler o arquivo. Confira se é um CSV ou Excel (.xlsx) válido.',
    'import_empty' => 'O arquivo não tem linhas de dados abaixo do cabeçalho.',
    'import_too_many' => 'O arquivo tem :rows linhas; esta tela importa até :max por vez.',
    'import_map_hint' => 'Associe cada coluna da planilha a um campo. Colunas marcadas como "Ignorar" não são importadas.',
    'import_ignore_column' => 'Ignorar',
    'import_unmapped_required' => 'Campos obrigatórios sem coluna: :fields',
    'import_preview_summary' => ':valid de :total linhas prontas para importar.',
    'import_errors_title' => 'Linhas com problema',
    'import_more_errors' => '… e mais :count.',
    'import_fix_and_retry' => 'Corrija essas linhas na planilha e envie de novo — nada é importado enquanto houver linha com problema.',
    'import_line' => 'Linha',
    'import_run' => 'Importar :count linhas',
    'import_done' => 'Importação concluída: :created criados, :updated atualizados.',
    'import_failed' => 'Nada foi importado — a linha :line foi recusada: :message',
    'import_back' => 'Voltar',
    'import_next' => 'Avançar',
    'import_not_option' => '":value" não é uma opção de :label',
    'import_not_yes_no' => '":value" não é sim/não em :label',
    'import_relation_unresolved' => ':label: não foi possível resolver ":value" (relação não configurada)',
    'import_not_found' => ':label ":value" não encontrado',
    'import_ambiguous' => ':label ":value" corresponde a mais de um registro — use o id',
    'btn_columns' => 'Colunas',
    'col_show_all' => 'Mostrar todas',
    'col_hide_all' => 'Ocultar todas',
    'col_reset_layout' => 'Restaurar padrão',
    'col_reset_confirm' => 'Mostrar todas as colunas de novo e esquecer a ordem e as larguras que você escolheu?',
    'col_move_up' => 'Mover :label para cima',
    'col_move_down' => 'Mover :label para baixo',
    'col_drag_hint' => 'Arraste para reordenar, ou use as setas',
    'col_hidden_count' => ':count ocultas',
    'col_none' => 'Nenhuma coluna para escolher.',
    'btn_density' => 'Densidade',
    'btn_refresh' => 'Atualizar',
    'btn_clear_filters' => 'Limpar filtros',
    'per_page_suffix' => '/ pág.',
    'url_filter_except' => 'exceto',
    'url_filter_contains' => 'contém',
    'url_filter_not_contains' => 'não contém',
    'url_filters_active' => 'Filtros do link',
    'btn_clear_url_filters' => 'Limpar filtros do link',
    'export_limit_badge' => 'Limite',

    /*
    |--------------------------------------------------------------------------
    | Density labels
    |--------------------------------------------------------------------------
    */
    'density_global' => 'Padrão do perfil',
    'density_compact' => 'Compacto',
    'density_comfortable' => 'Confortável',
    'density_spacious' => 'Espaçoso',

    /*
    |--------------------------------------------------------------------------
    | Filter panel
    |--------------------------------------------------------------------------
    */
    'filters_title' => 'Filtros',
    'filters_close' => 'Fechar filtros',
    'filters_clear_all' => 'Limpar tudo',
    'filters_show_results' => 'Ver resultados',
    'filters_date_shortcuts' => 'Atalhos de data',
    'filters_date_from' => 'De',
    'filters_date_to' => 'Até',
    'filters_all' => '-- Todos --',
    'filters_no_results' => 'Nenhum resultado encontrado.',
    'filters_change' => 'Alterar...',
    'filters_search_label' => 'Buscar :label...',
    'filters_op_contains' => 'contém',
    'filters_op_not_contains' => 'não contém',
    'filters_block_clear' => 'limpar',
    'filters_block_clear_aria' => 'Limpar o filtro :label',
    'filters_op_not_starts' => 'não inicia com',
    'filters_op_not_ends' => 'não termina com',
    'filters_op_between' => 'entre',
    'filters_op_is' => 'é',
    'filters_op_is_not' => 'não é',
    'filters_between_to' => 'até',
    'filters_fill' => 'Preenchimento',
    'filters_fill_any' => 'qualquer',
    'filters_op_equals' => 'igual a',
    'filters_op_not_equals' => 'diferente',
    'filters_op_starts' => 'inicia com',
    'filters_op_ends' => 'termina com',
    'filters_op_is_null' => 'é vazio / sem valor',
    'filters_op_is_not_null' => 'tem valor',
    'filters_saved' => 'Salvos:',
    'filters_save_action' => 'Salvar filtro atual com nome',
    'filters_save_placeholder' => 'Ex: Clientes ativos SP',
    'filters_btn_save' => 'Salvar',
    'filters_btn_cancel' => 'Cancelar',

    /*
    |--------------------------------------------------------------------------
    | Date shortcut labels
    |--------------------------------------------------------------------------
    */
    'date_today' => 'Hoje',
    'date_yesterday' => 'Ontem',
    'date_last7' => '7 dias',
    'date_last30' => '30 dias',
    'date_week' => 'Esta semana',
    'date_month' => 'Este mês',
    'date_last_month' => 'Mês passado',
    'date_quarter' => 'Trimestre',
    'date_year' => 'Este ano',
    'filter_period_label' => 'Período',
    'date_range_from_label' => 'de',
    'date_range_to_label' => 'até',

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    */
    'col_drag_title' => 'Arrastar para reordenar',
    'col_default_action' => 'Ação',
    'row_action_unavailable' => 'Não disponível para este registro.',
    'col_actions' => 'Ações',
    'btn_edit_title' => 'Editar',
    'btn_restore_title' => 'Restaurar',
    'btn_delete_title' => 'Excluir',
    'empty_title' => 'Nenhum registro encontrado',
    'empty_subtitle' => 'Ajuste os filtros ou adicione um novo item',
    'empty_filtered_title' => 'Nenhum resultado encontrado',
    'empty_filtered_subtitle' => 'Tente ajustar ou limpar os filtros ativos',
    'toast_saved' => 'Registro salvo com sucesso',
    'toast_deleted' => 'Registro excluído',
    'toast_restored' => 'Registro restaurado',
    'crud_delete_refused' => 'Não excluído: :message',
    'crud_delete_error_generic' => 'Não excluído: não foi possível remover o registro. Tente de novo; se voltar a acontecer, avise o administrador.',
    'export_error_generic' => 'Não foi possível gerar a exportação. Tente de novo; se voltar a acontecer, avise o administrador.',
    'crud_delete_not_done' => 'O registro não foi excluído — uma regra do sistema recusou.',
    'bulk_toast_delete_refused' => ':n registro(s) não excluído(s): :reason',
    'bulk_toast_delete_refused_more' => '(e mais :n motivo(s))',
    'cfg_hooks_before_delete' => 'Antes de Excluir',
    'cfg_hooks_before_delete_desc' => 'Roda antes de excluir (um, em massa ou definitivo). Qualquer falha barra a exclusão; lance CrudHookAbort para dizer o motivo ao usuário.',
    'cfg_hooks_after_delete' => 'Após excluir',
    'cfg_hooks_after_delete_desc' => 'Roda depois que o registro é excluído (cache, auditoria, sincronização). Uma falha não desfaz a exclusão: aparece como aviso.',
    'cfg_tip_hooks_before_delete' => 'Uma guarda: barre a exclusão de um registro em uso. Aqui só a sintaxe @Classe::metodo faz sentido.',
    'cfg_tip_hooks_after_delete' => 'Hook executado depois que o registro é excluído — ex.: @BrandHooks::afterDelete',
    'bulk_n_selected' => ':n selecionado(s)',
    'bulk_cancel' => 'Cancelar seleção',
    'bulk_delete_btn' => 'Excluir selecionados',
    'bulk_action_confirm' => 'Aplicar aos :n registro(s) selecionado(s)?',
    'bulk_delete_confirm' => 'Excluir :n registro(s) selecionado(s)? Esta ação não pode ser desfeita.',
    'bulk_toast_deleted' => ':n registro(s) excluído(s)',
    'bulk_restore_btn' => 'Restaurar selecionados',
    'bulk_force_delete_btn' => 'Limpar lixeira',
    'bulk_force_delete_confirm' => 'Remover permanentemente :n registro(s)? Esta ação é irreversível.',
    'bulk_toast_restored' => ':n registro(s) restaurado(s)',
    'bulk_toast_force_deleted' => ':n registro(s) removido(s) permanentemente',
    'pagination_goto' => 'Ir para:',
    'modal_unsaved_confirm' => 'Você tem alterações não salvas. Deseja fechar mesmo assim?',
    'col_id' => 'ID',
    'col_created_at' => 'Criado em',
    'col_updated_at' => 'Atualizado em',
    'pagination' => 'Exibindo :first–:last de :total registros',
    'pagination_previous' => '← Anterior',
    'pagination_next' => 'Próxima →',
    'pagination_page_of' => 'Página :current de :last',
    'pagination_nav_label' => 'Paginação',
    'pagination_previous_page' => 'Página anterior',
    'pagination_next_page' => 'Próxima página',
    'pagination_current_page' => 'Página atual',

    /*
    |--------------------------------------------------------------------------
    | Currency / number formatting
    |--------------------------------------------------------------------------
    */
    'currency_prefix' => 'R$ ',
    'number_dec_point' => ',',
    'number_thousands' => '.',

    /*
    |--------------------------------------------------------------------------
    | Modal create / edit
    |--------------------------------------------------------------------------
    */
    'modal_edit_prefix' => 'Editar',
    'modal_new_prefix' => 'Novo',
    'modal_new_prefix_f' => 'Nova',
    'modal_edit_subtitle' => 'Altere os campos e salve',
    'modal_create_subtitle' => 'Preencha os campos abaixo',
    'select_placeholder' => 'Selecione...',
    'password_keep' => 'Deixe vazio para manter a atual',
    'search_entity' => 'Buscar :label...',
    'no_results' => 'Nenhum resultado encontrado.',
    'forge_select_filter_aria' => 'Filtrar opções',
    'btn_cancel' => 'Cancelar',
    'btn_save_changes' => 'Salvar alterações',
    'btn_create' => 'Salvar',
    'btn_save' => 'Salvar',
    'btn_update' => 'Atualizar',
    'btn_edit' => 'Editar',

    /*
    |--------------------------------------------------------------------------
    | Delete confirmation modal
    |--------------------------------------------------------------------------
    */
    'delete_title' => 'Confirmar exclusão',
    'delete_message' => 'Esta ação não pode ser desfeita.',
    'btn_delete' => 'Excluir',

    /*
    |--------------------------------------------------------------------------
    | Boolean select options (CrudConfig)
    |--------------------------------------------------------------------------
    */
    'bool_yes' => 'Sim',
    'bool_no' => 'Não',

    // Forge components — a11y labels / microcopy
    'alert_close' => 'Fechar alerta',
    'modal_close' => 'Fechar',
    'notification_close' => 'Fechar notificação',
    'input_show_password' => 'Mostrar senha',
    'input_hide_password' => 'Ocultar senha',
    'spinner_loading' => 'Carregando',
    'flag_green' => 'Verde',
    'flag_yellow' => 'Amarelo',
    'flag_red' => 'Vermelho',

    /*
    |--------------------------------------------------------------------------
    | Mensagens de runtime do CRUD
    |--------------------------------------------------------------------------
    */
    'crud_search_error' => 'Não foi possível buscar por ":term". Tente outro termo ou avise o suporte.',
    'crud_load_error' => 'Falha ao carregar os dados. Preferências redefinidas.',
    'export_processing' => 'Processando... você receberá uma notificação.',
    'crud_save_error' => 'Erro ao salvar: :message',
    'crud_save_error_generic' => 'Não foi possível salvar o registro. Tente de novo; se voltar a acontecer, avise o administrador.',
    'crud_hook_aborted' => 'Operação cancelada: :message',
    'crud_hook_after_failed' => 'O registro foi salvo, mas um passo pós-gravação falhou: :message',
    'crud_hook_after_delete_failed' => 'O registro foi excluído, mas um passo pós-exclusão falhou: :message',
    'crud_permission_denied' => 'Você não tem permissão para realizar esta ação.',

    // -------------------------------------------------------------------------
    // Página de Erro 403
    // -------------------------------------------------------------------------
    'error_btn_back' => 'Voltar',
    'error_btn_home' => 'Ir para o início',
    'error_btn_reload' => 'Recarregar a página',
    'error_404_title' => 'Página não encontrada',
    'error_404_body' => 'O endereço que você abriu não existe, ou o registro para o qual ele apontava foi removido. Confira o link, ou volte para onde você estava.',
    'error_405_title' => 'Este endereço não aceita essa ação',
    'error_405_body' => 'A página existe, mas não pode ser acessada da forma como foi solicitada — normalmente um formulário antigo ou um link salvo. Volte e tente de novo a partir do início.',
    'error_419_title' => 'Sua sessão expirou',
    'error_419_body' => 'A página ficou parada tempo suficiente para o token de segurança vencer. Nada foi perdido — recarregue e tente de novo.',
    'error_429_title' => 'Requisições demais',
    'error_429_body' => 'Você atingiu o limite para esta ação. Espere um instante e tente novamente; repetir agora só aumenta a espera.',
    'error_500_title' => 'Algo quebrou do nosso lado',
    'error_500_body' => 'A culpa não é sua e nada do que você digitou causou isso. A falha foi registrada; tente de novo em instantes e, se persistir, envie a referência abaixo para quem dá suporte a este sistema.',
    'error_500_reference' => 'Referência para o suporte:',
    'error_503_title' => 'Em manutenção',
    'error_503_body' => 'O sistema está fora do ar por pouco tempo para uma atualização. Deve voltar em breve — não é preciso fazer nada.',
    'error_403_title' => 'Acesso Negado',
    'error_403_heading' => 'Você não tem permissão para acessar esta página.',
    'error_403_body' => 'Seu perfil de acesso atual não inclui este recurso. Entre em contato com o administrador do sistema se acredita que isso é um engano.',
    'error_403_btn_back' => 'Voltar',
    'error_403_btn_dashboard' => 'Ir para o Dashboard',
    'logged_as' => 'Conectado como: :name',

    /*
    |--------------------------------------------------------------------------
    | Export PDF/Excel
    |--------------------------------------------------------------------------
    */
    'export_date' => 'Data de exportação',
    'export_total_records' => 'Total de registros',
    'export_no_data' => 'Nenhum registro encontrado para exportar.',
    'export_page_of' => 'Página :page de :total',
    'export_pdf_fpdf_missing' => 'A exportação em PDF usa o pacote setasign/fpdf, que não está instalado. Execute "composer require setasign/fpdf" ou defina PTAH_PDF_DRIVER=dompdf no .env para usar o driver dompdf.',
    'export_totalizers' => 'Totalizadores',
    'export_sum' => 'Soma',
    'export_avg' => 'Média',
    'export_count' => 'Contagem',
    'export_max' => 'Máximo',
    'export_min' => 'Mínimo',

    /*
    |--------------------------------------------------------------------------
    | Exportação assíncrona (Fase 3 — "grande volume") / Painel de exportações
    |--------------------------------------------------------------------------
    */
    'btn_export_async' => 'Exportar em segundo plano',
    'export_requires_queue' => 'Requer fila',
    'export_queued_toast' => 'Exportação em andamento — veja o painel de Exportações',
    'export_degraded_toast' => 'Gerado direto — fila não configurada',
    'exports_panel_title' => 'Exportações',
    'export_status_queued' => 'Na fila',
    'export_status_processing' => 'Processando',
    'export_status_done' => 'Concluído',
    'export_status_failed' => 'Falhou',
    'exports_panel_col_model' => 'Modelo',
    'exports_panel_col_format' => 'Formato',
    'exports_panel_col_status' => 'Status',
    'exports_panel_col_rows' => 'Linhas',
    'exports_panel_col_created' => 'Solicitado em',
    'exports_panel_col_actions' => 'Ações',
    'exports_panel_empty' => 'Nenhuma exportação ainda.',
    'exports_panel_remove_confirm' => 'Remover esta exportação? O arquivo será apagado definitivamente.',
    'btn_download' => 'Baixar',

    /*
    |--------------------------------------------------------------------------
    | Permissions / Middleware
    |--------------------------------------------------------------------------
    */
    'menu_url_unsafe' => 'A URL precisa ser http(s), mailto:, tel: ou um caminho relativo.',
    'menu_parent_cycle' => 'O grupo pai não pode ser o próprio item nem um item abaixo dele.',
    'menu_not_found' => 'Item de menu não encontrado. Ele pode já ter sido excluído.',
    'menu_item_created' => 'Item ":text" criado.',
    'menu_item_updated' => 'Item ":text" atualizado.',
    'menu_item_activated' => 'Item ativado.',
    'menu_item_deactivated' => 'Item desativado.',
    'menu_item_deleted' => 'Item excluído.',
    'menu_delete_error' => 'Erro ao excluir: :message',
    'permission_denied' => 'Você não tem permissão para realizar esta ação.',

    /*
    |--------------------------------------------------------------------------
    | Auth — páginas Livewire
    |--------------------------------------------------------------------------
    */
    'auth_link_sent' => 'Se existir uma conta com este e-mail, o link de recuperação foi enviado.',
    'auth_too_many_attempts' => 'Muitas tentativas. Tente novamente em :seconds segundos.',
    'auth_invalid_credentials' => 'E-mail ou senha incorretos.',
    'auth_password_reset_ok' => 'Senha alterada com sucesso! Faça login.',

    /*
    |--------------------------------------------------------------------------
    | Página de perfil
    |--------------------------------------------------------------------------
    */
    'profile_updated' => 'Perfil atualizado com sucesso!',
    'profile_password_wrong' => 'Senha atual incorreta.',
    'profile_password_updated' => 'Senha alterada com sucesso!',
    'profile_totp_enabled' => 'Autenticação TOTP ativada!',
    'profile_totp_invalid' => 'Código inválido. Tente novamente.',
    'profile_email_2fa_sent' => 'Código enviado! Verifique seu e-mail para confirmar.',
    'profile_recovery_regen' => 'Códigos regenerados. Guarde-os em local seguro!',
    'profile_2fa_disabled' => 'Autenticação em duas etapas desativada.',
    'profile_session_revoked' => 'Sessão encerrada.',
    'profile_sessions_revoked' => ':count sessão(ões) encerrada(s).',
    'profile_photo_updated' => 'Foto atualizada!',
    'profile_photo_removed' => 'Foto removida.',

    /*
    |--------------------------------------------------------------------------
    | Página de verificação 2FA
    |--------------------------------------------------------------------------
    */
    'two_fa_code_invalid' => 'Código inválido ou expirado.',
    'two_fa_email_sent' => 'Código enviado para :email',
    'two_fa_email_rate_limited' => 'Muitos códigos solicitados. Tente novamente em :seconds segundos.',

    /*
    |--------------------------------------------------------------------------
    | Mail
    |--------------------------------------------------------------------------
    */
    'mail_two_factor_subject' => 'Seu código de verificação — :app',

    /*
    |--------------------------------------------------------------------------
    | Mensagens de validação (FormValidatorService)
    |--------------------------------------------------------------------------
    */
    'validation_required' => 'O campo :label é obrigatório.',
    'validation_min' => ':label deve ser no mínimo :param.',
    'validation_max' => ':label deve ser no máximo :param.',
    'validation_minlength' => ':label deve ter pelo menos :param caracteres.',
    'validation_maxlength' => ':label deve ter no máximo :param caracteres.',
    'validation_between' => ':label deve estar entre :min e :max.',
    'validation_digits' => ':label deve ter exatamente :param dígito(s).',
    'validation_digits_between' => ':label deve ter entre :min e :max dígitos.',
    'validation_in' => ':label deve ser um dos valores: :param.',
    'validation_not_in' => ':label não pode ser: :param.',
    'validation_email' => ':label deve ser um e-mail válido.',
    'validation_url' => ':label deve ser uma URL válida.',
    'validation_integer' => ':label deve ser um número inteiro.',
    'validation_numeric' => ':label deve ser um valor numérico.',
    'validation_alpha' => ':label deve conter apenas letras.',
    'validation_alpha_num' => ':label deve conter apenas letras e números.',
    'validation_ncm' => ':label deve ser um NCM válido (ex: 8471.30.19 ou 84713019).',
    'validation_invalid' => ':label inválido.',
    'validation_phone' => ':label deve ser um telefone válido.',
    'validation_regex' => ':label possui formato inválido.',
    'validation_date_invalid' => ':label possui uma data inválida.',
    'validation_after' => ':label deve ser uma data posterior a :ref.',
    'validation_before' => ':label deve ser uma data anterior a :ref.',
    'validation_confirmed' => ':label não confere com a confirmação.',
    'validation_unique' => ':label já está em uso.',
    'validation_date_format' => ':label deve estar no formato :format.',

    /*
    |--------------------------------------------------------------------------
    | Validação de roles (RoleService)
    |--------------------------------------------------------------------------
    */
    'role_master_cannot_deactivate' => 'O role MASTER não pode ser desativado.',
    'role_master_cannot_delete' => 'O role MASTER não pode ser excluído.',
    'role_master_already_exists' => 'Já existe um role MASTER. Só é permitido um role MASTER no sistema.',

    /*
    |--------------------------------------------------------------------------
    | Auth — Página de login
    |--------------------------------------------------------------------------
    */
    'login_title' => 'Entrar na sua conta',
    'login_subtitle' => 'Bem-vindo de volta',
    'login_password' => 'Senha',
    'login_remember_me' => 'Lembrar-me',
    'login_forgot' => 'Esqueceu a senha?',
    'login_btn' => 'Entrar',
    'login_btn_loading' => 'Entrando...',

    /*
    |--------------------------------------------------------------------------
    | Auth — Recuperar senha
    |--------------------------------------------------------------------------
    */
    'forgot_title' => 'Recuperar senha',
    'forgot_subtitle' => 'Enviaremos um link de redefinição para o seu e-mail',
    'forgot_btn' => 'Enviar link de recuperação',
    'forgot_btn_loading' => 'Enviando...',
    'forgot_remembered' => 'Lembrou sua senha?',
    'forgot_back_login' => 'Voltar ao login',

    /*
    |--------------------------------------------------------------------------
    | Auth — Redefinir senha
    |--------------------------------------------------------------------------
    */
    'reset_title' => 'Nova senha',
    'reset_subtitle' => 'Digite e confirme sua nova senha',
    'reset_new_password' => 'Nova senha',
    'reset_confirm_password' => 'Confirmar nova senha',
    'reset_btn' => 'Redefinir senha',
    'reset_btn_loading' => 'Salvando...',

    /*
    |--------------------------------------------------------------------------
    | Auth — Verificação em dois fatores
    |--------------------------------------------------------------------------
    */
    'two_fa_page_title' => 'Verificação em dois passos',
    'two_fa_recovery_subtitle' => 'Digite um dos seus códigos de recuperação',
    'two_fa_auth_subtitle' => 'Digite o código do seu aplicativo autenticador ou e-mail',
    'two_fa_email_subtitle' => 'Enviamos um código de 6 dígitos para o seu e-mail. Digite-o abaixo.',
    'two_fa_totp_subtitle' => 'Digite o código de 6 dígitos do seu aplicativo autenticador.',
    'two_fa_use_email_code' => 'Usar o código enviado por e-mail',
    'two_fa_email_send_failed' => 'Não foi possível enviar o código agora. Use "Reenviar código por e-mail".',
    'two_fa_recovery_code_label' => 'Código de recuperação',
    'two_fa_verification_label' => 'Código de verificação',
    'two_fa_verify_btn' => 'Verificar',
    'two_fa_verifying' => 'Verificando...',
    'two_fa_use_authenticator' => 'Usar código autenticador',
    'two_fa_use_recovery_code' => 'Usar código de recuperação',
    'two_fa_resend_email' => 'Reenviar código por e-mail',
    'two_fa_back_login' => 'Voltar ao login',

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */
    'dashboard_subtitle' => 'Visão geral do sistema',
    'dashboard_welcome' => 'Bem-vindo',
    'dashboard_system' => 'Sistema',
    'dashboard_environment' => 'Ambiente',
    'dashboard_laravel_ver' => 'Versão do Laravel',

    /*
    |--------------------------------------------------------------------------
    | Perfil — Labels de UI
    |--------------------------------------------------------------------------
    */
    'profile_title' => 'Meu Perfil',
    'profile_subtitle' => 'Gerencie suas informações pessoais e segurança',
    'profile_tab_profile' => 'Perfil',
    'profile_tab_password' => 'Senha',
    'profile_tab_2fa' => 'Autenticação 2FA',
    'profile_tab_sessions' => 'Sessões',
    'profile_tab_photo' => 'Foto',
    'profile_name' => 'Nome',
    'profile_save_btn' => 'Salvar perfil',
    'profile_current_pw' => 'Senha atual',
    'profile_email_password' => 'Senha atual (necessária para trocar o e-mail)',
    'profile_twofa_password' => 'Senha atual (necessária para qualquer mudança no 2FA)',
    'profile_new_pw' => 'Nova senha',
    'profile_confirm_pw' => 'Confirmar nova senha',
    'profile_change_pw_btn' => 'Alterar senha',
    'profile_2fa_intro' => 'A autenticação em dois fatores adiciona uma camada extra de segurança à sua conta. Escolha seu método preferido:',
    'profile_totp_apps' => 'Google Authenticator, Authy, Bitwarden…',
    'profile_scan_qr' => 'Escaneie o QR code com seu aplicativo autenticador:',
    'profile_enter_key' => 'Ou insira a chave manualmente:',
    'profile_confirm_btn' => 'Confirmar',
    'profile_setup_btn' => 'Configurar',
    'profile_email_code_hint' => 'Código enviado para :email',
    'profile_enable_btn' => 'Ativar',
    'profile_2fa_active_label' => '2FA está ativo',
    'profile_2fa_authenticator' => 'Aplicativo Autenticador',
    'profile_recovery_codes_title' => 'Códigos de recuperação',
    'profile_recovery_codes_hint' => 'Guarde esses códigos em local seguro cada um pode ser usado apenas uma vez.',
    'profile_regenerate_btn' => 'Regenerar códigos',
    'profile_view_recovery_btn' => 'Ver códigos de recuperação',
    'profile_disable_2fa_btn' => 'Desativar 2FA',
    'profile_disable_2fa_confirm' => 'Desativar 2FA?',
    'profile_sessions_intro' => 'Dispositivos com sessões ativas na sua conta.',
    'profile_disconnect_others' => 'Desconectar outros',
    'profile_disconnect_confirm' => 'Desconectar todos os outros dispositivos?',
    'profile_no_sessions' => 'Nenhuma sessão encontrada.',
    'profile_this_session' => 'esta sessão',
    'profile_unknown_browser' => 'Navegador desconhecido',
    'profile_last_activity' => 'última atividade',
    'profile_revoke_btn' => 'Revogar',
    'profile_select_image' => 'Selecionar imagem',
    'profile_save_photo_btn' => 'Salvar foto',
    'profile_saving' => 'Salvando...',
    'profile_remove_btn' => 'Remover',
    'profile_remove_confirm' => 'Remover foto de perfil?',

    'profile_tab_appearance' => 'Aparência',
    'profile_appearance_updated' => 'Aparência atualizada.',
    'profile_appearance_not_saved' => 'Aplicada só neste navegador: não foi possível salvar a preferência (user_preferences aponta para outra tabela de usuários). Rode php artisan ptah:preferences:realign.',
    'profile_appearance_light_label' => 'Tom claro',
    'profile_appearance_dark_label' => 'Tom escuro',
    'profile_appearance_accent_label' => 'Cor de destaque',
    'profile_appearance_text_label' => 'Cor da fonte',
    'profile_appearance_light_puro' => 'Puro',
    'profile_appearance_light_papel' => 'Papel',
    'profile_appearance_light_nevoa' => 'Névoa',
    'profile_appearance_dark_carvao' => 'Carvão',
    'profile_appearance_dark_grafite' => 'Grafite',
    'profile_appearance_dark_meianoite' => 'Meia-noite',
    'profile_appearance_accent_marca' => 'Marca',
    'profile_appearance_accent_azul' => 'Azul',
    'profile_appearance_accent_violeta' => 'Violeta',
    'profile_appearance_accent_ciano' => 'Ciano',
    'profile_appearance_accent_verde' => 'Verde',
    'profile_appearance_accent_teal' => 'Teal',
    'profile_appearance_accent_ambar' => 'Âmbar',
    'profile_appearance_accent_vermelho' => 'Vermelho',
    'profile_appearance_accent_rosa' => 'Rosa',
    'profile_appearance_accent_cinza' => 'Cinza',
    'profile_appearance_text_suave' => 'Suave',
    'profile_appearance_text_neutra' => 'Neutra',
    'profile_appearance_text_forte' => 'Forte',
    'profile_appearance_density_label' => 'Densidade',
    'profile_appearance_density_compacta' => 'Compacta',
    'profile_appearance_density_confortavel' => 'Confortável',
    'profile_appearance_density_espacosa' => 'Espaçosa',
    'profile_appearance_fontsize_label' => 'Tamanho de fonte',
    'profile_appearance_fontsize_pequena' => 'Pequena',
    'profile_appearance_fontsize_normal' => 'Normal',
    'profile_appearance_fontsize_grande' => 'Grande',
    'profile_appearance_reset_btn' => 'Voltar ao original',

    /*
    |--------------------------------------------------------------------------
    | Labels de status (compartilhados)
    |--------------------------------------------------------------------------
    */
    'lbl_active' => 'Ativo',
    'lbl_inactive' => 'Inativo',
    'lbl_all_types' => 'Todos os tipos',
    'btn_clear' => 'Limpar',
    'switcher_select_company' => 'Selecionar empresa',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Empresas
    |--------------------------------------------------------------------------
    */
    'company_title' => 'Empresas',
    'company_subtitle' => 'Gerencie as empresas e filiais do sistema.',
    'company_new_btn' => 'Nova Empresa',
    'company_search_ph' => 'Buscar por nome, e-mail ou CNPJ...',
    'company_col_abbr' => 'Sigla',
    'company_col_name' => 'Nome',
    'company_col_default' => 'Padrão',
    'company_col_status' => 'Status',
    'company_col_actions' => 'Ações',
    'company_pagination' => ':first–:last de :total',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Menu
    |--------------------------------------------------------------------------
    */
    // O menu pessoal (1.65.0)
    'menu_personal_organize' => 'Organizar menu',
    'menu_personal_more' => 'Mais opções do menu',
    'menu_personal_organizing' => 'Organizando o seu menu',
    'menu_personal_restore' => 'Restaurar padrão',
    'menu_personal_done' => 'Concluir',
    'menu_personal_favorites' => 'Favoritos',
    'menu_personal_add_folder' => '+ Pasta',
    'menu_personal_new_folder' => 'Nova pasta',
    'menu_personal_folder_empty' => 'Pasta vazia',
    'menu_personal_favorites_empty' => 'Marque a estrela de um item para fixá-lo aqui.',
    'menu_personal_pin' => 'Fixar em Favoritos: :label',
    'menu_personal_unpin' => 'Tirar de Favoritos: :label',
    'menu_personal_drag' => 'Arrastar :label',
    'menu_personal_move_folder' => 'Mover :label para outra pasta',
    'menu_personal_delete_folder' => 'Apagar a pasta :name',
    'menu_personal_folder_name' => 'Nome da pasta',
    'menu_personal_hint' => 'Arraste pela alça ou use Alt + setas. A estrela fixa em Favoritos.',
    'menu_personal_saved' => 'Menu salvo.',
    'menu_personal_failed' => 'Não foi possível salvar o menu. Tente de novo.',
    'menu_title' => 'Gerenciar Menu',
    'menu_subtitle' => 'Cadastre e organize os itens da barra lateral do sistema.',
    'menu_new_item_btn' => 'Novo Item',
    'menu_search_ph' => 'Buscar item de menu...',
    'menu_all_types' => 'Todos os tipos',
    'menu_filter_by_type' => 'Filtrar por tipo:',
    'menu_col_icon' => 'Ícone',
    'menu_col_text' => 'Texto',
    'menu_col_type' => 'Tipo',
    'menu_col_url' => 'URL',
    'menu_col_parent' => 'Grupo pai',
    'menu_col_order' => 'Ordem',
    'menu_col_status' => 'Status',
    'menu_col_actions' => 'Ações',
    'menu_empty' => 'Adicione o primeiro item usando o botão \'Novo Item\'',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Roles / Permissões
    |--------------------------------------------------------------------------
    */
    'role_title' => 'Roles / Perfis',
    'role_subtitle' => 'Gerencie os perfis de acesso e suas permissões por objeto.',
    'role_new_btn' => 'Novo Role',
    'role_search_ph' => 'Buscar role...',
    'role_col_name' => 'Nome',
    'role_col_department' => 'Departamento',
    'role_col_permissions' => 'Permissões',
    'role_col_status' => 'Status',
    'role_col_actions' => 'Ações',
    'role_objects_count' => ':count objetos',
    'role_manage_perms_btn' => '🔑 Permissões',
    'role_manage_perms_title' => 'Gerenciar permissões',
    'role_form_title_edit' => 'Editar Role',
    'role_form_name' => 'Nome *',
    'role_form_desc' => 'Descrição',
    'role_form_color' => 'Cor (hex)',
    'role_form_dept' => 'Departamento',
    'role_form_active' => 'Role ativo',
    'role_form_no_dept' => 'Sem departamento',
    'role_form_master' => 'Role MASTER (bypass total)',
    'role_form_is_master_badge' => '👑 Este é o role MASTER',
    'role_form_master_warn' => '⚠️ Roles MASTER têm acesso irrestrito. Apenas 1 role pode ser MASTER.',
    'role_empty_found' => 'Nenhum role encontrado',
    'role_empty_hint' => 'Adicione o primeiro perfil de acesso',
    'role_bind_modal_prefix' => 'Gerenciar Permissões',
    'role_bind_filter_ph' => 'Buscar páginas ou objetos...',
    'role_bind_filter_aria' => 'Filtrar páginas e objetos',
    'role_bind_perm_read' => 'Ler',
    'role_bind_perm_create' => 'Criar',
    'role_bind_perm_edit' => 'Editar',
    'role_bind_perm_delete' => 'Excluir',
    'role_bind_empty' => 'Nenhum objeto cadastrado. Acesse Páginas e cadastre os objetos primeiro.',
    'role_bind_filter_empty' => 'Nenhuma página ou objeto encontrado para a busca.',
    'role_bind_save' => 'Salvar Permissões',
    'role_delete_text' => 'Excluir este role? As permissões e vínculos com usuários serão removidos.',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Empresas (formulário)
    |--------------------------------------------------------------------------
    */
    'company_modal_new' => 'Nova Empresa',
    'company_modal_edit' => 'Editar Empresa',
    'company_form_label' => 'Sigla (4 chars)',
    'company_form_label_hint' => 'Exibida no badge do menu',
    'company_form_phone' => 'Telefone',
    'company_form_phone_ph' => '(00) 00000-0000',
    'company_form_email_ph' => 'contato@empresa.com',
    'company_form_doc_type' => 'Tipo de documento',
    'company_form_is_active' => 'Empresa ativa',
    'company_form_is_default' => 'Empresa padrão',
    'company_empty_found' => 'Nenhuma empresa encontrada',
    'company_empty_adjust' => 'Ajuste o filtro de busca',
    'company_empty_add' => 'Adicione a primeira empresa',
    'company_delete_text' => 'Tem certeza que deseja excluir esta empresa? Esta ação não pode ser desfeita.',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Menu (formulário)
    |--------------------------------------------------------------------------
    */
    'menu_form_title_new' => 'Novo Item de Menu',
    'menu_form_title_edit' => 'Editar Item de Menu',
    'menu_form_type' => 'Tipo',
    'menu_form_direct_link' => 'Link direto',
    'menu_form_group_type' => 'Grupo (com sub-itens)',
    'menu_form_text_label' => 'Texto exibido',
    'menu_form_text_ph' => 'ex: Produtos, Relatórios…',
    'menu_form_url_ph' => '/dashboard, /produtos, https://…',
    'menu_form_icon_label' => 'Ícone',
    'menu_form_icon_hint' => '(classe CSS — Boxicons ou FontAwesome)',
    'menu_form_icon_ph' => 'bx bx-home  /  fas fa-user',
    'menu_form_icon_preview' => 'Pré-visualização',
    'menu_form_icon_examples' => 'Exemplos:',
    'menu_form_parent_group' => 'Grupo pai',
    'menu_form_root' => 'Raiz (nível superior)',
    'menu_form_order' => 'Ordem',
    'menu_form_opening' => 'Abertura',
    'menu_form_same_tab' => 'Mesma aba',
    'menu_form_new_tab' => 'Nova aba',
    'menu_form_active' => 'Ativo',
    'menu_save_changes' => 'Salvar alterações',
    'menu_create_item' => 'Criar item',
    'menu_delete_title' => 'Excluir item',
    'menu_delete_text' => 'Essa ação não pode ser desfeita. Se for um grupo, os filhos serão desvinculados.',
    'menu_delete_confirm' => 'Sim, excluir',
    'menu_group_badge' => 'Grupo',
    'menu_link_badge' => 'Link',
    'menu_toggle_disable' => 'Clique para desativar',
    'menu_toggle_enable' => 'Clique para ativar',
    'menu_empty_found' => 'Nenhum item de menu encontrado',

    /*
    |--------------------------------------------------------------------------
    | UI compartilhada
    |--------------------------------------------------------------------------
    */
    'btn_saving' => 'Salvando...',
    'btn_yes_delete' => 'Sim, excluir',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Departamentos
    |--------------------------------------------------------------------------
    */
    'dept_title' => 'Departamentos',
    'dept_subtitle' => 'Agrupe perfis/roles por departamento.',
    'dept_new_btn' => 'Novo Departamento',
    'dept_search_ph' => 'Buscar departamento...',
    'dept_col_name' => 'Nome',
    'dept_col_desc' => 'Descrição',
    'dept_col_roles' => 'Roles',
    'dept_col_status' => 'Status',
    'dept_col_actions' => 'Ações',
    'dept_empty_found' => 'Nenhum departamento encontrado',
    'dept_empty_hint' => 'Adicione o primeiro departamento',
    'dept_modal_new' => 'Novo Departamento',
    'dept_modal_edit' => 'Editar Departamento',
    'dept_form_name' => 'Nome *',
    'dept_form_desc' => 'Descrição',
    'dept_form_active' => 'Departamento ativo',
    'dept_delete_text' => 'Excluir este departamento? Roles vinculados perderão o departamento.',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Auditoria
    |--------------------------------------------------------------------------
    */
    'audit_title' => 'Auditoria de Permissões',
    'audit_subtitle' => 'Log de acessos concedidos e negados. Somente leitura.',
    'audit_search_ph' => 'Buscar recurso, IP, usuário...',
    'audit_all_results' => 'Todos os resultados',
    'audit_result_granted' => '✅ Concedido',
    'audit_result_denied' => '❌ Negado',
    'audit_all_actions' => 'Todas as ações',
    'audit_action_create' => 'Criar',
    'audit_action_read' => 'Ler',
    'audit_action_update' => 'Editar',
    'audit_action_delete' => 'Excluir',
    'audit_title_from' => 'De',
    'audit_title_to' => 'Até',
    'audit_col_datetime' => 'Data/Hora',
    'audit_col_user' => 'Usuário',
    'audit_col_resource' => 'Recurso',
    'audit_col_action' => 'Ação',
    'audit_col_result' => 'Resultado',
    'audit_col_ip' => 'IP',
    'audit_empty_filtered' => 'Nenhum registro encontrado',
    'audit_empty_filtered_hint' => 'Tente ajustar os filtros aplicados.',
    'audit_empty_title' => 'Nenhum registro de auditoria',
    'audit_empty_hint' => 'Ative com PTAH_PERMISSION_AUDIT=true no .env.',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Páginas e Objetos
    |--------------------------------------------------------------------------
    */
    'page_title' => 'Páginas e Objetos',
    'page_subtitle' => 'Cadastre as páginas do sistema e seus objetos (botões, campos, links) para controle de acesso.',
    'page_col_pages' => 'Páginas',
    'page_new_btn' => 'Página',
    'page_search_ph' => 'Buscar página...',
    'page_empty_found' => 'Nenhuma página cadastrada',
    'page_empty_hint' => 'Crie a primeira página para começar.',
    'page_objects_header' => 'Objetos :page',
    'page_new_obj_btn' => 'Objeto',
    'page_obj_search_ph' => 'Buscar objeto...',
    'page_obj_col_key_label' => 'Chave / Label',
    'page_obj_col_type' => 'Tipo',
    'page_obj_col_section' => 'Seção',
    'page_obj_col_actions' => 'Ações',
    'page_obj_empty_found' => 'Nenhum objeto nesta página',
    'page_obj_empty_hint' => 'Adicione objetos para controlar o acesso.',
    'page_select_hint' => 'Selecione uma página para ver seus objetos',
    'page_modal_new' => 'Nova Página',
    'page_modal_edit' => 'Editar Página',
    'page_form_slug' => 'Slug *',
    'page_form_name' => 'Nome *',
    'page_form_desc' => 'Descrição',
    'page_form_route' => 'Rota Laravel',
    'page_form_icon' => 'Ícone',
    'page_form_active' => 'Página ativa',
    'page_form_order' => 'Ordem',
    'page_obj_modal_new' => 'Novo Objeto',
    'page_obj_modal_edit' => 'Editar Objeto',
    'page_obj_form_section' => 'Seção',
    'page_obj_form_type' => 'Tipo *',
    'page_obj_form_key' => 'Chave *',
    'page_obj_form_label' => 'Label *',
    'page_obj_form_active' => 'Objeto ativo',
    'page_obj_form_order' => 'Ordem',
    'page_delete_page_text' => 'Excluir esta página? Todos os objetos vinculados também serão removidos.',
    'page_delete_obj_text' => 'Excluir este objeto? As permissões de roles vinculadas serão removidas.',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Ajuste de Acesso de Usuários
    |--------------------------------------------------------------------------
    */
    'user_perm_title' => 'Usuários — Controle de Acesso',
    'user_perm_subtitle' => 'Atribua roles e empresas aos usuários do sistema.',
    'user_perm_search_ph' => 'Buscar por nome ou e-mail...',
    'user_perm_all_roles' => 'Todos os roles',
    'user_perm_filter_role' => 'Filtrar por role:',
    'user_perm_col_user' => 'Usuário',
    'user_perm_col_roles' => 'Roles atribuídos',
    'user_perm_col_actions' => 'Ações',
    'user_perm_no_roles' => 'Sem roles',
    'user_perm_manage_btn' => '🔑 Gerenciar Acesso',
    'user_perm_empty' => 'Nenhum usuário encontrado',
    'user_perm_empty_hint' => 'Tente ajustar os filtros de busca.',
    'user_perm_modal_prefix' => 'Acesso',
    'user_perm_assigned_roles' => 'Roles atribuídos',
    'user_perm_remove_btn' => 'Remover',
    'user_perm_protected' => 'Protegido',
    'user_perm_no_assigned' => 'Nenhum role atribuído.',
    'user_perm_add_role' => 'Adicionar role',
    'user_perm_company_label' => 'Empresa',
    'user_perm_global' => 'Global (sem empresa)',
    'user_perm_add_btn' => 'Adicionar',
    'user_perm_close_btn' => 'Fechar',
    'users_new' => 'Novo usuário',
    'users_new_title' => 'Novo usuário',
    'users_edit' => 'Editar',
    'users_edit_title' => 'Editar usuário',
    'users_field_name' => 'Nome',
    'users_field_email' => 'E-mail',
    'users_field_password' => 'Senha',
    'users_password_hint_new' => 'Deixe em branco para a pessoa escolher: ela recebe um link para definir a senha.',
    'users_password_hint_edit' => 'Deixe em branco para manter a senha atual.',
    'users_send_link_on_save' => 'Enviar link para definir a senha',
    'users_send_link' => 'Enviar link de senha',
    'users_link_confirm' => 'Enviar um link para definir a senha para :email?',
    'users_created' => 'Usuário criado.',
    'users_saved' => 'Usuário salvo.',
    'users_link_sent' => 'Link de senha enviado.',
    'users_link_failed' => 'Não foi possível enviar o link de senha — confira a configuração de e-mail.',

    /*
    |--------------------------------------------------------------------------
    | Módulo — Guia de Permissões
    |--------------------------------------------------------------------------
    */
    'guide_title' => 'Guia do Sistema de Permissões',
    'guide_subtitle' => 'Como funciona o ACL do Ptah e como configurar acessos passo a passo.',
    'guide_badge' => 'Documentação',

    // Abas
    'guide_tab_overview' => '🗺️ Visão Geral',
    'guide_tab_setup' => '🔧 Passo a Passo',
    'guide_tab_code' => '💻 Exemplos de Código',
    'guide_tab_faq' => '❓ Perguntas Frequentes',

    // Visão Geral — Introdução
    'guide_ov_title' => 'O que é o sistema de permissões do Ptah?',
    'guide_ov_body' => 'O ACL (Access Control List) do Ptah é um sistema de controle de acesso baseado em <strong>Roles (perfis)</strong>, inspirado no padrão RBAC. Ele permite definir <em>quem pode fazer o quê</em> em cada parte do sistema, com granularidade até o nível de botão ou campo individual.<br><br>Ao contrário do simples <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Gate/Policy</code> do Laravel, o Ptah ACL é <strong>dinâmico e gerenciável pela interface</strong> quanto a Páginas/Objetos/Roles/vínculos — mas o PONTO DE VERIFICAÇÃO continua sendo código (<code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_can()</code>, middleware <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah.can</code>, <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissionIdentifier</code>). As 4 ações (Ler/Criar/Editar/Excluir) são fixas; uma capacidade nova se modela como um OBJETO novo (ex.: <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">crud.config</code>), não como um verbo novo — um verbo novo exigiria uma coluna (migration).',

    // Visão Geral — Arquitetura
    'guide_ov_arch_title' => 'Arquitetura — Como os conceitos se relacionam',
    'guide_ov_dept_title' => 'Departamentos',
    'guide_ov_dept_desc' => 'Agrupamento lógico opcional dos Roles',
    'guide_ov_dept_ex' => 'ex: TI, Comercial, Financeiro',
    'guide_ov_roles_title' => 'Roles / Perfis',
    'guide_ov_roles_desc' => 'Carrega as permissões por objeto',
    'guide_ov_roles_ex' => 'ex: Admin, Vendedor, Suporte',
    'guide_ov_pages_title' => 'Páginas + Objetos',
    'guide_ov_pages_desc' => 'O que pode ser controlado',
    'guide_ov_pages_ex' => 'ex: /vendas, botão "Exportar", campo "Desconto"',
    'guide_ov_users_title' => 'Usuários',
    'guide_ov_users_desc' => 'Recebem Roles por Empresa',
    'guide_ov_users_ex' => 'ex: João — Admin na Empresa A',
    'guide_ov_co_title' => 'Empresas',
    'guide_ov_co_desc' => 'Escopo do vínculo (opcional)',
    'guide_ov_co_ex' => 'ex: Multi-tenant ou Global',

    // Visão Geral — Conceitos
    'guide_ov_concepts_title' => 'Conceitos fundamentais',
    'guide_con_role_title' => 'Role (Perfil)',
    'guide_con_role_body' => 'Um Role é um conjunto de permissões. Em vez de dar permissões diretamente ao usuário, você cria um Role com as permissões e atribui o Role ao usuário.',
    'guide_con_page_title' => 'Página',
    'guide_con_page_body' => 'Representa um módulo ou rota do sistema. Cada Página contém <strong>Objetos</strong> — elementos individuais cujo acesso pode ser controlado (botões, campos, links, ações).',
    'guide_con_obj_title' => 'Objeto + Permissão',
    'guide_con_obj_body' => 'Um Objeto é um elemento granular dentro de uma Página. Cada objeto tem 4 flags de permissão: <strong>Ler, Criar, Editar, Excluir</strong>. Um Role pode ter permissão parcial (só ler, por exemplo).',
    'guide_con_perms_read' => 'Ler',
    'guide_con_perms_create' => 'Criar',
    'guide_con_perms_edit' => 'Editar',
    'guide_con_perms_delete' => 'Excluir',
    'guide_con_master_title' => 'Role MASTER',
    'guide_con_master_body' => 'Um Role marcado como MASTER tem acesso irrestrito a <strong>todos os recursos</strong>, ignorando verificações — e é <strong>GLOBAL por definição</strong>: um vínculo MASTER com empresa preenchida não restringe nada, a empresa é simplesmente ignorada na resolução (silenciosamente normalizada para NULL ao salvar, e sinalizada pelo <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah:config:doctor</code> se já existir assim no banco). A unicidade de "só 1 MASTER" é validada pela interface, não pelo banco — é uma corrida possível (check-then-act sem transação), não uma garantia de schema.',
    'guide_con_master_warn' => '⚠️ Use com cuidado — bypassa todas as verificações e é global; não existe "MASTER da Empresa X"',
    'guide_con_scope_title' => 'Escopo por Empresa',
    'guide_con_scope_body' => 'Um usuário pode ter Roles diferentes em empresas diferentes. Com empresa ativa na sessão, a verificação considera os grants daquela empresa <strong>+ os globais</strong> (vínculo com empresa <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">NULL</code>). <strong>Sem</strong> empresa selecionada — ou com <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_MULTI_COMPANY=false</code> — só os grants globais contam; um grant escopado a uma empresa específica nega tudo nesse caso. MASTER (acima) não segue nenhuma dessas regras: é sempre global.',
    'guide_con_audit_title' => 'Auditoria',
    'guide_con_audit_body' => 'Quando <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT=true</code>, cada verificação CONCEDIDA é registrada. Negadas só entram com <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_DENIED=true</code> (padrão: true); acessos de MASTER só com <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_MASTER=true</code> (padrão: <strong>false</strong>). Verificação por coluna (<code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code>) nunca é auditada. Uma falha ao gravar o log nunca derruba a requisição.',

    // Visão Geral — Fluxo
    'guide_ov_flow_title' => 'Fluxo de verificação de acesso',
    'guide_flow_q1' => '① O usuário está autenticado?',
    'guide_flow_q2' => '② A ação pedida é create, read, update ou delete?',
    'guide_flow_q3' => '③ Algum Role do usuário é MASTER?',
    'guide_flow_q4' => '④ Resolve o escopo: empresa ativa na sessão (grants da empresa + globais) — ou, sem empresa/com multi-empresa desligado, só grants globais',
    'guide_flow_q5' => '⑤ O obj_key existe no mapa BARE, com can_{ação} = true em algum Role ativo?',
    'guide_flow_q6' => '⑥ Não achou no mapa bare e a chave é qualificada (contém "::")? Consulta o mapa QUALIFICADO (page::obj_key)',
    'guide_flow_no' => 'NEGADO',
    'guide_flow_granted' => '✅ ACESSO LIBERADO',
    'guide_flow_denied' => '🚫 ACESSO NEGADO',

    // Passo a Passo — Pré-requisito
    'guide_setup_prereq' => '<strong>Pré-requisito (execução humana — não automatize em deploy):</strong> Execute <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan migrate</code> para criar as tabelas do Ptah, e <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan db:seed --class=Ptah\\Seeders\\DefaultCompanySeeder</code> para criar a empresa padrão.',

    // Passo 1
    'guide_s1_title' => 'Cadastrar Departamentos <span class="ptah-c-mod_subttl font-normal">(Opcional)</span>',
    'guide_s1_desc' => 'Agrupe seus Roles em departamentos para melhor organização.',
    'guide_s1_btn' => 'Ir para Departamentos →',
    'guide_s1_body' => 'Departamentos são agrupamentos lógicos opcionais para seus Roles. Útil quando o sistema tem muitos perfis.',
    'guide_s1_example' => 'Exemplo',
    'guide_s1_ex_it' => 'Departamento <strong>TI</strong> → Roles: Desenvolvedor, DevOps, Suporte TI',
    'guide_s1_ex_sales' => 'Departamento <strong>Comercial</strong> → Roles: Vendedor, Gerente Comercial, SDR',
    'guide_s1_ex_fin' => 'Departamento <strong>Financeiro</strong> → Roles: Analista Financeiro, Controller',

    // Passo 2
    'guide_s2_title' => 'Cadastrar Páginas e Objetos',
    'guide_s2_desc' => 'Registre os módulos do sistema e o que pode ser controlado neles.',
    'guide_s2_btn' => 'Ir para Páginas →',
    'guide_s2_body' => 'Uma <strong>Página</strong> representa um módulo ou seção do sistema (ex: <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">admin.vendas</code>). Cada página pode ter vários <strong>Objetos</strong> — que representam elementos granulares como botões, campos ou ações. Um <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">obj_key</code> só é único dentro da própria Página (mais precisamente, por Página + seção); se o mesmo <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">obj_key</code> existir em outra Página, use a chave QUALIFICADA <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">pagina::obj_key</code> (ou <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">pagina::secao::obj_key</code>) para desambiguar — veja a aba <strong>Exemplos de Código</strong>.',
    'guide_s2_page_title' => '📄 Exemplo de Página',
    'guide_s2_page_slug' => 'Slug',
    'guide_s2_page_name' => 'Nome',
    'guide_s2_page_icon' => 'Ícone',
    'guide_s2_obj_title' => '🔑 Objetos desta Página',

    // Passo 3
    'guide_s3_title' => 'Criar Roles e definir permissões',
    'guide_s3_desc' => 'Crie os perfis de acesso e configure quais objetos cada perfil pode acessar.',
    'guide_s3_btn' => 'Ir para Roles →',
    'guide_s3_body' => 'Crie um Role com nome e cor. Depois clique em <strong>🔑 Permissões</strong> para definir quais objetos este Role pode <em>Ler, Criar, Editar e Excluir</em>.',
    'guide_s3_ex_title' => 'Exemplo: Role "Vendedor Padrão"',
    'guide_s3_col_obj' => 'Objeto',
    'guide_s3_col_read' => 'Ler',
    'guide_s3_col_create' => 'Criar',
    'guide_s3_col_edit' => 'Editar',
    'guide_s3_col_delete' => 'Excluir',
    'guide_s3_note' => '↑ Vendedor pode criar pedidos mas não vê desconto e não pode exportar de forma irrestrita. Desmarcar a coluna "Ler" de um objeto que seja o `permissionIdentifier` de uma tela CRUD fecha a tela inteira (HTTP 403) para quem não tiver a permissão — não é mais só um campo escondido.',

    // Passo 4
    'guide_s4_title' => 'Vincular usuários a Roles',
    'guide_s4_desc' => 'Atribua um ou mais Roles a cada usuário, com escopo de empresa.',
    'guide_s4_btn' => 'Ir para Usuários →',
    'guide_s4_body' => 'Na tela de Controle de Acesso, clique em <strong>🔑 Gerenciar Acesso</strong> ao lado do usuário. Selecione um Role e uma Empresa (ou "Global" para acesso sem escopo).',
    'guide_s4_ex_title' => 'Exemplo: Usuário <strong>João Silva</strong>',
    'guide_s4_ex1' => 'Role <strong>Admin</strong> na empresa <strong>Empresa A Ltda</strong> <span class="ptah-c-mod_subttl">→ acesso total na Empresa A</span>',
    'guide_s4_ex2' => 'Role <strong>Leitor</strong> na empresa <strong>Empresa B SA</strong> <span class="ptah-c-mod_subttl">→ só pode ler na Empresa B</span>',

    // Passo 5
    'guide_s5_title' => 'Usar as permissões no código',
    'guide_s5_desc' => 'Veja a aba "Exemplos de Código" para detalhes completos.',
    'guide_s5_btn' => 'Ver exemplos →',
    'guide_s5_body' => 'Use o helper <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_can(\'objeto.chave\', \'read\')</code> nas views Blade ou o middleware <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah.can:objeto.chave,read</code> nas rotas para proteger o acesso.',
    'guide_s5_permid_note' => 'Numa tela CRUD do Ptah (<code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Ptah\\Livewire\\BaseCrud\\BaseCrud</code>), não é preciso chamar o helper manualmente: configure <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissions.permissionIdentifier</code> no CrudConfig e o próprio componente passa a exigir <em>create/update/delete</em> — e também <em>read</em>: sem a permissão, a tela responde HTTP 403 antes mesmo de consultar a listagem. Sem <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissionIdentifier</code> configurado, o CRUD fica livre (os grants nunca são consultados). Depois de cadastrar Página/Objetos, rode <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan ptah:permission:sync</code> para conferir/gerar as colunas de permissão esperadas.',

    // Passo — Permissão por coluna (colsPermission, opcional)
    'guide_s_col_title' => 'Restringir colunas por permissão (opcional)',
    'guide_s_col_desc' => 'Esconda uma coluna inteira do CRUD para quem não tiver a permissão de leitura daquele objeto.',
    'guide_s_col_body' => 'No CrudConfig, marque a coluna com <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code> apontando para o <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">obj_key</code> que controla o acesso a ela. Ordem obrigatória: 1) cadastre o Objeto (Passo 2); 2) conceda <em>Ler</em> aos Roles que devem ver a coluna (Passo 3); 3) só então marque <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code> na coluna. Vale também no export — a coluna some do arquivo gerado, não só da tela.',
    'guide_s_col_warn' => '⚠️ Uma coluna marcada com <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">colsPermission</code> nasce FECHADA: fica escondida para TODOS até que exista um grant de leitura para aquele objeto — não há período de carência. Uma coluna sem a tag continua pública, como sempre foi.',

    // FAQ
    'guide_faq_q1' => 'O que acontece se o usuário não tiver nenhum Role?',
    'guide_faq_a1' => 'Sem nenhum Role, o usuário não terá acesso a nenhum objeto controlado. As verificações com <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_can()</code> retornam <strong>false</strong> e o middleware <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah.can</code> retorna HTTP 403.',
    'guide_faq_q2' => 'Posso ter mais de um Role por usuário?',
    'guide_faq_a2' => 'Sim! Um usuário pode ter múltiplos Roles, inclusive em empresas diferentes. Se QUALQUER Role do usuário tiver a permissão solicitada, o acesso é concedido — desde que o Role esteja ativo, o vínculo esteja ativo no escopo resolvido, e o Objeto esteja ativo numa Página ativa (as 4 condições de atividade).',
    'guide_faq_q3' => 'O que é o Role MASTER e quando usar?',
    'guide_faq_a3' => 'Um Role MASTER bypassa <strong>todas</strong> as verificações de permissão, concedendo acesso irrestrito — e é <strong>global</strong>, não importa qual empresa o vínculo carrega. Use exclusivamente para superadministradores do sistema. A interface impede um 2º MASTER, mas é validação de aplicação (não do banco): é uma corrida possível, não uma garantia de schema.',
    'guide_faq_q4' => 'Como funciona o escopo por empresa?',
    'guide_faq_a4' => 'Ao vincular um usuário a um Role, você pode especificar uma Empresa. (a) Com empresa ativa na sessão: conta os grants daquela empresa + os globais (vínculo com empresa <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">NULL</code>). (b) Sem empresa selecionada — ou com <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_MULTI_COMPANY=false</code>: só os globais contam. (c) MASTER não segue nada disso — é sempre global.',
    'guide_faq_q5' => 'As permissões são cacheadas?',
    'guide_faq_a5' => 'Sim, por geração: a chave do cache embute contadores global e por usuário, incrementados quando Role/RolePermission/UserRole/PageObject/Página mudam. A invalidação é instantânea em qualquer driver de cache — inclusive revogações em massa. Limpar o cache do framework manualmente nunca é necessário no fluxo normal.',
    'guide_faq_q6' => 'Posso criar Páginas e Objetos automaticamente via código?',
    'guide_faq_a6' => 'Sim. Use o seeder ou crie registros em <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Ptah\Models\PtahPage</code> (a Página) e <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">Ptah\Models\PageObject</code> (o Objeto) diretamente. Prefira um seeder ou <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan ptah:permission:sync</code> a uma migration de dados: as migrations do pacote são auto-descobertas e disparam em qualquer <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan migrate</code> do host, mesmo quando o recurso não é usado.',
    'guide_faq_q7' => 'O que acontece se eu excluir um Objeto que já tem permissões definidas?',
    'guide_faq_a7' => 'As entradas da tabela de permissões associadas ao objeto são removidas em cascata (irreversível). Os Roles que tinham aquele objeto perdem a permissão automaticamente. Usuários MASTER não são afetados (bypass). Alternativa reversível: marque o Objeto como inativo em vez de excluí-lo — também revoga o acesso, mas sem perder os vínculos.',
    'guide_faq_q8' => 'Como auditar quem acessou o que?',
    'guide_faq_a8' => 'Habilite <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT=true</code> no .env — grava os acessos CONCEDIDOS. Negados exigem também <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_DENIED=true</code> (padrão: true); acessos de MASTER exigem <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">PTAH_PERMISSION_AUDIT_MASTER=true</code> (padrão: false). Verificação por coluna nunca é auditada. Acesse o log em <a href=":audit_url" class="text-primary underline">Auditoria</a>.',
    'guide_faq_q9' => 'Por que este usuário não consegue fazer X?',
    'guide_faq_a9' => 'Rode <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">php artisan ptah:permission:why {usuario} {obj_key} --action=read --company=</code>. O comando aponta o elo mais específico que falta, nesta ordem: objeto inexistente → objeto inativo → página inativa → sem Role ativo → sem vínculo → <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">can_{ação}=false</code> → vínculo excluído (trashed) → grant de outra empresa → grant só em outra Página (sugerindo a chave qualificada). Roda com auditoria desligada, então nunca polui <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">ptah_permission_audits</code>.',
    'guide_faq_q10' => 'Marcar "Ler" como false esconde a tela inteira?',
    'guide_faq_a10' => 'Sim, quando o CRUD tem <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissions.permissionIdentifier</code> configurado: <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">render()</code> aborta com HTTP 403 antes mesmo de consultar a listagem, e export/impressão seguem a mesma regra. <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">can_read</code> vem <strong>true</strong> por padrão, então nenhum vínculo existente muda de comportamento — só passa a valer para quem desmarcar "Ler" explicitamente. Sem <code class="ptah-c-kbd border rounded px-1 text-xs font-mono">permissionIdentifier</code> configurado, a tela continua livre.',
    'guide_faq_help_title' => 'Precisa de mais ajuda?',
    'guide_faq_help_body' => 'Consulte a <strong>Visão Geral</strong> para entender a arquitetura, o <strong>Passo a Passo</strong> para configurar e os <strong>Exemplos de Código</strong> para integrar no seu projeto.',

    // Rodape do guia. O numero em si nao e traduzivel; a chave e para o tooltip.
    'guide_version_title' => 'Versão do Ptah instalada',

    /*
    |--------------------------------------------------------------------------
    | CRUD Config (crud-config.blade.php)
    |--------------------------------------------------------------------------
    */
    // Botão & cabeçalho
    'cfg_btn_title' => 'Configurar CRUD',

    // Nav da sidebar
    'cfg_nav_cols' => 'Colunas',
    'cfg_nav_actions' => 'Ações',
    'cfg_nav_filters' => 'Filtros Custom',
    'cfg_nav_styles' => 'Estilos',
    'cfg_nav_joins' => 'JOINs',
    'cfg_nav_general' => 'Geral',
    'cfg_nav_permissions' => 'Permissões',
    'cfg_nav_hooks' => 'Lifecycle Hooks',
    'cfg_nav_notifications' => 'Notificações',

    // Títulos das abas (top bar)
    'cfg_tab_title_cols' => 'Configuração de Colunas',
    'cfg_tab_title_actions' => 'Ações por Linha',
    'cfg_tab_title_filters' => 'Filtros Personalizados',
    'cfg_tab_title_styles' => 'Estilos Condicionais',
    'cfg_tab_title_joins' => 'JOINs Configurados',
    'cfg_tab_title_general' => 'Configurações Gerais',
    'cfg_tab_title_permissions' => 'Permissões e Acesso',
    'cfg_tab_title_hooks' => 'Lifecycle Hooks',
    'cfg_tab_title_notifications' => 'Regras de Notificação',

    // Descrições das abas (top bar)
    'cfg_tab_desc_cols' => 'Defina, ordene e configure cada coluna da tabela',
    'cfg_tab_desc_actions' => 'Botões e links exibidos em cada linha',
    'cfg_tab_desc_filters' => 'Filtros avançados com relações e agregações',
    'cfg_tab_desc_styles' => 'Estilize linhas com base em condições dos dados',
    'cfg_tab_desc_joins' => 'JOINs SQL entre tabelas — sem depender de relacionamentos Eloquent',
    'cfg_tab_desc_general' => 'Cache, exportação, aparência e comportamento',
    'cfg_tab_desc_permissions' => 'Gates do Laravel e visibilidade de botões',
    'cfg_tab_desc_hooks' => 'Lógica customizada (expressão inline ou classe) antes/depois de criar/atualizar',
    'cfg_tab_desc_notifications' => 'Regras que transformam eventos de criação/atualização/exclusão em notificações',

    // Aba Lifecycle Hooks
    'cfg_hooks_info_title' => 'Lógica Dinâmica (Lifecycle Hooks)',
    'cfg_hooks_info_desc' => 'Escreva uma expressão inline segura OU referencie uma classe PHP com a sintaxe @. Hooks inline NÃO executam PHP arbitrário (sem eval): são avaliados em sandbox e só podem remodelar os dados. Erros são registrados em log mas não quebram o salvamento.',
    'cfg_hooks_before_create' => 'Antes de Criar',
    'cfg_hooks_before_create_desc' => 'Executado antes de inserir um novo registro. Inline: retorne merge(data, {...}). Classe: modifique $data por referência. Variáveis: data, record, user.',
    'cfg_hooks_after_create' => 'Após Criar',
    'cfg_hooks_after_create_desc' => 'Executado após criar o registro. Para efeitos colaterais (eventos, cache, log) use uma classe de hook. Variáveis: record (Model), data (array).',
    'cfg_hooks_before_update' => 'Antes de Atualizar',
    'cfg_hooks_before_update_desc' => 'Executado antes de atualizar um registro existente. Inline: retorne merge(data, {...}). Classe: modifique $data por referência. Variáveis: data, record, user.',
    'cfg_hooks_after_update' => 'Após Atualizar',
    'cfg_hooks_after_update_desc' => 'Executado após atualizar o registro. Para efeitos colaterais (eventos, cache, log) use uma classe de hook. Variáveis: record (Model), data (array).',
    'cfg_hooks_example' => 'Exemplo',
    'cfg_hooks_example_syntax' => 'Duas sintaxes disponíveis:',
    'cfg_hooks_example_inline' => 'Expressão inline (sandbox, sem eval):',
    'cfg_hooks_example_class' => 'Classe PHP (recomendado):',
    'cfg_hooks_warning_title' => 'Aviso de Segurança',
    'cfg_hooks_warning_desc' => 'Hooks inline são avaliados como expressão segura (symfony/expression-language), não como PHP — funções disponíveis: merge, now, upper, lower, slug, uuid. Para lógica complexa ou efeitos colaterais, use classes PHP (@MinhasHooks::metodo). Apenas administradores devem ter acesso a esta configuração.',

    // Aba Notificações (notificações de CRUD dirigidas por config)
    'cfg_notif_off_title' => 'Módulo de notificações desativado',
    'cfg_notif_off_desc' => 'As notificações de CRUD precisam da tabela opcional ptah_notifications. Três passos, executados uma vez por ambiente:',
    'cfg_notif_off_step_env' => 'Defina <code class="px-1 rounded bg-slate-100">PTAH_MODULE_NOTIFICATIONS=true</code> no seu arquivo .env.',
    'cfg_notif_off_step_publish' => 'Publique a migration: <code class="px-1 rounded bg-slate-100">php artisan vendor:publish --tag=ptah-notifications</code>',
    'cfg_notif_off_step_migrate' => 'Execute-a: <code class="px-1 rounded bg-slate-100">php artisan migrate</code>',
    'cfg_notif_trait_missing' => 'Este model ainda não usa a trait :trait — estas regras nunca serão disparadas. Adicione `use :trait;` ao model.',
    'cfg_notif_empty' => 'Nenhuma regra de notificação ainda',
    'cfg_notif_empty_hint' => 'Adicione uma regra abaixo para notificar usuários quando um registro for criado, atualizado ou excluído.',
    'cfg_notif_edit_btn' => 'Editar',
    'cfg_notif_remove_btn' => 'Remover',
    'cfg_notif_remove_confirm' => 'Remover esta regra de notificação?',
    'cfg_notif_form_new' => 'Nova regra de notificação',
    'cfg_notif_form_editing' => 'Editando',
    'cfg_notif_event_label' => 'Evento',
    'cfg_notif_event_created' => 'Criado',
    'cfg_notif_event_updated' => 'Atualizado',
    'cfg_notif_event_deleted' => 'Excluído',
    'cfg_notif_type_label' => 'Tipo',
    'cfg_notif_type_info' => 'Informação',
    'cfg_notif_type_success' => 'Sucesso',
    'cfg_notif_type_warning' => 'Aviso',
    'cfg_notif_type_danger' => 'Perigo',
    'cfg_notif_audience_label' => 'Audiência',
    'cfg_notif_audience_user' => 'Usuário específico',
    'cfg_notif_audience_role' => 'Papel',
    'cfg_notif_audience_staff' => 'Toda a equipe',
    'cfg_notif_audience_value_label' => 'Valor da audiência',
    'cfg_notif_audience_value_placeholder' => 'id do usuário ou nome do papel',
    'cfg_notif_audience_count' => ':count destinatário(s)',
    'cfg_notif_title_label' => 'Título',
    'cfg_notif_body_label' => 'Corpo',
    'cfg_notif_placeholders_hint' => 'Placeholders disponíveis (substituídos pelos valores das colunas do registro):',
    'cfg_notif_url_label' => 'Endereço (URL)',
    'cfg_notif_action_label_label' => 'Rótulo da ação',
    'cfg_notif_category_label' => 'Categoria',
    'cfg_notif_icon_label' => 'Ícone',
    'cfg_notif_notify_self_label' => 'Notificar o autor',
    'cfg_notif_notify_self_hint' => 'Por padrão, o usuário que disparou o evento é excluído.',
    'cfg_notif_cancel_edit' => 'Cancelar',
    'cfg_notif_btn_update' => 'Atualizar regra',
    'cfg_notif_btn_add' => 'Adicionar regra',

    // Aba Colunas — tabela
    'cfg_col_table_title' => 'Colunas da Tabela',
    'cfg_col_table_hint' => 'Arraste para reordenar. Clique em ✏ para editar.',
    'cfg_col_th_field' => 'Campo Físico',
    'cfg_col_th_label' => 'Label',
    'cfg_col_th_type' => 'Tipo',
    'cfg_col_th_renderer' => 'Renderer',
    'cfg_col_th_mask' => 'Máscara',
    'cfg_col_th_save' => 'Gravar',
    'cfg_col_th_filterable' => 'Filtrável',
    'cfg_col_th_actions' => 'Ações',
    'cfg_col_empty' => 'Nenhuma coluna configurada. Adicione abaixo.',
    'cfg_col_remove_confirm' => "Remover coluna ':col'?",

    // Aba Colunas — formulário
    'cfg_col_form_editing' => '✏ Editando coluna',
    'cfg_col_form_new' => '+ Nova Coluna',
    'cfg_col_cancel_edit' => 'Cancelar edição',
    'cfg_col_subtab_basic' => 'Básico',
    'cfg_col_subtab_display' => 'Exibição',
    'cfg_col_subtab_mask' => 'Máscara',
    'cfg_col_subtab_validation' => 'Validação',
    'cfg_col_subtab_relation' => 'Relação',
    'cfg_col_subtab_sd' => 'SearchDropdown',
    'cfg_col_subtab_totalizer' => 'Totalizador',

    // Aba Colunas — campos Básico
    'cfg_col_field_label' => 'Campo Físico (DB) *',
    'cfg_col_logic_label' => 'Label (exibição)',
    'cfg_col_sql_label' => 'Fonte SQL',
    'cfg_col_type_label' => 'Tipo',
    'cfg_col_align_label' => 'Alinhamento',
    'cfg_col_align_left' => 'Esquerda',
    'cfg_col_align_center' => 'Centro',
    'cfg_col_align_right' => 'Direita',
    'cfg_col_cb_save' => 'Incluir no Formulário (Gravar)',
    'cfg_col_cb_required' => 'Obrigatório',
    'cfg_col_default_value' => 'Valor padrão no Novo',
    'cfg_tip_cols_default_value' => 'Já vem preenchido quando o usuário clica em Novo. Para booleano: 1 ou 0.',
    'cfg_col_cb_filterable' => 'Filtrável',
    'cfg_col_cb_filter_multiple' => 'Filtro aceita mais de um',
    'cfg_col_cb_readonly' => 'Somente leitura',

    // Aba Colunas — permissão por coluna (requer o módulo "permissions")
    'cfg_col_permission_label' => 'Permissão de visibilidade',
    'cfg_col_permission_none' => 'Nenhuma (todos veem)',
    'cfg_col_permission_hint' => 'Marcar uma coluna aqui a esconde de todos — inclusive de quem já a vê hoje — até que o acesso seja concedido a um perfil para esta chave.',
    'cfg_col_permission_badge_title' => 'Restrita pela chave de permissão: :key',

    // Opções de tipo
    'cfg_col_type_text' => 'text — Texto',
    'cfg_col_type_number' => 'number — Número',
    'cfg_col_type_date' => 'date — Data',
    'cfg_col_type_datetime' => 'datetime — Data e Hora',
    'cfg_col_type_select' => 'select — Seleção',
    'cfg_col_type_sd' => 'searchdropdown — Busca Relacional',
    'cfg_col_type_boolean' => 'boolean — Sim/Não',
    'cfg_col_type_textarea' => 'textarea — Texto Longo',
    'cfg_col_type_image' => 'image — Imagem com Preview',

    // Input de imagem
    'image_pick_file' => 'Escolher arquivo…',
    'image_preview_label' => 'visualização',
    'image_uploading' => 'Enviando…',
    'image_remove_file' => 'Remover arquivo',
    'image_or_url' => 'ou cole uma URL',
    'image_error_size' => 'O arquivo não pode exceder :max KB.',
    'image_error_type' => 'Tipos permitidos: :types.',
    'image_error_mime' => 'Arquivo inválido: envie uma imagem (SVG não é permitido).',

    // Estilo da célula
    'cfg_col_cell_style_title' => 'Estilo da Célula',
    'cfg_col_cell_preview' => 'Preview:',
    'cfg_col_cell_example' => 'Exemplo de valor',

    // Renderer
    'cfg_col_renderer_badge_map' => 'Mapeamento de Badges',
    'cfg_col_renderer_add_badge' => '+ Adicionar badge',
    'cfg_col_renderer_bool_true' => 'Texto Verdadeiro',
    'cfg_col_renderer_bool_false' => 'Texto Falso',
    'cfg_col_renderer_currency' => 'Moeda',
    'cfg_col_renderer_decimals' => 'Casas Decimais',
    'cfg_col_renderer_url_tmpl' => 'Template da URL',
    'cfg_col_renderer_link_label' => 'Label do link (opcional)',
    'cfg_col_renderer_new_tab' => 'Abrir em nova aba',
    'cfg_col_renderer_width' => 'Largura (px)',
    'cfg_col_renderer_height' => 'Altura (px, opcional)',
    'cfg_col_renderer_max_chars' => 'Máximo de Caracteres',
    'cfg_col_renderer_max_val' => 'Valor Máximo',
    'cfg_col_renderer_color' => 'Cor',
    'cfg_col_renderer_max_stars' => 'Máximo de Estrelas',
    'cfg_col_renderer_duration' => 'Unidade de Entrada',
    'cfg_col_renderer_qr_size' => 'Tamanho',

    // Sub-aba Máscara
    'cfg_col_mask_label' => 'Máscara de Entrada',
    'cfg_col_mask_transform' => 'Transformação antes de Salvar',

    // Labels das regras de validação
    'cfg_col_valid_email' => 'E-mail válido',
    'cfg_col_valid_url' => 'URL válida',
    'cfg_col_valid_integer' => 'Inteiro',
    'cfg_col_valid_numeric' => 'Numérico',
    'cfg_col_valid_cpf' => 'CPF válido',
    'cfg_col_valid_cnpj' => 'CNPJ válido',
    'cfg_col_valid_phone' => 'Telefone válido',
    'cfg_col_valid_alpha' => 'Somente letras',
    'cfg_col_valid_alphanum' => 'Letras + números',
    'cfg_col_valid_ncm' => 'NCM válido (8 dígitos)',
    'cfg_col_valid_min' => 'Valor Mínimo (min:X)',
    'cfg_col_valid_max' => 'Valor Máximo (max:X)',
    'cfg_col_valid_min_len' => 'Comprimento Mínimo (minLength:X)',
    'cfg_col_valid_max_len' => 'Comprimento Máximo (maxLength:X)',
    'cfg_col_valid_regex' => 'Regex Personalizado',
    'cfg_col_valid_digits' => 'Exatamente N Dígitos (digits:N)',
    'cfg_col_valid_digits_btw' => 'Dígitos Entre N e M (digitsBetween:N,M)',
    'cfg_col_valid_after' => 'Data Após (after:data)',
    'cfg_col_valid_before' => 'Data Antes (before:data)',
    'cfg_col_valid_date_fmt' => 'Formato de Data (dateFormat:formato)',
    'cfg_col_valid_confirmed' => 'Confirmação (confirmed:campo)',
    'cfg_col_valid_unique' => 'Único (unique:Model,campo)',
    'cfg_col_valid_in' => 'Valores Permitidos (in:a,b,c)',
    'cfg_col_valid_not_in' => 'Valores Proibidos (notIn:a,b,c)',
    'cfg_col_valid_rules_active' => 'Regras ativas:',

    // Sub-aba Relação
    'cfg_col_rel_name' => 'Relação Eloquent',
    'cfg_col_rel_display' => 'Campo a Exibir',

    // Sub-aba Totalizador
    'cfg_col_total_enable' => 'Habilitar Totalizador nesta Coluna',

    // Botões salvar coluna
    'cfg_col_btn_save' => 'Salvar Alterações da Coluna',
    'cfg_col_btn_add' => 'Adicionar Coluna',

    // Columns > Basic extra
    'cfg_col_select_opts' => 'Opções do Select',
    'cfg_col_custom_method' => 'Método Customizado (PHP)',
    'cfg_col_method_raw_label' => 'colsMetodoRaw — Renderizar retorno como HTML bruto (sem escape)',
    'cfg_col_method_syntax' => 'Ver sintaxe e exemplos',
    'cfg_col_order_by' => 'Ordenação alternativa (colsOrderBy)',

    // Columns > Cell Style extra labels
    'cfg_col_cell_style_hint' => 'Aplicado no wrapper do conteúdo da célula',
    'cfg_col_cell_min_width' => 'Largura Mínima (colsMinWidth)',
    'cfg_col_cell_icon_prefix' => 'Ícone Prefixo (colsCellIcon)',
    'cfg_col_cell_tw_class' => 'Classe Tailwind / CSS Extra',

    // Columns > Renderer select options
    'cfg_col_renderer_label' => 'Renderer',
    'cfg_col_renderer_none' => '— Nenhum (valor bruto) —',
    'cfg_col_renderer_opt_badge' => 'badge — Badge colorido por valor',
    'cfg_col_renderer_opt_pill' => 'pill — Pill arredondado',
    'cfg_col_renderer_opt_boolean' => 'boolean — Sim / Não',
    'cfg_col_renderer_opt_money' => 'money — Valor monetário',
    'cfg_col_renderer_opt_date' => 'date — Data (d/m/Y)',
    'cfg_col_renderer_opt_datetime' => 'datetime — Data e Hora',
    'cfg_col_renderer_opt_link' => 'link — Link clicável',
    'cfg_col_renderer_opt_image' => 'image — Imagem miniatura',
    'cfg_col_renderer_opt_truncate' => 'truncate — Texto truncado',
    'cfg_col_renderer_group_data' => 'Dados',
    'cfg_col_renderer_opt_number' => 'number — Número formatado (1.234,56)',
    'cfg_col_renderer_opt_filesize' => 'filesize — Tamanho de arquivo (KB/MB)',
    'cfg_col_renderer_opt_duration' => 'duration — Duração (1h 35min)',
    'cfg_col_renderer_opt_code' => 'code — Código monospace',
    'cfg_col_renderer_opt_color_sw' => 'color — Swatch de cor hex',
    'cfg_col_renderer_group_visual' => 'Visuais',
    'cfg_col_renderer_opt_progress' => 'progress — Barra de progresso',
    'cfg_col_renderer_opt_rating' => 'rating — Estrelas de avaliação',
    'cfg_col_renderer_opt_qrcode' => 'qrcode — QR Code (via JS)',

    // Columns > Mask extra
    'cfg_col_valid_hint' => 'Regras adicionais além do <strong>Obrigatório</strong> (configurado na aba Básico).',

    // Columns > SearchDropdown
    'cfg_col_sd_search_mode' => 'Modo de Busca',
    'cfg_col_sd_mode_service' => 'Service customizado',
    'cfg_col_sd_model' => 'Model (caminho relativo a App\Models)',
    'cfg_col_sd_service' => 'Service (caminho relativo a App\Services)',
    'cfg_col_sd_method' => 'Método do Service',
    'cfg_col_sd_value_field' => 'Campo Valor (value)',
    'cfg_col_sd_label_field' => 'Campo Label (label)',
    'cfg_col_sd_label_two' => 'Label Dois (opcional)',
    'cfg_col_sd_label_three' => 'Label Três (opcional)',
    'cfg_col_sd_order_by' => 'Ordenação (orderByRaw)',
    'cfg_col_sd_limit' => 'Limite de Resultados',
    'cfg_col_sd_filters' => 'Filtros Estáticos (JSON)',
    'cfg_col_sd_init_with_data' => 'Carregar a lista antes de digitar (iniciar com a lista carregada)',
    'cfg_col_sd_init_with_data_hint' => 'Quando desligado, o dropdown fica vazio até o usuário digitar um termo de busca — mais leve para tabelas muito grandes.',
    'cfg_col_sd_start_list' => 'Posição da lista',
    'cfg_col_sd_start_list_bottom' => 'Abaixo do campo (padrão)',
    'cfg_col_sd_start_list_top' => 'Acima do campo',
    'cfg_col_sd_array_search' => 'Colunas extras de busca (separadas por vírgula)',
    'cfg_col_sd_array_search_hint' => 'Colunas também comparadas com o termo de busca além do label, ex: cnpj,email.',
    'cfg_col_sd_mask_one' => 'Máscara do label',
    'cfg_col_sd_mask_two' => 'Máscara do Label Dois',
    'cfg_col_sd_mask_three' => 'Máscara do Label Três',

    // Columns > Totalizer extra
    'cfg_col_total_func' => 'Função',
    'cfg_col_total_format' => 'Formato',
    'cfg_col_total_sum' => 'SUM — Soma',
    'cfg_col_total_avg' => 'AVG — Média',
    'cfg_col_total_count' => 'COUNT — Contagem',
    'cfg_col_total_min' => 'MIN — Mínimo',
    'cfg_col_total_max' => 'MAX — Máximo',

    // Filter aggregate options
    'cfg_filter_agg_sum' => 'SUM — soma dos valores',
    'cfg_filter_agg_count' => 'COUNT — contagem de registros',
    'cfg_filter_agg_avg' => 'AVG — média',
    'cfg_filter_agg_max' => 'MAX — valor máximo',
    'cfg_filter_agg_min' => 'MIN — valor mínimo',
    'cfg_filter_agg_hint' => 'Só preencha se quiser filtrar por um valor calculado (ex: SUM >= 100).',

    // Shared operator options
    'op_eq' => '= (igual)',
    'op_eq2' => '== (igual)',
    'op_neq' => '!= (diferente)',
    'op_like' => 'LIKE (contém texto)',
    'op_gt' => '> (maior que)',
    'op_lt' => '< (menor que)',
    'op_gte' => '>= (maior ou igual)',
    'op_lte' => '<= (menor ou igual)',
    'op_style_case_hint' => 'Exato como está no banco (case-sensitive).',

    // base-crud
    'crud_no_config' => 'Configuração de BaseCrud não encontrada para',

    // Columns > Select options placeholder & inline hint
    'cfg_col_select_opts_ph' => 'chave;Rótulo;;chave2;Rótulo2',
    'cfg_col_select_fmt_hint' => 'Formato: <code class="px-1 rounded bg-slate-100">chave;Rótulo</code> separados por <code class="px-1 rounded bg-slate-100">;;</code>',

    // Columns > Cell icon hint
    'cfg_col_cell_icon_hint' => 'Classe CSS do ícone (Boxicons, FontAwesome...)',

    // Columns > Badge / Pill map
    'cfg_col_badge_map_hint' => 'Cada entrada mapeia um valor do banco para um rótulo e cor.',
    'cfg_col_badge_label_ph' => 'rótulo',

    // Columns > Boolean renderer placeholder
    'cfg_col_bool_false_ph' => 'Não',

    // Columns > Currency options
    'cfg_col_currency_brl' => 'BRL — Real Brasileiro',
    'cfg_col_currency_usd' => 'USD — Dólar',
    'cfg_col_currency_eur' => 'EUR — Euro',

    // Columns > Mask select options
    'cfg_col_mask_none' => '— Sem máscara —',
    'cfg_col_mask_grp_monetary' => 'Monetário',
    'cfg_col_mask_ean13' => 'ean13 — 0000000000000 (13 dígitos)',
    'cfg_col_mask_grp_vehicle' => 'Veículos',
    'cfg_col_mask_uppercase_opt' => 'uppercase — MAIÚSCULAS automático',
    'cfg_col_mask_plate_sfx' => '(maiúsc. + alfanum.)',
    'cfg_col_mask_trim_opt' => 'trim — Remove espaços das bordas',
    'cfg_col_mask_transform_save' => '⚡ Transformação aplicada ao salvar:',
    'cfg_col_mask_plate_case' => '(maiúsculas + alfanumérico)',

    // Columns > Validation inline hints
    'cfg_col_valid_confirmed_hint' => 'Nome do campo de confirmação no form',
    'cfg_col_valid_unique_hint' => 'Ignora o registro em edição automaticamente',

    // Columns > Relation inline hints
    'cfg_col_rel_name_hint' => 'Nome do método de relação no Model',
    'cfg_col_rel_nested_title' => '🔗 Relação Aninhada (Dot Notation)',
    'cfg_col_rel_nested_desc' => 'Use quando o dado está em múltiplos níveis:',
    'cfg_col_rel_nested_auto' => 'O eager loading é automático. O último segmento é o campo; os anteriores são as relações.',
    'cfg_col_rel_nested_label' => 'Caminho Dot Notation',

    // Columns > SearchDropdown type hint
    'cfg_col_sd_type_hint' => 'Configuração para tipo <strong>searchdropdown</strong>. Disponível apenas quando o tipo da coluna for SearchDropdown.',

    // Filter > field inline hints
    'cfg_filter_field_hint' => 'Nome único para este filtro. Não precisa existir no banco.',
    'cfg_filter_rel_method_hint' => 'Nome do método de relação no Model (ex: <code class="px-1 rounded bg-slate-100">supplier</code>, <code class="px-1 rounded bg-slate-100">stockMovements</code>).',
    'cfg_filter_rel_col_hint' => 'Coluna dentro da tabela relacionada que será filtrada.',

    // Filter > guide box titles & descriptions
    'cfg_filter_guide_s1_title' => '① Filtro simples — campo direto na tabela',
    'cfg_filter_guide_s1_desc' => 'Use quando o campo que você quer filtrar está na própria tabela do model.',
    'cfg_filter_guide_s2_title' => '② Filtro via relação — whereHas',
    'cfg_filter_guide_s2_desc' => 'Use quando o campo está em uma relação Eloquent (ex: filtrar Produtos pelo nome do Fornecedor).',
    'cfg_filter_guide_s3_title' => '③ Filtro com agregação — whereHas + Aggregate',
    'cfg_filter_guide_s3_desc' => 'Use para filtrar por valores calculados dentro de uma relação (ex: produtos com estoque total &gt; X).',
    'cfg_filter_guide_tip' => '<strong>Dica:</strong> O <em>Campo (field)</em> é apenas um identificador interno — não precisa existir no banco. O que importa para a query é o <em>whereHas</em> + <em>Campo na Relação</em>.',

    // Style > guide box
    'cfg_style_guide_intro' => 'O estilo CSS é aplicado na <strong>linha inteira</strong> da tabela quando a condição é verdadeira. O <strong>Campo</strong> deve ser um atributo real do model (coluna do banco ou relação).',
    'cfg_style_guide_ex2_title' => '② Destaque por valor numérico',
    'cfg_style_guide_ex2_sample' => 'Exemplo — estoque crítico ≤ 5',
    'cfg_style_guide_tip' => 'O CSS é aplicado como <code class="px-1 rounded bg-slate-100">style=""</code> direto na tag <code class="px-1 rounded bg-slate-100">&lt;tr&gt;</code>.',

    // JOIN > guide box
    'cfg_join_guide_intro' => 'JOINs configuráveis permitem trazer colunas de outras tabelas <strong>sem relacionamento Eloquent</strong>, com suporte a filtro, sort e export.',
    'cfg_join_guide_ex1_title' => 'Exemplo simples — 1 nível',
    'cfg_join_guide_ex2_title' => 'Exemplo encadeado — 2 JOINs (3 níveis)',
    'cfg_join_guide_j1_title' => 'JOIN 1 — intermediário (sem colunas extras)',
    'cfg_join_guide_j2_title' => 'JOIN 2 — tabela de destino (com coluna)',
    'cfg_join_guide_chain_note' => 'O 2° JOIN pode usar colunas do 1° JOIN na condição ON — o SQL é gerado em sequência.',

    // JOIN > form inline hints
    'cfg_join_distinct_hint' => 'Evita linhas duplicadas quando o JOIN pode gerar múltiplas correspondências (1-para-muitos).',
    'cfg_join_selectraw_hint' => 'Cada linha define uma coluna: <code class="px-1 rounded bg-slate-100">tabela.coluna:alias</code>. O alias é como o campo aparece no Blade e nos filtros. Se omitir o alias, será gerado automaticamente (ex: <code class="px-1 rounded bg-slate-100">suppliers.name</code> → <code class="px-1 rounded bg-slate-100">suppliers_name</code>).',
    'cfg_join_exist_err_prefix' => 'Já existe um JOIN para a tabela',
    'cfg_join_exist_err_suffix' => '. Edite o existente ou use outro nome.',
    'cfg_join_notice_title' => 'Próximo passo: adicionar as colunas na aba <span class="text-indigo-700">Colunas</span>',
    'cfg_join_notice_footer' => 'Para JOINs encadeados (3+ níveis), configure um JOIN intermediário <em>sem colunas</em> e um segundo JOIN com as colunas desejadas. Veja o guia acima para o exemplo completo.',

    // Termos compartilhados (guide-boxes)
    'cfg_term_phys_name' => 'Nome Físico',
    'cfg_term_sql_source' => 'Fonte SQL',
    'cfg_term_rel_name_ph' => '(nome da relação)',

    // Aba Geral — hints de formulário
    'cfg_gen_display_name_ph' => 'Ex: Parceiros de Negócio',
    'cfg_gen_display_name_hint' => 'Aparece no cabeçalho do modal e na toolbar. Padrão: nome da model.',
    'cfg_gen_broadcast_off_hint' => 'Habilite para configurar o canal e o evento Echo que irá disparar a atualização automática da tabela.',
    'cfg_gen_broadcast_type' => 'Canal',
    'cfg_gen_broadcast_private' => 'Privado (autorizado por Broadcast::channel)',
    'cfg_gen_broadcast_presence' => 'Presence (autorizado, sabe quem está conectado)',
    'cfg_gen_broadcast_public' => 'Público (qualquer um com a chave assina)',
    'cfg_gen_broadcast_per_company' => 'Um canal por empresa',
    'cfg_gen_broadcast_public_warn' => 'Um canal público pode ser assinado por qualquer um que tenha a chave do websocket, que vai na página. Não envie dado do registro nele — só o aviso de que algo mudou.',

    // JOIN notice box list items
    'cfg_join_notice_phys' => '<strong>Nome Físico</strong> = o alias (ex: <code class="px-1 rounded bg-amber-100">supplier_name</code>)',
    'cfg_join_notice_sql' => '<strong>Fonte SQL</strong> = nome qualificado SQL (ex: <code class="px-1 rounded bg-amber-100">suppliers.name</code>) — habilita filtros e ordenação',

    // JOIN guide box: itens da lista de regras
    'cfg_join_guide_rule_phys' => '<strong>Nome Físico</strong> = alias declarado no campo Colunas acima (ex: <code class="px-1 rounded bg-slate-100">product_name</code>)',
    'cfg_join_guide_rule_left' => '<strong>LEFT JOIN</strong> mantém registros sem correspondência (dados opcionais). <strong>INNER JOIN</strong> filtra apenas com correspondência.',

    // Colunas > Caixa de informações Fonte SQL (sempre visível)
    'cfg_col_field_guide_title' => 'Relação entre Nome Físico e Fonte SQL:',
    'cfg_col_field_guide_phys_desc' => '= alias declarado no JOIN (ex: <code class="px-1 bg-white rounded">supplier_name</code>). É como o Blade acessa o valor.',
    'cfg_col_field_guide_sql_desc' => '= nome qualificado SQL (ex: <code class="px-1 bg-white rounded">suppliers.name</code>). Usado em <code class="px-1 bg-white rounded">WHERE</code> e <code class="px-1 bg-white rounded">ORDER BY</code>. <strong>Sem isso, filtros não funcionam.</strong>',
    'cfg_col_field_guide_formats' => 'Formatos aceitos <span class="text-slate-400">(o sistema corrige automaticamente)</span>:',
    'cfg_col_field_guide_enc' => 'encadeado → extraído como',
    'cfg_col_field_guide_qualified' => '— qualificado SQL (correto)',
    'cfg_col_field_guide_singular' => '— singular Eloquent → convertido para',
    'cfg_col_sql_optional' => '(opcional — somente para colunas de JOIN)',
    'cfg_col_write_warn' => '⚠ <strong>Gravar</strong> deve estar desativado para colunas de JOIN — nunca escreva em tabelas externas.',

    // Colunas > Bullets do guia de sintaxe de método
    'cfg_col_method_guide_sub' => 'substituído pelo valor do campo no registro',
    'cfg_col_method_guide_multi' => 'Múltiplos parâmetros separados por vírgula — cada um vira um argumento PHP separado',
    'cfg_col_method_guide_prefix' => 'é adicionado automaticamente',

    // Nomes das cores (swatches badge/pill)
    'color_green' => 'Verde',
    'color_yellow' => 'Amarelo',
    'color_red' => 'Vermelho',
    'color_blue' => 'Azul',
    'color_indigo' => 'Índigo',
    'color_purple' => 'Roxo',
    'color_pink' => 'Rosa',
    'color_gray' => 'Cinza',

    // Aba Ações
    'cfg_act_tab_title' => 'Ações por Linha',
    'cfg_act_th_name' => 'Nome',
    'cfg_act_th_type' => 'Tipo',
    'cfg_act_th_value' => 'Valor / URL',
    'cfg_act_th_icon' => 'Ícone',
    'cfg_act_th_color' => 'Cor',
    'cfg_act_th_permission' => 'Permissão',
    'cfg_act_remove_confirm' => 'Remover ação?',
    'cfg_act_form_editing' => '✏️ Editar Ação',
    'cfg_act_form_new' => '+ Nova Ação',
    'cfg_act_cancel_edit' => 'Cancelar edição',
    'cfg_act_name_label' => 'Nome da Ação',
    'cfg_act_type_label' => 'Tipo',
    'cfg_act_value_label' => 'Valor',
    'cfg_act_icon_label' => 'Ícone (classe CSS Boxicons)',
    'cfg_act_color_label' => 'Cor',
    'cfg_act_permission_label' => 'Permissão (opcional)',
    'cfg_act_confirm_label' => 'Pedir confirmação',
    'cfg_act_confirm_message_label' => 'Mensagem de confirmação',
    'cfg_act_visible_when_label' => 'Mostrar só quando…',
    'cfg_act_visible_when_hint' => 'Todas as regras precisam valer (E). Sem regras, a ação aparece em toda linha. Em "está em"/"não está em", liste os valores separados por vírgula. Esconder é só tela: a ação continua validando no servidor.',
    'cfg_act_visible_add_rule' => 'Adicionar regra',
    'cfg_act_visible_remove_rule' => 'Remover regra',
    'cfg_act_visible_class_label' => 'Ou uma classe que decide (@...)',
    'cfg_act_when_hidden_label' => 'Quando não se aplicar',
    'cfg_act_when_hidden_hide' => 'Esconder',
    'cfg_act_when_hidden_disable' => 'Mostrar desabilitada',
    'cfg_act_disabled_reason_label' => 'Motivo (dica)',
    'cfg_op_in_list' => 'está em',
    'cfg_op_not_in_list' => 'não está em',
    'cfg_tip_action_confirm' => 'Mostra uma confirmação antes de a ação rodar.',
    'cfg_tip_action_confirm_message' => 'Texto da confirmação. Vazio usa "Tem certeza?".',
    'cfg_act_type_link' => 'link — Redirecionar URL',
    'cfg_act_type_livewire' => 'livewire — Chamar método',
    'cfg_act_type_js' => 'javascript — Executar JS',
    'cfg_act_btn_save' => '💾 Salvar Alterações',
    'cfg_act_btn_add' => '+ Adicionar Ação',

    // Aba Filtros
    'cfg_filter_guide_title' => 'Como usar os Filtros Personalizados',
    'cfg_filter_remove_confirm' => 'Remover filtro?',
    'cfg_filter_form_title' => '+ Novo Filtro Personalizado',
    'cfg_filter_field_label' => 'Campo',
    'cfg_filter_lbl_label' => 'Label',
    'cfg_filter_type_label' => 'Tipo de Input',
    'cfg_filter_op_label' => 'Operador',
    'cfg_filter_rel_sep' => 'Relação Eloquent (opcional)',
    'cfg_filter_rel_field' => 'Campo na Relação',
    'cfg_filter_aggregate' => 'Agregação',
    'cfg_filter_agg_none' => '— Nenhuma (filtro direto) —',
    'cfg_filter_btn_add' => '+ Adicionar Filtro',
    'cfg_filter_type_text' => 'text — campo livre',
    'cfg_filter_type_number' => 'number — numérico',
    'cfg_filter_type_date' => 'date — data',
    'cfg_filter_type_select' => 'select — lista fixa',

    // Aba Estilos
    'cfg_style_guide_title' => 'Como usar os Estilos Condicionais',
    'cfg_style_remove_confirm' => 'Remover estilo?',
    'cfg_style_preview_row' => 'Preview desta linha',
    'cfg_style_form_title' => '+ Novo Estilo Condicional',
    'cfg_style_field_label' => 'Campo',
    'cfg_style_op_label' => 'Operador',
    'cfg_style_val_label' => 'Valor',
    'cfg_style_css_label' => 'CSS Inline',
    'cfg_style_preview_label' => 'Preview:',
    'cfg_style_presets' => 'Presets rápidos:',
    'cfg_style_preset_cancelled' => 'Cancelado',
    'cfg_style_preset_urgent' => 'Urgente',
    'cfg_style_preset_success' => 'Sucesso',
    'cfg_style_preset_alert' => 'Alerta',
    'cfg_style_preset_info' => 'Info',
    'cfg_style_btn_add' => '+ Adicionar Estilo',

    // Aba JOINs
    'cfg_join_guide_title' => 'Como usar JOINs configuráveis',
    'cfg_join_remove_confirm' => "Remover o JOIN com ':table'?",
    'cfg_join_edit_btn' => 'Editar',
    'cfg_join_remove_btn' => 'Remover',
    'cfg_join_no_cols_warn' => '⚠ Nenhuma coluna configurada — o JOIN será aplicado mas não adicionará colunas ao SELECT.',
    'cfg_join_empty' => 'Nenhum JOIN configurado',
    'cfg_join_empty_hint' => 'Use o formulário abaixo para adicionar o primeiro JOIN',
    'cfg_join_form_editing' => 'Editando',
    'cfg_join_form_new' => '+ Novo JOIN',
    'cfg_join_type_label' => 'Tipo',
    'cfg_join_table_label' => 'Tabela',
    'cfg_join_left_col' => 'Coluna Esquerda',
    'cfg_join_right_col' => 'Coluna Direita',
    'cfg_join_distinct' => 'Aplicar DISTINCT',
    'cfg_join_cols_label' => 'Colunas a selecionar',
    'cfg_join_type_left' => 'LEFT JOIN — inclui todos os registros principais',
    'cfg_join_type_inner' => 'INNER JOIN — somente correspondências',
    'cfg_join_cancel_edit' => 'Cancelar Edição',
    'cfg_join_btn_update' => 'Atualizar JOIN',
    'cfg_join_btn_add' => '+ Adicionar JOIN',
    'cfg_join_cols_show' => 'Colunas',

    // Aba Geral
    'cfg_gen_appearance' => 'Aparência',
    'cfg_gen_link_linha' => 'Link da Linha (colsLinkLinha)',
    'cfg_gen_broadcast_desc' => 'Atualiza a tabela silenciosamente quando um evento Echo é recebido.',
    'cfg_gen_display_name' => 'Nome de Exibição',
    'cfg_gen_display_name_singular' => 'Nome de um registro',
    'cfg_gen_display_name_singular_ph' => 'Ex: Conta bancária',
    'cfg_gen_display_name_gender' => 'Prefixo do título',
    'cfg_tip_gen_display_name_singular' => 'Usado no título do modal ("Nova conta bancária"). Sem ele, usa o nome de exibição e depois o nome do model.',
    'cfg_tip_gen_display_name_gender' => 'Gênero do nome, para o título concordar: Novo cliente / Nova conta bancária.',
    'cfg_gen_table_class' => 'Classe da Tabela',
    'cfg_gen_thead_class' => 'Classe do Thead',
    'cfg_gen_compact' => 'Modo Compacto',
    'crud_filter_by_cell' => 'Filtrar por este valor',
    'crud_copy_cell' => 'Copiar',
    'crud_copy_failed' => 'Não foi possível copiar',
    'crud_copied' => 'Copiado',
    'cfg_gen_copy_cell' => 'Botões copiar / filtrar nas células',
    'cfg_tip_gen_copy_cell' => 'Mostra os botões de copiar e de filtrar por este valor quando o mouse para sobre uma célula.',
    'cfg_gen_sticky' => 'Cabeçalho Fixo',
    'cfg_gen_totalizer' => 'Exibir Totalizador',
    'cfg_gen_cache' => 'Cache',
    'cfg_gen_cache_enabled' => 'Habilitado',
    'cfg_gen_ttl' => 'TTL (segundos)',
    'cfg_gen_export' => 'Exportação',
    'cfg_gen_export_async' => 'Threshold Assíncrono (linhas)',
    'cfg_gen_export_max' => 'Máximo de Linhas',
    'cfg_gen_export_orientation' => 'Orientação PDF',
    'cfg_gen_export_landscape' => 'Paisagem',
    'cfg_gen_export_portrait' => 'Retrato',
    'cfg_gen_broadcast' => 'Tempo Real (Broadcast)',
    'cfg_gen_broadcast_enabled' => 'Habilitado',
    'cfg_gen_channel' => 'Canal (channel)',
    'cfg_gen_event' => 'Evento (.event)',

    // Aba Permissões
    'cfg_perm_gates_title' => 'Gates de Acesso',
    'cfg_perm_create' => 'Criar',
    'cfg_perm_edit' => 'Editar',
    'cfg_perm_delete' => 'Excluir',
    'cfg_perm_export' => 'Exportar',
    'cfg_perm_restore' => 'Restaurar',
    'cfg_perm_identifier' => 'Identificador de Permissão',
    'cfg_perm_visibility_title' => 'Visibilidade de Botões',
    'cfg_perm_btn_create' => 'Botão Criar',
    'cfg_perm_btn_edit' => 'Botão Editar',
    'cfg_perm_btn_delete' => 'Botão Excluir',
    'cfg_perm_btn_trash' => 'Botão Lixeira',

    // Footer
    'cfg_footer_cancel' => 'Cancelar',
    'cfg_footer_save' => 'Salvar Configuração',
    'cfg_footer_unit_cols' => 'colunas',
    'cfg_footer_unit_filters' => 'filtros',
    'cfg_footer_unit_styles' => 'estilos',

    /*
    |--------------------------------------------------------------------------
    | Geral
    |--------------------------------------------------------------------------
    */
    'unknown' => 'Desconhecido',

    /*
    |--------------------------------------------------------------------------
    | GroupBy
    |--------------------------------------------------------------------------
    */
    'groupby_label' => 'Agrupado por :field',

    /*
    |--------------------------------------------------------------------------
    | Navbar & Sidebar
    |--------------------------------------------------------------------------
    */
    'navbar_dark_title' => 'Ativar modo escuro',
    'navbar_light_title' => 'Ativar modo claro',
    'navbar_admin_title' => 'Administração',
    'navbar_admin_company' => 'Empresa',
    'navbar_admin_departments' => 'Departamentos',
    'navbar_admin_roles' => 'Perfis de Acesso',
    'navbar_admin_pages' => 'Páginas & Objetos',
    'navbar_admin_users' => 'Usuários & Permissões',
    'navbar_admin_audit' => 'Log de Auditoria',
    'navbar_admin_guide' => 'Guia de Permissões',
    'navbar_admin_menu' => 'Gerenciar Menu',
    'navbar_admin_ai_models' => 'Modelos de IA',
    'navbar_user_profile' => 'Perfil',
    'crud_color_pick' => 'Escolher uma cor para :field',
    'crud_color_clear' => 'Limpar a cor',
    'sidebar_jump_placeholder' => 'Ir para uma tela',
    'sidebar_jump_clear' => 'Limpar',
    'sidebar_jump_empty' => 'Nenhuma tela corresponde.',
    'navbar_user_logout' => 'Sair',

    // -------------------------------------------------------------------------
    // Módulo AI Agent
    // -------------------------------------------------------------------------
    'ai_widget_no_provider' => 'O assistente não está disponível: nenhum provedor de IA está ativo. Peça a um administrador para ativar um.',
    'ai_config_created' => 'Provedor de IA adicionado.',
    'ai_config_updated' => 'Provedor de IA atualizado.',
    'ai_error_auth' => 'O provedor de IA recusou a credencial. Verifique a chave de API salva para este provedor.',
    'ai_error_endpoint' => 'O endereço do provedor de IA não foi encontrado. Verifique o endpoint salvo para este provedor.',
    'ai_error_rate_limit' => 'O provedor de IA está limitando as requisições. Aguarde um instante e tente de novo.',
    'ai_error_model' => 'O provedor de IA não atende o modelo configurado. Verifique o nome do modelo.',
    'ai_error_schema' => 'O provedor de IA recusou o formato da requisição. É problema de configuração, não algo que você fez — os detalhes estão no log da aplicação.',
    'ai_error_unreachable' => 'Não foi possível alcançar o provedor de IA. Verifique o endpoint e se o serviço está no ar.',
    'ai_error_overloaded' => 'O provedor de IA está indisponível agora. Tente novamente em instantes.',
    'ai_error_rejected' => 'O provedor de IA recusou a requisição. Os detalhes estão no log da aplicação.',
    'ai_error_generic' => 'Não foi possível concluir a requisição de IA. Os detalhes estão no log da aplicação.',
    // Devolvido ao MODELO, nao ao usuario: e o que a tool responde quando
    // nao pode ser construida ou estoura, para o assistente poder dizer
    // que aquela capacidade caiu em vez de o turno morrer.
    'ai_tool_failed' => 'A ferramenta :tool esta indisponivel neste momento.',
    'ai_tool_forbidden' => 'Sem permissão para usar :tool. Diga isso ao usuário em vez de tentar outra tool.',
    'ai_message_too_long' => 'A mensagem é longa demais (máx. :max caracteres).',
    'ai_widget_hide_launcher' => 'Ocultar o botão do assistente',
    'ai_widget_show_launcher' => 'Mostrar o assistente',
    'ai_widget_expand' => 'Expandir para tela cheia',
    'ai_widget_collapse' => 'Voltar ao canto',
    // Anexos. As `ai_attach_note_*` vao para o PROMPT, nao para a tela:
    // avisam o modelo de que um arquivo nao chegou, para ele dizer isso em
    // vez de inventar conteudo que nunca recebeu.
    'ai_attach_provider_no_docs' => ':name foi recusado: o provedor :provider não recebe documentos. Anexe imagem ou arquivo de texto, ou escolha outro provedor acima.',
    'ai_attach_blocked_hint' => 'Este provedor não aceita :formats.',
    'ai_attach_note_unsupported' => 'OBSERVAÇÃO: :name não pôde ser enviado ao :provider, que não recebe documentos; diga isso em vez de supor o conteúdo.',
    'ai_attach_manifest' => 'O usuário anexou o seguinte a esta mensagem: :list.',
    'ai_attach_manifest_image' => ':name (imagem)',
    'ai_attach_manifest_document' => ':name (documento)',
    'ai_attach_manifest_text' => ':name (arquivo de texto, conteúdo incluído abaixo)',
    'ai_attach_btn' => 'Anexar arquivo',
    'ai_attach_hint' => 'Anexe, cole (Ctrl+V) ou arraste um arquivo',
    'ai_attach_drop' => 'Solte o arquivo para anexar',
    'ai_attach_remove' => 'Remover :name',
    'ai_attach_too_many' => 'No máximo :max arquivos por mensagem.',
    'ai_attach_too_big' => ':name passa do limite de :max KB.',
    'ai_attach_bad_type' => ':name não é de um tipo aceito (:allowed).',
    'ai_attach_note_missing' => 'OBSERVAÇÃO: o arquivo :name não chegou; não responda sobre o conteúdo dele.',
    'ai_attach_note_unreadable' => 'OBSERVAÇÃO: :name não pôde ser lido neste provedor; diga isso em vez de supor o conteúdo.',
    'ai_attach_note_empty' => 'OBSERVAÇÃO: :name não rendeu texto legível; diga isso em vez de supor.',
    'ai_attach_inline_header' => 'Conteúdo do arquivo anexado :name:',
    'ai_attach_truncated' => '[... documento truncado, ele continua além deste ponto ...]',
    'ai_widget_provider' => 'Provedor de IA',
    'ai_widget_provider_default' => 'padrão',
    'ai_widget_title' => 'Assistente IA',
    'ai_widget_placeholder' => 'Digite uma mensagem…',
    'ai_widget_send' => 'Enviar',
    'ai_widget_new_chat' => 'Nova conversa',
    'ai_widget_unavailable' => 'Assistente de IA indisponível. Configure um provedor primeiro.',
    'ai_widget_rate_limit' => 'Muitas requisições. Aguarde um momento.',
    'ai_widget_error' => 'Ocorreu um erro. Tente novamente.',
    'ai_config_title' => 'Configuração de Modelos de IA',
    'ai_config_subtitle' => 'Gerencie os provedores e modelos de IA usados pelo assistente.',
    'ai_config_new' => 'Nova configuração',
    'ai_config_name' => 'Nome',
    'ai_config_label' => 'Rótulo de exibição',
    'ai_config_provider' => 'Provedor',
    'ai_config_model' => 'Modelo',
    'ai_config_api_key' => 'Chave de API',
    'ai_config_api_key_leave_blank' => 'deixe em branco para manter a chave atual',
    'ai_config_api_key_optional' => 'opcional para Ollama',
    'ai_config_api_endpoint' => 'Endpoint de API (opcional)',
    'ai_config_endpoint' => 'Endpoint personalizado (opcional)',
    'ai_config_endpoint_hint' => 'Deixe em branco para usar o padrão do provedor. Necessário para Ollama e modelos auto-hospedados.',
    'ai_config_max_tokens' => 'Tokens máximos',
    'ai_config_temperature' => 'Temperatura',
    'ai_config_system_prompt' => 'Prompt de sistema',
    'ai_config_system_prompt_placeholder' => 'Você é um assistente prestativo…',
    'ai_config_system_prompt_hint' => 'Instrução opcional enviada antes de cada conversa.',
    'ai_config_notes' => 'Observações',
    'ai_config_is_active' => 'Ativo',
    'ai_config_active' => 'Ativo',
    'ai_config_inactive' => 'Inativo',
    'ai_config_status' => 'Status',
    'ai_config_default' => 'Padrão',
    'ai_config_is_default' => 'Padrão',
    'ai_config_set_default' => 'Definir como padrão',
    'ai_config_set_default_ok' => 'Modelo padrão atualizado.',
    'ai_config_saved' => 'Configuração salva.',
    'ai_config_deleted' => 'Configuração excluída.',
    'ai_config_how_to_title' => 'Como configurar um provedor de IA',
    'ai_config_how_to_intro' => 'Escolha um provedor abaixo e siga as instruções para obter sua chave de API:',
    'ai_config_how_to_openai' => 'OpenAI: Acesse platform.openai.com → API Keys → Create new secret key.',
    'ai_config_how_to_anthropic' => 'Anthropic: Acesse console.anthropic.com → API Keys → Create Key.',
    'ai_config_how_to_gemini' => 'Google Gemini: Acesse aistudio.google.com → Get API Key.',
    'ai_config_how_to_ollama' => 'Ollama (local): Instale em ollama.ai, execute "ollama pull <modelo>" e defina o endpoint como http://localhost:11434.',
    'ai_config_how_to_groq' => 'Groq: Acesse console.groq.com → API Keys → Create API Key.',
    'ai_config_how_to_mistral' => 'Mistral AI: Acesse console.mistral.ai → API Keys → Create new key.',
    'ai_config_how_to_note' => 'As chaves de API são criptografadas em repouso. Nunca as compartilhe com terceiros.',
    'ai_widget_empty_hint' => 'Pergunte qualquer coisa — estou aqui para ajudar!',
    'ai_widget_keyboard_hint' => 'Enter para enviar · Shift+Enter para nova linha',
    'ai_widget_close' => 'Fechar assistente',
    'ai_widget_open' => 'Abrir assistente de IA',
    'ai_widget_loading' => 'Salvando…',
    'ai_widget_history' => 'Histórico de conversas',
    'ai_widget_no_history' => 'Nenhuma conversa anterior',
    'ai_widget_untitled' => 'Nova conversa',
    'ai_widget_load_more' => 'Ver mais',

    // -------------------------------------------------------------------------
    // BaseCrud UX (toasts, a11y, produtividade)
    // -------------------------------------------------------------------------
    'toast_undo' => 'Desfazer',
    'filters_active_count' => '{1} :count ativo|[2,*] :count ativos',
    'bulk_force_irreversible' => 'Esta ação não pode ser desfeita.',
    'bulk_select_all' => 'Selecionar todas as linhas',
    'bulk_select_row' => 'Selecionar linha :id',
    'modal_unsaved_title' => 'Descartar alterações?',
    'modal_unsaved_keep' => 'Continuar editando',
    'modal_unsaved_discard' => 'Descartar',
    'btn_save_and_new' => 'Salvar e criar outro',
    'sort_by_column' => 'Ordenar por :column',
    'per_page_label' => 'Linhas por página',
    'shortcuts_title' => 'Atalhos de teclado',
    'shortcuts_search' => 'Focar a busca',
    'shortcuts_new' => 'Novo registro',
    'shortcuts_filters' => 'Abrir/fechar filtros',
    'shortcuts_view_mode' => 'Alternar tabela / cards',
    'shortcuts_refresh' => 'Recarregar a listagem',
    'shortcuts_row_actions' => 'Mostrar / ocultar as ações das linhas',
    'row_actions' => 'Ações das linhas',
    'row_actions_hide' => 'Ocultar as ações das linhas',
    'row_actions_show' => 'Mostrar as ações das linhas',
    'row_actions_more' => 'Mais ações',
    'shortcuts_sidebar' => 'Recolher / expandir o menu',
    'shortcuts_help' => 'Mostrar esta lista',

    // -------------------------------------------------------------------------
    // SearchDropdowns em cascata (campos dependentes)
    // -------------------------------------------------------------------------
    'sd_select_parent_first' => 'Selecione :parent primeiro…',
    'cfg_col_sd_cascade_title' => '🔗 Dropdown em cascata (depende de outro campo)',
    'cfg_col_sd_cascade_hint' => 'Faça este dropdown depender de outro campo do formulário — ex: Cidade depende de Estado, Estado depende de País. O campo filho fica desabilitado até o pai ter valor, e é limpo sempre que o pai muda.',
    'cfg_col_sd_depends_on' => 'Depende de (campo pai)',
    'cfg_col_sd_depends_on_hint' => 'Nome físico do campo pai no formulário (ex: state_id).',
    'cfg_col_sd_filter_column' => 'Coluna de filtro no model filho',
    'cfg_col_sd_filter_column_hint' => 'Coluna usada para filtrar as opções. Padrão: mesmo nome do campo pai.',

    // -------------------------------------------------------------------------
    // Power features (duplicar, imprimir, cards, quebra, mestre/detalhe, fórmulas)
    // -------------------------------------------------------------------------
    'btn_duplicate_title' => 'Duplicar registro',
    'row_action_confirm' => 'Tem certeza?',
    'sd_value_not_allowed' => 'Escolha uma opção da lista.',
    'dashboard_others' => 'Outros',
    'dashboard_no_value' => 'Sem valor',
    'ai_confirm_btn' => 'Confirmar',
    'ai_cancel_btn' => 'Cancelar',
    'ai_confirm_done' => 'Pronto — a ação confirmada foi executada.',
    'ai_confirm_cancelled' => 'Cancelado — nada foi gravado.',
    'ai_confirm_expired' => 'Esta prévia expirou ou já foi usada. Peça uma nova.',
    'ai_confirm_denied' => 'Esta prévia não pertence a esta conversa ou usuário.',
    'ai_confirm_status_confirmed' => 'Confirmado',
    'ai_confirm_status_cancelled' => 'Cancelado',
    'ai_confirm_status_expired' => 'Expirado',
    'ai_confirm_status_failed' => 'Falhou',
    'ai_confirm_more_rows' => 'Mostrando :shown de :total',
    'ai_command_unknown' => 'Comando :command desconhecido (ou sem permissão para usá-lo).',
    'ai_commands_title' => 'Comandos',
    'ai_empty_turn_after_tools' => 'A ação foi executada (:tools), mas não consegui redigir a resposta. Confira o resultado antes de repetir.',
    'ai_empty_turn' => 'Não consegui concluir a resposta. Tente de novo.',
    'dashboard_widget_error' => 'Não foi possível carregar este indicador.',
    'btn_print' => 'Imprimir',

    // Print screen (crud/print)
    'print_generated_at' => 'Gerado em',
    'print_total_records' => 'Total de registros',
    'print_filters_applied' => 'Filtros aplicados',
    'print_no_filters' => 'Sem filtros (todos os registros)',
    'print_truncated' => 'Exibindo os primeiros :n registros. Refine os filtros para um resultado completo.',
    'print_totals_label' => 'TOTAIS',
    'print_no_data' => 'Nenhum registro para imprimir.',
    'print_btn_print' => 'Imprimir',
    'print_btn_copy' => 'Copiar (Excel)',
    'print_btn_close' => 'Fechar',
    'print_copy_success' => 'Copiado!',
    'print_copy_failed' => 'Falhou',
    'toolbar_more' => 'Mais ações',
    'toolbar_more_hide' => 'Menos ações',
    'btn_view_mode' => 'Modo de visualização',
    'view_mode_table' => 'Visão em tabela',
    'view_mode_cards' => 'Visão em cards',
    'view_mode_kanban' => 'Quadro',
    'view_mode_calendar' => 'Calendário',
    'kanban_move_to' => 'Mover para',
    'kanban_more' => 'mais :count — refine os filtros para vê-los',
    'kanban_empty_column' => 'Nada aqui',
    'kanban_other' => 'Sem valor válido',
    'kanban_move_not_allowed' => 'Este card não pode ir para essa coluna.',
    'kanban_other_hint' => 'O valor destes não é uma das opções — mova para uma coluna.',
    'calendar_prev' => 'Mês anterior',
    'calendar_next' => 'Próximo mês',
    'calendar_today' => 'Hoje',
    'calendar_overflow' => 'Registros demais neste mês para mostrar todos — refine os filtros.',
    'calendar_weekdays' => 'Dom,Seg,Ter,Qua,Qui,Sex,Sáb',
    'view_mode_auto' => 'Automático (tabela no desktop, cards no celular)',
    'sort_by' => 'Ordenar por',
    'sort_group_label' => 'Ordenação dos cards',
    'sort_asc' => 'Ordem crescente — toque para inverter',
    'sort_desc' => 'Ordem decrescente — toque para inverter',
    'break_subtotal' => 'Subtotal (:n registros)',
    'btn_detail_title' => 'Ver detalhes',
    'cfg_gen_group_break' => 'Quebra de grupo (campo)',
    'cfg_gen_group_break_hint' => 'Agrupa as linhas por este campo com cabeçalho e subtotais por grupo (usa as colunas do Totalizador). Diferente do GROUP BY: as linhas continuam individuais.',
    'cfg_gen_group_break_period' => 'Quebrar data por',
    'cfg_gen_group_break_period_value' => 'Valor exato',
    'cfg_gen_group_break_period_day' => 'Dia',
    'cfg_gen_group_break_period_month' => 'Mês',
    'cfg_gen_group_break_period_year' => 'Ano',
    'cfg_tip_gen_group_break_period' => 'Para uma coluna de data: um grupo por dia, mês ou ano em vez de por valor exato',
    'cfg_gen_detail_title' => 'Mestre/Detalhe',
    'cfg_gen_detail_model' => 'Model do detalhe',
    'cfg_gen_detail_fk' => 'Chave estrangeira (no detalhe)',
    'cfg_gen_detail_label' => 'Título do detalhe',
    'cfg_gen_detail_hint' => 'Adiciona uma seta de expansão por linha que abre um CRUD aninhado filtrado pela chave estrangeira (ex: Pedido → Itens via order_id).',
    'cfg_col_on_change' => '⚡ Fórmula onChange (campos calculados)',
    'cfg_col_on_change_hint' => 'Expressão sandboxed executada quando este campo muda. Variáveis: data, value. Ex: merge(data, {\'total\': data[\'qty\'] * data[\'price\']})',
    'cfg_col_form_block' => 'Bloco do formulário (seção)',
    'cfg_col_form_block_hint' => 'Agrupa este campo sob um título de seção no modal de criar/editar. Campos adjacentes com o mesmo bloco compartilham a seção.',

    // -------------------------------------------------------------------------
    // Modal de config — pré-visualização inerte do formulário
    // -------------------------------------------------------------------------
    'cfg_preview_btn' => 'Pré-visualizar formulário',
    'cfg_preview_title' => 'Pré-visualização do formulário',
    'cfg_preview_inert_notice' => 'Apenas visual — sem salvar, sem dados, sem ações.',
    'cfg_preview_empty' => 'Nenhuma coluna gravável configurada ainda. Marque colunas como "Gravar" para vê-las aqui.',
    'cfg_preview_calc_badge' => 'calculado',
    'cfg_preview_depends' => 'Depende de :parent (cascata)',
    'cfg_preview_sd_lazy' => 'Só carrega a lista depois de digitar um termo de busca',
    'cfg_preview_footer_hint' => 'Botões são ilustrativos — isto é uma prévia.',

    // -------------------------------------------------------------------------
    // Sino de notificações (ptah-notification-bell)
    // -------------------------------------------------------------------------
    'notif_bell_title' => 'Notificações',
    'notif_empty' => 'Nenhuma notificação.',
    'notif_action_default' => 'Ver detalhes',
    'notif_mark_all_read' => 'Marcar todas como lidas',
    'notif_marked_read' => '{1} 1 notificação marcada como lida.|[2,*] :count notificações marcadas como lidas.',
    'notif_none_unread' => 'Nenhuma notificação não lida.',
    'notif_view_all' => 'Ver todas',
    'notif_dismiss' => 'Dispensar',
    'notif_unread_badge_label' => ':count notificação(ões) não lida(s)',

    // -------------------------------------------------------------------------
    // Tooltips dos campos do CrudConfig (atributo title em todos os inputs)
    // -------------------------------------------------------------------------
    // Colunas > Básico
    'cfg_tip_cols_nome_fisico' => 'Nome físico da coluna na tabela, ou o alias do JOIN. É a chave que o Blade lê.',
    'cfg_tip_cols_nome_logico' => 'Rótulo exibido ao usuário no cabeçalho da tabela e no formulário. Puramente cosmético — não afeta a query.',
    'cfg_tip_cols_fonte_sql' => 'Nome SQL totalmente qualificado (suppliers.name). Obrigatório para WHERE e ORDER BY — sem ele a query falha e o filtro é descartado com aviso de erro.',
    'cfg_tip_cols_tipo' => 'Tipo do campo. Define qual widget aparece no formulário e como o valor é validado/convertido. Trocar apenas oculta as opções do tipo anterior — os valores continuam gravados até você limpá-los.',
    'cfg_tip_cols_align' => 'Alinhamento horizontal do texto aplicado à célula da tabela (início, centro ou fim).',
    'cfg_tip_cols_gravar' => 'Inclui este campo no formulário de criação/edição e grava no banco. Desative para colunas de JOIN/calculadas — gravar em coluna de outra tabela falha ou corrompe dados.',
    'cfg_tip_cols_required' => 'Marca o campo como obrigatório no formulário. Validado no cliente e pelo FormValidatorService ao salvar.',
    'cfg_tip_cols_is_filterable' => 'Exibe esta coluna no painel de filtros para que os usuários possam buscar/filtrar por ela.',
    'cfg_tip_cols_filter_multiple' => 'Coluna select ou searchdropdown: no painel de filtros a pessoa pode escolher vários valores, e a listagem mostra os registros com qualquer um deles.',
    'cfg_tip_cols_readonly' => 'Mostra o valor no formulário como texto: ninguém edita e nunca é gravado.',
    'cfg_tip_cols_permission' => 'Restringe esta coluna aos usuários com essa chave de page_object concedida. Começa FECHADO: após marcar, só masters veem a coluna até você conceder por perfil.',
    'cfg_tip_cols_form_block' => 'Agrupa este campo sob um título de seção no formulário de criação/edição. Campos com o mesmo texto aparecem juntos, na ordem em que foram adicionados.',
    'cfg_tip_cols_on_change' => 'Expressão sandboxed reavaliada sempre que este campo muda (variáveis: data, value; helpers: merge/now/upper/lower/slug/uuid). Deve retornar um array para substituir os dados do formulário — erros são logados, nunca quebram o formulário.',
    'cfg_tip_cols_select' => 'Lista fixa de opções do select. Formato: pares key;Label separados por ;; — a key é o que é gravado, o label é o que o usuário vê.',
    'cfg_tip_cols_metodo_custom' => "Chamada estática PHP avaliada na renderização (Namespace\\Classe\\metodo(%campo%, 'literal')) — tem prioridade sobre Renderer/Máscara. %campo% é substituído pelo valor do registro; o prefixo App\\Services\\ é adicionado automaticamente.",
    'cfg_tip_cols_metodo_raw' => 'Quando ativo, o retorno do Método Customizado é renderizado como HTML puro, sem escape. Só ative se a saída do método for confiável — do contrário é um vetor de XSS.',
    'cfg_tip_cols_order_by' => 'Coluna alternativa (ou relacao.coluna) usada no ORDER BY quando o usuário ordena por este campo — útil quando o valor exibido não é diretamente ordenável.',
    'cfg_tip_cols_cell_style' => 'CSS inline (pares propriedade:valor;) aplicado ao wrapper do conteúdo da célula — ex: font-weight:700; color:#1a56db;.',
    'cfg_tip_cols_min_width' => 'Largura mínima da coluna (medida CSS, ex: 140px ou 8rem). Evita que a coluna colapse em telas estreitas.',
    'cfg_tip_cols_cell_icon' => 'Classe CSS de um ícone (ex: Boxicons bx bx-user-circle) exibido antes do valor da célula.',
    'cfg_tip_cols_cell_class' => 'Classes Tailwind/CSS extras aplicadas ao wrapper da célula — ex: font-bold text-blue-600 uppercase.',

    // Colunas > Renderer
    'cfg_tip_cols_renderer' => 'Formatador visual aplicado ao valor bruto na exibição — não altera o que é gravado, só como é mostrado.',
    'cfg_tip_renderer_badge_value' => 'O valor bruto do banco que este badge corresponde — deve ser exatamente igual ao valor gravado na coluna (sensível a maiúsculas).',
    'cfg_tip_renderer_badge_label' => 'Texto exibido dentro do badge no lugar do valor bruto.',
    'cfg_tip_renderer_badge_color_custom' => 'Cor hexadecimal personalizada para este badge, usada no lugar dos tons predefinidos.',
    'cfg_tip_renderer_badge_icon' => 'Classe opcional do Boxicons exibida antes do rótulo do badge (ex: bx bx-check).',
    'cfg_tip_renderer_bool_true' => "Texto exibido quando o valor é verdadeiro (true, 1, 'S').",
    'cfg_tip_renderer_bool_false' => 'Texto exibido quando o valor é falso (false, 0, vazio). Usa "Não" por padrão se deixado em branco.',
    'cfg_tip_renderer_currency' => 'Símbolo de moeda e locale de formatação usados pelo renderer money.',
    'cfg_tip_renderer_money_decimals' => 'Quantidade de casas decimais exibidas (0–4). Puramente visual — não arredonda o valor gravado.',
    'cfg_col_renderer_cents' => 'Valores gravados em centavos',
    'cfg_tip_renderer_money_cents' => 'A coluna guarda centavos (inteiro): 12345 aparece como 123,45 — também nos totais, na exportação e na impressão',
    'cfg_tip_renderer_link_template' => 'Padrão de URL do renderer link. Use %campo% para substituir por qualquer coluna do registro, ex: /pedidos/%id%/detalhe.',
    'cfg_tip_renderer_link_label' => 'Texto fixo exibido no link no lugar do valor bruto. Deixe em branco para exibir o próprio valor da coluna como texto do link.',
    'cfg_tip_renderer_link_new_tab' => 'Abre o link em uma nova aba do navegador (target="_blank") em vez da atual.',
    'cfg_tip_renderer_image_width' => 'Largura da miniatura em pixels renderizada na célula da tabela.',
    'cfg_tip_renderer_image_height' => 'Altura da miniatura em pixels. Deixe em branco para escalar proporcionalmente à largura.',
    'cfg_tip_renderer_max_chars' => 'Máximo de caracteres exibidos antes do texto ser truncado com reticências (padrão 50). O valor completo continua disponível ao passar o mouse.',
    'cfg_tip_renderer_number_decimals' => 'Quantidade de casas decimais exibidas pelo renderer number (0–6, padrão 2). Apenas visual.',
    'cfg_tip_renderer_locale' => 'Código de locale (BCP 47, ex: pt-BR, en-US, de-DE) usado para formatar separadores de milhar/decimal.',
    'cfg_tip_renderer_progress_max' => 'Valor que representa 100% da barra de progresso. O valor bruto da coluna é dividido por este para calcular o percentual preenchido.',
    'cfg_tip_renderer_progress_color' => 'Cor de preenchimento da barra de progresso.',
    'cfg_tip_renderer_rating_max' => 'Número máximo de estrelas exibidas (1–10). O valor bruto é renderizado como estrelas preenchidas até essa quantidade.',
    'cfg_tip_renderer_duration_unit' => 'Unidade que o número bruto gravado representa (minutos ou segundos) — o renderer converte para um formato legível como "1h 35min".',
    'cfg_tip_renderer_qr_size' => 'Tamanho do lado do QR code em pixels (32–256). Requer o qrcode.js carregado via CDN.',

    // Colunas > Máscara
    'cfg_tip_cols_mask' => 'Máscara aplicada durante a digitação no formulário (só formatação visual — o valor gravado depende da opção Transformar abaixo).',
    'cfg_tip_cols_mask_transform' => 'Converte o valor exibido com máscara para o formato realmente gravado no banco (ex: "R$ 1.253,08" → 1253.08).',

    // Colunas > Validação
    'cfg_tip_valid_email' => 'Rejeita o valor caso não seja um endereço de e-mail sintaticamente válido.',
    'cfg_tip_valid_url' => 'Rejeita o valor caso não seja uma URL sintaticamente válida (com protocolo).',
    'cfg_tip_valid_integer' => 'Aceita apenas números inteiros, sem ponto decimal.',
    'cfg_tip_valid_numeric' => 'Aceita inteiros e decimais; rejeita qualquer caractere não numérico.',
    'cfg_tip_valid_cpf' => 'Valida os dígitos verificadores do CPF — um CPF bem formatado mas inválido é rejeitado.',
    'cfg_tip_valid_cnpj' => 'Valida os dígitos verificadores do CNPJ — um CNPJ bem formatado mas inválido é rejeitado.',
    'cfg_tip_valid_phone' => 'Aceita telefones brasileiros no formato (DD) DDDD-DDDD ou (DD) 9DDDD-DDDD.',
    'cfg_tip_valid_alpha' => 'Aceita apenas letras — dígitos, espaços e pontuação são rejeitados.',
    'cfg_tip_valid_alphanum' => 'Aceita apenas letras e números — espaços e pontuação são rejeitados.',
    'cfg_tip_valid_ncm' => 'Valida o código fiscal NCM: exatamente 8 dígitos.',
    'cfg_tip_valid_min' => 'Valor numérico mínimo aceito (regra de validação min:X).',
    'cfg_tip_valid_max' => 'Valor numérico máximo aceito (regra de validação max:X).',
    'cfg_tip_valid_min_len' => 'Comprimento mínimo aceito para o texto, em caracteres (regra minLength:X).',
    'cfg_tip_valid_max_len' => 'Comprimento máximo aceito para o texto, em caracteres (regra maxLength:X).',
    'cfg_tip_valid_regex' => 'Expressão regular customizada que o valor precisa satisfazer por completo (regra regex:padrão).',
    'cfg_tip_valid_digits' => 'Exige exatamente N dígitos, nem mais nem menos (regra digits:N).',
    'cfg_tip_valid_digits_btw' => 'Exige uma quantidade de dígitos entre N e M, inclusive (regra digitsBetween:N,M).',
    'cfg_tip_valid_after' => 'Rejeita datas iguais ou anteriores à referência informada (regra after:date) — aceita today ou uma data ISO.',
    'cfg_tip_valid_before' => 'Rejeita datas iguais ou posteriores à referência informada (regra before:date) — aceita today ou uma data ISO.',
    'cfg_tip_valid_date_fmt' => 'Rejeita o valor caso não corresponda exatamente a este formato de data (regra dateFormat:format, tokens do date() do PHP).',
    'cfg_tip_valid_confirmed' => 'Nome de outro campo do formulário que precisa ter o mesmo valor (regra confirmed:field) — ex: um campo de confirmação de senha.',
    'cfg_tip_valid_unique' => 'Par Model,coluna em que o valor não pode se repetir (regra unique:Model,field). O registro em edição é ignorado automaticamente.',
    'cfg_tip_valid_in' => 'Lista de valores permitidos, separados por vírgula — o valor precisa ser um deles (regra in:a,b,c).',
    'cfg_tip_valid_not_in' => 'Lista de valores proibidos, separados por vírgula — o valor NÃO pode ser nenhum deles (regra notIn:a,b,c).',

    // Colunas > Relação
    'cfg_tip_cols_relacao' => 'Nome do método de relação Eloquent no Model (camelCase, ex: supplier) — usado para eager-load e pré-preencher o rótulo relacionado.',
    'cfg_tip_cols_relacao_exibe' => 'Atributo lido do model relacionado para exibir, ex: name — combinado com a relação acima como $registro->relacao->atributo.',
    'cfg_tip_cols_relacao_nested' => 'Caminho em dot-notation através de múltiplas relações (ex: address.city.name). O último segmento é o campo; tudo antes disso é carregado via eager load automaticamente.',

    // Colunas > SearchDropdown
    'cfg_tip_sd_init_with_data' => 'Quando desativado, o dropdown fica vazio até o usuário digitar — mais leve para tabelas muito grandes.',
    'cfg_tip_sd_limit' => 'Número máximo de resultados retornados por busca (1–100, padrão 10).',
    'cfg_tip_sd_mode_model' => 'Busca diretamente em um model Eloquent — opção mais rápida para buscas simples.',
    'cfg_tip_sd_mode_service' => 'Delega a busca a um método de Service customizado — use para JOINs, scopes ou regras de negócio que o model sozinho não expressa.',
    'cfg_tip_sd_model' => 'Classe do Model relativa a App\\Models (ex: Entrie/ShippingCompanies) consultada para os resultados.',
    'cfg_tip_sd_service' => 'Classe de Service relativa a App\\Services cujo método executa a busca.',
    'cfg_tip_sd_service_method' => 'Método público do Service acima — recebe a string digitada e precisa retornar um array de itens {value, label}.',
    'cfg_tip_sd_value_field' => 'Coluna cujo valor é gravado no formulário quando um item é selecionado (geralmente a chave primária).',
    'cfg_tip_sd_label_field' => 'Coluna principal exibida como rótulo da opção. Aceita dot-notation para ler uma coluna de um model relacionado (ex: supplier.name).',
    'cfg_tip_sd_label_two' => 'Coluna opcional exibida como uma segunda linha menor no item de resultado — deixe em branco para ocultar.',
    'cfg_tip_sd_label_three' => 'Coluna opcional exibida junto ao Label Two — mesmas regras de renderização.',
    'cfg_tip_sd_order_by' => 'Cláusula ORDER BY bruta para os resultados (ex: id asc). Uma coluna de relação aqui falha silenciosamente e cai para ordenar pelo campo Value.',
    'cfg_tip_sd_placeholder' => 'Texto de placeholder exibido no campo vazio. Usa a mensagem genérica "Buscar :label..." quando deixado em branco.',
    'cfg_tip_sd_start_list' => 'Se a lista de resultados abre acima ou abaixo do campo.',
    'cfg_tip_sd_array_search' => 'Colunas extras (separadas por vírgula) também comparadas pelo LIKE além do Label — cada coluna é validada como identificador SQL seguro, as inseguras são descartadas silenciosamente.',
    'cfg_tip_sd_mask_one' => 'Máscara de formatação aplicada ao label principal na lista de resultados (cnpj, cpf, money, phone, date). Diferente do componente standalone, máscaras Class::method customizadas não são suportadas aqui.',
    'cfg_tip_sd_mask_two' => 'Mesmas máscaras nativas, aplicadas ao Label Two.',
    'cfg_tip_sd_mask_three' => 'Mesmas máscaras nativas, aplicadas ao Label Three.',
    'cfg_tip_sd_filters' => 'Filtros WHERE estáticos sempre aplicados além do termo de busca — lista JSON de objetos {field, value, op?}. Colunas/operadores inseguros são descartados silenciosamente.',
    'cfg_tip_sd_depends_on' => 'Nome físico de um campo pai do formulário. Este dropdown fica desabilitado até o pai ter um valor, e é limpo sempre que o pai muda.',
    'cfg_tip_sd_filter_column' => 'Coluna no model deste campo usada para filtrar pelo valor do pai — usa o mesmo nome de Depends On por padrão.',

    // Colunas > Totalizador
    'cfg_tip_totalizador_enable' => 'Adiciona uma linha de agregação abaixo da tabela para esta coluna, calculada sobre o conjunto de resultados filtrado atual.',
    'cfg_tip_totalizador_type' => 'Função de agregação aplicada aos valores desta coluna (soma, média, contagem, mínimo ou máximo).',
    'cfg_tip_totalizador_format' => 'Formato de exibição do resultado calculado: moeda, número com separador de milhar, ou inteiro simples.',
    'cfg_tip_totalizador_label' => 'Rótulo exibido ao lado do valor calculado na linha de totais.',

    // Aba Ações
    'cfg_tip_action_name' => 'Texto exibido no botão/link da ação da linha.',
    'cfg_tip_action_type' => 'Como a ação é executada: link navega para uma URL, livewire chama um método do componente, javascript executa JS inline.',
    'cfg_tip_action_value' => 'Alvo da ação, de acordo com o tipo acima: uma URL para link, uma chamada de método para livewire, ou uma expressão JS para javascript. Use %id% ou %campo% como placeholders da linha.',
    'cfg_tip_action_icon' => 'Classe CSS do Boxicons exibida no botão da ação (ex: bx bx-edit).',
    'cfg_tip_action_color' => 'Tema de cor aplicado ao botão da ação.',
    'cfg_tip_action_permission' => 'Quem pode ver esta ação: o nome de um Gate, ou a chave do ACL do ptah "objeto:ação" (ex.: agenda:update) com o módulo de permissões ligado. Em branco, todos veem.',

    // Aba Filtros
    'cfg_tip_filter_field' => 'Identificador interno único deste filtro. Não precisa existir como coluna no banco.',
    'cfg_tip_filter_label' => 'Texto exibido para este filtro no painel lateral.',
    'cfg_tip_filter_type' => 'Widget de entrada renderizado no painel de filtros para este filtro.',
    'cfg_tip_filter_operator' => 'Operador de comparação SQL aplicado entre o campo e o valor digitado.',
    'cfg_tip_filter_where_has' => 'Nome do método de relação Eloquent (ex: supplier). Deixe em branco para um filtro direto na própria tabela do model.',
    'cfg_tip_filter_field_relation' => 'Coluna dentro da tabela relacionada que é efetivamente filtrada — obrigatório sempre que a Relação acima está definida.',
    'cfg_tip_filter_aggregate' => 'Função de agregação SQL combinada com whereHas + HAVING para filtrar por um valor calculado dentro da relação (ex: estoque total >= 100).',

    // Aba Estilos
    'cfg_tip_style_field' => 'Atributo real do Model (coluna do banco) cujo valor é comparado — não o rótulo de exibição.',
    'cfg_tip_style_operator' => 'Operador de comparação avaliado contra o valor do campo. Só ==, !=, >, <, >=, <= são suportados na renderização — LIKE não tem efeito aqui.',
    'cfg_tip_style_value' => 'Valor comparado com o campo, exatamente como gravado no banco (comparação de string sensível a maiúsculas).',
    'cfg_tip_style_css' => 'CSS inline (pares propriedade:valor;) aplicado à <tr> inteira quando a condição é satisfeita.',

    // Aba JOINs
    'cfg_tip_join_type' => 'LEFT mantém linhas sem correspondência na tabela unida (dado opcional); INNER as descarta.',
    'cfg_tip_join_table' => 'Nome exato da tabela no banco de dados para o JOIN — não é um nome de model Eloquent.',
    'cfg_tip_join_left_col' => 'Lado esquerdo da condição ON, formato tabela_principal.fk (ex: products.supplier_id).',
    'cfg_tip_join_right_col' => 'Lado direito da condição ON, formato tabela_unida.pk (ex: suppliers.id).',
    'cfg_tip_join_distinct' => 'Adiciona SELECT DISTINCT para evitar linhas duplicadas quando o JOIN pode casar mais de um registro (1-para-muitos).',
    'cfg_tip_join_select_raw' => 'Uma coluna por linha, formato tabela.coluna:alias. O alias vira o Nome Físico que você usará na aba Colunas — se omitido, um é gerado automaticamente.',

    // Aba Geral
    'cfg_tip_gen_display_name' => 'Nome exibido no cabeçalho do modal e na toolbar. Usa o nome do próprio model quando deixado em branco.',
    'cfg_tip_gen_link_linha' => 'Padrão de URL para o link ao clicar na linha, ex: /rota/%id% — %id% ou %campo% são substituídos pelos valores do registro.',
    'cfg_tip_gen_table_class' => 'Classes CSS extras aplicadas ao elemento <table> (ex: table table-hover).',
    'cfg_tip_gen_thead_class' => 'Classes CSS extras aplicadas ao elemento <thead>.',
    'cfg_tip_gen_compact' => 'Reduz a altura das linhas e o espaçamento para tabelas mais densas.',
    'cfg_tip_gen_sticky' => 'Mantém o cabeçalho das colunas visível ao rolar listas longas de resultados.',
    'cfg_tip_gen_totalizer' => 'Exibe a linha de totais no rodapé da tabela quando ao menos uma coluna tem um totalizador configurado.',
    'cfg_tip_gen_group_break' => 'Coluna que dispara uma linha visual de quebra de grupo sempre que seu valor muda entre linhas consecutivas (requer ordenação por essa coluna).',
    'cfg_tip_gen_detail_model' => 'Classe do Model relacionado exibida como sub-tabela mestre-detalhe abaixo de cada linha (ex: OrderItem).',
    'cfg_tip_gen_detail_fk' => 'Coluna de chave estrangeira no model de detalhe que aponta de volta para a chave primária desta tabela.',
    'cfg_tip_gen_detail_label' => 'Título exibido acima da sub-tabela de detalhe.',
    'cfg_tip_gen_cache_enabled' => 'Guarda em cache o resultado da consulta pelo TTL abaixo, reduzindo a carga no banco para uma listagem que muda pouco.',
    'cfg_tip_gen_ttl' => 'Tempo de vida do cache em segundos (ex: 300 = 5 minutos, 3600 = 1 hora). Um registro novo só aparece depois que esse tempo expirar.',
    'cfg_tip_gen_export_async' => 'Quantidade de linhas acima da qual a exportação passa a usar um job assíncrono em fila, em vez de download síncrono.',
    'cfg_tip_gen_export_max' => 'Limite máximo de linhas exportadas em um único arquivo, mesmo de forma assíncrona — protege contra exportações sem limite.',
    'cfg_tip_gen_export_orientation' => 'Orientação de página usada na exportação em PDF.',
    'cfg_tip_gen_broadcast_enabled' => 'Atualiza a tabela em tempo real quando o canal/evento Echo configurado dispara — requer o Laravel Echo já configurado na aplicação.',
    'cfg_tip_broadcast_channel' => 'Nome do canal Echo a ser escutado. Deixe em branco para usar o canal gerado automaticamente page-{model}-observer.',
    'cfg_tip_gen_event' => 'Nome do evento disparado no canal acima. Deixe em branco para usar o evento gerado automaticamente .page{Model}Observer.',

    // Aba Permissões
    'cfg_tip_perm_create' => 'Nome do gate/policy do Laravel necessário para criar registros — deixe em branco para permitir a qualquer usuário autenticado.',
    'cfg_tip_perm_edit' => 'Nome do gate/policy do Laravel necessário para editar registros — deixe em branco para permitir a qualquer usuário autenticado.',
    'cfg_tip_perm_delete' => 'Nome do gate/policy do Laravel necessário para excluir registros — deixe em branco para permitir a qualquer usuário autenticado.',
    'cfg_tip_perm_export' => 'Nome do gate/policy do Laravel necessário para exportar dados — deixe em branco para permitir a qualquer usuário autenticado.',
    'cfg_tip_perm_restore' => 'Nome do gate/policy do Laravel necessário para restaurar registros com soft delete — deixe em branco para permitir a qualquer usuário autenticado.',
    'cfg_tip_perm_identifier' => 'Chave única de page_object usada pelo gate de permissão em nível de coluna (colsPermission) e pela lista de placeholders de notificação para identificar esta tela.',
    'cfg_tip_perm_btn_create' => 'Exibe o botão "Novo" na toolbar. Não substitui o Gate de criação acima — ambos são aplicados.',
    'cfg_tip_perm_btn_edit' => 'Exibe a ação de editar em cada linha.',
    'cfg_tip_perm_btn_delete' => 'Exibe a ação de excluir em cada linha.',
    'cfg_tip_perm_btn_trash' => 'Exibe o botão "Lixeira" (registros com soft delete) na toolbar.',

    // Aba Hooks
    'cfg_tip_hooks_before_create' => 'Executa antes de um novo registro ser gravado. Expressão inline sandboxed (merge/now/upper/lower/slug/uuid sobre data) ou sintaxe @Classe::metodo / @Namespace\\Classe para um hook em classe PHP. Erros são logados e nunca quebram o salvamento.',
    'cfg_tip_hooks_after_create' => 'Executa depois que um novo registro é gravado, recebendo o registro persistido. Só a sintaxe @Classe::metodo / @Namespace\\Classe é suportada aqui — sem expressões inline.',
    'cfg_tip_hooks_before_update' => 'Executa antes de um registro existente ser atualizado, com acesso tanto aos dados de entrada quanto ao registro original. Mesma sintaxe inline/classe do Before Create.',
    'cfg_tip_hooks_after_update' => 'Executa depois que um registro existente é atualizado, recebendo o registro atualizado. Só a sintaxe @Classe::metodo / @Namespace\\Classe é suportada aqui.',

    // Aba Notificações
    'cfg_tip_notif_event' => 'Evento do ciclo de vida do model que dispara esta regra — precisa corresponder a um evento que este model realmente emite.',
    'cfg_tip_notif_type' => 'Severidade visual da notificação (ícone/cor no sino) — não muda quem a recebe.',
    'cfg_tip_notif_audience' => 'Quem recebe a notificação: um usuário específico, todos com um perfil, ou toda a equipe (staff).',
    'cfg_tip_notif_audience_value' => 'ID de usuário ou nome do perfil para quem a notificação é enviada — ignorado (e desabilitado) quando a Audiência é Staff.',
    'cfg_tip_notif_title' => 'Título da notificação, até 180 caracteres. Suporta placeholders %campo% apenas para colunas públicas — qualquer coluna com colsPermission é removida antes do envio.',
    'cfg_tip_notif_body' => 'Mensagem opcional mais longa exibida abaixo do título. Mesmas regras de placeholder %campo% do Título.',
    'cfg_tip_notif_url' => 'Link aberto quando o usuário clica na notificação. Suporta os mesmos placeholders %campo% do Título.',
    'cfg_tip_notif_action_label' => 'Texto exibido no botão de ação da notificação, associado à URL acima.',
    'cfg_tip_notif_category' => 'Tag de texto livre usada para agrupar ou filtrar notificações depois — não afeta o envio.',
    'cfg_tip_notif_icon' => 'Classe CSS de ícone exibida na notificação (ex: bx bx-bell).',
    'cfg_tip_notif_notify_self' => 'Também notifica o usuário atualmente logado quando ele mesmo disparou o evento — desativado por padrão para evitar notificar alguém sobre sua própria ação.',

    // -- 1.61.0 usabilidade --
    'delete_message_undoable' => 'O registro vai para os excluídos: você pode desfazer logo em seguida ou restaurá-lo em “Ver excluídos”.',
    'bulk_delete_confirm_undoable' => 'Excluir :n registro(s) selecionado(s)? Eles vão para os excluídos e podem ser restaurados em “Ver excluídos”.',
    'form_saving' => 'Salvando…',
    'form_required_hint' => 'Campos com * são obrigatórios',
    'form_draft_banner' => 'Rascunho não salvo restaurado.',
    'form_draft_clear_confirm' => 'Descartar o rascunho e limpar o formulário?',
    'form_draft_clear_confirm_yes' => 'Descartar',
    'sd_clear' => 'Limpar :label',
    'sd_loading' => 'Buscando…',
    'shortcuts_save' => 'Salvar o formulário',
    'filters_applied' => 'Filtros aplicados',
    'filters_remove' => 'Remover filtro :label',
    'kanban_move_placeholder' => 'Mover para…',
    'calendar_empty_month' => 'Nenhum registro neste mês.',
    'calendar_go_nearest' => 'Ir para :month',
    'bulk_select_all_matching' => 'Selecionar todos os :n resultados',
    'bulk_all_matching_selected' => 'Todos os :n resultados estão selecionados.',
    'bulk_clear_selection' => 'Limpar seleção',
    'view_mode_auto_now' => 'Automático — agora em :mode',

    /*
    | i18n audit 1.68.0: texto fixo das telas que virou chave
    */
    'no_items_found' => 'Nenhum item encontrado.',
    'navbar_toggle_sidebar' => 'Abrir ou fechar o menu',
    'navbar_expand_menu' => 'Expandir menu',
    'navbar_collapse_menu' => 'Recolher menu',
    'breadcrumb_label' => 'Trilha de navegação',
    'mail_two_factor_title' => 'Código de verificação',
    'mail_hello' => 'Olá,',
    'mail_two_factor_intro' => 'Você solicitou um código de verificação para acessar sua conta. Use o código abaixo para concluir o login:',
    'mail_two_factor_expires_html' => 'Este código expira em <strong>10 minutos</strong>. Se você não solicitou este código, ignore este e-mail — sua conta continua segura.',
    'mail_two_factor_never_share' => 'Por segurança, nunca compartilhe este código com ninguém.',
    'mail_footer' => 'Este e-mail foi enviado automaticamente por :app. Não responda a este e-mail.',
    'export_pdf_title' => 'Exportação - :model',
    'auth_rights_reserved' => 'Todos os direitos reservados.',
    'profile_2fa_method_totp' => 'Aplicativo autenticador (TOTP)',
    'profile_2fa_qr_alt' => 'QR code da verificação em duas etapas',
    'profile_photo_preview_alt' => 'Prévia da foto',
    'profile_photo_alt' => 'Foto do perfil',
    'dashboard_title' => 'Dashboard',
    'empty_records_found' => 'Nenhum registro encontrado.',
    'company_col_tax' => 'CNPJ / Documento',
    'company_default_tag' => 'PADRÃO',
    'company_form_name_ph' => 'Nome da empresa',
    'company_form_doc_number' => 'Número do documento',
    'user_perm_form_role' => 'Role',
    'page_objects_count' => ':count objetos',
    'page_form_icon_ph' => 'bx bx-home ou fas fa-home',
    'page_obj_form_label_ph' => 'Criar usuário',
    'crud_no_config_run' => 'Execute :cmd para gerar.',
    'guide_ex_role_seller' => 'Vendedor',
    'guide_s2_page_name_value' => 'Módulo de Vendas',
    'guide_code_read' => '// Verificar permissão de leitura',
    'guide_code_create' => '// Verificar permissão de criação',
    'guide_code_company' => '// Verificar com escopo de empresa explícito',
    'guide_code_qualified' => '// Chave QUALIFICADA — use "pagina::obj_key" quando o mesmo obj_key existe em
// mais de uma Página (PermissionService::KEY_QUALIFIER = \'::\'). Sem isso o
// obj_key duplicado só resolve pelo mapa BARE, que é global — não por página.',
    'guide_code_signature' => '// Assinatura completa:',
    'guide_code_route_read' => '// Proteger rota individual — verifica can_read',
    'guide_code_route_create' => '// Proteger rota de criar — verifica can_create',
    'guide_code_route_company' => '// 3º parâmetro OPCIONAL: companyId explícito (sem ele, usa sessão/auth)',
    'guide_code_route_action' => '// action é OPCIONAL — se omitida, o middleware assume \'read\'',
    'guide_code_route_qualified' => '// Chave qualificada também funciona aqui — o \'::\' nunca colide com o
// parsing \':\'/\',\' dos parâmetros do middleware',
    'guide_code_route_syntax' => '// Sintaxe:',
    'guide_code_contract' => '// Usando o contrato diretamente via injeção de dependência',
    'guide_code_check_sig' => '        // — NÃO é can(userId:, key:, action:); esse método não existe no contrato.',
    'guide_code_create_order' => '        // ... criar pedido',
    'guide_code_facade' => '// Ou pela facade, fora de um construtor:',
    'guide_code_no_trait' => '        // Sem trait dedicado no pacote — verifique com o helper e aborte
        // manualmente.',
    'guide_code_in_blade' => '            // No Blade:',
    'guide_code_not_basecrud' => '// Isto NÃO é um BaseCrud (Ptah\\Livewire\\BaseCrud\\BaseCrud): lá, basta
// configurar \'permissions.permissionIdentifier\' no CrudConfig — o próprio
// componente já gate create/update/delete e também \'read\': render() aborta
// 403 antes de a listagem consultar o banco. Sem permissionIdentifier
// configurado, o CRUD fica livre (grants não são consultados).',
    'guide_code_env_modules' => '# Habilitar os módulos do Ptah',
    'guide_code_env_audit' => '# Auditoria de permissões — não existe "número máximo de registros": a
# tabela ptah_permission_audits cresce sem teto até você agendar a poda.',
    'guide_code_env_granted' => '# grava acessos CONCEDIDOS (default: false)',
    'guide_code_env_denied' => '# também grava NEGADOS (default: true)',
    'guide_code_env_master' => '# grava acessos de MASTER (default: false)',
    'guide_code_env_window' => '# janela usada por "ptah:audit-prune"',
    'guide_code_env_cache' => '# Cache do mapa de permissões (recomendado ligado)',
    'guide_code_env_prune' => '# Agende a poda (comando DESTRUTIVO — revise antes de rodar em produção):',
    'guide_code_cap_livewire' => 'Componente Livewire (fora do BaseCrud)',
    'guide_code_cap_env' => 'Configurações do módulo Ptah',
    'cfg_ph_form_block' => 'ex: Endereço',
    'cfg_ph_order_by' => 'campo_db ou relation.campo',
    'cfg_ph_min_width' => '140px ou 8rem',
    'cfg_ph_badge_value' => 'valor',
    'cfg_ph_badge_icon' => 'bx bx-check (opcional)',
    'cfg_col_bool_true_ph' => 'Sim',
    'cfg_ph_link_template' => '/pedidos/%id%/detalhe',
    'cfg_ph_link_label' => 'Ver detalhes',
    'cfg_ph_regex' => 'Ex: ^[A-Z]{2,5}$ ou /^\\d{5}$/',
    'cfg_ph_date_min' => 'today ou 2020-01-01',
    'cfg_ph_date_max' => 'today ou 2030-12-31',
    'cfg_ph_date_format' => 'd/m/Y ou Y-m-d',
    'cfg_ph_in_list' => 'ativo,inativo,pendente',
    'cfg_ph_not_in_list' => 'deletado,arquivado',
    'cfg_ph_rel_nested' => 'ex: address.city.name ou supplier.contact.email',
    'cfg_ph_action_name' => 'ex: Ver Detalhes',
    'cfg_ph_action_value' => 'link: /pedidos/%id%  |  livewire: approve(%id%)  |  js: confirm(%id%)',
    'cfg_ph_supplier' => 'ex: Fornecedor',
    'cfg_ph_row_link' => '/rota/%id%',
    'cfg_ph_detail_label' => 'ex: Itens do pedido',
    'cfg_ph_gate' => 'ex: admin ou manage-:name',
    'cfg_ph_perm_identifier' => 'pageMinhaRotina',
    'cfg_eg' => 'ex:',
    'cfg_badge_color_title' => 'Cor do badge',
    'cfg_global_default' => 'global (padrão)',
    'cfg_syntax' => 'Sintaxe:',
    'cfg_or' => 'ou',
    'cfg_col_method_guide_literal' => 'string passada diretamente',
    'cfg_col_method_guide_prefix_word' => 'O prefixo',
    'cfg_examples' => 'Exemplos:',
    'cfg_col_method_guide_raw' => '+ ativar colsMetodoRaw para HTML',
    'cfg_renderer_link_hint' => 'Use :field para substituir por qualquer campo do registro. Ex: :id',
    'cfg_renderer_locale_hint' => 'Ex: pt-BR, en-US, de-DE',
    'cfg_duration_minutes' => 'minutes — entrada em minutos',
    'cfg_duration_seconds' => 'seconds — entrada em segundos',
    'cfg_qr_size_hint' => 'Tamanho em pixels (quadrado). Requer qrcode.js via CDN.',
    'cfg_col_mask_grp_docs' => 'Documentos',
    'cfg_col_mask_grp_contact' => 'Contato',
    'cfg_col_mask_grp_payment' => 'Pagamento',
    'cfg_col_mask_grp_datetime' => 'Data/Hora',
    'cfg_col_mask_grp_text' => 'Texto',
    'cfg_col_mask_integer_opt' => 'integer — Somente inteiros',
    'cfg_col_mask_transform_none' => '— Nenhuma —',
    'cfg_col_mask_plate_mercosul' => 'plate — ABC-1234 / Mercosul ABC1A23',
    'cfg_col_mask_digits_preview' => '(remove os não dígitos)',
    'cfg_text_sample' => 'texto',
    'cfg_text_sample_upper' => 'TEXTO',
    'cfg_eager_loads' => 'Eager loads:',
    'cfg_sd_mode_model' => 'Model Eloquent',
    'cfg_act_value_hint' => 'Use :id ou :field como placeholder do registro.',
    'cfg_eg_cap' => 'Ex:',
    'cfg_guide_field' => 'Campo (field)',
    'cfg_guide_type' => 'Tipo',
    'cfg_guide_operator' => 'Operador',
    'cfg_guide_empty' => '— vazio —',
    'cfg_guide_generates' => '→ Gera:',
    'cfg_guide_supplier' => 'Fornecedor',
    'cfg_guide_stock_qty' => 'Qtd. Estoque',
    'cfg_filter_fallback' => 'Filtro #:n',
    'cfg_tag_field' => 'campo:',
    'cfg_tag_type' => 'tipo:',
    'cfg_hint_identifier' => '(identificador)',
    'cfg_hint_shown_in_panel' => '(exibido no painel)',
    'cfg_hint_for_wherehas' => '(para whereHas + HAVING)',
    'cfg_style_guide_ex1_title' => '① Highlight por status texto',
    'cfg_style_guide_ex3_title' => '③ Linhas canceladas / inativas',
    'cfg_guide_field_short' => 'Campo',
    'cfg_guide_value' => 'Valor',
    'cfg_style_guide_ex1_sample' => 'Exemplo — linha com status Active',
    'cfg_style_guide_ex3_sample' => 'Exemplo — tipo Supplier aparece riscado',
    'cfg_style_guide_field_tip' => '<strong>Dica:</strong> O <em>Campo</em> deve ser um atributo do Model (coluna do banco). Exemplo: para o model :model use :fields etc.',
    'cfg_style_field_real_col' => 'Coluna real do model (ex: :examples).',
    'cfg_style_css_hint' => 'Propriedades CSS separadas por :sep — aplicadas no :tr da linha.',
    'cfg_style_preview_sample' => 'ID · Nome do Registro · Valor · Status',
    'cfg_join_guide_ex1_desc' => 'Mostrar o nome do fornecedor diretamente em :table:',
    'cfg_guide_table' => 'Tabela',
    'cfg_guide_on_left' => 'ON esquerda',
    'cfg_guide_on_right' => 'ON direita',
    'cfg_guide_columns' => 'Colunas',
    'cfg_guide_in_columns_tab' => 'Na aba Colunas:',
    'cfg_guide_write' => 'Gravar',
    'cfg_guide_off' => '☐ desativado',
    'cfg_guide_leave_empty' => '— deixar vazio —',
    'cfg_join_guide_ex2_desc' => 'Mostrar o nome do produto em :table, onde :chain. Configure <strong>dois JOINs</strong> na ordem correta:',
    'cfg_join_guide_rules_title' => 'Regras importantes',
    'cfg_join_guide_rule_sql' => '<strong>Fonte SQL</strong> = nome qualificado SQL usado em WHERE/ORDER BY (ex: :example)',
    'cfg_join_guide_rule_write' => '<strong>Gravar</strong> deve estar <em>desativado</em> — nunca grave em colunas de outra tabela',
    'cfg_join_with' => 'JOIN com',
    'cfg_join_table_hint_db' => '(nome no banco)',
    'cfg_join_table_exact' => 'Nome exato da tabela no banco de dados.',
    'cfg_format' => 'Formato',
    'cfg_join_cols_format' => '(uma por linha — formato :format)',
    'cfg_join_cols_format_value' => 'tabela.coluna:alias',
    'cfg_join_main_fk' => 'tabela_principal.fk',
    'cfg_join_joined_pk' => 'tabela_joined.pk',
    'cfg_join_notice_each_alias' => 'Para cada alias definido acima, crie uma coluna com:',
    'cfg_join_notice_write' => '<strong>Gravar</strong> = desativado — nunca grave em colunas de outras tabelas',
    'cfg_gen_ttl_hint' => '300 = 5 minutos · 3600 = 1 hora',
    'cfg_empty_eq' => 'Vazio =',
    'cfg_broadcast_listener_comment' => '// Listener auto-registrado no BaseCrud:',
    'cfg_broadcast_observer_hint' => 'No Observer do Laravel, emita:',
    'guide_code_qualified' => '// Chave QUALIFICADA — use "pagina::obj_key" quando o mesmo obj_key existe em
// mais de uma Página (PermissionService::KEY_QUALIFIER = \'::\'). Sem isso o
// obj_key duplicado só resolve pelo mapa BARE, que é global — não por página.',
    'guide_code_route_qualified' => '// Chave qualificada também funciona aqui — o \'::\' nunca colide com o
// parsing \':\'/\',\' dos parâmetros do middleware',
    'guide_code_no_trait' => '        // Sem trait dedicado no pacote — verifique com o helper e aborte
        // manualmente.',
    'guide_code_not_basecrud' => '// Isto NÃO é um BaseCrud (Ptah\\Livewire\\BaseCrud\\BaseCrud): lá, basta
// configurar \'permissions.permissionIdentifier\' no CrudConfig — o próprio
// componente já gate create/update/delete e também \'read\': render() aborta
// 403 antes de a listagem consultar o banco. Sem permissionIdentifier
// configurado, o CRUD fica livre (grants não são consultados).',
    'guide_code_env_audit' => '# Auditoria de permissões — não existe "número máximo de registros": a
# tabela ptah_permission_audits cresce sem teto até você agendar a poda.',
    'ai_provider_local' => 'Local',
    'avatar_alt' => 'Avatar',
    'user_fallback' => 'Usuário',
    'export_not_ready' => 'A exportação ainda não está pronta.',
    'export_expired' => 'A exportação expirou.',
    'export_file_not_found' => 'Arquivo da exportação não encontrado.',
    'export_model_not_found' => 'Model não encontrado',
    'export_no_columns_for_user' => 'Nenhuma coluna exportável está liberada para o usuário atual.',
    'company_created' => 'Empresa criada com sucesso!',
    'company_updated' => 'Empresa atualizada com sucesso!',
    'company_deleted' => 'Empresa excluída.',
    'company_default_cannot_delete' => 'A empresa padrão não pode ser excluída.',
    'company_delete_error' => 'Erro ao excluir: :message',
    'company_save_error' => 'Erro ao salvar: :message',
    'department_created' => 'Departamento criado.',
    'department_updated' => 'Departamento atualizado.',
    'department_deleted' => 'Departamento excluído.',
    'acl_role_created' => 'Role criado.',
    'acl_role_updated' => 'Role atualizado.',
    'acl_role_deleted' => 'Role excluído.',
    'acl_role_permissions_saved' => 'Permissões de \':role\' atualizadas.',
    'acl_page_created' => 'Página criada.',
    'acl_page_updated' => 'Página atualizada.',
    'acl_page_deleted' => 'Página excluída.',
    'acl_object_created' => 'Objeto criado.',
    'acl_object_updated' => 'Objeto atualizado.',
    'acl_object_deleted' => 'Objeto excluído.',
    'acl_select_role' => 'Selecione um role.',
    'acl_role_added' => 'Role adicionado.',
    'acl_role_removed' => 'Role removido.',
    'acl_master_cannot_remove' => 'O role MASTER não pode ser removido de um usuário por aqui.',
    'acl_error' => 'Erro: :message',
    'acl_validation_error' => 'Erro de validação.',
    'acl_error_generic' => 'Erro.',
    'cfg_join_exists' => 'Já existe um JOIN para a tabela \':table\'.',
    'cfg_saved_success' => 'Configuração salva com sucesso!',
    'export_failed_no_columns' => 'Nenhuma coluna exportável está liberada para o dono da exportação.',
    'export_denied' => 'Exportação não permitida.',
    'export_denied_model' => 'Exportação não permitida para este model.',
    'export_denied_permission' => 'Você não tem permissão para exportar estes dados.',
    'menu_text_required' => 'O texto do menu é obrigatório.',
    'menu_parent_missing' => 'O grupo pai selecionado não existe.',
    'auth_no_pending_code' => 'Nenhum login está aguardando um código.',
    'auth_no_totp_setup' => 'Nenhuma configuração de autenticador em andamento.',
    'menu_sort_invalid' => 'A coluna de ordenação deve ser uma de: :columns.',
    'menu_direction_invalid' => 'A direção deve ser asc ou desc.',
    'menu_type_invalid' => 'O tipo deve ser menuLink ou menuGroup.',
    'export_failed_model' => 'Exportação: o model [:model] não foi encontrado.',
    'crud_screen_no_config' => 'A tela \':screen\' não tem configuração de CRUD.',
    // The sample field/method of the CrudConfig placeholder syntax (%field%).
    'cfg_ph_field_token' => 'campo',
    'cfg_ph_method_sig' => 'Namespace\\Classe\\metodo',
    // The visible strings inside the permission guide code samples.
    'guide_code_btn_export' => 'Exportar CSV',
    'guide_code_btn_new_order' => 'Novo Pedido',
    'guide_code_discount' => 'Desconto',
    'guide_code_btn_export_page' => 'Exportar (só a Página "vendas")',
    'guide_code_abort_msg' => 'Sem permissão para criar pedidos',

];
