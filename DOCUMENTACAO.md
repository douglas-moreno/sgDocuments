# Sistema de Gestão de Documentos Corporativos

## Diagrama Lógico da Base de Dados

```
vendedoras
├─ id (PK)
├─ nome
├─ email (unique)
├─ ativo (boolean)
└─ timestamps

clientes
├─ id (PK)
├─ vendedora_id (FK → vendedoras)
├─ nome
├─ codigo (unique, nullable)
├─ pasta_raiz
├─ ativo (boolean)
└─ timestamps

tipo_documentos
├─ id (PK)
├─ codigo (unique)
├─ nome
├─ obrigatorio (boolean)
├─ possui_validade (boolean)
├─ dias_alerta (integer)
├─ aliases (JSON)
├─ ativo (boolean)
└─ timestamps

documentos
├─ id (PK)
├─ cliente_id (FK → clientes)
├─ tipo_documento_id (FK → tipo_documentos)
├─ ano_referencia (nullable)
├─ nome_arquivo
├─ caminho_arquivo
├─ data_emissao (nullable)
├─ data_validade (nullable)
├─ status (enum: valido, vencido, ausente, a_vencer)
├─ metadata (JSON)
└─ timestamps

Índices:
- documentos.cliente_id + tipo_documento_id
- documentos.data_validade
- documentos.status
```

## Relacionamentos

- **Vendedora** hasMany **Cliente**
- **Cliente** belongsTo **Vendedora**
- **Cliente** hasMany **Documento**
- **TipoDocumento** hasMany **Documento**
- **Documento** belongsTo **Cliente**
- **Documento** belongsTo **TipoDocumento**

## Fluxo do Sistema

### 1. Importação Automática (`documentos:scan`)
- Percorre diretório configurável (`DOCUMENTOS_CAMINHO_REDE`)
- Identifica estrutura: `vendedora/cliente/ano/arquivos`
- Classifica arquivos por aliases configurados
- Cria/atualiza registros sem mover arquivos físicos

### 2. Cálculo de Status
- **Serviço**: `DocumentStatusService`
- Calcula status baseado em:
  - Existência do arquivo físico
  - Obrigatoriedade do tipo de documento
  - Data de validade (se aplicável)
  - Período de alerta configurável
- Status possíveis:
  - `valido`: Documento presente e dentro da validade
  - `vencido`: Data de validade expirada
  - `a_vencer`: Validade dentro dos próximos X dias (configurável)
  - `ausente`: Documento obrigatório não encontrado

### 3. Dashboard e Relatórios
- **Widgets Filament**:
  - Estatísticas gerais (clientes, documentos, percentuais)
  - Lista de documentos vencidos
  - Lista de documentos a vencer
- **Recursos CRUD**:
  - Vendedoras
  - Clientes
  - Tipos de Documentos
  - Documentos (com visualização de link para arquivo)

## Configuração

### Variáveis de Ambiente
```env
DOCUMENTOS_CAMINHO_REDE=/mnt/rede/documentos
```

### Arquivo de Configuração
`config/documentos.php` inclui:
- Caminho base da rede
- Aliases padrão para tipos de documentos
- Extensões permitidas
- Estrutura de pastas esperada

## Comandos Artisan

### `documentos:scan`
- Importa documentos do diretório de rede
- Opções:
  - `--path`: Caminho específico
  - `--vendedora`: Filtrar por vendedora
  - `--cliente`: Filtrar por cliente
  - `--dry-run`: Simular sem salvar
  - `--force`: Forçar re-scan

### `documentos:atualizar-status`
- Força atualização de status de todos os documentos

## Agendamento Automático

- **Atualização de status**: Diariamente às 02:00
- **Job**: `AtualizarStatusDocumentosJob`

## Serviços Principais

### `AliasMappingService`
- Mapeia nomes de arquivos para tipos de documentos
- Extrai ano de referência e data de validade de nomes de arquivos
- Suporte a aliases configuráveis

### `DocumentStatusService`
- Calcula e atualiza status de documentos
- Fornece estatísticas e relatórios
- Métodos para obter documentos vencidos, a vencer, clientes incompletos

## Tecnologias Utilizadas

- **Laravel 12.51.0** - Framework backend
- **Filament 5.2.1** - Painel administrativo
- **Livewire 4.1.4** - Componentes reativos
- **Flux UI Free 2.12.0** - Componentes de interface
- **Tailwind CSS 4.1.18** - Estilização
- **SQLite/MySQL** - Banco de dados
- **Pest 4.3.2** - Testes

## Estrutura de Diretórios

```
app/
├─ Console/Commands/ScanDocumentosCommand.php
├─ Filament/Resources/ (Vendedora, Cliente, TipoDocumento, Documento)
├─ Filament/Widgets/ (DocumentosStats, DocumentsVencidos, DocumentsAVencer)
├─ Models/ (Vendedora, Cliente, TipoDocumento, Documento)
├─ Services/ (AliasMappingService, DocumentStatusService)
└─ Jobs/AtualizarStatusDocumentosJob.php

config/documentos.php
database/migrations/ (tabelas do sistema)
routes/console.php (agendamento)
```

## Próximas Melhorias Possíveis

1. **Notificações**: Alertas por e-mail para documentos vencidos
2. **Relatórios PDF**: Exportação de relatórios gerenciais
3. **API REST**: Integração com outros sistemas
4. **Dashboard Avançado**: Gráficos e métricas temporais
5. **Controle de Acesso**: Permissões por vendedora
6. **Versão de Documentos**: Histórico de alterações

## Considerações de Escala

- Suporte a ~14 vendedoras e ~2000 clientes
- Processamento em lote para atualização de status
- Índices otimizados para consultas frequentes
- Jobs em fila para operações pesadas

---

*Sistema desenvolvido seguindo as melhores práticas Laravel e Filament PHP.*