<?php if (isset($posts) && isset($sc)) : ?>
    <?php
    $display = $sc->__get('display');
    $display = is_array($display) ? $display : [];
    $classes = trim((string) $sc->__get('classes'));
    $style = $sc->__get('style') ?: 'grid';

    if (!function_exists('polvor_excerpt_short')) {
        function polvor_excerpt_short(string $html): string
        {
            $text = wp_strip_all_tags($html);
            $text = html_entity_decode(trim($text), ENT_QUOTES, 'UTF-8');
            if ($text === '') {
                return '';
            }

            return mb_strimwidth($text, 0, 50, '...');
        }
    }
    ?>
    <div class="polvor__container <?= esc_attr($classes) ?>" id="polvor-<?= (int) $sc->ID ?>">
        <div class="polvor__row <?= ($style === 'slider' && count($posts) > 3) ? 'polvor__slider' : '' ?>">
            <?php if(!empty($posts)): ?>
                <?php foreach ($posts as $post): ?>
                    <div class="polvor__col large-<?= (int) $sc->__get('col_lg') ?> small-<?= (int) $sc->__get('col_sm') ?>">
                        <div class="polvor__box" id="polvor-post-<?= (int) $post->ID ?>">
                            <?php if($post->post_thumbnail && in_array('post_thumbnail', $display)): ?>
                                <div class="polvor__box-image">
                                    <a href="<?= esc_url($post->permalink) ?>" target="_blank" rel="noopener">
                                        <img src="<?= esc_url($post->post_thumbnail->url) ?>" alt="<?= esc_attr($post->post_thumbnail->alt_text ? $post->post_thumbnail->alt_text : $post->post_thumbnail->title) ?>" loading="lazy" decoding="async">
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="polvor__box-content">
                                <?php if(in_array('post_category', $display) && !empty($post->post_category)): ?>
                                    <p class="polvor__box-category"><?= esc_html($post->post_category) ?></p>
                                <?php endif; ?>

                                <?php if(in_array('post_title', $display)): ?>
                                    <div class="polvor__box-title">
                                        <h4><a href="<?= esc_url($post->permalink) ?>" target="_blank" rel="noopener"><?= wp_kses_post($post->post_title) ?></a></h4>
                                    </div>
                                <?php endif; ?>

                                <?php if(in_array('short_description', $display)): ?>
                                    <?php $shortDescription = polvor_excerpt_short((string) $post->excerpt); ?>
                                    <?php if($shortDescription): ?>
                                        <p class="polvor__box-short-description"><?= esc_html($shortDescription) ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <div class="polvor__box-description">

                                    <?php if(in_array('post_content', $display)): ?>
                                        <?= $post->post_content ?>
                                    <?php endif; ?>
                                    <?php if(in_array('excerpt', $display)): ?>
                                        <?= $post->excerpt ?>
                                    <?php endif; ?>

                                    <?php if(in_array('button', $display)): ?>
                                        <a href="<?= esc_url($post->permalink) ?>" target="_blank" class="polvor__box-btn" rel="noopener">Leia agora</a>
                                    <?php endif; ?>
                                        
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="col text-center" style="width: 100%; flex-basis: 100%">
                    <p>Nenhum post localizado.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else : ?>
    <p>Nenhum post localizado.</p>
<?php endif; ?>
