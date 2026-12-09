<?php
/** View: configuração do povo do site. Variáveis: $povo, $nome, $resumo, $links, $povos, $tipos, $padroes, $pagina. */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Infrastructure\TenantRepository;
?>
<div class="wrap">
  <h1>Povo deste site</h1>
  <p>Define de qual povo é este site. Ao salvar pela primeira vez, as áreas e perguntas iniciais são criadas (nada que já exista é alterado).</p>
  <form method="post" action="options.php">
    <?php settings_fields($pagina); ?>
    <table class="form-table" role="presentation">
      <tr>
        <th scope="row"><label for="ps_povo">Povo</label></th>
        <td>
          <select name="<?php echo esc_attr(TenantRepository::OPCAO_POVO); ?>" id="ps_povo">
            <option value="">— Portal comum (sem povo) —</option>
            <?php foreach ($povos as $slug => $dados) : ?>
              <option value="<?php echo esc_attr($slug); ?>" <?php selected($povo, $slug); ?>><?php echo esc_html($dados['nome'] ?? $slug); ?></option>
            <?php endforeach; ?>
          </select>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="ps_povo_nome">Nome exibido</label></th>
        <td>
          <input type="text" class="regular-text" name="<?php echo esc_attr(TenantRepository::OPCAO_NOME); ?>" id="ps_povo_nome" value="<?php echo esc_attr($nome); ?>">
          <p class="description">Opcional. Vazio usa o nome padrão do povo.</p>
        </td>
      </tr>
      <tr>
        <th scope="row"><label for="ps_povo_resumo">Resumo</label></th>
        <td>
          <textarea class="large-text" rows="3" name="<?php echo esc_attr(TenantRepository::OPCAO_RESUMO); ?>" id="ps_povo_resumo"
            placeholder="<?php echo esc_attr((string) ($povos[$povo]['resumo'] ?? '')); ?>"><?php echo esc_textarea($resumo); ?></textarea>
          <p class="description">Uma frase sobre o povo e o acervo. Aparece no portal comum e na descrição para buscadores. Vazio usa o padrão.</p>
        </td>
      </tr>
    </table>

    <h2>Links do acervo</h2>
    <p>Aparecem no rodapé, nas perguntas frequentes e na Área da comunidade. Campo vazio usa o padrão; sem padrão, o link não aparece.</p>
    <table class="form-table" role="presentation">
      <?php foreach ($tipos as $tipo => [$rotulo, $descricao]) :
          $campo = 'ps_link_' . $tipo; ?>
      <tr>
        <th scope="row"><label for="<?php echo esc_attr($campo); ?>"><?php echo esc_html($rotulo); ?></label></th>
        <td>
          <input type="url" class="large-text" id="<?php echo esc_attr($campo); ?>"
            name="<?php echo esc_attr(TenantRepository::OPCAO_LINKS . '[' . $tipo . ']'); ?>"
            value="<?php echo esc_attr((string) ($links[$tipo] ?? '')); ?>"
            placeholder="<?php echo esc_attr((string) ($padroes[$tipo] ?? '')); ?>">
          <p class="description"><?php echo esc_html($descricao); ?></p>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php submit_button(); ?>
  </form>
</div>
