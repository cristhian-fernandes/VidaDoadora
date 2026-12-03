# VidaDoadora

Plataforma web de campanhas de doação de sangue. O hemocentro cadastra a instituição, que passa pela análise de um administrador, e depois publica campanhas com local, data e horários de atendimento, cada horário com um número limitado de vagas. O doador encontra a campanha, se inscreve em um horário, pode pedir um lembrete e pode remarcar ou cancelar a inscrição.

Projeto da Fatec Araraquara – Curso Superior de Tecnologia em Análise e Desenvolvimento de Sistemas.

**Autores:** Cristhian Y. F., Murilo Piva, Lucas L. Rocco e Matheus H. O.

**Repositório:** https://github.com/cristhian-fernandes/VidaDoadora

## Tecnologias

- PHP puro (estilo procedural, sem framework), versão 7.4 ou superior
- MySQL / MariaDB, acessado pela extensão MySQLi com consultas preparadas
- HTML5, CSS3 e JavaScript puro
- Apache (pacote XAMPP) como servidor de desenvolvimento e Git / GitHub para controle de versão

## Requisitos

- XAMPP (ou outro ambiente com Apache, PHP e MySQL/MariaDB)
- PHP 7.4 ou superior com as extensões `mysqli` e `mbstring`, já incluídas no XAMPP. O sistema foi testado com PHP 8.3 e MariaDB 10.11
- Navegador atualizado

## Instalação

1. **Obter o projeto.** Clone o repositório com `git clone https://github.com/cristhian-fernandes/VidaDoadora.git` ou baixe o ZIP pelo GitHub e extraia.
2. **Copiar para o servidor.** Coloque a pasta `VidaDoadora` dentro de `C:\xampp\htdocs\`.
3. **Iniciar os serviços.** No painel do XAMPP, inicie o Apache e o MySQL.
4. **Criar o banco de dados.** Abra `http://localhost/phpmyadmin`, vá em **Importar**, escolha o arquivo `vidadoadora.sql` (está na pasta do projeto) e confirme. Se preferir o terminal: `C:\xampp\mysql\bin\mysql.exe -u root < vidadoadora.sql`. O script cria o banco `vidadoadora`, as 11 tabelas e a conta de administrador. **Atenção:** ele apaga e recria o banco `vidadoadora` se já existir.
5. **Conferir a conexão.** O arquivo `conexao.php` usa `localhost`, banco `vidadoadora`, usuário `root` e senha vazia, que é o padrão do XAMPP. Altere esses valores se o seu MySQL for diferente.
6. **Pasta de documentos.** O sistema cria `privado/documentos` no primeiro cadastro de hemocentro. Em Linux, o usuário do Apache precisa ter permissão de escrita na pasta `privado`.
7. **Abrir o sistema.** Acesse `http://localhost/VidaDoadora/` e entre em `http://localhost/VidaDoadora/login.php` com a credencial da seção seguinte.

E-mails (como o de recuperação de senha) não saem de verdade no ambiente local: sem o arquivo opcional `email.php`, o sistema grava a mensagem em `privado/emails.log`, de onde o link pode ser copiado para teste.

## Primeiro acesso

O script `vidadoadora.sql` já cria uma conta de administrador. Ela dá acesso ao painel do administrador, onde os cadastros de hemocentros são analisados.

| Campo    | Valor                                    |
|----------|------------------------------------------|
| Perfil   | Administrador                            |
| Endereço | http://localhost/VidaDoadora/login.php   |
| E-mail   | admin@vidadoadora.com                    |
| Senha    | Admin@2026                               |

Depois de entrar, o administrador usa o menu do usuário, no canto do cabeçalho, para abrir o **Painel do administrador**. Recomenda-se trocar a senha em **Configurações** no primeiro acesso. Para criar outro administrador, execute `php criar-admin.php` no terminal, dentro da pasta do projeto. Contas de doador e de hemocentro são criadas pelas páginas de cadastro.

## Roteiro rápido de teste

1. Entre como administrador, com a credencial acima.
2. Em outro navegador, ou depois de sair, cadastre um hemocentro em `cadastro-hemocentro.php`. Use um e-mail institucional (não vale Gmail, Hotmail etc.), um CNPJ e um CPF válidos e um documento em PDF, JPG ou PNG.
3. Entre como administrador, abra o menu do usuário, vá em **Painel do administrador > Requisições** e aceite o cadastro.
4. Entre como o hemocentro, abra o **Painel do hemocentro** e crie uma campanha com data futura, publicada.
5. Cadastre um doador em `cadastro.php` e inscreva-se na campanha. A inscrição aparece em **Minhas inscrições** e, para o hemocentro, em **Inscritos**.

## Documentação

O **Manual de Utilização**, com capturas de tela de cada operação, acompanha este projeto.
