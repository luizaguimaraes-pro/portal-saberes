<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/**
 * Tabelas próprias da rede (uma para todos os povos, com blog_id), com a validação também no banco:
 * tipos exatos, NOT NULL, ENUM e CHECK (o MariaDB 10.2+ aplica CHECK). Assim, nem um código com
 * defeito nem um acesso direto ao banco gravam um pedido sem e-mail ou um arquivo de tamanho impossível.
 * Criadas na primeira requisição depois de mudar VERSAO (idempotente: CREATE TABLE IF NOT EXISTS).
 */
final class Esquema
{
    public const VERSAO = '9';
    private const OPCAO = 'ps_esquema_versao';

    public static function arquivos(): string
    {
        global $wpdb;
        return $wpdb->base_prefix . 'ps_envio_arquivos';
    }

    public static function pedidos(): string
    {
        global $wpdb;
        return $wpdb->base_prefix . 'ps_pedidos';
    }

    /** Configuração da rede fica com blog_id 0 e a de um site com o id dele: o filtro "Onde" confia nisso. */
    private static function restricaoRegistro(string $registro): bool
    {
        global $wpdb;
        $existe = $wpdb->get_var($wpdb->prepare('SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND CONSTRAINT_NAME = %s', $registro, 'ps_reg_blog'));
        return $existe || $wpdb->query("ALTER TABLE $registro ADD CONSTRAINT ps_reg_blog CHECK ((area LIKE 'rede%' AND blog_id = 0) OR (area NOT LIKE 'rede%' AND blog_id > 0))") !== false;
    }

    public static function fila(): string
    {
        global $wpdb;
        return $wpdb->base_prefix . 'ps_fila';
    }

    public static function registro(): string
    {
        global $wpdb;
        return $wpdb->base_prefix . 'ps_registro';
    }

    /** Povo de cada site: um site por povo e um povo por site, garantido pelas chaves da tabela. */
    public static function povosSites(): string
    {
        global $wpdb;
        return $wpdb->base_prefix . 'ps_povos_sites';
    }

    public static function garantir(): void
    {
        if (get_site_option(self::OPCAO) === self::VERSAO) {
            return;
        }
        global $wpdb;
        $cs = $wpdb->get_charset_collate();
        $arquivos = self::arquivos();
        $pedidos = self::pedidos();
        $maxBytes = \PortalSaberes\Domain\Arquivo\TipoArquivo::maiorLimite();
        $formatos = "'" . implode("','", array_map(static fn($f) => $f->value, \PortalSaberes\Domain\Arquivo\Formato::cases())) . "'";

        $ok = $wpdb->query("CREATE TABLE IF NOT EXISTS $arquivos (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            codigo CHAR(32) NOT NULL,
            blog_id BIGINT UNSIGNED NOT NULL,
            usuario_id BIGINT UNSIGNED NOT NULL,
            nome_original VARCHAR(200) NOT NULL,
            tamanho BIGINT UNSIGNED NOT NULL,
            formato ENUM($formatos) NULL,
            sha256 CHAR(64) NULL,
            estado ENUM('recebendo','aprovado','recusado','vinculado') NOT NULL DEFAULT 'recebendo',
            suspeito TINYINT(1) NOT NULL DEFAULT 0,
            motivo VARCHAR(300) NOT NULL DEFAULT '',
            post_id BIGINT UNSIGNED NULL,
            anexo_id BIGINT UNSIGNED NULL,
            criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY codigo (codigo),
            KEY cota (usuario_id, criado),
            KEY limpeza (estado, atualizado),
            CONSTRAINT ps_arq_codigo CHECK (codigo REGEXP '^[a-f0-9]{32}$'),
            CONSTRAINT ps_arq_tamanho CHECK (tamanho > 0 AND tamanho <= $maxBytes),
            CONSTRAINT ps_arq_sha CHECK (sha256 IS NULL OR sha256 REGEXP '^[a-f0-9]{64}$'),
            CONSTRAINT ps_arq_nome CHECK (CHAR_LENGTH(nome_original) BETWEEN 1 AND 200),
            CONSTRAINT ps_arq_aprovado CHECK (estado NOT IN ('aprovado','vinculado') OR (formato IS NOT NULL AND sha256 IS NOT NULL)),
            CONSTRAINT ps_arq_vinculo CHECK (estado <> 'vinculado' OR (post_id IS NOT NULL AND anexo_id IS NOT NULL))
        ) $cs");

        $ok = $ok !== false && $wpdb->query("CREATE TABLE IF NOT EXISTS $pedidos (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            blog_id BIGINT UNSIGNED NOT NULL,
            nome VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            instituicao VARCHAR(160) NOT NULL DEFAULT '',
            finalidade VARCHAR(50) NOT NULL,
            material VARCHAR(300) NOT NULL,
            saber_id BIGINT UNSIGNED NULL,
            mensagem TEXT NOT NULL,
            estado ENUM('novo','em_analise','atendido','recusado') NOT NULL DEFAULT 'novo',
            ip_hash CHAR(64) NOT NULL,
            respostas LONGTEXT NULL,
            criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY painel (blog_id, estado, criado),
            KEY limite (ip_hash, criado),
            CONSTRAINT ps_ped_nome CHECK (CHAR_LENGTH(TRIM(nome)) >= 3),
            CONSTRAINT ps_ped_email CHECK (email REGEXP '^[^[:space:]@]+@[^[:space:]@]+\\\\.[^[:space:]@]{2,}$'),
            CONSTRAINT ps_ped_material CHECK (CHAR_LENGTH(TRIM(material)) >= 3),
            CONSTRAINT ps_ped_mensagem CHECK (CHAR_LENGTH(TRIM(mensagem)) BETWEEN 20 AND 2000),
            CONSTRAINT ps_ped_ip CHECK (ip_hash REGEXP '^[a-f0-9]{64}$'),
            CONSTRAINT ps_ped_finalidade CHECK (finalidade REGEXP '^[a-z0-9][a-z0-9_-]{0,49}$'),
            CONSTRAINT ps_ped_respostas CHECK (respostas IS NULL OR JSON_VALID(respostas))
        ) $cs") !== false;

        // v2: as opções de finalidade passaram a ser editáveis no painel (sai o ENUM, entra o CHECK de formato)
        // e os campos criados no painel ficam no retrato JSON "respostas".
        foreach ([
            "ALTER TABLE $pedidos MODIFY finalidade VARCHAR(50) NOT NULL",
            "ALTER TABLE $pedidos ADD COLUMN IF NOT EXISTS respostas LONGTEXT NULL AFTER ip_hash",
            "ALTER TABLE $pedidos ADD CONSTRAINT IF NOT EXISTS ps_ped_finalidade CHECK (finalidade REGEXP '^[a-z0-9][a-z0-9_-]{0,49}$')",
            "ALTER TABLE $pedidos ADD CONSTRAINT IF NOT EXISTS ps_ped_respostas CHECK (respostas IS NULL OR JSON_VALID(respostas))",
        ] as $sql) {
            $ok = $ok && $wpdb->query($sql) !== false;
        }

        // v3: registro de alterações das configurações (quem, quando, onde, quais campos; nunca valores de senha)
        $registro = self::registro();
        $ok = $ok && $wpdb->query("CREATE TABLE IF NOT EXISTS $registro (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            usuario_id BIGINT UNSIGNED NOT NULL,
            usuario_nome VARCHAR(120) NOT NULL,
            blog_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            area VARCHAR(60) NOT NULL,
            acao VARCHAR(20) NOT NULL,
            campos VARCHAR(1000) NOT NULL DEFAULT '',
            PRIMARY KEY (id),
            KEY quando (criado),
            CONSTRAINT ps_reg_area CHECK (area REGEXP '^[a-z0-9:_-]{1,60}$'),
            CONSTRAINT ps_reg_acao CHECK (acao REGEXP '^[a-z_]{1,20}$'),
            CONSTRAINT ps_reg_campos CHECK (campos REGEXP '^[a-z0-9_:,]*$')
        ) $cs") !== false;

        // v4: povo de cada site. PRIMARY KEY no povo = um site por povo; UNIQUE no site = um povo por site.
        // Preenchida com os sites que já existem (INSERT IGNORE: se dois sites já dividiam um povo, fica o primeiro).
        $povosSites = self::povosSites();
        $ok = $ok && $wpdb->query("CREATE TABLE IF NOT EXISTS $povosSites (
            povo VARCHAR(40) NOT NULL,
            blog_id BIGINT UNSIGNED NOT NULL,
            criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (povo),
            UNIQUE KEY site (blog_id),
            CONSTRAINT ps_povo_slug CHECK (povo REGEXP '^[a-z][a-z0-9_-]{0,39}$'),
            CONSTRAINT ps_povo_site CHECK (blog_id > 0)
        ) ENGINE=InnoDB $cs") !== false;
        if ($ok) {
            $ids = is_multisite() ? array_map('intval', get_sites(['number' => 1000, 'fields' => 'ids', 'orderby' => 'id'])) : [get_current_blog_id()];
            foreach ($ids as $id) {
                $slug = (string) get_blog_option($id, TenantRepository::OPCAO_POVO, '');
                if ($slug !== '') {
                    $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $povosSites (povo, blog_id) VALUES (%s, %d)", $slug, $id));
                }
            }
        }

        // v5: documentos de texto (DOCX, ODT, DOC) entram na lista de formatos do arquivo recebido
        $ok = $ok && $wpdb->query("ALTER TABLE $arquivos MODIFY formato ENUM($formatos) NULL") !== false;

        // v6: filtros do registro de alterações (por site e por pessoa, do mais novo ao mais antigo) sem ler a tabela toda.
        // A ação é campo curto, filtrada junto; o período usa a chave "quando" que já existe.
        foreach (['site' => 'blog_id, id', 'quem' => 'usuario_id, id'] as $chave => $colunas) {
            $existe = $wpdb->get_var($wpdb->prepare("SHOW INDEX FROM $registro WHERE Key_name = %s", $chave));
            $ok = $ok && ($existe || $wpdb->query("ALTER TABLE $registro ADD KEY $chave ($colunas)") !== false);
        }
        $ok = $ok && self::restricaoRegistro($registro);

        // v7: fila de trabalhos pesados (inspeção e anexo de arquivos) fora da requisição.
        // Uma linha por tarefa; "chave" única impede a mesma tarefa duas vezes. Quem pega marca "dono"
        // e "travada_em" num UPDATE só (dois trabalhadores nunca pegam a mesma). Os CHECKs seguram dado torto.
        $fila = self::fila();
        $ok = $ok && $wpdb->query("CREATE TABLE IF NOT EXISTS $fila (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tipo ENUM('inspecionar','anexar','midia') NOT NULL,
            chave VARCHAR(80) NOT NULL,
            blog_id BIGINT UNSIGNED NOT NULL,
            dados VARCHAR(1000) NOT NULL,
            estado ENUM('pendente','processando','feita','falhou') NOT NULL DEFAULT 'pendente',
            prioridade TINYINT UNSIGNED NOT NULL DEFAULT 50,
            tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
            max_tentativas TINYINT UNSIGNED NOT NULL,
            disponivel_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            dono VARCHAR(64) NULL,
            travada_em DATETIME NULL,
            erro VARCHAR(300) NOT NULL DEFAULT '',
            criado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            atualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY chave (chave),
            KEY proxima (estado, prioridade, disponivel_em, id),
            KEY dono (dono),
            CONSTRAINT ps_fila_chave CHECK (chave REGEXP '^((inspecionar|anexar):[a-f0-9]{32}|midia:[0-9]+:[0-9]+)$'),
            CONSTRAINT ps_fila_chave_tipo CHECK (chave LIKE CONCAT(tipo, ':%')),
            CONSTRAINT ps_fila_dados CHECK (JSON_VALID(dados) AND JSON_TYPE(dados) = 'OBJECT'),
            CONSTRAINT ps_fila_blog CHECK (blog_id > 0),
            CONSTRAINT ps_fila_tentativas CHECK (max_tentativas BETWEEN 1 AND 20 AND tentativas <= max_tentativas),
            CONSTRAINT ps_fila_trava CHECK ((estado = 'processando') = (dono IS NOT NULL AND travada_em IS NOT NULL))
        ) ENGINE=InnoDB $cs") !== false;
        // Arquivo passa por "examinando" (na fila da inspeção) e "anexando" (na fila do anexo)
        $ok = $ok && $wpdb->query("ALTER TABLE $arquivos MODIFY estado ENUM('recebendo','examinando','aprovado','anexando','recusado','vinculado') NOT NULL DEFAULT 'recebendo'") !== false;
        // Processamento de imagem e vídeo (trabalhador isolado de mídia)
        $ok = $ok && $wpdb->query("ALTER TABLE $fila MODIFY tipo ENUM('inspecionar','anexar','midia') NOT NULL") !== false;
        // Chave de mídia: "midia:<site>:<anexo>" (as outras seguem "<tipo>:<código do arquivo>")
        $ok = $ok && $wpdb->query("ALTER TABLE $fila DROP CONSTRAINT IF EXISTS ps_fila_chave") !== false
            && $wpdb->query("ALTER TABLE $fila ADD CONSTRAINT ps_fila_chave CHECK (chave REGEXP '^((inspecionar|anexar):[a-f0-9]{32}|midia:[0-9]+:[0-9]+)$')") !== false;

        if ($ok) {
            update_site_option(self::OPCAO, self::VERSAO);
        }
    }
}
