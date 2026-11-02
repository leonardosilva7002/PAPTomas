# CleanSheet Co. — PHP + MySQL (XAMPP)

## Instalar
1. Copia a pasta `cleansheet` para `C:\xampp\htdocs\`.
2. No XAMPP, liga **Apache** e **MySQL**.
3. Abre http://localhost/phpmyadmin → separador **Importar** → escolhe `database.sql` → Executar.
4. Abre **http://localhost/cleansheet/** (loja) e **http://localhost/cleansheet/admin/** (gestor).

**Imagens por cor:** no gestor, em *Produtos → Editar*, cada cor tem o seu bloco com as suas fotos; na loja, a galeria muda quando o cliente escolhe a cor. Carrega as fotos (JPG, PNG ou WebP, até 5 MB, 8 por produto). A base de dados guarda só o caminho (`uploads/products/...`); os ficheiros ficam na pasta `uploads/products/`. A pasta tem de ser gravável (no XAMPP já é).
As imagens podem ser **arrastadas** para a caixa tracejada (ou escolhidas por clique, várias vezes — vão-se juntando). As fotos grandes do telemóvel são otimizadas no browser antes de enviar, para respeitarem os limites do PHP (`upload_max_filesize` / `post_max_size` no `php.ini`; o XAMPP já traz 40M).
Se já tinhas a base de dados com o `database.sql` antigo, importa só o `migracao_cores_imagens.sql` (acrescenta a coluna `color_id` às imagens e mantém os teus dados).

Gestor — utilizador `admin`, password `Admin123!` (muda logo em *Administradores*).
Requer PHP 8.0 ou superior (o XAMPP atual já traz).
Se mudares a password do MySQL, edita `includes/config.php`.

## Estrutura
- `index.php` início · `loja.php` loja · `produto.php` produto · `checkout.php` · `obrigado.php`
- `api/` carrinho e newsletter (JSON) · `includes/` núcleo PHP (protegido) · `assets/` css e js
- `admin/` gestor: painel, produtos, encomendas, newsletter, administradores
- `database.sql` esquema + dados de exemplo

## Segurança (útil para a defesa da PAP)
Prepared statements (PDO) em todas as queries · `password_hash`/`password_verify` · tokens CSRF em todos os formulários
· escape de saída (`e()`) · sessão do gestor separada da loja, com expiração e bloqueio após 5 tentativas
· preços e stock sempre validados no servidor · encomenda em transação com `FOR UPDATE` no stock.
