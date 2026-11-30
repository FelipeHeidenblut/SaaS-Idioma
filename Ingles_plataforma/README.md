# Inglês de Campo · PetroEnglish

Plataforma de inglês técnico para petróleo e gás, convertida de Nuxt para HTML renderizado por PHP, CSS e JavaScript puro. As páginas, os estilos e os scripts podem ser editados e publicados diretamente.

## O que está implementado

- Landing page, exercício com feedback e formulário de interesse com validação no servidor.
- Inscrições no MySQL/MariaDB, com um único registro por e-mail.
- Login e logout de alunos matriculados, área privada e progresso por conta.
- Três trilhas, 16 aulas no catálogo e seis termos de glossário. Três aulas já têm conteúdo escrito. As demais indicam que estão em preparação.
- Painel do professor para criar, editar, publicar e retirar aulas do ar, com suporte a links do YouTube. O pacote inicial ainda está sem IDs de vídeo.
- Matrícula manual disponível e matrícula automática pelo Checkout Integrado da InfinitePay. Redefinição de senha por e-mail, PDFs, quizzes na área do aluno e certificados ficam para as próximas etapas.

## Estrutura

| Caminho | Conteúdo |
| --- | --- |
| `www/` | Raiz pública com páginas PHP, endpoints, CSS, JavaScript, fonte e imagem |
| `app/` | Configuração, catálogo, funções e templates privados |
| `database/schema.sql` | Tabelas de interessados, alunos, conclusões e limite de tentativas de login |
| `tools/matricular.php` | Comando para criar aluno ou gerar um hash de senha |

## Rodar localmente

1. Use PHP 8.3 ou 8.4 com `pdo_mysql` e `mbstring`, além de MySQL ou MariaDB.
2. Crie um banco vazio e importe `database/schema.sql` nele. Por exemplo, com um usuário que já tenha permissão na base:

   ```bash
   mysql -u ingles_de_campo -p ingles_de_campo < database/schema.sql
   ```

3. Copie `app/config.example.php` para `app/config.php` e preencha os dados da conexão. Para forçar uma conexão TCP local, use `127.0.0.1` no campo `host`.
4. Inicie o servidor PHP na raiz do projeto:

   ```bash
   php -S localhost:8080 -t www
   ```

5. Abra `http://localhost:8080`. O formulário fica na página inicial. Para entrar na área do aluno, crie a primeira conta com o comando abaixo.

## Publicar na KingHost

1. No painel do domínio, selecione PHP 8.4 ou 8.3 em **Configuração PHP** e habilite HTTPS antes de abrir o login ao público.
2. Em **Gerenciar Bancos MySQL**, crie o banco e importe `database/schema.sql` pelo phpMyAdmin. Use os dados da conexão mostrados no painel, incluindo o host do banco indicado pela KingHost.
3. Preencha `app/config.php` a partir do exemplo. A configuração real deve ficar fora da pasta pública.
4. Coloque a pasta `app/` no **mesmo nível** da pasta `www/` da conta do domínio. Envie o **conteúdo** de `www/` do projeto para a pasta pública `www/` da hospedagem. A estrutura final fica assim:

   ```text
   raiz da conta do domínio/
   ├── app/
   │   ├── config.php
   │   └── ...
   └── www/
       ├── index.php
       ├── dashboard/
       └── ...
   ```

   O projeto usa a raiz do domínio. Para publicar em um subdomínio, use a pasta configurada como raiz daquele subdomínio e a mesma disposição relativa.
5. Abra a landing page pelo domínio HTTPS. Envie uma inscrição de teste e verifique a tabela `enrollments`. Crie uma conta de teste, entre e marque uma aula para verificar a tabela `lesson_progress`.

Documentação da KingHost: [pasta pública e FTP](https://king.host/wiki/artigo/migrar-para-kinghost/), [dados do banco](https://king.host/wiki/artigo/dados-acesso-banco-de-dados/) e [importação pelo phpMyAdmin](https://king.host/wiki/artigo/importar-phpmyadmin/).

## Criar a primeira matrícula

Com a conexão do banco configurada, rode o comando abaixo em Bash. O utilitário recebe a senha pela entrada padrão e grava apenas o hash. Use uma senha exclusiva de 12 a 72 bytes.

```bash
read -rsp 'Senha do aluno: ' senha; printf '\n'
printf '%s\n' "$senha" | php tools/matricular.php aluno@example.com "Nome do Aluno"
unset senha
```

Sem SSH na hospedagem, gere o hash no seu computador com `php tools/matricular.php --hash`, usando a mesma entrada de senha do exemplo. No phpMyAdmin, abra a tabela `students` e escolha **Inserir**. Preencha `name`, `email` e `password_hash` com o hash gerado. Use `active = 1` para liberar acesso ou altere para `0` para revogar a matrícula.

## Catálogo inicial

Use o painel do professor para editar ou cadastrar aulas. As alterações salvas pelo painel têm prioridade sobre os dados iniciais do catálogo. O arquivo `app/catalog.php` organiza as trilhas, os módulos, as aulas e o glossário. Para disponibilizar uma aula em vídeo, adicione `'youtube_id' => 'ID_DO_VIDEO'` aos dados da aula, usando o identificador de 11 caracteres. Para disponibilizar conteúdo escrito, preencha `description`, `example`, `translation` e `practice` seguindo o modelo das aulas existentes.

## Créditos

A imagem da plataforma P-51 mantém a atribuição exibida no rodapé. Inter e os ícones Lucide incluem as licenças em `www/assets/`.

## Painel do professor

O painel em `/professor/` permite criar aulas nos módulos existentes, editar aulas do catálogo, colar um link do YouTube, preencher conteúdo escrito e salvar rascunhos ou publicar. A publicação atualiza a área do aluno. Retirar uma aula do ar a esconde dos alunos e mantém as conclusões registradas. A aula pública de exemplo da landing page tem conteúdo próprio.

### Atualizar uma instalação existente

Faça um backup da base e importe novamente `database/schema.sql` no mesmo banco antes de publicar o código atualizado. O arquivo cria as tabelas adicionais com `IF NOT EXISTS`. Mantenha o `app/config.php` da instalação e publique as pastas `www/` e `app/` conforme a estrutura anterior.

### Liberar o acesso do professor

1. Crie a conta pela mesma rotina de criação de matrícula descrita acima. Use uma conta dedicada ao professor.
2. No phpMyAdmin, execute o SQL abaixo com o e-mail cadastrado. A conta precisa estar ativa.

   ```sql
   INSERT INTO teacher_accounts (student_id)
   SELECT id FROM students WHERE email = 'professor@example.com' AND active = 1;
   ```

3. Entre em `/login.php`. A conta de professor abre o painel automaticamente. Para revogar a permissão de edição, remova o registro correspondente em `teacher_accounts`.

Aulas novas entram no fim do módulo escolhido. As aulas originais mantêm suas posições, inclusive quando são usadas em mais de uma trilha. Os vídeos continuam hospedados no YouTube.

## Pagamento com InfinitePay

O comprador cria a senha no site e paga por Pix ou cartão na página hospedada pela InfinitePay. Depois de verificar o pagamento na API, o PHP grava a aprovação no MySQL e ativa a conta. O link vence em 30 minutos e aceita um único pagamento. As taxas, o repasse ao comprador e os prazos de recebimento seguem as configurações da conta do cliente. O checkout mostra as condições finais do cartão.

1. Importe novamente `database/schema.sql` para criar a tabela `checkout_orders` em uma instalação existente.
2. Na conta comercial do cliente, habilite o **Checkout Integrado** e gere uma chave de API. Mantenha a chave no arquivo privado `app/config.php`.
3. Copie o bloco `infinitepay` de `app/config.example.php` para a configuração privada. Preencha `handle` com a InfiniteTag sem o cifrão, `api_key` com a chave, `site_url` com o domínio HTTPS, `price_cents` com o preço em centavos e `support_email` com o e-mail de atendimento. Habilite a extensão `curl` do PHP. O preço e as credenciais vêm sem preenchimento.
4. Use `enabled => true` para mostrar o botão de compra. O serviço informa o endereço de retorno e o webhook em cada link. Use um domínio acessível via HTTPS e mantenha as credenciais válidas enquanto houver pedidos pendentes.
5. Confira o checkout e a matrícula com o cliente antes de liberar a compra publicamente. A InfinitePay não oferece sandbox para essa API. Uma validação na conta real envolve uma cobrança real de pelo menos R$ 1,00.

Use preço fixo, sem descontos automáticos por meio de pagamento. A confirmação compara o valor original com o do pedido e exige pagamento de pelo menos esse valor. Acréscimos do cartão podem elevar o valor efetivamente pago. O webhook e o retorno do navegador consultam a API `payment_check`. A confirmação repetida mantém a mesma matrícula. Se já existir uma conta para o e-mail quando o pagamento for confirmado, o pedido fica em `review` para atendimento manual e preserva a conta existente.

Para atendimento, consulte `checkout_orders` pelo e-mail ou pelo identificador do pedido. Em caso de estorno, faça o procedimento na conta InfinitePay e revogue manualmente o acesso, quando aplicável, pela coluna `active` da tabela `students`. A integração cobre a confirmação de pagamentos, com estornos tratados pelo responsável. Redefinição de senha segue como atendimento manual. Caso desative a venda, os webhooks dos links existentes seguem funcionando enquanto a chave estiver válida.

Documentação oficial: [InfinitePay Checkout Integrado](https://www.infinitepay.io/checkout-documentacao) e [taxas da InfinitePay](https://www.infinitepay.io/taxas).

### Alternativa futura: Asaas

O Asaas Checkout pode substituir a InfinitePay se o cliente preferir suas condições de cobrança ou recebimento. A integração aproveitaria o registro de pedidos e o fluxo de matrícula, com criação de checkout na API do Asaas, vinculação por `externalReference` e liberação após um webhook autenticado `CHECKOUT_PAID`. O Asaas é uma alternativa documentada e requer uma integração própria para ativação.

Referências: [documentação do Asaas Checkout](https://docs.asaas.com/docs/faq-do-asaas-checkout) e [preços e taxas do Asaas](https://www.asaas.com/precos-e-taxas).
