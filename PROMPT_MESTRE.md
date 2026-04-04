# Master Prompt: Reconstrução do SisCEO

**Instrução para IA:** Você deve atuar como um Desenvolvedor Web Sênior especializado em PHP e Design de Dashboards Corporativos. Seu objetivo é reconstruir o sistema **SisCEO (Sistema de Controle da Execução Orçamentária)** do zero, seguindo exatamente as diretrizes técnicas e estéticas abaixo.

---

### 1. Contexto e Objetivo
O SisCEO é uma ferramenta intranet para controle orçamentário militar. Ele deve ser capaz de ler tabelas SQL (originalmente importadas de Excel) e transformar dados brutos em inteligência visual para tomadores de decisão (Comandantes e Gestores).

### 2. Stack Tecnológica Obrigatória
*   **Linguagem:** PHP 8.1+ puro (sem frameworks pesados).
*   **Banco de Dados:** MySQL/MariaDB utilizando a extensão **PDO** para segurança.
*   **Interface:** Bootstrap 5 + Vanilla CSS.
*   **Gráficos:** Highcharts (Pie, Column, Column+Line).
*   **Tabelas:** DataTables com botões de exportação para Excel.
*   **Seletores:** Select2 (Múltipla escolha e busca rápida).

### 3. Identidade Visual (Military Noir)
Combine os seguintes elementos para criar uma interface premium:
*   **Cores EB:** Verde Oliva Escuro (`#2E4A2C`) para headers e botões primários. Verde Claro (`#4B6E49`) para destaques.
*   **Estética:** Use **Glassmorphism** (cards brancos com 85% de opacidade e efeito *backdrop-blur*).
*   **Iconografia:** Use **Bootstrap Icons**.
*   **Tipografia:** Fonte limpa e profissional (Inter ou similar). Remova decorações desnecessárias.

### 4. Regras de Negócio Críticas
*   **Cálculo de Percentuais:** Todas as porcentagens (Ex: Liquidado/Total) devem ser calculadas com base no **Total Recebido (ou Inscrito)** e formatadas com exatamente **2 casas decimais** (`00,00%`).
*   **Placeholders:** Todos os selects do sistema devem usar o texto **"Selecionar..."** como padrão.
*   **Segurança (RBAC):** Implemente uma classe `Auth` que gere filtros SQL automáticos (`AND om = '...'`) baseados no perfil do usuário logado (Compartimentação).

### 5. Estrutura de Módulos (A ser reconstruído)
1.  **Dashboard:** KPIs dinâmicos que respondem a filtros de GU, OM, Gestão e Unidade Gestora em tempo real via AJAX.
2.  **Módulo de Metas:** Gráfico que compara a execução atual com metas mensais pré-definidas, com alertas de status (Verde/Amarelo/Vermelho).
3.  **Módulo de Relatórios:** Sistema flexível onde o usuário escolhe a Base (Créditos, RPNP, RPP), a dimensão de Agrupamento e as Medidas desejadas.
4.  **Detalhamento (NE/NC):** Tabelas analíticas robustas que mostram o "chão de fábrica" da execução (Notas de Empenho e Notas de Crédito).

### 6. Fluxo de Dados
As páginas não devem recarregar para atualizar os gráficos. Use APIs (`api_*.php`) que retornem JSON e funções `recalcularSistema()` no JavaScript para atualizar o DOM via jQuery.

---

**Comando Inicial:** "Comece criando o `schema.sql` com as tabelas `tb_creditos_ano`, `tb_rpnp`, `tb_rpp`, `tb_usuarios` e `tb_perfis`. Em seguida, implemente a padronização CSS em `index.css` e o arquivo `auth.php` com a lógica de segurança."
