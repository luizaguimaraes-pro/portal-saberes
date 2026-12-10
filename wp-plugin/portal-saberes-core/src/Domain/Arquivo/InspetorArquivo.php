<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/**
 * Linha de inspeção de um arquivo recebido, da checagem mais barata à mais cara.
 * Para no primeiro problema. Nada aqui confia no que o navegador informou além do nome,
 * e o nome só serve para conferir que a extensão bate com o conteúdo real.
 *
 *  1. tamanho real = tamanho anunciado, dentro do limite do tipo
 *  2. nome sem truques (byte nulo, extensão dupla perigosa como foto.php.jpg)
 *  3. formato real pela assinatura binária; extensão precisa combinar com ele
 *  4. estrutura íntegra até o último byte (EstruturaArquivo)
 *  5. sem código escondido no conteúdo (VarreduraConteudo)
 *  6. PDF sem conteúdo ativo (InspecaoPdf); documento de texto sem macro nem objeto embutido (DocumentoOffice, no passo 4)
 *  7. antivírus (falha fechada)
 */
final class InspetorArquivo
{
    private const EXTENSOES_PERIGOSAS = ['php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'pht', 'phps', 'cgi', 'pl', 'py',
        'rb', 'sh', 'bash', 'asp', 'aspx', 'jsp', 'jspx', 'exe', 'dll', 'bat', 'cmd', 'com', 'scr', 'msi', 'js', 'mjs', 'vbs',
        'ps1', 'jar', 'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz', 'xml', 'htaccess', 'swf', 'hta', 'lnk'];

    private PoliticaEnvio $politica;

    /** Sem política, aceita tudo até o teto do código (testes e uso fora do WordPress). */
    public function __construct(private Antivirus $antivirus, ?PoliticaEnvio $politica = null)
    {
        $this->politica = $politica ?? PoliticaEnvio::padrao();
    }

    public function inspecionar(string $caminho, string $nomeOriginal, int $tamanhoAnunciado): ResultadoInspecao
    {
        clearstatcache(true, $caminho);
        $tamanho = is_file($caminho) ? (int) filesize($caminho) : -1;
        if ($tamanho <= 0 || $tamanho !== $tamanhoAnunciado) {
            return ResultadoInspecao::recusado('O arquivo chegou incompleto. Tente enviar de novo.');
        }
        if ($motivo = self::nome($nomeOriginal)) {
            return ResultadoInspecao::recusado($motivo, null, true);
        }

        $f = fopen($caminho, 'rb');
        $cabeca = $f ? (string) fread($f, Formato::CABECA) : '';
        if ($f) {
            fclose($f);
        }
        $formato = Formato::detectar($cabeca) ?? DocumentoOffice::identificar($caminho, $cabeca);
        if ($formato === null || !$this->politica->aceita($formato->tipo())) {
            return ResultadoInspecao::recusado('Este tipo de arquivo não é aceito. Envie ' . $this->politica->listaParaPessoas() . '.', $formato);
        }
        $ext = self::extensao($nomeOriginal);
        if (!in_array($ext, $formato->extensoes(), true)) {
            return ResultadoInspecao::recusado(
                sprintf('O nome termina em .%s, mas o conteúdo é %s (.%s). Confira se é o arquivo certo.', $ext ?: '?', $formato->tipo()->rotulo(), $formato->extensao()),
                $formato,
                true,
            );
        }
        if ($tamanho > $this->politica->limiteBytes($formato->tipo())) {
            return ResultadoInspecao::recusado(sprintf('Arquivos de %s podem ter até %d MB.', $formato->tipo()->rotulo(), $this->politica->limiteMb($formato->tipo())), $formato);
        }
        if ($motivo = EstruturaArquivo::verificar($caminho, $formato)) {
            return ResultadoInspecao::recusado($motivo, $formato, true);
        }
        if ($motivo = VarreduraConteudo::verificar($caminho, $formato)) {
            return ResultadoInspecao::recusado($motivo, $formato, true);
        }
        if ($formato === Formato::Pdf && ($motivo = InspecaoPdf::verificar($caminho))) {
            return ResultadoInspecao::recusado($motivo, $formato, true);
        }
        try {
            $ameaca = $this->antivirus->examinar($caminho);
        } catch (AntivirusIndisponivel) {
            return ResultadoInspecao::indisponivel('O exame de segurança está fora do ar agora. Tente de novo em alguns minutos.', $formato);
        }
        if ($ameaca !== '') {
            return ResultadoInspecao::recusado('O antivírus encontrou uma ameaça neste arquivo (' . $ameaca . ').', $formato, true);
        }
        return ResultadoInspecao::aprovado($formato);
    }

    /** Nome original: só para conferência. O arquivo nunca é gravado com ele. */
    public static function nome(string $nome): string
    {
        if ($nome === '' || str_contains($nome, "\0") || mb_strlen($nome) > 200 || !mb_check_encoding($nome, 'UTF-8')) {
            return 'O nome do arquivo é inválido.';
        }
        $partes = array_slice(explode('.', strtolower(basename(str_replace('\\', '/', $nome)))), 1);
        foreach ($partes as $p) {
            if (in_array(trim($p), self::EXTENSOES_PERIGOSAS, true)) {
                return 'O nome do arquivo tem uma extensão de programa (.' . trim($p) . ').';
            }
        }
        return '';
    }

    public static function extensao(string $nome): string
    {
        $base = basename(str_replace('\\', '/', $nome));
        return str_contains($base, '.') ? strtolower(trim((string) substr(strrchr($base, '.'), 1))) : '';
    }
}
