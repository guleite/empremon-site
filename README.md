# Site Empremon

Cópia estática do site https://www.empremon.com.br, preparada para hospedagem na Hostinger (Apache ou LiteSpeed com PHP 8.1 ou superior).

As páginas são arquivos HTML prontos. O PHP só entra no envio dos quatro formulários.

## O que tem em cada pasta

| Caminho | Conteúdo |
| --- | --- |
| `index.html` e demais `.html` | As 51 páginas do site, com o mesmo HTML do original |
| `assets/` | CSS, JavaScript, ícones e fotos de fundo do layout |
| `media/` | Fotos dos equipamentos, serviços e portfólios, e os PDFs das tabelas técnicas |
| `equipamento/<nome>/tabelas/` | Conteúdo das janelas "Tabela de cargas", "Tabela de alcance" e "Tabela de dimensões" |
| `formularios/` | Recebimento dos formulários (`enviar.php`) e configuração (`config.php`) |
| `.htaccess` | Endereços sem `.html`, página de erro 404 e bloqueio de pastas internas |

## Como publicar na Hostinger

1. No painel da Hostinger, abra Websites, passe o mouse sobre o site e clique em Gerenciar.
2. No menu lateral, abra Avançado e depois Git.
3. Clique em Conectar com GitHub e autorize a extensão da Hostinger na conta ou só neste repositório.
4. Escolha este repositório, a branch `main` e confirme o diretório de destino (a raiz do site).

Depois da primeira publicação, a Hostinger publica de novo sozinha a cada alteração enviada para a branch escolhida.

Passo a passo oficial (em inglês): https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger/

## Formulários

Abra `formularios/config.php` e ajuste:

- `remetente`: uma conta de e-mail criada na Hostinger no próprio domínio do site (por exemplo `site@empremon.com.br`). Sem isso as mensagens podem ser recusadas ou cair em spam.
- `destinatarios`: quem recebe cada formulário. Todos estão apontando para `empremon@empremon.com`, o e-mail que aparece no rodapé do site.

Cada envio também fica gravado em `formularios/dados/`, em um arquivo CSV por formulário, que abre no Excel. Os currículos anexados ficam na mesma pasta. Ela é bloqueada para o navegador e só pode ser lida pelo Gerenciador de Arquivos ou por FTP.

Depois de publicar, envie um teste em cada formulário e confirme a chegada do e-mail.

## Como editar o conteúdo

Não há painel administrativo. Textos são alterados direto no arquivo `.html` da página, e fotos são trocadas substituindo o arquivo em `media/` por outro com o mesmo nome. O menu, o cabeçalho e o rodapé se repetem em todos os arquivos, então uma mudança neles precisa ser feita em todas as páginas.

## Diferenças em relação ao site original

- As imagens que ficavam no Cloudinary agora estão na pasta `media/`.
- 44 endereços de imagem já estavam fora do ar no original (cerca de 25 fotos, em tamanhos diferentes). Eles continuam apontando para o endereço antigo e seguem quebrados até a foto ser reenviada.
- No original, quatro categorias do blog sem posts (Carretas, Guindautos, Planos de Rigging e Remoções) davam erro 500. Aqui elas abrem a página do blog sem nenhum post.
- A mensagem que aparece depois do envio de um formulário foi redigida para esta versão, porque o texto do original só aparece com um envio real.
- O ano do rodapé é atualizado sozinho.
- A home do original sorteia no servidor um entre três vídeos de abertura a cada visita. Aqui o sorteio é feito no navegador, com os mesmos três vídeos.
- Fontes (Google Fonts e Adobe Typekit), Google Tag Manager, Google Analytics, vídeos do YouTube e o botão de WhatsApp (whatshelp.io) continuam sendo carregados dos mesmos serviços externos do original.
