<?php defined('ABSPATH') || exit('No direct script access allowed');
$id         = get_the_ID();
$sc  = new ExternalPostsShortcode($id);
$domain     = $sc->__get('domain');
?>

<table class="form-table" role="presentation">
   <tbody>
      <tr>
         <th scope="row">
            <label for="_polvor-domain">Domínio</label>
         </th>
         <td style="display: flex">
            <input type="text" class="large-text" name="_polvor[domain]" id="_polvor-domain" value="<?= $domain ?>" required>
            <button class="button button-primary" id="polvor-testConnection">Testar Conexão</button>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="polvor-post_type">Tipo de Post</label>
         </th>
         <td>
            <select style="width: 99%" name="_polvor[type]" id="polvor-post_type" required>
               <option value="" hidden>Selecione</option>
               <?php if ($domain) : ?>
                  <?php $terms = ExternalPostsApi::getPostTypes($domain); ?>
                  <?php if ($terms) : ?>
                     <?php foreach ($terms as $k => $v) : ?>
                        <option value="<?= $v['rest_base'] ?>" <?php selected($sc->__get('type'), $v['rest_base']) ?>><?= $v['name'] ?></option>
                     <?php endforeach; ?>
                  <?php endif; ?>
               <?php endif; ?>
            </select>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[updatePeriod]">Tempo de atualização</label>
         </th>
         <td>
            <select style="width: 99%" name="_polvor[updatePeriod]" id="_polvor[updatePeriod]" required>
               <option value="" hidden>Selecione</option>
               <?php $current = $sc->__get('updatePeriod') ?>
               <option <?php selected($current, HOUR_IN_SECONDS / 2) ?> value="<?= HOUR_IN_SECONDS / 2 ?>">30 minutos</option>
               <option <?php selected($current, HOUR_IN_SECONDS) ?> value="<?= HOUR_IN_SECONDS ?>">1 hora</option>
               <option <?php selected($current, HOUR_IN_SECONDS * 3) ?> value="<?= HOUR_IN_SECONDS * 3 ?>">3 horas</option>
               <option <?php selected($current, HOUR_IN_SECONDS * 6) ?> value="<?= HOUR_IN_SECONDS * 6 ?>">6 horas</option>
               <option <?php selected($current, HOUR_IN_SECONDS * 12) ?> value="<?= HOUR_IN_SECONDS * 12 ?>">12 horas</option>
               <option <?php selected($current, DAY_IN_SECONDS) ?> value="<?= DAY_IN_SECONDS ?>">24 horas</option>
            </select>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[search]">Termo de busca</label>
         </th>
         <td>
            <input type="text" class="large-text" name="_polvor[search]" id="_polvor[search]" value="<?= $sc->__get('search') ?>">
            <small>Utilize para retornar apenas os resultados que contenham o termo acima. Deixe em branco para não utilizar.</small>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[categories]">Categorias</label>
         </th>
         <td>
            <input type="text" class="large-text" name="_polvor[categories]" id="_polvor[categories]" value="<?= $sc->__get('categories') ?>">
            <small>Utilize somente no tipo "POST". Separar por virgulas sem espaços.</small>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[style]">Estilo</label>
         </th>
         <td>
            <?php $currentStyle = $sc->__get('style') ?: 'grid'; ?>
            <select name="_polvor[style]" id="_polvor[style]" class="large-text" style="width: 99%" required>
               <option value="" hidden>Selecione</option>
               <option <?php selected('slider', $currentStyle) ?> value="slider">Slider</option>
               <option <?php selected('grid', $currentStyle) ?> value="grid">Grid</option>
            </select>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[theme]">Tema</label>
         </th>
         <td>
            <?php $currentTheme = $sc->__get('theme') ?: 'consigaz'; ?>
            <select name="_polvor[theme]" id="_polvor[theme]" class="large-text" style="width: 99%">
               <option <?php selected('consigaz', $currentTheme) ?> value="consigaz">Consigaz</option>
               <option <?php selected('artools', $currentTheme) ?> value="artools">Artools</option>
            </select>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[per_page]">Quantidade de Posts (total)</label>
         </th>
         <td>
            <input type="number" class="large-text" name="_polvor[per_page]" id="_polvor[per_page]" min="1" step="1" value="<?= $sc->__get('per_page') ?>" required>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[col_lg]">Quantidade de colunas (desktop)</label>
         </th>
         <td>
            <input type="number" class="large-text" name="_polvor[col_lg]" id="_polvor[col_lg]" min="1" step="1" max="6" value="<?= $sc->__get('col_lg') ?>" required>
            <small>Min: 1 | Max: 6</small>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[col_sm]">Quantidade de colunas (mobile)</label>
         </th>
         <td>
            <input type="number" class="large-text" name="_polvor[col_sm]" id="_polvor[col_sm]" min="1" step="1" max="6" value="<?= $sc->__get('col_sm') ?>" required>
            <small>Min: 1 | Max: 6</small>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label for="_polvor[extra_classes]">Classes</label>
         </th>
         <td>
            <input type="text" class="large-text" name="_polvor[extra_classes]" id="_polvor[extra_classes]" value="<?= $sc->__get('classes') ?>">
            <small>Separe as classes apenas por um espaço</small>
         </td>
      </tr>
      <tr class="<?= $domain ? '' : 'after-domain'; ?>">
         <th scope="row">
            <label>Informações para exibir</label>
         </th>
         <td>
            <?php $display = $sc->__get('display') ? $sc->__get('display') : []; ?>
            <input <?php checked(in_array('post_thumbnail', $display)) ?> type="checkbox" name="_polvor[display][post_thumbnail]" id="_polvor[display][post_thumbnail]">
            <label for="_polvor[display][post_thumbnail]">Imagem destacada</label><br>

            <input <?php checked(in_array('post_title', $display)) ?> type="checkbox" name="_polvor[display][post_title]" id="_polvor[display][post_title]">
            <label for="_polvor[display][post_title]">Título</label><br>
            <input <?php checked(in_array('short_description', $display)) ?> type="checkbox" name="_polvor[display][short_description]" id="_polvor[display][short_description]">
            <label for="_polvor[display][short_description]">Descricao curta (50 caracteres)</label><br>

            <input <?php checked(in_array('post_category', $display)) ?> type="checkbox" name="_polvor[display][post_category]" id="_polvor[display][post_category]">
            <label for="_polvor[display][post_category]">Categoria do post (badge)</label><br>

            <input <?php checked(in_array('post_content', $display)) ?> type="checkbox" name="_polvor[display][post_content]" id="_polvor[display][post_content]">
            <label for="_polvor[display][post_content]">Conteúdo do Post</label><br>

            <input <?php checked(in_array('excerpt', $display)) ?> type="checkbox" name="_polvor[display][excerpt]" id="_polvor[display][excerpt]">
            <label for="_polvor[display][excerpt]">Descrição do Post</label><br>

            <input <?php checked(in_array('button', $display)) ?> type="checkbox" name="_polvor[display][button]" id="_polvor[display][button]">
            <label for="_polvor[display][button]">Botão de ver mais</label><br>
         </td>
      </tr>
   </tbody>
</table>
