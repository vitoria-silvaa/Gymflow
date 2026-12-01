
# GymFlow

Sistema web de gerenciamento de academias, desenvolvido como Trabalho de Conclusão de Curso de Desenvolvimento de Sistemas da ETEC Jardim Ângela.

## Funcionalidades

- Gerenciamento de alunos e funcionários.
- Gestão de filiais, planos e matrículas.
- Controle financeiro e fluxo de caixa.
- CRM e gerenciamento de leads.
- Fichas de treino e exercícios.
- Portal do aluno.
- Portfólio institucional personalizável.
- Personalização administrativa pelo módulo Minha Marca.
- Controle de acesso por perfil.
- Arquitetura multiempresa e multifilial.

## Tecnologias

- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- Bootstrap
- Arquitetura MVC
- Git e GitHub

## Ambiente de instalação

- Windows
- Laragon
- Apache
- MySQL
- PHP
- Navegador atualizado

## Instalação local

1. Instale o Laragon em C:\laragon.
2. Copie a pasta Gymflow para C:\laragon\www.
3. Abra o Laragon.
4. Clique em Start All.
5. Execute o arquivo importar_banco.bat.
6. Confira o resultado da instalação do banco.
7. Acesse http://localhost/Gymflow/.

## Banco de dados

Nome: gymcore_db

Configuração local padrão:

- Servidor: localhost
- Porta: 3306
- Usuário: root
- Senha: vazia

O arquivo database/banco.sql contém a estrutura completa
do banco de dados e os dados iniciais.

O instalador interrompe a importação caso identifique
um banco existente, evitando a exclusão acidental de dados.

Não execute novamente o banco.sql, o seed.sql ou as
migrations sobre uma instalação em funcionamento
sem realizar um backup e verificar sua necessidade.

## Perfis de acesso

- Administrador
- Recepção
- Professor
- Aluno
- Visitante

## Serviços externos

Algumas funcionalidades necessitam de conexão com a internet:

- Consulta automática de CEP pelo ViaCEP.
- Envio de e-mails pela Brevo e SMTP.
- Recursos externos de mapas e bibliotecas.

As configurações privadas devem ser preparadas
separadamente e não devem ser publicadas no GitHub.

## Apresentação do TCC

Ambiente principal:
https://quaiati.com.br/gymflow/

Ambiente de contingência:
http://localhost/Gymflow/

A instalação local permite continuar a apresentação
caso a hospedagem esteja indisponível.

## Licença e finalidade

Projeto acadêmico desenvolvido para o Trabalho de
Conclusão de Curso de Desenvolvimento de Sistemas.
