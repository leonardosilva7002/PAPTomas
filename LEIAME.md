# CleanSheet Co. — PHP + MySQL (XAMPP)

## Instalar
1. Copia a pasta `cleansheet` para `C:\xampp\htdocs\`.
2. No XAMPP, liga **Apache** e **MySQL**.
3. Abre http://localhost/phpmyadmin → separador **Importar** → escolhe `database.sql` → Executar.
4. Abre **http://localhost/cleansheet/** (loja) e **http://localhost/cleansheet/admin/** (gestor).

**Imagens por cor:** no gestor, em *Produtos → Editar*, cada cor tem o seu bloco com as suas fotos; na loja, a galeria muda quando o cliente escolhe a cor. Carrega as fotos (JPG, PNG ou WebP, até 5 MB, 8 por produto). A base de dados guarda só o caminho (`uploads/products/...`); os ficheiros ficam na pasta `uploads/products/`. A pasta tem de ser gravável (no XAMPP já é).
As imagens podem ser **arrastadas** para a caixa tracejada (ou escolhidas por clique, várias vezes — vão-se juntando). As fotos grandes do telemóvel são otimizadas no browser antes de enviar, para respeitarem os limites do PHP (`upload_max_filesize` / `post_max_size` no `php.ini`; o XAMPP já traz 40M).

Gestor — utilizador `admin`, password `Admin123!` (muda logo em *Administradores*).
Requer PHP 8.0 ou superior (o XAMPP atual já traz).
Se mudares a password do MySQL, edita `includes/config.php`.

## Área de cliente, novas páginas e migração
O `database.sql` é o único ficheiro a importar: tem a estrutura e os dados. **Substitui** as tabelas existentes, por isso exporta antes se tiveres dados novos.

- Cliente (`conta/`): registo, login, recuperar password, dados, moradas, encomendas com comprovativo imprimível, favoritos.
- Site: `sobre.php`, `contactos.php`, `faq.php`, `blog.php` / `artigo.php`, `privacidade.php`, `termos.php`, `devolucoes.php`, `404.php`.
- Gestor: categorias (cortes), cupões, utilizadores, mensagens, blog e gráfico de vendas no painel.
- Cupão de exemplo: `BEMVINDO10` (10% a partir de 30 €). Os portes grátis contam pelo subtotal antes do desconto.
- **Recuperar password:** o XAMPP não envia emails, por isso o link aparece no ecrã, só em `localhost`. Para desligar: `DEMO_MAIL` em `includes/config.php`.
- A página 404 e o bloqueio dos ficheiros `.sql`/`.md` dependem do `.htaccess` (Apache).
- Antes de entregar, revê os textos de demonstração: equipa e história (`sobre.php`), morada e horários (`contactos.php`) e as páginas legais.

## Estrutura
- `index.php` início · `loja.php` loja · `produto.php` produto · `checkout.php` · `obrigado.php`
- `api/` carrinho e newsletter (JSON) · `includes/` núcleo PHP (protegido) · `assets/` css e js
- `admin/` gestor: painel, produtos, encomendas, newsletter, administradores
- `database.sql` base de dados completa (estrutura + dados)

## Segurança (útil para a defesa da PAP)
Prepared statements (PDO) em todas as queries · `password_hash`/`password_verify` · tokens CSRF em todos os formulários
· escape de saída (`e()`) · sessão do gestor separada da loja, com expiração e bloqueio após 5 tentativas
· preços, stock e cupões sempre validados no servidor · cada cliente só vê as suas moradas e encomendas
· link de recuperação com validade de 1 hora e uso único · encomenda em transação com `FOR UPDATE` no stock.

- Guia de tamanhos: `tamanhos.php` (e secção na página inicial); medidas e tamanhos configuráveis em **Gestor → Tamanhos**.
