<?php defined('ABSPATH') || exit;
/**
 * Formulário de configuração do shortcode.
 *
 * @var WP_Post                $post
 * @var ExternalPostsShortcode $sc
 */

$isNew   = !$sc->__get('domain');
$domain  = (string) $sc->get('domain');
$type    = (string) $sc->get('type');
$types   = $domain ? ExternalPostsApi::getPostTypes($domain) : null;
$display = $isNew ? ['post_thumbnail', 'post_category', 'post_date', 'post_title', 'short_description', 'button'] : $sc->display();
$theme   = $isNew ? 'card' : (string) $sc->get('theme');
$style   = (string) $sc->get('style');
$f       = static function (string $name): string {
   return '_polvor[' . $name . ']';
};

wp_nonce_field('polvor_save_' . $post->ID, '_polvor_nonce');
?>
<div class="polvor-mb" data-post-id="<?= (int) $post->ID ?>">

   <section class="polvor-section">
      <header class="polvor-section__head">
         <span class="polvor-step">1</span>
         <div>
            <h3>De onde vêm os posts</h3>
            <p>O site precisa ser WordPress com a API REST liberada (é o padrão).</p>
         </div>
      </header>

      <div class="polvor-field">
         <label for="polvor-domain">Endereço do site</label>
         <div class="polvor-inline">
            <input type="url" class="regular-text" name="<?= esc_attr($f('domain')) ?>" id="polvor-domain" value="<?= esc_attr($domain) ?>" placeholder="https://blog.exemplo.com.br" required autocomplete="off" spellcheck="false">
            <button type="button" class="button button-secondary" id="polvor-test">Testar conexão</button>
         </div>
         <p class="polvor-status" id="polvor-connection" aria-live="polite">
            <?php if ($domain && $types) : ?>
               <span class="polvor-badge is-ok">Conectado</span> <?= esc_html(ExternalPostsApi::host($domain)) ?>
            <?php elseif ($domain) : ?>
               <span class="polvor-badge is-error">Sem resposta</span> Clique em "Testar conexão" para tentar de novo.
            <?php endif; ?>
         </p>
      </div>

      <div class="polvor-grid-2">
         <div class="polvor-field">
            <label for="polvor-type">Tipo de conteúdo</label>
            <select name="<?= esc_attr($f('type')) ?>" id="polvor-type" required>
               <?php if ($types) : ?>
                  <?php foreach ($types as $base => $name) : ?>
                     <option value="<?= esc_attr($base) ?>" <?php selected($type, $base) ?>><?= esc_html($name) ?></option>
                  <?php endforeach; ?>
               <?php elseif ($domain) : ?>
                  <option value="<?= esc_attr($type) ?>"><?= esc_html($type) ?></option>
               <?php else : ?>
                  <option value="">Teste a conexão primeiro</option>
               <?php endif; ?>
            </select>
         </div>

         <div class="polvor-field">
            <label for="polvor-search">Só posts que contenham</label>
            <input type="text" name="<?= esc_attr($f('search')) ?>" id="polvor-search" value="<?= esc_attr((string) $sc->get('search')) ?>" placeholder="Opcional, ex.: sustentabilidade">
         </div>
      </div>

      <div class="polvor-field" id="polvor-categories-field">
         <label for="polvor-categories">Categorias</label>
         <div class="polvor-inline">
            <input type="text" class="regular-text" name="<?= esc_attr($f('categories')) ?>" id="polvor-categories" value="<?= esc_attr((string) $sc->get('categories')) ?>" placeholder="Todas" spellcheck="false">
            <button type="button" class="button" id="polvor-load-cats">Escolher da lista</button>
         </div>
         <div class="polvor-chips" id="polvor-cats" hidden></div>
         <p class="description">Slugs ou IDs separados por vírgula. Funciona apenas no tipo "Posts".</p>
      </div>
   </section>

   <section class="polvor-section">
      <header class="polvor-section__head">
         <span class="polvor-step">2</span>
         <div>
            <h3>O que mostrar</h3>
            <p>Escolha as informações de cada post. Nem todo template usa todas.</p>
         </div>
      </header>

      <div class="polvor-grid-3">
         <div class="polvor-field">
            <label for="polvor-per-page">Quantidade de posts</label>
            <input type="number" name="<?= esc_attr($f('per_page')) ?>" id="polvor-per-page" min="1" max="100" step="1" value="<?= (int) $sc->get('per_page') ?>" required>
         </div>
         <div class="polvor-field">
            <label for="polvor-period">Buscar novidades a cada</label>
            <select name="<?= esc_attr($f('updatePeriod')) ?>" id="polvor-period">
               <?php foreach (ExternalPostsShortcode::PERIODS as $seconds => $label) : ?>
                  <option value="<?= (int) $seconds ?>" <?php selected((int) $sc->get('updatePeriod'), $seconds) ?>><?= esc_html($label) ?></option>
               <?php endforeach; ?>
            </select>
         </div>
         <div class="polvor-field">
            <label for="polvor-excerpt-length">Tamanho do resumo curto</label>
            <div class="polvor-suffix">
               <input type="number" name="<?= esc_attr($f('excerpt_length')) ?>" id="polvor-excerpt-length" min="10" max="500" step="5" value="<?= (int) $sc->get('excerpt_length') ?>">
               <span>caracteres</span>
            </div>
         </div>
      </div>

      <fieldset class="polvor-field">
         <legend>Informações</legend>
         <div class="polvor-toggles">
            <?php foreach (ExternalPostsShortcode::DISPLAY as $key => $label) : ?>
               <label class="polvor-toggle">
                  <input type="checkbox" name="<?= esc_attr($f('display') . '[' . $key . ']') ?>" value="1" <?php checked(in_array($key, $display, true)) ?>>
                  <span><?= esc_html($label) ?></span>
               </label>
            <?php endforeach; ?>
         </div>
      </fieldset>

      <div class="polvor-grid-2">
         <div class="polvor-field">
            <label for="polvor-button-label">Texto do botão</label>
            <input type="text" name="<?= esc_attr($f('button_label')) ?>" id="polvor-button-label" value="<?= esc_attr((string) $sc->get('button_label')) ?>" placeholder="Padrão do template (Ler mais)" maxlength="40">
         </div>
         <div class="polvor-field polvor-field--check">
            <label class="polvor-switch">
               <input type="checkbox" name="<?= esc_attr($f('new_tab')) ?>" value="yes" <?php checked($sc->isEnabled('new_tab')) ?>>
               <span class="polvor-switch__ui" aria-hidden="true"></span>
               Abrir links em nova aba
            </label>
         </div>
      </div>
   </section>

   <section class="polvor-section">
      <header class="polvor-section__head">
         <span class="polvor-step">3</span>
         <div>
            <h3>Aparência</h3>
            <p>Escolha um template. A cor de destaque se adapta a cada um.</p>
         </div>
      </header>

      <div class="polvor-templates" role="radiogroup" aria-label="Template">
         <?php foreach (PolvorTemplates::all() as $key => $tpl) : ?>
            <label class="polvor-tpl" data-layout="<?= esc_attr($tpl['layout']) ?>">
               <input type="radio" name="<?= esc_attr($f('theme')) ?>" value="<?= esc_attr($key) ?>" data-accent="<?= esc_attr($tpl['accent']) ?>" <?php checked($theme, $key) ?>>
               <span class="polvor-tpl__card">
                  <span class="polvor-thumb polvor-thumb--<?= esc_attr(sanitize_html_class($key)) ?>" aria-hidden="true"><i></i><i></i><i></i><b></b><b></b><b></b></span>
                  <strong><?= esc_html($tpl['label']) ?></strong>
                  <small><?= esc_html($tpl['description']) ?></small>
               </span>
            </label>
         <?php endforeach; ?>
      </div>

      <div class="polvor-grid-3 polvor-layout-options">
         <div class="polvor-field">
            <span class="polvor-label">Disposição</span>
            <div class="polvor-segmented">
               <label><input type="radio" name="<?= esc_attr($f('style')) ?>" value="grid" <?php checked($style !== 'slider') ?>><span>Grade</span></label>
               <label><input type="radio" name="<?= esc_attr($f('style')) ?>" value="slider" <?php checked($style, 'slider') ?>><span>Carrossel</span></label>
            </div>
            <label class="polvor-switch polvor-autoplay">
               <input type="checkbox" name="<?= esc_attr($f('autoplay')) ?>" value="yes" <?php checked($sc->isEnabled('autoplay')) ?>>
               <span class="polvor-switch__ui" aria-hidden="true"></span>
               Passar sozinho
            </label>
         </div>
         <div class="polvor-field">
            <label for="polvor-col-lg">Colunas no computador</label>
            <input type="range" name="<?= esc_attr($f('col_lg')) ?>" id="polvor-col-lg" min="1" max="6" value="<?= (int) $sc->get('col_lg') ?>" data-output="polvor-col-lg-out">
            <output id="polvor-col-lg-out"><?= (int) $sc->get('col_lg') ?></output>
         </div>
         <div class="polvor-field">
            <label for="polvor-col-sm">Colunas no celular</label>
            <input type="range" name="<?= esc_attr($f('col_sm')) ?>" id="polvor-col-sm" min="1" max="6" value="<?= (int) $sc->get('col_sm') ?>" data-output="polvor-col-sm-out">
            <output id="polvor-col-sm-out"><?= (int) $sc->get('col_sm') ?></output>
         </div>
      </div>

      <div class="polvor-grid-2">
         <div class="polvor-field">
            <label for="polvor-accent">Cor de destaque</label>
            <input type="text" name="<?= esc_attr($f('accent')) ?>" id="polvor-accent" value="<?= esc_attr((string) $sc->get('accent')) ?>" data-default-color="<?= esc_attr(PolvorTemplates::get($theme)['accent']) ?>">
            <p class="description">Em branco, usa a cor original do template.</p>
         </div>
         <div class="polvor-field">
            <label for="polvor-classes">Classes CSS extras</label>
            <input type="text" name="<?= esc_attr($f('extra_classes')) ?>" id="polvor-classes" value="<?= esc_attr((string) $sc->get('classes')) ?>" placeholder="ex.: minha-secao fundo-claro" spellcheck="false">
         </div>
      </div>
   </section>

   <section class="polvor-section polvor-preview">
      <header class="polvor-section__head">
         <span class="polvor-step"><span class="dashicons dashicons-visibility"></span></span>
         <div>
            <h3>Pré-visualização</h3>
            <p>Mostra como vai ficar com as opções acima, mesmo antes de salvar. As fontes do seu tema não aparecem aqui.</p>
         </div>
      </header>

      <div class="polvor-preview__bar">
         <button type="button" class="button button-primary" id="polvor-preview-btn">Atualizar pré-visualização</button>
         <div class="polvor-segmented polvor-device">
            <label><input type="radio" name="polvor_device" value="desktop" checked><span><span class="dashicons dashicons-desktop"></span> Computador</span></label>
            <label><input type="radio" name="polvor_device" value="mobile"><span><span class="dashicons dashicons-smartphone"></span> Celular</span></label>
         </div>
         <span class="polvor-status" id="polvor-preview-status" aria-live="polite"></span>
      </div>

      <div class="polvor-preview__stage" id="polvor-preview-stage">
         <div class="polvor-preview__empty" id="polvor-preview-empty">
            <span class="dashicons dashicons-format-gallery"></span>
            <p>Configure o site e clique em <strong>Atualizar pré-visualização</strong>.</p>
         </div>
         <iframe id="polvor-preview-frame" title="Pré-visualização" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" hidden></iframe>
      </div>
   </section>
</div>
