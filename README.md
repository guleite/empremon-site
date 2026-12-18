# Site Empremon

Cópia estática do site https://www.empremon.com.br, feita em HTML, CSS e JavaScript.

Cada página é uma pasta com um `index.html` dentro, e todos os links são relativos. Por isso o site abre em qualquer hospedagem, no domínio principal ou numa subpasta, sem configuração no servidor.

A única parte que não é HTML é o arquivo `formularios/enviar.php`, que recebe os quatro formulários e envia o e-mail. Ele precisa de uma hospedagem com PHP 8.1 ou superior, como a Hostinger, que já vem pronta para isso. Em hospedagens sem PHP o site abre normalmente, mas os formulários não enviam.

## O que tem em cada pasta

| Caminho | Conteúdo |
| --- | --- |
| `index.html` e as pastas de cada página (`equipamentos/`, `servicos/`, `blog/` etc.) | As 51 páginas do site, com o mesmo HTML do original |
| `assets/` | CSS, JavaScript, ícones e fotos de fundo do layout |
| `media/` | Fotos dos equipamentos, serviços e portfólios, e os PDFs das tabelas técnicas |
| `equipamento/<nome>/tabelas/` | Conteúdo das janelas "Tabela de cargas", "Tabela de alcance" e "Tabela de dimensões" |
| `formularios/` | Recebimento dos formulários (`enviar.php`) e configuração (`config.php`) |
| `.htaccess` | Opcional: página de erro 404 e bloqueio da listagem de pastas na Hostinger |

## Como publicar na Hostinger

1. No painel da Hostinger, abra Websites, passe o mouse sobre o site e clique em Gerenciar.
2. No menu lateral, abra Avançado e depois Git.
3. Clique em Conectar com GitHub e autorize a extensão da Hostinger na conta ou só neste repositório.
4. Escolha este repositório, a branch `main` e confirme o diretório de destino (a raiz do site).

Depois da primeira publicação, a Hostinger publica de novo sozinha a cada alteração enviada para a branch escolhida.

Passo a passo oficial (em inglês): https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/

## Fase de teste (bloqueio de indexação ligado)

Enquanto o site novo roda num endereço de teste, todas as páginas têm a tag `<meta name="robots" content="noindex, nofollow">` e o `.htaccess` envia o cabeçalho `X-Robots-Tag: noindex, nofollow` para fotos e PDFs. Assim o Google não indexa a cópia enquanto o site antigo segue no ar.

Antes de apontar o domínio `empremon.com.br` para a Hostinger:

1. Remover a tag `<meta name="robots" ...>` de todas as páginas e o bloco "FASE DE TESTE" do `.htaccess`. Se continuarem lá, o site some do Google.
2. Redirecionar com 301 a versão sem `www` e a versão `http` para `https://www.empremon.com.br`.
3. Trocar o `sitemap.xml` e o `robots.txt` herdados (apontam para `empremon.com`) por versões com as páginas reais.
4. Conferir se os endereços antigos sem barra final (`/equipamentos`) redirecionam para os novos (`/equipamentos/`).
5. Copiar os registros de e-mail (MX) se os servidores de DNS do domínio forem trocados.

Referência do Google sobre bloqueio de indexação: https://developers.google.com/search/docs/crawling-indexing/block-indexing

## Formulários

Abra `formularios/config.php` e ajuste:

- `remetente`: uma conta de e-mail criada na Hostinger no próprio domínio do site (por exemplo `site@empremon.com.br`). Sem isso as mensagens podem ser recusadas ou cair em spam.
- `destinatarios`: quem recebe cada formulário. Todos estão apontando para `empremon@empremon.com`, o e-mail que aparece no rodapé do site.

Cada envio também fica gravado em `formularios/dados/`, em um arquivo CSV por formulário, que abre no Excel. Os currículos anexados ficam na mesma pasta. Ela é bloqueada para o navegador e só pode ser lida pelo Gerenciador de Arquivos ou por FTP.

Depois de publicar, envie um teste em cada formulário e confirme a chegada do e-mail.

## Como editar o conteúdo

Não há painel administrativo. Textos são alterados direto no `index.html` da pasta da página (por exemplo, `equipamentos/guindastes/index.html`), e fotos são trocadas substituindo o arquivo em `media/` por outro com o mesmo nome. O menu, o cabeçalho e o rodapé se repetem em todos os arquivos, então uma mudança neles precisa ser feita em todas as páginas.

## Diferenças em relação ao site original

- As imagens que ficavam no Cloudinary agora estão na pasta `media/`.
- 44 endereços de imagem já estavam fora do ar no original (cerca de 25 fotos, em tamanhos diferentes). Eles continuam apontando para o endereço antigo e seguem quebrados até a foto ser reenviada.
- No original, quatro categorias do blog sem posts (Carretas, Guindautos, Planos de Rigging e Remoções) davam erro 500. Aqui elas abrem a página do blog sem nenhum post.
- A mensagem que aparece depois do envio de um formulário foi redigida para esta versão, porque o texto do original só aparece com um envio real.
- O ano do rodapé é atualizado sozinho.
- A home do original sorteia no servidor um entre três vídeos de abertura a cada visita. Aqui o sorteio é feito no navegador, com os mesmos três vídeos.
- Fontes (Google Fonts e Adobe Typekit), Google Tag Manager, Google Analytics, vídeos do YouTube e o botão de WhatsApp (whatshelp.io) continuam sendo carregados dos mesmos serviços externos do original.
