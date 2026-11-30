# Polvor - Posts externos

Plugin para WordPress que mostra posts de **outro site WordPress** dentro do seu. Você informa o endereço do site, escolhe quantos posts quer, de quais categorias e com qual visual, e o plugin gera um shortcode para colar onde quiser.

Caso típico: a empresa tem o site institucional num WordPress e o blog em outro, e quer as últimas notícias do blog na home do site.

## Requisitos

- WordPress 5.6 ou mais novo
- PHP 7.4 ou mais novo
- O site de onde vêm os posts precisa ser WordPress com a API REST acessível (é o padrão; dá para conferir abrindo `https://site.com/wp-json/wp/v2/posts` no navegador)

## Instalação

1. Envie a pasta `polvor-external-posts` para `wp-content/plugins/`.
2. Ative o plugin em **Plugins**.
3. Vai aparecer o menu **Posts Externos** no painel.

## Criando um shortcode

Em **Posts Externos > Novo shortcode**:

1. **Endereço do site.** Digite o endereço (ex.: `https://blog.empresa.com.br`) e clique em *Testar conexão*. Se der certo, o campo *Tipo de conteúdo* é preenchido com o que o site oferece (Posts, Páginas, tipos personalizados).
2. **Filtros (opcional).** Dá para limitar por categorias ou por uma palavra. O botão *Escolher da lista* mostra as categorias do outro site para você clicar, sem precisar descobrir o slug.
3. **O que mostrar.** Quantidade de posts, de quanto em quanto tempo buscar novidades e quais informações aparecem: imagem, categoria, data, título, resumo, botão.
4. **Aparência.** Escolha o template, se fica em grade ou carrossel, quantas colunas no computador e no celular, e uma cor de destaque.
5. **Pré-visualização.** No fim da página aparece como vai ficar, já com as opções que você mexeu, mesmo antes de salvar. Tem um botão para ver no tamanho de celular.

Depois de publicar, copie o shortcode da caixa lateral (algo como `[polvor-grid id="12"]`) e cole numa página, post ou widget. No editor de blocos, use o bloco *Shortcode*.

Para usar direto num arquivo do tema:

```php
<?php echo do_shortcode('[polvor-grid id="12"]'); ?>
```

## Templates

| Template | Quando usar |
| --- | --- |
| **Cartão** | Card branco com sombra, imagem em cima. O mais versátil. |
| **Overlay** | Imagem ocupando o card todo e título por cima. Fica bonito quando os posts têm boas fotos. |
| **Minimalista** | Pouca imagem, foco no título. Bom para sites mais sóbrios. |
| **Lista** | Miniatura pequena ao lado do texto. Cabe em barra lateral e rodapé. |
| **Destaque** | O post mais recente grande e os outros em lista ao lado. Ignora a opção de colunas. |
| **Consigaz** e **Artools** | Visuais feitos para esses clientes, mantidos como estavam na versão 1.x. |

Os templates novos usam a fonte do seu tema, então se adaptam sozinhos. A cor de destaque muda botões, categorias e detalhes; deixe em branco para usar a cor original de cada template.

O carrossel não usa biblioteca externa: é a rolagem nativa do navegador com setas por cima. Funciona com toque no celular, com as setas do teclado e para de passar sozinho quando o mouse está em cima ou quando o visitante prefere menos animação (configuração do sistema operacional).

## Como o cache funciona

O plugin não consulta o outro site a cada visita. Os posts ficam guardados no banco do seu site e o visitante sempre recebe essa cópia, que sai em milissegundos.

Quando passa o tempo configurado em *Buscar novidades a cada*, a próxima visita ainda recebe a cópia guardada, e a busca por novidades é agendada para rodar em segundo plano (pelo WP-Cron). Ninguém fica esperando o outro site responder.

Se o outro site sair do ar, a última cópia continua aparecendo e o plugin tenta de novo em 5 minutos. Visitantes não veem mensagem de erro; quem está logado como editor ou administrador vê um aviso explicando o problema.

Na lista de shortcodes, a coluna **Cache** mostra a situação de cada um (em dia, atualizando, usando cópia, erro). Para forçar uma atualização, passe o mouse sobre o shortcode e clique em *Atualizar posts agora*. No **Painel** tem o botão *Limpar todo o cache*.

**Se o site usa plugin de cache de página** (WP Rocket, LiteSpeed Cache, W3 Total Cache etc.), o HTML da página fica congelado até esse plugin limpar o cache dele, mesmo que os posts externos já tenham sido atualizados. Dá para resolver com o gancho `polvor_feed_updated` (exemplo mais abaixo) ou configurando um tempo de vida menor para a página onde está o shortcode.

**Se o WP-Cron estiver desligado** (`DISABLE_WP_CRON` no `wp-config.php`), confira se o servidor chama o `wp-cron.php` periodicamente. Sem isso o cache não se renova. O Painel avisa quando detecta essa situação.

## Personalizando no tema

Dá para mudar o HTML sem mexer no plugin, o que evita perder as alterações numa atualização. Crie uma pasta `polvor` no tema (de preferência no tema filho) e coloque nela um destes arquivos:

| Arquivo no tema | O que substitui |
| --- | --- |
| `polvor/cards/{template}.php` | O HTML de um card. Ex.: `polvor/cards/card.php` muda só o template Cartão. |
| `polvor/polvor-grid-{ID}.php` | A listagem inteira de um shortcode específico. |
| `polvor/polvor-grid.php` | A listagem inteira de todos os shortcodes. |

Comece copiando o arquivo equivalente de `app/view/public/` do plugin.

Dentro de um card estão disponíveis:

- `$post`: o post, com `ID`, `post_title`, `permalink`, `post_date`, `excerpt`, `post_content`, `post_category`, `post_categories` e `post_thumbnail` (objeto com `url`, `width`, `height`, `srcset`, `alt_text`, `title`, ou `null`).
- `$sc`: as configurações do shortcode. Use `$sc->get('per_page')`, `$sc->get('accent')` etc.
- `$show('post_title')`: diz se o campo foi marcado para aparecer.
- `$index`: posição do post na lista, começando em 0.
- `$linkAttrs`: `target="_blank" rel="noopener"` quando a opção de nova aba está ligada.

Funções que ajudam:

- `polvor_post_image($post, $sc)`: imprime a `<img>` já com `srcset`, `sizes`, largura e altura (evita o layout "pular") e carregamento preguiçoso.
- `polvor_post_date($post)`: data no formato configurado em *Configurações > Geral*.
- `polvor_excerpt_short($html, 80)`: texto puro cortado no tamanho pedido.
- `polvor_button_label($sc)`: texto do botão configurado no shortcode.

Título, resumo e conteúdo chegam já limpos (passam por `wp_kses_post` quando são baixados), então scripts e atributos perigosos vindos do outro site não chegam ao seu.

### Criando um template novo

Para que ele apareça no seletor do admin, junto com os outros:

```php
add_filter('polvor_templates', function ($templates) {
    $templates['vitrine'] = [
        'label'       => 'Vitrine',
        'description' => 'Card com a identidade do cliente.',
        'accent'      => '#ff6600',
        'file'        => get_stylesheet_directory() . '/polvor/cards/vitrine.php',
        'css'         => get_stylesheet_directory_uri() . '/polvor/vitrine.css',
    ];
    return $templates;
});
```

### Ganchos

| Gancho | Tipo | Para quê |
| --- | --- | --- |
| `polvor_templates` | filtro | Adicionar, remover ou renomear templates. |
| `polvor_template_file` | filtro | Trocar o arquivo da listagem de um shortcode. |
| `polvor_image_attributes` | filtro | Mexer nos atributos da `<img>` (ex.: tirar o `loading="lazy"` do primeiro post). |
| `polvor_feed_updated` | ação | Roda quando os posts de um shortcode são atualizados. Recebe o ID e os dados. |
| `polvor_allow_internal_host` | filtro | Libera endereços de rede interna. Só para desenvolvimento local. |

Exemplo, limpando o cache do WP Rocket quando os posts mudam:

```php
add_action('polvor_feed_updated', function ($shortcodeId, $entry) {
    if (empty($entry['error']) && function_exists('rocket_clean_domain')) {
        rocket_clean_domain();
    }
}, 10, 2);
```

## Problemas comuns

**"Não consegui conversar com esse site."** Abra `https://site.com/wp-json/wp/v2/types` no navegador. Se não aparecer um JSON, a API está bloqueada por algum plugin de segurança (Wordfence, iThemes, "Disable REST API") ou pelo firewall da hospedagem. Peça para liberarem as rotas `wp/v2` para leitura.

**As imagens não aparecem.** Alguns sites bloqueiam o acesso às mídias pela API. Nesse caso o plugin mostra o post sem imagem. Sites com Jetpack costumam funcionar mesmo assim.

**O filtro de categoria não funciona.** Ele só existe para o tipo *Posts*. Tipos personalizados usam outras taxonomias.

**Mudei algo no outro site e não apareceu.** Espere o tempo configurado ou use *Atualizar posts agora*. Se ainda assim não aparecer, o culpado provavelmente é o cache de página (veja acima).

**"Esse endereço aponta para uma rede interna e foi bloqueado."** Por segurança, o plugin não acessa endereços locais (`localhost`, `127.0.0.1`) nem os de metadata de servidores de nuvem. Em ambiente de desenvolvimento, use o filtro `polvor_allow_internal_host`.

## Atualizando da versão 1.x

Os shortcodes existentes continuam funcionando sem nenhuma mudança. Na primeira carga depois da atualização, o plugin:

- apaga o cache antigo, que ficava carregado em memória em **todas** as páginas do site (essa era a principal causa de lentidão);
- remove os agendamentos antigos do cron;
- passa a gravar o cache novo de um jeito que não pesa nas outras páginas.

Os templates Consigaz e Artools mantêm as mesmas classes CSS, então estilos que você tenha escrito para eles continuam valendo. Templates de tema (`polvor/polvor-grid.php`) também continuam funcionando, com as mesmas variáveis `$posts` e `$sc`.

O que mudou e pode exigir atenção:

- O carrossel deixou de usar a biblioteca Flickity (eram 54 KB de JavaScript). Se você tinha CSS mirando classes `.flickity-*`, ele não vale mais.
- Shortcodes antigos ganham a opção *Abrir links em nova aba* ligada, como era antes.

## Desenvolvimento

Os arquivos editáveis são os `.css` e `.js` em `app/assets/`. As versões `.min` são geradas com:

```bash
npm install
npm run build
```

Com `SCRIPT_DEBUG` ligado no `wp-config.php`, o WordPress carrega os arquivos sem minificar, o que ajuda a depurar.

Os arquivos de `bin/`, `package.json` e `node_modules/` não precisam ir para o servidor (estão listados no `.distignore`).

## Autor

Lucas Ritter Dias · [github.com/lucaoritterdias](https://github.com/lucaoritterdias)

Licença GPL-3.0.
