<?php
/** Aba Envio de arquivos: tipos aceitos, tamanho de cada um e cota diária. Variáveis da moldura. */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\Arquivo\PoliticaEnvio;
use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\ConfiguracaoRede;

$nomes = [TipoArquivo::Imagem->value => 'Imagens', TipoArquivo::Audio->value => 'Áudios', TipoArquivo::Video->value => 'Vídeos', TipoArquivo::Pdf->value => 'Documentos PDF', TipoArquivo::Documento->value => 'Documentos de texto (DOCX, ODT, DOC)'];
?>
<section class="ps-cartao">
  <h2>Tipos de arquivo</h2>
  <p class="ps-cartao-apoio">O que a comunidade e a curadoria podem enviar ao acervo. Todo arquivo passa pelo antivírus antes de ser aceito.</p>
  <?php foreach (TipoArquivo::cases() as $t) :
      $a = ConfiguracaoRede::campoTipoAtivo($t);
      $n = ConfiguracaoRede::campoMb($t);
      $teto = intdiv($t->maxBytes(), 1024 * 1024);
      $sempre = $t === PoliticaEnvio::SEMPRE; ?>
    <div class="ps-tipo-arquivo">
      <div class="campo"><label class="ps-marcar"><input type="checkbox" name="<?php echo esc_attr($a); ?>" value="1"<?php checked($sempre || $campos->val($a) === '1'); ?><?php disabled($sempre); ?>>
        <span><strong>Aceitar <?php echo esc_html(mb_strtolower(mb_substr($nomes[$t->value], 0, 1)) . mb_substr($nomes[$t->value], 1)); ?></strong><small><?php echo $sempre
            ? esc_html('Sempre aceitas: as capas das áreas e da pintura são imagens.')
            : esc_html('Desligado, ninguém consegue enviar este tipo de arquivo.'); ?></small></span></label></div>
      <?php $campos->campo($n, 'Tamanho máximo', $campos->numero($n, 4, 'MB', 'Informe o tamanho'),
          "Tamanho máximo de cada arquivo deste tipo. De 1 a $teto MB.", "$teto", false, 'ps-curto'); ?>
    </div>
  <?php endforeach; ?>
</section>
<section class="ps-cartao">
  <h2>Limite por pessoa a cada dia</h2>
  <p class="ps-cartao-apoio">Protege o armazenamento contra envios por engano ou em excesso. Quem chega ao limite pode enviar de novo no dia seguinte.</p>
  <?php
  $campos->campo('arquivos_dia', 'Arquivos por dia', $campos->numero('arquivos_dia', 3, 'arquivos', 'Informe o número'),
      'Quantos arquivos cada pessoa pode enviar por dia. De 1 a ' . PoliticaEnvio::TETO_ARQUIVOS_DIA . '.', (string) PoliticaEnvio::PADRAO_ARQUIVOS_DIA, false, 'ps-curto');
  $campos->campo('gb_dia', 'Volume por dia', $campos->numero('gb_dia', 1, 'GB', 'Informe o volume'),
      'Soma dos tamanhos que cada pessoa pode enviar por dia. De 1 a ' . PoliticaEnvio::TETO_GB_DIA . ' GB.', (string) PoliticaEnvio::TETO_GB_DIA, false, 'ps-curto');
  ?>
</section>
