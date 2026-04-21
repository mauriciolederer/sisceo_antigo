# Documentação Técnica: SisCEO
## Sistema de Controle da Execução Orçamentária - 5ª Região Militar

O **SisCEO** é uma plataforma analítica desenvolvida para centralizar, monitorar e otimizar o controle da execução orçamentária. O sistema substitui processos manuais por uma interface moderna, segura e orientada a dados.

---

### 1. Arquitetura e Tecnologia
O sistema segue uma arquitetura **Client-Server** desacoplada via APIs internas:
*   **Backend:** PHP 8.1+ com PDO para persistência de dados.
*   **Banco de Dados:** MySQL/MariaDB (Schema: `sisceo`).
*   **Frontend:** HTML5, Vanilla CSS, Bootstrap 5.
*   **Interatividade:** jQuery e AJAX para carregamento assíncrono.
*   **Visualização:** Highcharts (Gráficos) e DataTables (Tabelas Analíticas).
*   **UX/UI:** Identidade *Military Noir* (estética sóbria, tons de verde exército e glassmorphism).

---

### 2. Identidade Visual (Design System)
O SisCEO utiliza uma paleta de cores inspirada na institucionalidade militar:
*   **Principais:** 
    *   `--eb-green-dark`: #2E4A2C (Verde Oliva Profundo)
    *   `--eb-green-light`: #4B6E49 (Verde Oliva Secundário)
*   **Efeitos:** Glassmorphism (efeito de vidro fosco em cards), micro-animações em botões e tipografia padronizada (Inter/System-default).

---

### 3. Módulos do Sistema

#### 3.1. Autenticação e Segurança (`auth.php`)
O sistema implementa um Controle de Acesso Baseado em Perfil (RBAC):
*   **Perfis:** Administrador, Gestor RM, Gestor Escalão, Gestor Seção, Gestor GU, Gestor OM.
*   **Compartimentação:** A função `Auth::getSecurityFilter()` garante que gestores de níveis inferiores visualizem apenas os dados vinculados à sua unidade (filtragem em nível de banco de dados).

#### 3.2. Dashboard Principal (`index.php`)
Painel central com KPIs de desempenho:
*   **Créditos do Ano:** Disponível, Empenhado, A Liquidar e Liquidado (Cálculo de % baseado no Total Recebido).
*   **RPNP/RPP:** Gráficos de pizza (Pie Charts) para Restos a Pagar.
*   **Filtros de Tempo Real:** Sincronização automática de filtros em cascata via `api_filtros.php`.

#### 3.3. Análise de Metas (`metas.php`)
Módulo dinâmico para acompanhamento temporal:
*   **Cálculo de Status:** Compara o percentual liquidado com a meta do período.
*   **Indicadores Visuais:** Cores sólidas (Verde/Amarelo/Vermelho) indicando proximidade da meta.
*   **Gráficos Combinados:** Linha (Meta) e Coluna (Execução).

#### 3.4. Relatórios Customizados (`relatorios.php`)
Gerador de relatórios parametrizáveis:
*   **Agrupamento:** Por GU, OM, Gestão, Ações Setoriais, etc.
*   **Parâmetros:** Seleção dinâmica de medidas (Disponível, Empenhado, Liquidado, etc.).
*   **Exportação:** Integração com DataTables para exportação direta em Excel (XLSX).

#### 3.5. Páginas Analíticas Detalhadas
Páginas específicas para auditoria de dados:
*   `creditos_ano.php`: Detalhamento de créditos correntes.
*   `rpnp.php` / `rpp.php`: Auditoria de Restos a Pagar.
*   `ne_com_itens.php`: Visualização de Notas de Empenho e itens associados.

---

### 4. Gestão de Dados
O processo de atualização é centralizado no upload de arquivos Excel:
1.  O administrador realiza o upload do arquivo oficial.
2.  O `upload_handler.php` limpa as tabelas existentes e reimporta os dados usando PHPSpreadsheet ou via Shell Exec para scripts SQL.
3.  As APIs (`api_*.php`) processam as agregações em tempo real para os gráficos.

---

### 5. Manutenção e Boas Práticas
*   **Nomenclatura:** Padronização absoluta de todos os placeholders para **"Selecionar..."**.
*   **Precisão:** Porcentagens sempre com **2 casas decimais** (`0,00%`).
*   **Monetário:** Formatação padrão `R$ 0,00` via funções JavaScript e SQL.

---
**Nota:** Este documento foi gerado automaticamente como parte do processo de modernização do SisCEO.
